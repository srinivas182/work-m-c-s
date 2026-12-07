<?php

declare(strict_types=1);

namespace Wurk\Crm\Growth;

use Illuminate\Support\Facades\DB;
use Wurk\Crm\Contracts\Audiences;
use Wurk\Platform\Money\Money;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Money waiting with old customers (Sprint 87): customers who agreed to hear from the business and haven't been seen in
 * 60 days or more, valued at what a customer usually spends here and counted at one in ten (if a win-back message with
 * a coupon brings one in ten back).
 */
final readonly class WinBackFinder
{
    public const RETURN_SHARE = 0.1;

    public const MIN_CUSTOMERS = 5;

    public function __construct(private TenantContext $context, private Audiences $audiences) {}

    /** @return array{title: string, detail: string, cents: int, label: string, ask: string}|null */
    public function find(): ?array
    {
        $count = count($this->audiences->audience('inactive'));
        if ($count < self::MIN_CUSTOMERS) {
            return null;
        }
        $usual = (int) round((float) DB::connection($this->context->connectionName())->table('contact_purchases')->where('tenant_id', $this->context->id())
            ->where('created_at', '>=', now()->subYear())->avg('paid_cents'));
        $cents = (int) round($count * $usual * self::RETURN_SHARE);

        return ['title' => __(':count customers you haven’t seen in 60 days', ['count' => $count]),
            'detail' => $cents > 0 ? __('If one in ten comes back, that’s about :amount.', ['amount' => Money::format($cents)]) : __('A “we miss you” message with a coupon brings some back.'),
            'cents' => $cents, 'label' => __('Win them back'),
            'ask' => __('Create a 10% coupon that ends in two weeks, then draft an SMS with it to customers we haven’t seen in 60 days.')];
    }
}
