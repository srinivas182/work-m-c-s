<?php

declare(strict_types=1);

namespace Wurk\Billing\Support;

use Wurk\Billing\Models\YearlyBonus;

/** The yearly bonus (Sprint 30b): earned with a yearly payment, claimed by the owner, delivered by WURK's staff. */
final class YearlyBonuses
{
    /** A .co.za name: letters, digits and hyphens, not starting or ending with a hyphen. */
    public const DOMAIN = '/^(?!-)[a-z0-9-]{1,63}(?<!-)\.co\.za$/';

    public static function earn(string $tenantId, \DateTimeInterface $periodStart): void
    {
        YearlyBonus::query()->firstOrCreate(['tenant_id' => $tenantId, 'period_start' => $periodStart], ['status' => 'waiting', 'wants_build' => true]);
    }

    /**
     * The business's latest bonus not yet delivered.
     *
     * @return array{id: string, status: string, domain: string|null, wants_build: bool}|null
     */
    public static function current(string $tenantId): ?array
    {
        $b = YearlyBonus::query()->where('tenant_id', $tenantId)->where('status', '!=', 'done')->latest('period_start')->first();

        return $b === null ? null : ['id' => $b->id, 'status' => $b->status, 'domain' => $b->domain, 'wants_build' => $b->wants_build];
    }
}
