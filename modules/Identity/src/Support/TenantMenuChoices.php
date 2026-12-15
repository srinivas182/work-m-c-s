<?php

declare(strict_types=1);

namespace Wurk\Identity\Support;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;
use Wurk\Platform\Contracts\MenuChoices;
use Wurk\Tenancy\Contracts\TenantContext;

/** Sprint 115.2: "Your menu", kept per business (menu_hidden). */
final class TenantMenuChoices implements MenuChoices
{
    /** @var array<string, list<string>> per business, for this request */
    private array $cache = [];

    public function __construct(private readonly TenantContext $context) {}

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

    public function set(string $route, bool $shown, ?string $by): bool
    {
        if (in_array($route, self::LOCKED, true)) {
            return false;
        }
        $id = $this->context->id();
        if ($shown) {
            $this->db()->table('menu_hidden')->where('tenant_id', $id)->where('route', $route)->delete();
        } else {
            $this->db()->table('menu_hidden')->insertOrIgnore(['id' => (string) Str::ulid(), 'tenant_id' => $id, 'route' => mb_substr($route, 0, 80),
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
