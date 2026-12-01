<?php

declare(strict_types=1);

namespace Wurk\Money\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;
use Wurk\Money\Support\Paperwork;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** Daily (Sprint 37): a week before, and the day before, each SARS, CIPC, B-BBEE or POPIA deadline. */
final class DeadlineRemindersCommand extends Command
{
    protected $signature = 'money:deadlines';

    protected $description = 'Remind owners of tax and registration deadlines';

    public function handle(TenantDirectory $tenants, TenantContext $context): int
    {
        $sent = 0;
        $ids = DB::table('tenants')->pluck('id')->map(fn ($id) => (string) $id)->all();
        foreach (array_chunk($ids, 500) as $chunk) {
            foreach ($tenants->activeAmong($chunk) as $tenant) {
                try {
                    $sent += (int) $context->run($tenant, function () use ($tenant): int {
                        $due = app(Paperwork::class)->dueForReminder();
                        foreach ($due as $d) {
                            app(PushNotifications::class)->notify('deadline', $d['title'].' — due '.date('j M', (int) strtotime($d['due_on'])), $d['what'],
                                'https://'.config('wurk.domains.app').'/'.$tenant->handle().'/money/paperwork', 'money.manage');
                        }

                        return count($due);
                    });
                } catch (Throwable $e) {
                    report($e);
                }
            }
        }
        $this->info("{$sent} reminder(s) sent.");

        return self::SUCCESS;
    }
}
