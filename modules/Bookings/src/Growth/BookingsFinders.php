<?php

declare(strict_types=1);

namespace Wurk\Bookings\Growth;

use Carbon\CarbonImmutable;
use Wurk\Bookings\Models\Booking;
use Wurk\Bookings\Models\BookingHours;
use Wurk\Bookings\Models\BookingService;
use Wurk\Bookings\Support\Instant;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Platform\Money\Money;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Money waiting in the diary (Sprint 87):
 *
 *  - free time tomorrow — the team's booking hours not yet booked, valued at the business's own prices per hour, and
 *    counted at a quarter (if a special fills a quarter of it);
 *  - customers due back — those who come regularly (two visits or more this year), whose usual gap has passed by a week,
 *    who were here in the last six months and have nothing booked; counted at a third (if a reminder brings a third back).
 *    They're also a campaign audience, "Due back for their usual visit";
 *  - no-shows — what they cost in the last 30 days, when the services they booked take no deposit.
 *
 * Estimates are careful on purpose: the owner should find more than WURK said, never less.
 */
final readonly class BookingsFinders
{
    /** A special fills about this share of free time. */
    public const FILL_SHARE = 0.25;

    /** A reminder brings back about this share of customers who are due. */
    public const RETURN_SHARE = 0.3;

    /** Worth mentioning: at least this much free time tomorrow. */
    public const MIN_FREE_MINUTES = 120;

    public function __construct(private TenantContext $context) {}

    /** @return array{title: string, detail: string, cents: int, label: string, ask: string}|null */
    public function gaps(?CarbonImmutable $now = null): ?array
    {
        $now ??= CarbonImmutable::now($this->context->current()->timezone());
        $tomorrow = $now->setTimezone($this->context->current()->timezone())->startOfDay()->addDay();
        $working = 0;
        foreach (BookingHours::query()->where('weekday', $tomorrow->dayOfWeekIso - 1)->get(['starts', 'ends']) as $h) {
            $working += max(0, self::minutes($h->ends) - self::minutes($h->starts));
        }
        if ($working === 0) {
            return null;
        }
        $booked = 0;
        foreach (Booking::query()->whereIn('status', Booking::ACTIVE)->where('starts_at', '>=', Instant::db($tomorrow))->where('starts_at', '<', Instant::db($tomorrow->addDay()))
            ->get(['starts_at', 'ends_at']) as $b) {
            $booked += (int) $b->starts_at->diffInMinutes($b->ends_at);
        }
        $free = $working - $booked;
        $perHour = $this->perHour();
        if ($free < self::MIN_FREE_MINUTES || $perHour === 0) {
            return null;
        }
        $hours = intdiv($free, 60);
        $cents = (int) round($free / 60 * $perHour * self::FILL_SHARE);

        return ['title' => trans_choice('{1} About 1 free hour tomorrow|[2,*] About :count free hours tomorrow', $hours, ['count' => $hours]),
            'detail' => __('Fill a quarter of it and that’s about :amount.', ['amount' => Money::format($cents)]), 'cents' => $cents, 'label' => __('Fill tomorrow'),
            'ask' => __('Tomorrow has about :hours free hours. Write a special for tomorrow and post it on my website, then draft an SMS about it to customers seen in the last 30 days.', ['hours' => $hours])];
    }

    /** @return array{title: string, detail: string, cents: int, label: string, ask: string}|null */
    public function dueBack(): ?array
    {
        $due = $this->due();
        if (count($due) < 2) {
            return null;
        }
        $cents = (int) round(array_sum(array_column($due, 'cents')) * self::RETURN_SHARE);

        return ['title' => __(':count regular customers are due back', ['count' => count($due)]),
            'detail' => __('Their usual time between visits has passed and nothing is booked. If a third come back, that’s about :amount.', ['amount' => Money::format($cents)]),
            'cents' => $cents, 'label' => __('Remind them'),
            'ask' => __('Draft an SMS to customers who are due back for their usual visit, with my booking link.')];
    }

    /** @return array{title: string, detail: string, cents: int, label: string, url: string}|null */
    public function noShows(): ?array
    {
        $since = CarbonImmutable::now()->subDays(30);
        $missed = Booking::query()->where('status', 'no_show')->where('starts_at', '>=', Instant::db($since))->get(['service_id']);
        $open = BookingService::query()->whereIn('id', $missed->pluck('service_id')->unique()->all())->where('deposit_type', 'none')->pluck('price_cents', 'id');
        $lost = $missed->filter(fn ($b) => $open->has($b->service_id));
        if ($lost->count() < 2) {
            return null;
        }
        $cents = (int) $lost->sum(fn ($b) => (int) $open[$b->service_id]);

        return ['title' => __(':amount lost to no-shows this month', ['amount' => Money::format($cents)]),
            'detail' => __(':count no-shows on services that take no deposit. A deposit when people book online stops most of them.', ['count' => $lost->count()]),
            'cents' => $cents, 'label' => __('Ask for deposits'), 'url' => route('tenant.bookings.settings')];
    }

    /**
     * The CRM contacts who are due back — the campaign audience (CRM keeps only those who agreed to hear from the business).
     *
     * @return list<string>
     */
    public function dueBackContacts(): array
    {
        $contacts = app(ContactBook::class);
        $ids = [];
        foreach (array_slice($this->due(), 0, 500) as $c) {
            $found = $contacts->find($c['phone'], $c['email']);
            if ($found !== null) {
                $ids[] = (string) $found['id'];
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Regular customers whose usual gap has passed (by phone, else email), with their usual spend.
     *
     * @return list<array{phone: string|null, email: string|null, cents: int}>
     */
    public function due(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $rows = Booking::query()->whereIn('status', [...Booking::ACTIVE, 'completed'])->where('starts_at', '>=', Instant::db($now->subYear()))
            ->where(fn ($q) => $q->whereNotNull('customer_phone')->orWhereNotNull('customer_email'))->where('source', '!=', 'demo')
            ->get(['customer_phone', 'customer_email', 'starts_at', 'service_id']);
        $prices = BookingService::query()->pluck('price_cents', 'id');
        $due = [];
        foreach ($rows->groupBy(fn ($b) => $b->customer_phone ?: mb_strtolower((string) $b->customer_email)) as $visits) {
            if ($visits->contains(fn ($b) => $b->starts_at->gte($now))) {
                continue; // already booked
            }
            $times = $visits->map(fn ($b) => CarbonImmutable::instance($b->starts_at))->sort()->values()->all();
            $gaps = [];
            for ($i = 1; $i < count($times); $i++) {
                $days = (int) $times[$i - 1]->diffInDays($times[$i]);
                if ($days >= 7) { // same-week visits are one visit
                    $gaps[] = $days;
                }
            }
            if ($gaps === []) {
                continue;
            }
            $last = $times[count($times) - 1];
            $usual = (int) round(array_sum($gaps) / count($gaps));
            if ($now->lt($last->addDays($usual + 7)) || $now->gt($last->addDays(180))) {
                continue;
            }
            $first = $visits->first();
            $due[] = ['phone' => $first?->customer_phone, 'email' => $first?->customer_email,
                'cents' => intdiv((int) $visits->sum(fn ($b) => (int) ($prices[$b->service_id] ?? 0)), $visits->count())];
        }

        return $due;
    }

    /** The business's own prices per hour, across its priced services. */
    private function perHour(): int
    {
        $services = BookingService::query()->where('active', true)->where('price_cents', '>', 0)->where('duration_minutes', '>', 0)->get(['price_cents', 'duration_minutes']);

        return $services->isEmpty() ? 0 : (int) round($services->sum(fn ($s) => $s->price_cents / $s->duration_minutes * 60) / $services->count());
    }

    private static function minutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time) + [0, 0]);

        return $h * 60 + $m;
    }
}
