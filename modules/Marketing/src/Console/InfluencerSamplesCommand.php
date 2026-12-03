<?php

declare(strict_types=1);

namespace Wurk\Marketing\Console;

use Illuminate\Console\Command;
use Wurk\Marketing\Models\Influencer;
use Wurk\Marketing\Support\SampleInfluencers;
use Wurk\Security\Contracts\PlatformSettings;

/**
 * Sample influencers (Sprint 69). Every deploy runs it with --if-empty: a new server with no real influencers gets the
 * twelve samples once; after HQ removes them (or real influencers join) it never adds them again.
 */
final class InfluencerSamplesCommand extends Command
{
    protected $signature = 'influencers:samples {--if-empty : Only on a new server: no real influencers, and samples never added before} {--remove : Remove every sample influencer}';

    protected $description = 'Add (or remove) sample influencers so the influencer directory has something to show';

    public function handle(SampleInfluencers $samples, PlatformSettings $settings): int
    {
        if ($this->option('remove')) {
            $this->components->info('Removed '.$samples->remove().' sample influencers.');

            return self::SUCCESS;
        }
        if ($this->option('if-empty') && (Influencer::query()->where('sample', false)->exists() || $settings->get('directory.influencer_samples_added', false))) {
            $this->components->info('Not a new influencer directory; nothing to do.');

            return self::SUCCESS;
        }
        $settings->set('directory.influencer_samples_added', true, null);
        $this->components->info('Added '.$samples->add().' sample influencers.');

        return self::SUCCESS;
    }
}
