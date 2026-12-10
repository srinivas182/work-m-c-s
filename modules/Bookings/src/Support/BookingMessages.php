<?php

declare(strict_types=1);

namespace Wurk\Bookings\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;
use Wurk\Bookings\Jobs\SendBookingMessage;
use Wurk\Bookings\Mail\BookingMessageMail;
use Wurk\Bookings\Models\Booking;
use Wurk\Bookings\Models\BookingService;
use Wurk\Bookings\Models\BookingSettings;
use Wurk\Bookings\Models\ClassAttendee;
use Wurk\Bookings\Models\Reservation;
use Wurk\Bookings\WhatsApp\ReminderButtons;
use Wurk\Credits\Contracts\CreditWallet;
use Wurk\Credits\Contracts\InsufficientCredits;
use Wurk\Credits\Contracts\SpendingLimitReached;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Messaging\Contracts\MessageTemplates;
use Wurk\Messaging\Contracts\Messenger;
use Wurk\Messaging\Contracts\WhatsAppBusiness;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Sends a booking message once, on the owner's channel. SMS and WhatsApp are charged in WURK Credits
 * first; a failed send is refunded. If credits run out or a send fails, the message falls back to
 * free email — essential messages never silently stop — and the outcome is recorded.
 */
final readonly class BookingMessages
{
    public function __construct(private TenantContext $context, private Messenger $messenger, private CreditWallet $wallet) {}

    /**
     * Queue a booking message (Sprint 18.3a: on the critical queue, after the booking is saved).
     *
     * @param  string  $kind  confirmed | reminder | moved | cancelled; $occurrence makes repeats distinct (e.g. reminder_24h, moved_2)
     */
    public function send(Booking|Reservation|ClassAttendee $booking, string $kind, ?string $occurrence = null): void
    {
        SendBookingMessage::dispatch($this->context->id(), $booking::class, (string) $booking->id, $kind, $occurrence)->afterCommit();
    }

    /** Send it now (the job calls this). */
    public function deliver(Booking|Reservation|ClassAttendee $booking, string $kind, ?string $occurrence = null): void
    {
        $key = $occurrence ?? $kind;
        $db = DB::connection($this->context->connectionName());
        $id = (string) Str::ulid();
        if ($db->table('booking_messages')->insertOrIgnore(['id' => $id, 'tenant_id' => $this->context->id(), 'booking_id' => $booking->id, 'kind' => $key, 'status' => 'sending', 'created_at' => now()]) === 0) {
            return; // already sent (or being sent): each message once
        }
        $settings = BookingSettings::query()->find($this->context->id());
        $channel = $settings === null ? 'email' : $settings->message_channel;
        $vars = $this->vars($booking, $kind);
        $phone = self::international((string) $booking->customer_phone);
        $locale = app(ContactBook::class)->locale($booking->customer_phone, $booking->customer_email); // the customer's language (24.2)
        // Sprint 109: a customer who gave only a phone number still hears from the business — by WhatsApp, else SMS.
        if ($channel === 'email' && $phone !== '' && filter_var($booking->customer_email, FILTER_VALIDATE_EMAIL) === false) {
            $channel = collect(['whatsapp', 'sms'])->first(fn (string $c) => $this->messenger->channelActive($c)) ?? 'email';
        }

        $outcome = ['channel' => null, 'status' => 'failed', 'detail' => null];
        // 21.5: an appointment's reminder comes from the business's own WhatsApp number, with Confirm / Move / Cancel,
        // once Meta has approved the template on its account (charged there; any failure falls back as below).
        $own = app(WhatsAppBusiness::class);
        if ($kind === 'reminder' && $booking instanceof Booking && $phone !== '' && $own->templateReady(WhatsAppBusiness::REMINDER)
            && $own->sendTemplate($phone, WhatsAppBusiness::REMINDER, [$vars['client'], $vars['service'], $vars['business'], $vars['when']], ReminderButtons::payloads($booking))->ok) {
            $outcome = ['channel' => 'whatsapp', 'status' => 'sent', 'detail' => 'From your WhatsApp number, with Confirm, Move and Cancel'];
        } elseif (in_array($channel, ['sms', 'whatsapp'], true) && $phone !== '' && $this->messenger->channelActive($channel)) {
            $charge = "booking-message:{$booking->id}:{$key}";
            try {
                $this->wallet->charge($channel, $charge, "Booking {$kind} ({$channel})");
                $result = $channel === 'sms'
                    ? $this->messenger->sms($phone, app(MessageTemplates::class)->text('booking.'.$kind, 'sms', $vars, $locale), 'booking')
                    : $this->messenger->whatsappTemplate($phone, 'wurk_booking_'.$kind, MessageWording::whatsappParameters($kind, $vars), 'booking');
                if ($result->ok) {
                    $outcome = ['channel' => $channel, 'status' => 'sent', 'detail' => null];
                } else {
                    $this->wallet->refund($charge, 'Message not delivered');
                    $outcome['detail'] = "Fell back to email: the {$channel} didn’t send";
                }
            } catch (InsufficientCredits $e) {
                $outcome['detail'] = 'Fell back to email: '.($e instanceof SpendingLimitReached ? 'spending limit reached' : 'not enough credits');
            } catch (\Throwable $e) { // Sprint 110: a provider that can't send never stops the booking
                report($e);
                $this->wallet->refund($charge, 'Message not delivered');
                $outcome['detail'] = "Fell back to email: the {$channel} didn’t send";
            }
        } elseif ($channel !== 'email') {
            $outcome['detail'] = $phone === '' ? 'Fell back to email: no phone number' : "Fell back to email: {$channel} isn’t available";
        }

        if ($outcome['status'] !== 'sent') {
            if (filter_var($booking->customer_email, FILTER_VALIDATE_EMAIL) !== false) {
                try {
                    $text = app(MessageTemplates::class)->text('booking.'.$kind, 'email', $vars, $locale);
                    $join = match (true) {
                        $booking instanceof Booking && $booking->online => $booking->meeting_url,
                        $booking instanceof ClassAttendee && $booking->session()->location_type === 'online' => $booking->session()->meeting_url,
                        default => null,
                    };
                    if ($join !== null && $kind !== 'cancelled') {
                        $text .= "\n\nJoin online: {$join}"; // email only — WhatsApp's approved templates can't carry it
                    }
                    Mail::to((string) $booking->customer_email)->send(new BookingMessageMail(app(MessageTemplates::class)->subject('booking.'.$kind, $vars, $locale), $text, $vars['link'] ?: null));
                    $outcome = ['channel' => 'email', 'status' => 'sent', 'detail' => $outcome['detail']];
                } catch (Throwable) {
                    $outcome['detail'] = trim(($outcome['detail'] ?? '').' Email didn’t send.');
                }
            } else {
                $outcome['detail'] = trim(($outcome['detail'] ? $outcome['detail'].'; ' : '').'no email address to fall back to');
            }
        }
        $db->table('booking_messages')->where('id', $id)->update($outcome);
    }

    /** @return array{client: string, service: string, business: string, when: string, link: string} */
    private function vars(Booking|Reservation|ClassAttendee $booking, string $kind): array
    {
        $tenant = $this->context->current();
        $isTable = $booking instanceof Reservation;
        $session = $booking instanceof ClassAttendee ? $booking->session() : null;
        $start = $session !== null ? $session->starts_at : $booking->starts_at;

        return [
            'client' => (string) strtok($booking->customer_name, ' '),
            'service' => $session !== null ? 'Class: '.$session->title : ($isTable ? 'Table for '.$booking->party_size : (string) BookingService::withTrashed()->whereKey($booking->service_id)->value('name')),
            'business' => $tenant->displayName(),
            'when' => $start->setTimezone($tenant->timezone())->format('D j M, H:i'),
            'link' => $kind === 'cancelled' || $start->isPast() ? '' : match (true) {
                $booking instanceof ClassAttendee => ManageLink::forClass($booking, $tenant->handle()),
                $booking instanceof Reservation => ManageLink::forTable($booking, $tenant->handle()),
                default => ManageLink::for($booking, $tenant->handle()),
            },
        ];
    }

    /** South African numbers to international form (0… → +27…), as the Contact section does. */
    public static function international(string $phone): string
    {
        $digits = (string) preg_replace('/\D/', '', $phone);
        if ($digits === '') {
            return '';
        }

        return '+'.(str_starts_with($digits, '0') ? '27'.substr($digits, 1) : $digits);
    }
}
