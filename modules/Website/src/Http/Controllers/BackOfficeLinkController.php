<?php

declare(strict_types=1);

namespace Wurk\Website\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * Sprint 96: {website}/admin takes owners and staff to the business's back office, so the website's address is the
 * only one they need to remember. Signing in happens there if needed; customers' own sign-in stays at /account.
 */
final class BackOfficeLinkController
{
    public function __invoke(string $handle, TenantDirectory $tenants): RedirectResponse
    {
        $tenant = $tenants->findByHandle($handle);
        abort_if($tenant === null || ! $tenant->isActive(), 404);

        return redirect()->away(route('tenant.home', ['tenant' => $tenant->handle()]));
    }
}
