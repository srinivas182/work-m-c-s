<?php

declare(strict_types=1);

namespace Wurk\Website\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Website\Jobs\DescribePhoto;
use Wurk\Website\Models\SiteAsset;

/** Sprint 82: photos uploaded before descriptions (or when WURK AI was busy) get one — a few per business each night. */
final class DescribePhotosCommand extends Command
{
    protected $signature = 'website:describe-photos {--per=20 : photos per business per run}';

    protected $description = 'Describe photos that have no description yet, so Ask WURK can place them';

    public function handle(TenantDirectory $tenants, TenantContext $context): int
    {
        $queued = 0;
        $per = max(1, (int) $this->option('per'));
        $ids = DB::table('tenants')->pluck('id')->map(fn ($id) => (string) $id)->all();
        foreach (array_chunk($ids, 500) as $chunk) {
            foreach ($tenants->activeAmong($chunk) as $tenant) {
                try {
                    $queued += (int) $context->run($tenant, function () use ($tenant, $per): int {
                        $n = 0;
                        foreach (SiteAsset::query()->where('kind', 'photo')->whereNull('description')->latest()->limit($per)->pluck('id') as $id) {
                            DescribePhoto::dispatch($tenant->tenantId(), (string) $id);
                            $n++;
                        }

                        return $n;
                    });
                } catch (Throwable $e) {
                    report($e);
                }
            }
        }
        $this->info($queued.' photos to describe.');

        return self::SUCCESS;
    }
}
