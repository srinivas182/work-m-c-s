<?php

declare(strict_types=1);

namespace Wurk\Referrals\Support;

use Illuminate\Support\Str;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Referrals\Contracts\PartnerEnrolment;
use Wurk\Referrals\Models\ReferralMember;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Partners (Sprint 68): everyone who earns for bringing customers — customers who share their link, staff, outside
 * affiliates and influencers, and partner businesses. One commission engine; this is how they join and how the owner
 * manages them. Affiliates who apply wait for the owner's approval before they earn.
 */
final readonly class Partners implements PartnerEnrolment
{
    public const STATUSES = ['active', 'pending', 'paused', 'removed'];

    public function __construct(private ContactBook $contacts, private Attribution $attribution, private AuditLog $audit) {}

    /** The owner adds someone themselves: they can earn straight away. */
    public function invite(string $kind, string $name, ?string $phone, ?string $email, ?string $businessName, ?string $by): ReferralMember
    {
        $member = $this->member($name, $phone, $email, 'partner_invite', $kind === 'partner' ? 'Partner business added' : 'Added as a partner');
        $member->update(['kind' => $kind, 'status' => 'active', 'business_name' => $kind === 'partner' ? $businessName : null, 'approved_at' => now()]);
        $this->audit->record('partners.invited', 'referral_member', $member->id, ['kind' => $kind, 'by' => $by]);

        return $member;
    }

    /**
     * Someone applies on the business's website ("Earn with us"): an affiliate waiting for approval. Someone who already
     * earns here keeps what they have.
     *
     * @param  array{about: string, links: list<string>, where: string}  $application
     */
    public function apply(string $name, ?string $phone, ?string $email, array $application): ReferralMember
    {
        $member = $this->member($name, $phone, $email, 'partner_application', 'Applied to promote the business');
        if (in_array($member->kind, ['affiliate', 'partner', 'staff'], true) && $member->status === 'active') {
            return $member;
        }
        $member->update(['kind' => 'affiliate', 'status' => 'pending', 'application' => $application]);
        $this->audit->record('partners.applied', 'referral_member', $member->id, []);

        return $member;
    }

    public function setStatus(ReferralMember $member, string $status, ?string $by): void
    {
        $member->update(['status' => $status, ...($status === 'active' && $member->approved_at === null ? ['approved_at' => now()] : [])]);
        $this->audit->record('partners.'.$status, 'referral_member', $member->id, ['by' => $by]);
    }

    /** The owner's terms for one partner: their kind, their own rate and reward (null = the programme's). */
    public function setTerms(ReferralMember $member, string $kind, ?int $rateBp, ?int $newCustomerCents, ?string $businessName, ?string $by): void
    {
        $member->update(['kind' => $kind, 'rate_bp' => $rateBp, 'new_customer_cents' => $newCustomerCents, 'business_name' => $kind === 'partner' ? $businessName : null]);
        $this->audit->record('partners.terms', 'referral_member', $member->id, ['kind' => $kind, 'rate_bp' => $rateBp, 'new_customer_cents' => $newCustomerCents, 'by' => $by]);
    }

    public function enrol(string $name, ?string $phone, ?string $email, ?int $rateBp, ?int $newCustomerCents, string $note): array
    {
        $member = $this->member($name, $phone, $email, 'influencer', $note);
        $member->update(['kind' => 'affiliate', 'status' => 'active', 'rate_bp' => $rateBp, 'new_customer_cents' => $newCustomerCents, 'approved_at' => now(),
            'application' => ['about' => $note, 'where' => 'WURK influencer directory', 'links' => []]]);
        $this->audit->record('partners.enrolled', 'referral_member', $member->id, ['source' => 'influencer_directory']);

        return ['contact_id' => $member->contact_id, 'code' => $member->code,
            'link' => route('referrals.link', ['handle' => app(TenantContext::class)->current()->handle(), 'code' => $member->code])];
    }

    public function end(string $code): void
    {
        $member = ReferralMember::query()->where('code', $code)->first();
        if ($member !== null) {
            $this->setStatus($member, 'removed', null);
        }
    }

    private function member(string $name, ?string $phone, ?string $email, string $source, string $summary): ReferralMember
    {
        $contact = $this->contacts->remember(trim($name), $phone, $email, $source, (string) Str::ulid(), null, $summary);

        return $this->attribution->member($contact);
    }
}
