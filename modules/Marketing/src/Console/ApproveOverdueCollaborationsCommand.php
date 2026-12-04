<?php

declare(strict_types=1);

namespace Wurk\Marketing\Console;

use Illuminate\Console\Command;
use Wurk\Marketing\Support\CreatorCollaborations;

/** Sprint 77, daily: delivered work a business hasn't answered in 7 days is approved for it, so the creator gets paid. */
final class ApproveOverdueCollaborationsCommand extends Command
{
    protected $signature = 'creators:approve-overdue';

    protected $description = 'Approve creator collaborations delivered more than 7 days ago without an answer';

    public function handle(CreatorCollaborations $collabs): int
    {
        $this->components->info('Approved '.$collabs->approveOverdue().'.');

        return self::SUCCESS;
    }
}
