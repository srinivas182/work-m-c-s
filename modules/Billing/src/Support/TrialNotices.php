<?php

declare(strict_types=1);

namespace Wurk\Billing\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;
use Wurk\Billing\Mail\TrialNoticeMail;
use Wurk\Billing\Models\BillingAccount;
use Wurk\Messaging\Contracts\Messenger;
use Wurk\Messaging\Contracts\WurkWhatsApp;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * Telling the owner after a free trial (Sprint 66): by email and on their phone — WhatsApp from WURK's own number when
 * it's connected (template `wurk_billing_notice`, one parameter: the message), otherwise a text message. Each notice
 * goes once per trial.
 */
final readonly class TrialNotices
{
    /** WURK's WhatsApp template for billing notices (Admin → Providers → WhatsApp): body "{{1}}". */
    public const TEMPLATE = 'wurk_billing_notice';

    public function __construct(private TenantDirectory $tenants, private Messenger $messenger) {}

    /** Whether this notice already went out for this trial. */
    public function sent(string $tenantId, string $kind, string $trialEndsAt): bool
    {
        return DB::table('billing_trial_notices')->where('tenant_id', $tenantId)->where('kind', $kind)->where('trial_ends_at', self::at($trialEndsAt))->exists();
    }

    /**
     * Sends one notice (once). $date is the day the next step happens, already written for people.
     *
     * @param  array{package: string, charge_cents: int, trial_ends_at: string|null}  $sub
     */
    public function send(string $tenantId, string $kind, array $sub, string $date): bool
    {
        $end = (string) $sub['trial_ends_at'];
        $tenant = $this->tenants->find($tenantId);
        if ($tenant === null || $this->sent($tenantId, $kind, $end)) {
            return false;
        }
        // Recorded first: a mail server hiccup never sends the same notice twice.
        DB::table('billing_trial_notices')->insertOrIgnore(['id' => (string) Str::ulid(), 'tenant_id' => $tenantId, 'kind' => $kind, 'trial_ends_at' => self::at($end), 'sent_at' => now()]);

        $amount = 'R'.number_format((int) round($sub['charge_cents'] * 1.15) / 100, 2, '.', ',');
        $amount = str_ends_with($amount, '.00') ? substr($amount, 0, -3) : $amount;
        $url = 'https://'.config('wurk.domains.app').'/'.$tenant->handle().'/settings/billing';
        $business = $tenant->displayName();
        $account = BillingAccount::query()->find($tenantId);
        if ($account !== null && $account->billing_email !== '') {
            Mail::to($account->billing_email)->send(new TrialNoticeMail($kind, $business, $sub['package'], $amount, $date, $url));
        }
        if ($account?->billing_phone !== null && $account->billing_phone !== '') {
            $this->phone($account->billing_phone, self::text($kind, $business, $amount, $date, $url), $kind);
        }

        return true;
    }

    /** The trial's end as stored (UTC, to the second): the same trial always matches. */
    private static function at(string $iso): string
    {
        return CarbonImmutable::parse($iso)->utc()->format('Y-m-d H:i:s');
    }

    /** The phone message: short, what's lost and the way back. */
    public static function text(string $kind, string $business, string $amount, string $date, string $url): string
    {
        return match ($kind) {
            'reminder' => "WURK: your free trial for {$business} ends on {$date}. Pay {$amount} to keep your website, bookings and orders running: {$url}",
            'last_day' => "WURK: your free trial for {$business} ends today. Pay {$amount} to keep your website, bookings and orders running: {$url}",
            'held' => "WURK: {$business}'s website is paused. Customers who visit can't book, order or find your number. Pay {$amount} and it's back at once: {$url}",
            default => "WURK: {$business} is closed. Your data is kept until {$date} — pay to reopen it as you left it: {$url}",
        };
    }

    /** WhatsApp from WURK's number when connected, else a text message; a failure never stops the run. */
    public function phone(string $to, string $text, string $kind): void
    {
        try {
            $wa = app(WurkWhatsApp::class);
            $number = preg_replace('/\D/', '', $to) ?? '';
            $number = str_starts_with($number, '0') ? '27'.substr($number, 1) : $number;
            if ($wa->available() && $number !== '' && $wa->sendTemplate($number, self::TEMPLATE, [$text])) {
                return;
            }
            $this->messenger->sms($to, $text, 'trial_'.$kind);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
