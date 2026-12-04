<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Marketing\Mail\CollaborationMail;
use Wurk\Marketing\Models\Collaboration;
use Wurk\Marketing\Models\Influencer;
use Wurk\Marketing\Models\Listing;
use Wurk\Messaging\Contracts\Messenger;
use Wurk\Payments\Contracts\PlatformPayments;
use Wurk\Security\Contracts\PlatformSettings;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * Sprint 77: paid collaborations between businesses and creators, run by WURK so both sides are safe.
 *
 * 1. A business sends a creator a brief: what to make, by when, for a fixed price.
 * 2. The creator accepts, declines, or suggests another price (the business can take it).
 * 3. The business pays WURK up front (the same checkout it buys its package with). The creator only starts once it's
 *    paid, so they know the money is there.
 * 4. The creator delivers links to the posts. The business approves, or asks for changes once. With no answer in 7 days,
 *    it's approved for them.
 * 5. WURK pays the creator the price less its fee (HQ marks the bank payment made). A problem the two can't settle goes
 *    to HQ, who pays the creator or refunds the business.
 */
final readonly class CreatorCollaborations
{
    /** Days a business has to approve delivered work before it's approved for them. */
    public const APPROVE_WITHIN_DAYS = 7;

    public const DEFAULT_FEE_BP = 1000;

    public const PREFIX = 'COL-';

    public function __construct(private AuditLog $audit, private TenantDirectory $tenants, private PlatformPayments $payments) {}

    /** WURK's fee, in basis points (HQ sets it; 10% unless changed). */
    public static function feeBp(): int
    {
        return max(0, min(5000, (int) app(PlatformSettings::class)->get('creators.collab_fee_bp', self::DEFAULT_FEE_BP)));
    }

    /** @param array{title: string, deliverables: string, brief: string, due_on: string, price_cents: int} $d */
    public function propose(string $tenantId, Influencer $influencer, array $d): Collaboration
    {
        abort_unless(Influencers::visible($influencer), 404);
        $tenant = $this->tenants->find($tenantId) ?? abort(404);
        $c = Collaboration::query()->create([...$d, 'influencer_id' => $influencer->id, 'tenant_id' => $tenantId, 'business_name' => $tenant->displayName(),
            'fee_bp' => self::feeBp(), 'status' => 'proposed']);
        $this->audit->record('collaborations.proposed', 'collaboration', $c->id, ['tenant' => $tenantId, 'price_cents' => $c->price_cents], ['platform' => true]);
        $this->tell($influencer, "{$c->business_name} wants to work with you", "{$c->business_name} sent you a paid brief: “{$c->title}” for ".self::rand($c->price_cents)
            .', due '.$c->due_on->format('j F').'. Accept it, suggest another price, or say no. You start once they’ve paid — WURK holds the money until you deliver.');

        return $c;
    }

    // ── The creator ────────────────────────────────────────────────────────────────────────────────────────────────

    public function accept(Collaboration $c, Influencer $i): void
    {
        $this->mustBe($c, $i, ['proposed']);
        $c->update(['status' => 'accepted']);
        $this->audit->record('collaborations.accepted', 'collaboration', $c->id, [], ['platform' => true]);
    }

    public function decline(Collaboration $c, Influencer $i): void
    {
        $this->mustBe($c, $i, ['proposed', 'countered']);
        $c->update(['status' => 'declined']);
    }

    public function counter(Collaboration $c, Influencer $i, int $cents, ?string $note): void
    {
        $this->mustBe($c, $i, ['proposed']);
        $c->update(['status' => 'countered', 'counter_cents' => $cents, 'counter_note' => $note]);
    }

    /** @param list<string> $urls */
    public function deliver(Collaboration $c, Influencer $i, array $urls, ?string $note): void
    {
        $this->mustBe($c, $i, ['funded']);
        $c->update(['status' => 'delivered', 'delivery' => array_map(fn (string $u) => ['url' => $u], $urls), 'delivery_note' => $note, 'delivered_at' => now()]);
        $this->audit->record('collaborations.delivered', 'collaboration', $c->id, ['links' => count($urls)], ['platform' => true]);
    }

    // ── The business ───────────────────────────────────────────────────────────────────────────────────────────────

    /** Takes the creator's suggested price. */
    public function takeCounter(Collaboration $c, string $tenantId): void
    {
        $this->ours($c, $tenantId, ['countered']);
        $c->update(['status' => 'accepted', 'price_cents' => (int) $c->counter_cents]);
    }

    /** Before it's paid, the business can call it off. */
    public function cancel(Collaboration $c, string $tenantId): void
    {
        $this->ours($c, $tenantId, ['proposed', 'countered', 'accepted']);
        $c->update(['status' => 'cancelled']);
        $this->tellCreator($c, "{$c->business_name} called off “{$c->title}”", "{$c->business_name} called off “{$c->title}” before paying, so there’s nothing to do.");
    }

    /** Pays WURK for an accepted collaboration; returns the payment page. */
    public function checkout(Collaboration $c, string $tenantId, string $provider, string $returnUrl, string $cancelUrl, ?string $email): string
    {
        $this->ours($c, $tenantId, ['accepted']);
        if (! in_array($provider, $this->payments->available(), true)) {
            throw ValidationException::withMessages(['provider' => 'Online payment isn’t switched on yet. Please contact WURK.']);
        }
        $reference = self::PREFIX.Str::upper(Str::random(16));
        $c->update(['reference' => $reference, 'provider' => $provider]);
        $url = $this->payments->start($reference, $c->price_cents, "Creator collaboration: {$c->title}", ['name' => $c->business_name, 'email' => $email],
            ['return' => $returnUrl.'?reference='.rawurlencode($reference), 'cancel' => $cancelUrl], $provider);
        if ($url === null) {
            throw ValidationException::withMessages(['provider' => 'We couldn’t start the payment. Please try again.']);
        }

        return $url;
    }

    public function handles(string $reference): bool
    {
        return str_starts_with($reference, self::PREFIX) && Collaboration::query()->where('reference', $reference)->exists();
    }

    /**
     * Asks the provider whether it's paid (from its notice, or the return page): the creator can start. Once, however
     * often this runs; a different amount is never accepted.
     */
    public function confirm(string $reference): ?Collaboration
    {
        $verified = $this->payments->verify($reference);

        return DB::transaction(function () use ($reference, $verified): ?Collaboration {
            $c = Collaboration::query()->where('reference', $reference)->lockForUpdate()->first();
            if ($c === null || $c->status !== 'accepted' || ! $verified['paid']) {
                return $c;
            }
            $amountCents = (int) $verified['amount_cents'];
            if ($amountCents !== $c->price_cents) {
                $this->audit->record('collaborations.payment_mismatch', 'collaboration', $c->id, ['expected' => $c->price_cents, 'confirmed' => $amountCents], ['platform' => true]);

                return $c;
            }
            $c->update(['status' => 'funded', 'funded_at' => now()]);
            $this->audit->record('collaborations.funded', 'collaboration', $c->id, ['amount_cents' => $amountCents], ['platform' => true]);
            $this->tellCreator($c, "Paid: start “{$c->title}”", "{$c->business_name} has paid for “{$c->title}” — WURK holds the money. Make it by ".$c->due_on->format('j F')
                .', then add the links to your posts. You’ll get '.self::rand($c->payoutCents()).' once they approve it.');

            return $c;
        });
    }

    public function approve(Collaboration $c, string $tenantId): void
    {
        $this->ours($c, $tenantId, ['delivered']);
        $this->approved($c, 'approved');
    }

    /** Once: what to change; the creator delivers again. */
    public function askChanges(Collaboration $c, string $tenantId, string $what): void
    {
        $this->ours($c, $tenantId, ['delivered']);
        if ($c->changes_asked !== null) {
            throw ValidationException::withMessages(['changes' => 'You’ve already asked for changes once. Approve it, or tell WURK what went wrong.']);
        }
        $c->update(['status' => 'funded', 'changes_asked' => $what]);
        $this->tellCreator($c, "{$c->business_name} asked for changes", "{$c->business_name} asked for changes to “{$c->title}”: {$what}");
    }

    /** Something went wrong the two can't settle: HQ decides. */
    public function problem(Collaboration $c, string $tenantId, string $what): void
    {
        $this->ours($c, $tenantId, ['funded', 'delivered']);
        $c->update(['status' => 'disputed', 'problem' => $what]);
        $this->audit->record('collaborations.disputed', 'collaboration', $c->id, [], ['platform' => true]);
        $this->tellCreator($c, "A problem with “{$c->title}”", "{$c->business_name} told WURK there’s a problem with “{$c->title}”. WURK will look at it and contact you.");
    }

    // ── WURK ───────────────────────────────────────────────────────────────────────────────────────────────────────

    /** Daily: delivered work the business hasn't answered in 7 days is approved for them. */
    public function approveOverdue(): int
    {
        $n = 0;
        foreach (Collaboration::query()->where('status', 'delivered')->where('delivered_at', '<', now()->subDays(self::APPROVE_WITHIN_DAYS))->get() as $c) {
            $this->approved($c, 'approved without an answer');
            $n++;
        }

        return $n;
    }

    /** HQ paid the creator by bank transfer. */
    public function paidOut(Collaboration $c, string $reference, ?string $by): void
    {
        abort_unless($c->status === 'approved', 404);
        $c->update(['status' => 'paid_out', 'paid_out_at' => now(), 'payout_reference' => $reference]);
        $this->audit->record('collaborations.paid_out', 'collaboration', $c->id, ['payout_cents' => $c->payoutCents(), 'reference' => $reference, 'by' => $by], ['platform' => true]);
        $this->tellCreator($c, 'WURK paid you '.self::rand($c->payoutCents()), 'WURK paid you '.self::rand($c->payoutCents())." for “{$c->title}” (reference {$reference}). Thank you!");
    }

    /** HQ settles a problem: pay the creator, or refund the business (made in the payment provider's dashboard). */
    public function settle(Collaboration $c, string $outcome, ?string $by): void
    {
        abort_unless($c->status === 'disputed' && in_array($outcome, ['pay', 'refund'], true), 404);
        if ($outcome === 'pay') {
            $this->approved($c, 'approved by WURK');
        } else {
            $c->update(['status' => 'refunded']);
            $this->tellCreator($c, "“{$c->title}” was refunded", "WURK looked at “{$c->title}” and refunded {$c->business_name}. If you think that’s wrong, reply to this email.");
        }
        $this->audit->record('collaborations.settled', 'collaboration', $c->id, ['outcome' => $outcome, 'by' => $by], ['platform' => true]);
    }

    private function approved(Collaboration $c, string $how): void
    {
        $c->update(['status' => 'approved', 'approved_at' => now()]);
        $this->audit->record('collaborations.approved', 'collaboration', $c->id, ['how' => $how], ['platform' => true]);
        $this->tellCreator($c, "Approved: “{$c->title}”", "“{$c->title}” for {$c->business_name} is {$how}. WURK pays you ".self::rand($c->payoutCents()).' within 5 working days.');
    }

    /** @param list<string> $statuses */
    private function mustBe(Collaboration $c, Influencer $i, array $statuses): void
    {
        abort_unless($c->influencer_id === $i->id && in_array($c->status, $statuses, true), 404);
    }

    /** @param list<string> $statuses */
    private function ours(Collaboration $c, string $tenantId, array $statuses): void
    {
        abort_unless($c->tenant_id === $tenantId && in_array($c->status, $statuses, true), 404);
    }

    private function tellCreator(Collaboration $c, string $subject, string $text): void
    {
        $i = Influencer::query()->find($c->influencer_id);
        if ($i !== null) {
            $this->tell($i, $subject, $text);
        }
    }

    /** Email and SMS; a failure to reach them never stops the step. */
    private function tell(Influencer $i, string $subject, string $text): void
    {
        $url = 'https://'.config('wurk.domains.my').'/creator#collaborations';
        try {
            if ($i->email !== null) {
                Mail::to($i->email)->send(new CollaborationMail($subject, $i->name, $text, $url));
            }
            if ($i->phone !== null) {
                app(Messenger::class)->sms($i->phone, 'WURK: '.$subject.'. '.$url, 'creator_collaboration');
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** The link the creator shares: the business's website (its own domain if it has one), tagged so its visitors and bookings are counted. */
    public function link(Collaboration $c): ?string
    {
        $site = Listing::query()->where('tenant_id', $c->tenant_id)->value('website');
        if (! is_string($site) || $site === '') {
            $handle = $this->tenants->find($c->tenant_id)?->handle();
            $site = $handle === null ? null : 'https://'.$handle.'.'.config('wurk.domains.root').'/';
        }

        return $site === null ? null : rtrim($site, '/').'/?utm_source='.$c->source();
    }

    public static function rand(int $cents): string
    {
        return 'R'.number_format($cents / 100, $cents % 100 === 0 ? 0 : 2, '.', ' ');
    }
}
