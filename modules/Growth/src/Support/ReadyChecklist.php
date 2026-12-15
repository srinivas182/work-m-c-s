<?php

declare(strict_types=1);

namespace Wurk\Growth\Support;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Wurk\Platform\Contracts\ReadySteps;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Sprint 115.1: "Get your business ready" on Today — the steps every module registered (ReadySteps), the owner's
 * skips kept with the first week's ticks (growth_quick_wins, keys "ready_…").
 */
final readonly class ReadyChecklist
{
    private const PREFIX = 'ready_';

    public function __construct(private TenantContext $context, private DailyBrief $brief) {}

    /** @return list<string> the optional steps the owner skipped */
    public function skipped(): array
    {
        return array_values(array_map(fn ($k) => mb_substr((string) $k, mb_strlen(self::PREFIX)),
            $this->db()->table('growth_quick_wins')->where('tenant_id', $this->context->id())->where('key', 'like', self::PREFIX.'%')->pluck('key')->all()));
    }

    /** Skip an optional step that applies here; false for any other key. */
    public function skip(string $key, ?string $by): bool
    {
        $step = collect(app(ReadySteps::class)->steps([]))->firstWhere('key', $key);
        if ($step === null || ! $step['optional']) {
            return false;
        }
        $this->db()->table('growth_quick_wins')->insertOrIgnore(['id' => (string) Str::ulid(), 'tenant_id' => $this->context->id(),
            'key' => mb_substr(self::PREFIX.$key, 0, 40), 'done_by' => $by, 'created_at' => now(), 'updated_at' => now()]);

        return true;
    }

    /**
     * Today's card: how far along the business is, and each open step with why it matters and the button that does it.
     *
     * @return array<string, mixed>|null
     */
    public function section(string $identityId): ?array
    {
        if ($this->brief->isFor($identityId) === null) {
            return null;
        }
        $steps = app(ReadySteps::class)->steps();
        $done = count(array_filter($steps, fn (array $s) => $s['done']));
        if ($steps === [] || $done === count($steps)) {
            return null;
        }
        $items = [];
        foreach ($steps as $s) {
            if ($s['done']) {
                continue;
            }
            $actions = [];
            if ($s['url'] !== null) {
                $actions[] = ['label' => __('Do it now'), 'url' => $s['url'], 'data' => [], 'tone' => 'primary', 'link' => true];
            }
            if ($s['ask'] !== null) {
                $actions[] = ['label' => __('Do it with WURK'), 'url' => '', 'data' => [], 'tone' => 'secondary', 'ask' => $s['ask']];
            }
            if ($s['optional']) {
                $actions[] = ['label' => __('Not for me'), 'url' => route('tenant.growth.ready.skip', ['key' => $s['key']]), 'data' => [], 'tone' => 'secondary'];
            }
            $items[] = ['id' => 'ready:'.$s['key'], 'title' => $s['title'], 'detail' => $s['why'], 'time' => null, 'badge' => $s['group'], 'url' => null, 'actions' => $actions];
        }

        return ['title' => __('Get your business ready: :done of :total done', ['done' => $done, 'total' => count($steps)]), 'items' => $items];
    }

    private function db(): Connection
    {
        return DB::connection($this->context->connectionName());
    }
}
