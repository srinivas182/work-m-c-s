<?php

declare(strict_types=1);

namespace Wurk\Platform\Navigation;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Sprint 115.2: "Your menu" — the owner shows only what the business uses. A hidden item only leaves the menu (for the
 * whole team): nothing is switched off, its page still opens, and Plan & usage still lists it.
 */
final class MenuChoices
{
    /** Always in the menu: where you start, where you choose, and where you pay and get help. */
    public const LOCKED = ['tenant.home', 'tenant.today', 'tenant.menu', 'tenant.billing', 'tenant.credits', 'tenant.support', 'tenant.team'];

    /** "Just the basics": what most small businesses don't need at the start. */
    public const ADVANCED = [
        'tenant.referrals', 'tenant.referral-reports', 'tenant.payouts', 'tenant.referrals.settings', 'tenant.influencers',
        'tenant.funding', 'tenant.prices', 'tenant.vat', 'tenant.shifts.earnings', 'tenant.shifts.payslips', 'tenant.branches',
        'tenant.customer-accounts', 'tenant.data-requests', 'tenant.verified', 'tenant.features', 'tenant.ideas',
        'tenant.support.access', 'tenant.data', 'tenant.data.deleted', 'tenant.audit', 'tenant.listing', 'tenant.website.domain',
    ];

    /** @var array<string, list<string>> per business, for this request */
    private array $cache = [];

    public function __construct(private readonly TenantContext $context) {}

    /** @return list<string> the routes this business left out of its menu */
    public function hidden(): array
    {
        try {
            if (! $this->context->has()) {
                return [];
            }
            $id = $this->context->id();

            return $this->cache[$id] ??= array_values(array_map('strval',
                $this->db()->table('menu_hidden')->where('tenant_id', $id)->pluck('route')->all()));
        } catch (Throwable) {
            return []; // before the table exists: the full menu
        }
    }

    public function isHidden(string $route): bool
    {
        return ! in_array($route, self::LOCKED, true) && in_array($route, $this->hidden(), true);
    }

    /** Put an item in, or take it out of, the menu. False for an item that always stays. */
    public function set(string $route, bool $shown, ?string $by): bool
    {
        if (in_array($route, self::LOCKED, true)) {
            return false;
        }
        $id = $this->context->id();
        $table = $this->db()->table('menu_hidden');
        if ($shown) {
            $table->where('tenant_id', $id)->where('route', $route)->delete();
        } else {
            $table->insertOrIgnore(['id' => (string) Str::ulid(), 'tenant_id' => $id, 'route' => mb_substr($route, 0, 80),
                'hidden_by' => $by, 'created_at' => now(), 'updated_at' => now()]);
        }
        unset($this->cache[$id]);

        return true;
    }

    private function db(): Connection
    {
        return DB::connection($this->context->connectionName());
    }
}
