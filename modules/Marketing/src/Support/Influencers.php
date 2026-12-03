<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Identity\Contracts\PeopleDirectory;
use Wurk\Marketing\Models\Influencer;
use Wurk\Marketing\Models\InfluencerPlan;
use Wurk\Marketing\Models\InfluencerRequest;
use Wurk\Portal\Contracts\PortalAccounts;
use Wurk\Referrals\Contracts\PartnerEnrolment;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * The influencer directory (Sprint 69), run by WURK HQ. HQ creates an influencer's account; the influencer completes
 * their profile; HQ approves it; it's public only while the directory is switched on. Businesses (Grow and Pro) ask an
 * influencer to promote them; once the influencer accepts, they're that business's partner — the same commission
 * engine as every partner — and see what they earn there in My WURK. A plan sets how many businesses at once.
 */
final readonly class Influencers
{
    public function __construct(private AuditLog $audit, private TenantDirectory $tenants, private TenantContext $context) {}

    public function create(string $name, ?string $phone, ?string $email, ?string $by, bool $sample = false): Influencer
    {
        $base = Str::slug($name) ?: 'influencer';
        $slug = $base;
        for ($i = 2; Influencer::query()->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }
        $influencer = Influencer::query()->create(['slug' => $slug, 'name' => $name, 'phone' => $phone, 'email' => $email === null ? null : mb_strtolower($email),
            'plan' => 'free', 'status' => 'draft', 'sample' => $sample, 'created_by' => $by]);
        $this->audit->record('influencers.created', 'influencer', $influencer->id, ['by' => $by, 'sample' => $sample], ['platform' => true]);

        return $influencer;
    }

    /** HQ approves a complete profile: it shows in the directory (while the directory is on). */
    public function approve(Influencer $influencer, ?string $by): void
    {
        if ($influencer->missing() !== []) {
            throw ValidationException::withMessages(['profile' => 'The profile isn’t complete yet: it still needs '.implode(', ', $influencer->missing()).'.']);
        }
        $influencer->update(['status' => 'live', 'approved_at' => $influencer->approved_at ?? now()]);
        $this->audit->record('influencers.approved', 'influencer', $influencer->id, ['by' => $by], ['platform' => true]);
    }

    public function setStatus(Influencer $influencer, string $status, ?string $by): void
    {
        $status === 'live' ? $this->approve($influencer, $by) : $influencer->update(['status' => $status]);
        $this->audit->record('influencers.'.$status, 'influencer', $influencer->id, ['by' => $by], ['platform' => true]);
    }

    /** Whether the public (and businesses) can see this influencer now. */
    public static function visible(Influencer $influencer): bool
    {
        return $influencer->status === 'live' && app(Directories::class)->influencersOn();
    }

    public function plan(Influencer $influencer): InfluencerPlan
    {
        $plan = InfluencerPlan::query()->find($influencer->plan);
        $expired = $influencer->plan !== 'free' && $influencer->plan_until !== null && $influencer->plan_until->isPast();

        return $plan === null || $expired ? (InfluencerPlan::query()->find('free') ?? new InfluencerPlan(['key' => 'free', 'name' => 'Free', 'monthly_cents' => 0, 'businesses' => 2, 'samples' => 3])) : $plan;
    }

    /** How many businesses they work with now. */
    public function working(Influencer $influencer): int
    {
        return InfluencerRequest::query()->where('influencer_id', $influencer->id)->where('status', 'accepted')->count();
    }

    /** A business asks an influencer to promote it. One open request per business and influencer. */
    public function request(string $tenantId, Influencer $influencer, string $message, ?int $rateBp, ?int $newCustomerCents): InfluencerRequest
    {
        abort_unless(self::visible($influencer), 404);
        $open = InfluencerRequest::query()->where('tenant_id', $tenantId)->where('influencer_id', $influencer->id)->whereIn('status', ['sent', 'accepted'])->first();
        if ($open !== null) {
            throw ValidationException::withMessages(['message' => $open->status === 'accepted' ? 'They already promote your business.' : 'You’ve already asked them; they haven’t answered yet.']);
        }
        $tenant = $this->tenants->find($tenantId) ?? abort(404);
        $request = InfluencerRequest::query()->create(['influencer_id' => $influencer->id, 'tenant_id' => $tenantId, 'business_name' => $tenant->displayName(),
            'message' => $message, 'rate_bp' => $rateBp, 'new_customer_cents' => $newCustomerCents, 'status' => 'sent']);
        $this->audit->record('influencers.requested', 'influencer_request', $request->id, ['tenant' => $tenantId], ['platform' => true]);

        return $request;
    }

    /**
     * The influencer accepts: within their plan's limit, they become the business's partner (an affiliate earning at
     * the terms offered) and the business appears in their My WURK.
     */
    public function accept(InfluencerRequest $request, Influencer $influencer, string $identityId): void
    {
        abort_unless($request->influencer_id === $influencer->id && $request->status === 'sent', 404);
        $limit = $this->plan($influencer)->businesses;
        if ($limit > 0 && $this->working($influencer) >= $limit) {
            throw ValidationException::withMessages(['plan' => "Your plan lets you work with {$limit} businesses at once. Upgrade to take on more, or end one first."]);
        }
        $tenant = $this->tenants->find($request->tenant_id);
        abort_if($tenant === null || ! $tenant->isActive(), 404);
        $code = $this->context->run($tenant, function () use ($influencer, $request, $identityId): string {
            $partner = app(PartnerEnrolment::class)->enrol($influencer->name, $influencer->phone, $influencer->email, $request->rate_bp, $request->new_customer_cents,
                'Influencer from the WURK directory: '.$influencer->slug);
            app(PortalAccounts::class)->link($identityId, $partner['contact_id']);

            return $partner['code'];
        });
        $request->update(['status' => 'accepted', 'member_code' => $code, 'answered_at' => now()]);
        $this->audit->record('influencers.accepted', 'influencer_request', $request->id, [], ['platform' => true]);
    }

    public function decline(InfluencerRequest $request, Influencer $influencer): void
    {
        abort_unless($request->influencer_id === $influencer->id && $request->status === 'sent', 404);
        $request->update(['status' => 'declined', 'answered_at' => now()]);
    }

    /** Either side ends it: they earn nothing more there; what they've earned stays theirs. */
    public function end(InfluencerRequest $request): void
    {
        abort_unless($request->status === 'accepted', 404);
        $tenant = $this->tenants->find($request->tenant_id);
        if ($tenant !== null && $request->member_code !== null) {
            $this->context->run($tenant, fn () => app(PartnerEnrolment::class)->end((string) $request->member_code));
        }
        $request->update(['status' => 'ended', 'answered_at' => now()]);
    }

    /**
     * The influencer signed in at My WURK: their profile, linked to their WURK ID by the phone or email HQ entered.
     */
    public function forIdentity(string $identityId): ?Influencer
    {
        $linked = Influencer::query()->where('identity_id', $identityId)->first();
        if ($linked !== null) {
            return $linked;
        }
        $person = app(PeopleDirectory::class)->contacts([$identityId])[$identityId] ?? null;
        $phone = app(PeopleDirectory::class)->verifiedPhone($identityId);
        $digits = fn (?string $p) => $p === null ? null : substr((string) preg_replace('/\D/', '', $p), -9); // the last nine: 082… and +2782… match
        $match = Influencer::query()->whereNull('identity_id')->where('sample', false)->get()->first(fn (Influencer $i) => ($person !== null && $person['email'] !== null && $i->email !== null && mb_strtolower($person['email']) === $i->email)
            || ($phone !== null && $i->phone !== null && $digits($phone) === $digits($i->phone)));
        $match?->update(['identity_id' => $identityId]);

        return $match;
    }
}
