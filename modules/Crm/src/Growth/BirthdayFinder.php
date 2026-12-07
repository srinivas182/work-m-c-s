<?php

declare(strict_types=1);

namespace Wurk\Crm\Growth;

use Illuminate\Support\Facades\DB;
use Wurk\Crm\Support\Birthdays;
use Wurk\Platform\Money\Money;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Money waiting in birthdays (Sprint 89): customers who agreed to hear from the business and have a birthday in the
 * next seven days. A birthday treat is the message people most often act on; valued at their usual spend × 0.4.
 */
final readonly class BirthdayFinder
{
    public const DAYS = 7;

    public const RETURN_SHARE = 0.4;

    public function __construct(private TenantContext $context, private Birthdays $birthdays) {}

    /** @return array{title: string, detail: string, cents: int, label: string, ask: string}|null */
    public function find(): ?array
    {
        $coming = $this->birthdays->upcoming(self::DAYS);
        if ($coming === []) {
            return null;
        }
        $usual = (int) round((float) DB::connection($this->context->connectionName())->table('contact_purchases')->where('tenant_id', $this->context->id())
            ->where('created_at', '>=', now()->subYear())->avg('paid_cents'));
        $cents = (int) round(count($coming) * $usual * self::RETURN_SHARE);
        $names = implode(', ', array_slice(array_column($coming, 'name'), 0, 3)).(count($coming) > 3 ? '…' : '');

        return ['title' => trans_choice('{1} 1 customer has a birthday this week|[2,*] :count customers have a birthday this week', count($coming), ['count' => count($coming)]),
            'detail' => $cents > 0 ? __(':names. A birthday treat brings many in — about :amount.', ['names' => $names, 'amount' => Money::format($cents)])
                : __(':names. A birthday treat brings many in.', ['names' => $names]),
            'cents' => $cents, 'label' => __('Send a birthday treat'),
            'ask' => __('Create a 15% birthday coupon that ends in 30 days, then draft an SMS with it to customers whose birthday is in the next 7 days.')];
    }
}
