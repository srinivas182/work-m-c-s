<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Illuminate\Support\Str;
use Throwable;
use Wurk\Messaging\Contracts\MessageTemplates;
use Wurk\Messaging\Contracts\WhatsAppBusiness;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Jobs\NudgeEnquiry;
use Wurk\Website\Models\Enquiry;
use Wurk\Website\Models\Site;

/**
 * Sprint 138: answer every lead within a minute. The moment a visitor sends a form:
 *  - they get an instant "we got your message" reply — by email (free, on by default) and, when the owner switches it
 *    on and Meta has approved the business's follow-up message, on WhatsApp (uses credits);
 *  - the team's phones ring with who it is and what they want;
 *  - if nobody has opened it after the owner's chosen minutes (15 by default), the team is reminded once.
 * How fast the business answers is measured, so the owner sees their average reply time.
 */
final readonly class FastReply
{
    public const MINUTES = [5, 15, 30, 60];

    public function __construct(private TenantContext $context, private ChatBot $chat) {}

    /** @return array{enabled: bool, whatsapp: bool, minutes: int} */
    public function settings(): array
    {
        $s = (array) (Site::query()->first()?->settings['fast_reply'] ?? []);

        return ['enabled' => (bool) ($s['enabled'] ?? true), 'whatsapp' => (bool) ($s['whatsapp'] ?? false),
            'minutes' => in_array((int) ($s['minutes'] ?? 15), self::MINUTES, true) ? (int) ($s['minutes'] ?? 15) : 15];
    }

    /** @param array{enabled: bool, whatsapp: bool, minutes: int} $settings */
    public function save(array $settings): void
    {
        $site = Site::query()->firstOrFail();
        $site->update(['settings' => [...$site->settings, 'fast_reply' => $settings]]);
    }

    /** Whether the business can send the WhatsApp reply at all (connected, and Meta approved the follow-up message). */
    public function whatsappReady(): bool
    {
        $wa = app(WhatsAppBusiness::class);

        return $wa->connected() && $wa->followUpReady();
    }

    /** Everything that happens the moment an enquiry arrives. Never stops the visitor's form from going through. */
    public function received(Enquiry $enquiry, string $business): void
    {
        $s = $this->settings();
        $sent = [];
        try {
            if ($s['enabled'] && $enquiry->email !== null && $enquiry->email !== '') {
                app(MessageTemplates::class)->email('reply.received', $enquiry->email, ['client' => $enquiry->name, 'business' => $business, 'reply' => $this->chat->replyTime()]);
                $sent[] = 'email';
            } elseif (! $s['enabled']) {
                $this->chat->autoReply($enquiry->email, $enquiry->name, $business); // the older optional auto-reply, if switched on
            }
            if ($s['enabled'] && $s['whatsapp'] && $enquiry->phone !== null && $enquiry->phone !== '' && $this->whatsappReady()) {
                if (app(WhatsAppBusiness::class)->sendFollowUp(self::whatsappNumber($enquiry->phone), $enquiry->name)->ok) {
                    $sent[] = 'whatsapp';
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
        $enquiry->update(['auto_reply' => match (count($sent)) {
            0 => null, 2 => 'both', default => $sent[0]
        }]);

        app(PushNotifications::class)->notify('enquiry', __('New enquiry from :name', ['name' => $enquiry->name]),
            Str::limit(trim(($enquiry->service !== null ? $enquiry->service.' · ' : '').$enquiry->message) ?: __('Website form'), 110),
            route('tenant.website.enquiries', ['open' => $enquiry->id]), 'website.edit');
        NudgeEnquiry::dispatch($this->context->id(), $enquiry->id)->delay(now()->addMinutes($s['minutes']));
    }

    /** Still not opened? Remind the team once. */
    public function nudge(Enquiry $enquiry): bool
    {
        if ($enquiry->status !== 'new' || $enquiry->nudged_at !== null || $enquiry->answered_at !== null) {
            return false;
        }
        $enquiry->update(['nudged_at' => now()]);
        app(PushNotifications::class)->notify('enquiry', __(':name is still waiting', ['name' => $enquiry->name]),
            __('Sent :ago — people who hear back within the hour are far more likely to book.', ['ago' => $enquiry->created_at->diffForHumans()]),
            route('tenant.website.enquiries', ['open' => $enquiry->id]), 'website.edit');

        return true;
    }

    /** The first time the team opens, answers or files an enquiry. */
    public function answered(Enquiry $enquiry): void
    {
        if ($enquiry->answered_at === null && $enquiry->status !== 'new') {
            $enquiry->update(['answered_at' => now()]);
        }
    }

    /**
     * The average time to first answer over the last 30 days, in minutes, and how many were answered within the hour.
     *
     * @return array{minutes: int|null, withinHour: int, answered: int, waiting: int}
     */
    public function speed(): array
    {
        $since = now()->subDays(30);
        $answered = Enquiry::query()->where('created_at', '>=', $since)->whereNotNull('answered_at')->get(['created_at', 'answered_at']);
        $mins = $answered->map(fn (Enquiry $e) => max(0, (int) round($e->created_at->diffInMinutes($e->answered_at, true))));

        return ['minutes' => $mins->isEmpty() ? null : (int) round($mins->sum() / $mins->count()), 'withinHour' => $mins->filter(fn (int $m) => $m <= 60)->count(),
            'answered' => $mins->count(), 'waiting' => Enquiry::query()->where('status', 'new')->count()];
    }

    /** A South African number as WhatsApp wants it: digits, a leading 0 becomes 27. */
    public static function whatsappNumber(string $phone): string
    {
        $d = preg_replace('/\D/', '', $phone) ?? '';

        return str_starts_with($d, '0') ? '27'.substr($d, 1) : $d;
    }
}
