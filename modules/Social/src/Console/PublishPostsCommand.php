<?php

declare(strict_types=1);

namespace Wurk\Social\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Social\Models\SocialPost;
use Wurk\Social\Support\Calendar;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** Every five minutes (Sprint 33): approved posts that are due go to Facebook and Instagram; the owner hears about failures. */
final class PublishPostsCommand extends Command
{
    protected $signature = 'social:publish';

    protected $description = 'Publish approved social posts that are due';

    public function handle(TenantDirectory $tenants, TenantContext $context): int
    {
        $published = $failed = 0;
        $ids = DB::table('tenants')->pluck('id')->map(fn ($id) => (string) $id)->all();
        foreach (array_chunk($ids, 500) as $chunk) {
            foreach ($tenants->activeAmong($chunk) as $tenant) {
                try {
                    [$ok, $bad] = $context->run($tenant, function () use ($tenant): array {
                        if (! SocialPost::query()->where('status', 'approved')->where('kind', 'post')->where('scheduled_at', '<=', now())->exists()) {
                            return [0, 0];
                        }
                        $done = app(Calendar::class)->publishDue();
                        if ($done[1] > 0) {
                            app(PushNotifications::class)->notify('social', 'A social post didn’t go out', 'Open the calendar to see why and try again.',
                                'https://'.config('wurk.domains.app').'/'.$tenant->handle().'/social', 'social.manage');
                        }

                        return $done;
                    });
                    $published += $ok;
                    $failed += $bad;
                } catch (Throwable $e) {
                    report($e);
                }
            }
        }
        $this->info("Published {$published}, failed {$failed}.");

        return self::SUCCESS;
    }
}
