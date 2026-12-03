<?php

declare(strict_types=1);

namespace Wurk\Referrals\Contracts;

/** The current business's referral programme rules (Sprint 13.1), read by attribution, commission and wallets. */
interface ReferralRules
{
    /**
     * Sprint 68: `kind_bp` and `source_bp` set the rate on the customers a partner brings (level 1) for a kind of
     * earner and a kind of sale; `new_customer_cents` is a fixed reward for each new customer; `applications` opens
     * "Earn with us" on the website.
     *
     * @return array{enabled: bool, self_bp: int, level_bp: list<int>, attribution: string, link_days: int, kind_bp: array<string, int>, source_bp: array<string, int>, new_customer_cents: int, applications: bool}
     */
    public function rules(): array;

    /**
     * The package's guardrails for this business.
     *
     * @return array{max_levels: int, max_bp: int}
     */
    public function limits(): array;
}
