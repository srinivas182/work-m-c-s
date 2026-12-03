<?php

declare(strict_types=1);

namespace Wurk\Portal\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Wurk\Portal\Contracts\PortalAccounts;
use Wurk\Tenancy\Contracts\TenantContext;

final readonly class LinkedPortalAccounts implements PortalAccounts
{
    public function __construct(private TenantContext $context) {}

    public function link(string $identityId, string $contactId): void
    {
        $db = DB::connection($this->context->connectionName());
        $tenant = $this->context->id();
        if (! $db->table('portal_customers')->where('tenant_id', $tenant)->where('identity_id', $identityId)->exists()) {
            $db->table('portal_customers')->insert(['id' => (string) Str::ulid(), 'tenant_id' => $tenant, 'identity_id' => $identityId, 'contact_id' => $contactId,
                'created_at' => now(), 'updated_at' => now()]);
        }
        app(Memberships::class)->add($identityId, $tenant);
    }
}
