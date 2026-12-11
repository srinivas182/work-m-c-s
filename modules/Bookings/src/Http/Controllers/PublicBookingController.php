<?php

declare(strict_types=1);

namespace Wurk\Bookings\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Wurk\Access\Contracts\TeamDirectory;
use Wurk\Bookings\Models\BookingService;
use Wurk\Bookings\Models\ClassAttendee;
use Wurk\Bookings\Support\Availability;
use Wurk\Bookings\Support\Booker;
use Wurk\Bookings\Support\BranchServices;
use Wurk\Bookings\Support\CouponRefused;
use Wurk\Bookings\Support\Deposits;
use Wurk\Bookings\Support\HealthPractice;
use Wurk\Bookings\Support\ManageLink;
use Wurk\Bookings\Support\SlotTaken;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Payments\Contracts\StoreCredit;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\BranchDirectory;
use Wurk\Tenancy\Contracts\CurrentTenant;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * Online booking from a business's own website ({handle}.{root}/book/…): what can be booked, free
 * times, and making a booking. Same-site JSON (the site's content policy allows only its own address);
 * no session or CSRF — a hidden spam field and rate limits, as on the quote form.
 */
final class PublicBookingController
{
    public function __construct(private TenantDirectory $tenants, private TenantContext $context, private Entitlements $entitlements) {}

    public function services(string $handle, TeamDirectory $team): JsonResponse
    {
        return $this->within($handle, function (CurrentTenant $tenant) use ($team): JsonResponse {
            $names = array_column($team->members(), 'name', 'id');
            $health = app(HealthPractice::class);
            $pivot = DB::connection($this->context->connectionName())->table('booking_service_member');

            $branchServices = app(BranchServices::class);
            $open = app(BranchDirectory::class)->open();

            return new JsonResponse([
                'timezone' => $tenant->timezone(),
                // With several branches, customers choose one first; each service lists where it's offered and its price there.
                'branches' => count($open) > 1 ? array_map(fn (array $b) => ['id' => $b['id'], 'name' => $b['name'], 'address' => $b['address']], $open) : [],
                'health' => $health->on() ? ['consent' => HealthPractice::CONSENT, 'version' => HealthPractice::CONSENT_VERSION] : null,
                'services' => BookingService::query()->where('active', true)->orderBy('position')->orderBy('name')->get()->map(fn (BookingService $s) => [
                    'id' => $s->id, 'name' => $s->name, 'description' => $s->description, 'duration' => $s->duration_minutes, 'price_cents' => $s->price_cents, 'location' => $s->location_type,
                    'at' => array_values(array_map(fn (array $b) => ['branch' => $b['id'], 'price_cents' => $branchServices->priceAt($s, $b['id'])], array_filter($open, fn (array $b) => $branchServices->offeredAt($s, $b['id'])))),
                    'members' => $pivot->clone()->where('service_id', $s->id)->pluck('member_id')
                        ->filter(fn ($id) => isset($names[(string) $id]))->map(fn ($id) => ['id' => (string) $id, 'name' => $names[(string) $id], 'registration' => $health->on() ? $health->registration((string) $id) : null])->values()->all(),
                ])->all(),
            ]);
        });
    }

    public function times(Request $request, string $handle, Availability $availability): JsonResponse
    {
        return $this->within($handle, function (CurrentTenant $tenant) use ($request, $availability): JsonResponse {
            $data = $request->validate(['service' => ['required', 'string'], 'date' => ['required', 'date_format:Y-m-d'], 'member' => ['nullable', 'string'], 'branch' => ['nullable', 'string']]);
            $service = BookingService::query()->where('active', true)->whereKey($data['service'])->firstOrFail();

            return new JsonResponse(['date' => $data['date'], 'times' => array_map(fn (array $t) => [
                'starts_at' => $t['starts_at'],
                'label' => CarbonImmutable::parse($t['starts_at'])->setTimezone($tenant->timezone())->format('H:i'),
            ], $availability->on($service, $data['date'], $data['member'] ?? null, null, $data['branch'] ?? null))]);
        });
    }

    public function book(Request $request, string $handle, Booker $booker, Deposits $deposits): JsonResponse
    {
        return $this->within($handle, function (CurrentTenant $tenant) use ($request, $booker, $deposits): JsonResponse {
            $data = $request->validate([
                'service' => ['required', 'string'],
                'branch' => ['nullable', 'string'],
                'starts_at' => ['required', 'date'],
                'member' => ['nullable', 'string'],
                'name' => ['required', 'string', 'max:120'],
                'phone' => ['required', 'string', 'max:40'],
                'email' => ['nullable', 'email', 'max:160'],
                'notes' => ['nullable', 'string', 'max:1000'],
                'online' => ['nullable', 'boolean'],
                'health_consent' => ['nullable', 'boolean'],
                'consent' => ['accepted'],
                'wallet' => ['nullable', 'array'], 'wallet.pass' => ['required_with:wallet', 'string', 'max:600'], 'wallet.cents' => ['required_with:wallet', 'integer', 'min:1'],
                'coupon' => ['nullable', 'string', 'max:40'],
                // 89: a birthday (day and month) for a birthday treat — ticking the box is agreeing to hear from the business.
                'birth_day' => ['nullable', 'integer', 'between:1,31', 'required_with:birth_month'], 'birth_month' => ['nullable', 'integer', 'between:1,12', 'required_with:birth_day'],
                'birthday_treat' => ['nullable', 'boolean'],
                'news' => ['nullable', 'boolean'], // Sprint 110: "Send me news and offers" — never ticked for them
                'website' => ['nullable', 'string'], // hidden from people: only bots fill it in
            ], ['consent.accepted' => 'Please agree to be contacted about your booking.']);
            if (($data['website'] ?? '') !== '') {
                return new JsonResponse(['booked' => true], 201); // a bot: no signal, no booking
            }
            $service = BookingService::query()->where('active', true)->whereKey($data['service'])->firstOrFail();
            $online = $service->location_type === 'online' || ($service->location_type === 'either' && ($data['online'] ?? false));
            $health = app(HealthPractice::class);
            $consented = $online && $health->on();
            if ($consented && ! ($data['health_consent'] ?? false)) {
                throw ValidationException::withMessages(['health_consent' => 'Please read and agree to the video-consultation terms to book online.']);
            }
            $branch = app(BranchServices::class)->resolve($data['branch'] ?? null); // an open branch, or the main one
            $deposit = $deposits->amountFor($service, $online, $branch);
            if ($deposit > 0 && empty($data['email'])) { // the payment receipt is emailed
                throw ValidationException::withMessages(['email' => 'Please add your email — a deposit is needed for this service, and the receipt is emailed.']);
            }
            try {
                $booking = $booker->book($service, CarbonImmutable::parse($data['starts_at']), [
                    'name' => $data['name'], 'phone' => $data['phone'], 'email' => $data['email'] ?? null, 'notes' => $data['notes'] ?? null,
                ], $data['member'] ?? null, source: 'website', status: $deposit > 0 ? 'pending_payment' : 'confirmed', online: $online, branchId: $branch);
            } catch (SlotTaken $e) {
                return new JsonResponse(['message' => $e->getMessage()], 409);
            }
            $this->birthday($booking->id, $data);
            if ($data['news'] ?? false) { // Sprint 110: they agreed to hear from the business (campaigns)
                app(ContactBook::class)->remember($booking->customer_name, $booking->customer_phone, $booking->customer_email, 'booking', $booking->id,
                    $booking->branch_id, 'Booking', 'Booking form: news and offers');
            }
            if ($consented) { // what they agreed to, and when — the wording's version is never rewritten
                $booking->update(['consent_version' => HealthPractice::CONSENT_VERSION, 'consent_at' => now()]);
            }
            if ($deposit > 0) {
                $returnUrl = $request->getSchemeAndHttpHost().'/book/return';
                try {
                    $payUrl = $deposits->start($booking, $deposit, (string) $data['email'], $returnUrl, self::wallet($data), $data['coupon'] ?? null);
                } catch (\DomainException $e) {
                    $booker->cancel($booking, null, 'expired'); // the wallet or coupon couldn't be used: don't hold the time

                    // Sprint 112: a refused coupon is about the code, not the time — said by the coupon box, and the
                    // chosen time stays chosen (a 409 reloads the times, which wiped the message).
                    return $e instanceof CouponRefused
                        ? new JsonResponse(['message' => $e->getMessage(), 'errors' => ['coupon' => [$e->getMessage()]]], 422)
                        : new JsonResponse(['message' => $e->getMessage()], 409);
                }
                if ($payUrl === null) {
                    $booker->cancel($booking, null, 'expired'); // payments unavailable: don't hold the time
                    app(StoreCredit::class)->giveBack('booking', $booking->id, (int) $booking->refresh()->wallet_cents); // and the wallet part back

                    return new JsonResponse(['message' => 'Online payment isn’t available right now. Please call or message us to book.'], 503);
                }

                return new JsonResponse(['pay_url' => $payUrl, 'deposit_cents' => $deposit], 201);
            }

            return new JsonResponse(['booked' => true, 'service' => $service->name,
                'when' => $booking->starts_at->setTimezone($tenant->timezone())->format('l j F, H:i'),
                'manage_url' => ManageLink::for($booking, $tenant->handle()),
                'practitioner' => $consented ? $health->registration($booking->member_id) : null], 201);
        });
    }

    /** Paystack sends the customer back here after paying the deposit. */
    public function paid(Request $request, string $handle, Deposits $deposits): Response
    {
        $tenant = $this->tenants->findByHandle($handle) ?? abort(404);
        $booking = $deposits->confirm((string) $request->query('reference', ''));
        $confirmed = $booking !== null && $booking->status === 'confirmed';
        // A booking or a place in a class: the class's time and link come from its session.
        $when = $booking === null ? '' : $this->context->run($tenant, fn () => ($booking instanceof ClassAttendee ? $booking->session()->starts_at : $booking->starts_at)
            ->setTimezone($tenant->timezone())->format('l j F, H:i'));
        $manage = $confirmed ? $this->context->run($tenant, fn () => $booking instanceof ClassAttendee
            ? ManageLink::forClass($booking, $tenant->handle()) : ManageLink::for($booking, $tenant->handle())) : null;

        return new Response(view('bookings::public.paid', ['business' => $tenant->displayName(), 'confirmed' => $confirmed, 'when' => $when, 'manage' => $manage])->render(), $confirmed ? 200 : 202);
    }

    /** Only for an active business whose package includes bookings. */
    private function within(string $handle, \Closure $fn): JsonResponse
    {
        $tenant = $this->tenants->findByHandle($handle);
        if ($tenant === null || ! $tenant->isActive() || ! $this->entitlements->entitled($tenant->tenantId(), 'bookings')) {
            abort(404);
        }

        return $this->context->run($tenant, fn () => $fn($tenant));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{pass: string, cents: int}|null
     */
    public static function wallet(array $data): ?array
    {
        $w = $data['wallet'] ?? null;

        return is_array($w) ? ['pass' => (string) ($w['pass'] ?? ''), 'cents' => (int) ($w['cents'] ?? 0)] : null;
    }

    /**
     * 89: the birthday given on the form goes on the customer, with their agreement to a birthday treat (marketing) when
     * they ticked it. A day that isn't in that month is ignored rather than failing the booking.
     *
     * @param  array<string, mixed>  $data
     */
    private function birthday(string $bookingId, array $data): void
    {
        $month = isset($data['birth_month']) ? (int) $data['birth_month'] : null;
        $day = isset($data['birth_day']) ? (int) $data['birth_day'] : null;
        if ($month === null || $day === null || ! checkdate($month, $day, 2028)) {
            return;
        }
        $contacts = app(ContactBook::class);
        $contact = $contacts->contactFor('booking', $bookingId);
        if ($contact !== null) {
            $contacts->setBirthday($contact, $month, $day, ($data['birthday_treat'] ?? false) ? 'Birthday treat (booking form)' : null);
        }
    }
}
