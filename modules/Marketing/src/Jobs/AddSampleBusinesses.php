<?php

declare(strict_types=1);

namespace Wurk\Marketing\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Wurk\Marketing\Support\SampleBusinesses;

/** Admin → Business directory → "Add sample businesses" (Sprint 67): fifteen websites take a few minutes to publish. */
final class AddSampleBusinesses implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $timeout = 900;

    public function handle(SampleBusinesses $samples): void
    {
        $samples->add();
    }
}
