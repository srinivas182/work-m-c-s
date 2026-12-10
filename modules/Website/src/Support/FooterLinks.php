<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\JobRequests;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\Site;

/**
 * Sprints 108 and 110: links a business's footer needs whatever its design — "Track my job" when it uses jobs, and
 * "My account" (where customers see their bookings and information, and can ask for it to be deleted: POPIA) when
 * the customer account is in its package.
 */
final readonly class FooterLinks
{
    public function __construct(private Entitlements $entitlements, private TenantContext $context) {}

    /** Adds what's missing; returns whether the footer changed. */
    public function add(Site $site): bool
    {
        $menus = (array) $site->menus;
        $footer = array_values((array) ($menus['footer'] ?? []));
        $has = fn (string $href) => collect($footer)->contains(fn ($i) => ($i['href'] ?? null) === $href);
        $added = false;
        if (! $has('/track') && app()->bound(JobRequests::class) && app(JobRequests::class)->usesJobs()) {
            array_unshift($footer, ['label' => 'Track my job', 'type' => 'link', 'href' => '/track']);
            $added = true;
        }
        if (! $has('/account') && $this->entitlements->entitled($this->context->id(), 'customer-portal')) {
            $footer[] = ['label' => 'My account', 'type' => 'link', 'href' => '/account'];
            $added = true;
        }
        if ($added) {
            $site->update(['menus' => [...$menus, 'footer' => array_slice($footer, 0, Menus::LIMITS['footer'])]]);
        }

        return $added;
    }
}
