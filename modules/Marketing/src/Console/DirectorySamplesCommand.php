<?php

declare(strict_types=1);

namespace Wurk\Marketing\Console;

use Illuminate\Console\Command;
use Wurk\Marketing\Jobs\AddSampleBusinesses;
use Wurk\Marketing\Models\Listing;
use Wurk\Marketing\Support\SampleBusinesses;
use Wurk\Security\Contracts\PlatformSettings;

/**
 * Sample businesses for the directory (Sprint 67). Every deploy runs it with --if-empty: a new server whose directory
 * has no real businesses gets the samples once; after HQ removes them (or real businesses join) it never adds them again.
 */
final class DirectorySamplesCommand extends Command
{
    protected $signature = 'directory:samples {--if-empty : Only on a new server: no real listings, and samples never added before} {--remove : Remove every sample business} {--upgrade : Give older samples their design\'s full example business (every deploy; once)}';

    protected $description = 'Add (or remove) sample businesses so the directory has something to show before real businesses join';

    public function handle(SampleBusinesses $samples, PlatformSettings $settings): int
    {
        if ($this->option('remove')) {
            $this->components->info('Removed '.$samples->remove().' sample businesses.');

            return self::SUCCESS;
        }
        if ($this->option('upgrade')) {
            if ($samples->needsUpgrade()) {
                AddSampleBusinesses::dispatch(); // 71: refills the samples that are there; adds none HQ removed
                $this->components->info('Sample businesses are being brought up to date.');
            }

            return self::SUCCESS;
        }
        if ($this->option('if-empty')) {
            $real = Listing::query()->where('visible', true)->where('handle', 'not like', SampleBusinesses::PREFIX.'%')->exists();
            if ($real || $settings->get('directory.samples_added', false)) {
                $this->components->info('Not a new directory; nothing to do.');

                return self::SUCCESS;
            }
        }
        $settings->set('directory.samples_added', true, null);
        if ($this->option('if-empty')) {
            AddSampleBusinesses::dispatch(); // during a deploy: published by the queue, so the release never waits on fifteen websites
            $this->components->info('Sample businesses are being added.');

            return self::SUCCESS;
        }
        $this->components->info('Added '.$samples->add().' sample businesses.');

        return self::SUCCESS;
    }
}
