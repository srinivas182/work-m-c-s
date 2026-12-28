<?php

declare(strict_types=1);

namespace Wurk\Website\Console;

use Illuminate\Console\Command;
use Throwable;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Website\Models\HeadlineTest;
use Wurk\Website\Support\HeadlineTests;

/** Sprint 137: each morning, every running headline test is checked — a clear winner goes live and the owner is told. */
final class HeadlineTestsCommand extends Command
{
    protected $signature = 'website:headline-tests';

    protected $description = 'Decide running headline tests that have a clear winner';

    public function handle(TenantDirectory $tenants, TenantContext $context): int
    {
        $decided = 0;
        foreach (HeadlineTest::query()->where('status', 'running')->get() as $test) {
            $tenant = $tenants->find($test->tenant_id);
            if ($tenant === null) {
                continue;
            }
            try {
                $decided += $context->run($tenant, fn () => app(HeadlineTests::class)->decide($test) === null ? 0 : 1);
            } catch (Throwable $e) {
                report($e); // one business's problem never stops the others
            }
        }
        $this->info("{$decided} headline test(s) decided.");

        return self::SUCCESS;
    }
}
