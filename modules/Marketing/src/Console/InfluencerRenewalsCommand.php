<?php

declare(strict_types=1);

namespace Wurk\Marketing\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Marketing\Mail\InfluencerPlanMail;
use Wurk\Marketing\Models\Influencer;
use Wurk\Marketing\Models\InfluencerPlan;
use Wurk\Marketing\Support\Influencers;
use Wurk\Messaging\Contracts\Messenger;

/**
 * Daily (Sprint 69): reminds influencers three days before a paid plan ends, and moves them to Free when it has ended
 * unpaid — by email and text message. Their existing partnerships carry on; Free's limit applies to new ones.
 */
final class InfluencerRenewalsCommand extends Command
{
    protected $signature = 'influencers:renewals';

    protected $description = 'Remind influencers to renew paid plans, and move ended ones to Free';

    public const REMIND_DAYS = 3;

    public function handle(Influencers $influencers, AuditLog $audit): int
    {
        $free = InfluencerPlan::query()->find('free');
        $freeLimit = $free === null ? 2 : $free->businesses;
        $url = 'https://'.config('wurk.domains.my').'/creator#plan';
        $reminded = $ended = 0;
        foreach (Influencer::query()->where('plan', '!=', 'free')->whereNotNull('plan_until')->where('plan_until', '<=', now()->addDays(self::REMIND_DAYS))->get() as $i) {
            $until = $i->plan_until;
            if ($until === null) {
                continue;
            }
            $plan = (string) (InfluencerPlan::query()->whereKey($i->plan)->value('name') ?? $i->plan);
            $date = $until->copy()->timezone('Africa/Johannesburg')->format('j M Y');
            if ($until->isPast()) {
                $i->update(['plan' => 'free', 'plan_until' => null, 'plan_reminded_for' => null]);
                $audit->record('influencers.plan_ended', 'influencer', $i->id, ['plan' => $plan], ['platform' => true]);
                $this->tell($i, new InfluencerPlanMail('ended', $i->name, $plan, $date, $freeLimit, $influencers->working($i), $url),
                    "WURK: your {$plan} plan has ended, so you're on Free now (up to {$freeLimit} businesses). Renew any time: {$url}");
                $ended++;
            } elseif ($i->plan_reminded_for === null || ! $i->plan_reminded_for->equalTo($until)) {
                $i->update(['plan_reminded_for' => $until]);
                $this->tell($i, new InfluencerPlanMail('ending', $i->name, $plan, $date, $freeLimit, $influencers->working($i), $url),
                    "WURK: your {$plan} plan ends on {$date}. Renew to keep it: {$url}");
                $reminded++;
            }
        }
        $this->components->info("Reminded {$reminded}; moved {$ended} to Free.");

        return self::SUCCESS;
    }

    /** A failure to reach one person never stops the run. */
    private function tell(Influencer $i, InfluencerPlanMail $mail, string $text): void
    {
        try {
            if ($i->email !== null) {
                Mail::to($i->email)->send($mail);
            }
            if ($i->phone !== null) {
                app(Messenger::class)->sms($i->phone, $text, 'influencer_plan');
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
