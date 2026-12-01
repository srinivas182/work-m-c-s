<?php

declare(strict_types=1);

namespace Wurk\Reviews\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Reviews\Google\GoogleBusiness;
use Wurk\Reviews\Google\GoogleError;
use Wurk\Reviews\Google\GoogleProfiles;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** Hourly (Sprint 31): brings new Google reviews in for every business that has connected its listing, and tells the owner. */
final class GoogleSyncCommand extends Command
{
    protected $signature = 'reviews:google-sync';

    protected $description = 'Bring in new Google reviews';

    public function handle(TenantDirectory $tenants, TenantContext $context, GoogleBusiness $google): int
    {
        if (! $google->available()) {
            $this->info('Google Business Profile isn’t set up in Admin.');

            return self::SUCCESS;
        }
        $new = 0;
        $ids = DB::table('tenants')->pluck('id')->map(fn ($id) => (string) $id)->all();
        foreach (array_chunk($ids, 500) as $chunk) {
            foreach ($tenants->activeAmong($chunk) as $tenant) {
                try {
                    $new += (int) $context->run($tenant, function () use ($tenant) {
                        $profiles = app(GoogleProfiles::class);
                        $p = $profiles->profile();
                        if ($p === null || $p->location === null || $p->access_token === null) {
                            return 0;
                        }
                        $n = $profiles->syncReviews($p);
                        if ($n > 0) {
                            app(PushNotifications::class)->notify('review', $n === 1 ? 'A new Google review' : "{$n} new Google reviews",
                                'See it and reply — WURK AI can draft one for you.', 'https://'.config('wurk.domains.app').'/'.$tenant->handle().'/reviews', 'reviews.manage');
                        }

                        return $n;
                    });
                } catch (GoogleError) {
                    // disconnected or Google busy: the owner sees it on the Google page; try again next hour
                } catch (Throwable $e) {
                    report($e);
                }
            }
        }
        $this->info("{$new} new Google review(s).");

        return self::SUCCESS;
    }
}
