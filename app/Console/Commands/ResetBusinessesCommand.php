<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Wurk\Plans\Support\StandardPackages;
use Wurk\Tenancy\Contracts\TenantProvisioner;
use Wurk\Tenancy\Models\Tenant;

/**
 * 122.6, test servers only: start testing again from nothing. Every business is removed for good (its data on the shard,
 * its files, and every row about it centrally), with the people who aren't WURK staff and every unfinished sign-up.
 * WURK's staff, settings, providers, payment methods and templates stay; the standard packages are put back as shipped.
 * Never in production, and only after typing the server's domain.
 */
final class ResetBusinessesCommand extends Command
{
    protected $signature = 'wurk:reset-businesses {--confirm= : The root domain, to skip the question (scripts)}';

    protected $description = 'Test servers: remove every business and every non-staff person, keep HQ (not in production)';

    /** Rows about people that go with them (their sign-in history, codes, sessions, devices…). */
    private const SIGN_UP_TABLES = ['signups', 'trial_claims', 'otp_challenges'];

    public function handle(TenantProvisioner $provisioner, StandardPackages $packages): int
    {
        if (app()->isProduction()) {
            $this->components->error('This is never run in production.');

            return self::FAILURE;
        }
        $root = (string) config('wurk.domains.root');
        $answer = $this->option('confirm') ?? $this->ask("This removes EVERY business and every person who isn't WURK staff on {$root}. Type the domain to confirm");
        if ($answer !== $root) {
            $this->components->error('Not confirmed — nothing removed.');

            return self::FAILURE;
        }

        $tenants = Tenant::query()->get();
        $this->components->info("Removing {$tenants->count()} businesses…");
        foreach ($tenants as $tenant) {
            try {
                if ($tenant->status !== Tenant::STATUS_DELETED) {
                    $provisioner->archive($tenant->id);
                }
                $provisioner->purge($tenant->id);
            } catch (\Throwable $e) {
                report($e);
                $this->components->warn("{$tenant->handle}: {$e->getMessage()} — its central rows are still removed.");
            }
        }

        $staff = DB::table('platform_staff')->pluck('identity_id')->all();
        $people = DB::table('identities')->whereNotIn('id', $staff)->pluck('id')->all();

        Schema::disableForeignKeyConstraints();
        try {
            // This database only: on MySQL the shards' databases sit on the same server.
            foreach (Schema::getTableListing(Schema::getCurrentSchemaListing(), false) as $name) {
                if (in_array($name, ['tenants', 'identities', 'migrations'], true)) {
                    continue;
                }
                if (Schema::hasColumn($name, 'tenant_id')) {
                    DB::table($name)->whereNotNull('tenant_id')->delete();
                }
                if ($people !== [] && Schema::hasColumn($name, 'identity_id')) {
                    foreach (array_chunk($people, 500) as $chunk) {
                        DB::table($name)->whereIn('identity_id', $chunk)->delete();
                    }
                }
            }
            foreach (self::SIGN_UP_TABLES as $name) {
                if (Schema::hasTable($name)) {
                    DB::table($name)->delete();
                }
            }
            foreach (array_chunk($people, 500) as $chunk) {
                DB::table('identities')->whereIn('id', $chunk)->delete();
            }
            DB::table('tenants')->delete();
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $packages->install(null); // Start, Grow and Pro as shipped (a new version where HQ changed them)
        Artisan::call('cache:clear');
        $this->components->info('Done: '.count($people).' people and every business removed. WURK staff, settings and packages are ready for a fresh test.');

        return self::SUCCESS;
    }
}
