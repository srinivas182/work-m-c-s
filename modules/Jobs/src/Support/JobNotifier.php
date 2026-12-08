<?php

declare(strict_types=1);

namespace Wurk\Jobs\Support;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;
use Wurk\Credits\Contracts\CreditWallet;
use Wurk\Credits\Contracts\InsufficientCredits;
use Wurk\Jobs\Mail\JobMail;
use Wurk\Jobs\Models\Job;
use Wurk\Messaging\Contracts\Messenger;
use Wurk\Messaging\Contracts\WhatsAppBusiness;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Tells the customer about their job (Sprint 103), on the first channel that works: the business's WhatsApp, then SMS
 * (charged in credits, like invoice messages), then email. Every message carries the job page link.
 */
final readonly class JobNotifier
{
    public function __construct(private TenantContext $context, private WhatsAppBusiness $whatsapp, private Messenger $messenger, private CreditWallet $wallet) {}

    /** @return string how: whatsapp | sms | email | none */
    public function tell(Job $job, string $news, string $link, string $chargeKey): string
    {
        $business = $this->context->current()->displayName();
        $first = Str::before(trim($job->customer_name), ' ') ?: $job->customer_name;
        if ($job->customer_phone !== null) {
            try {
                if ($this->whatsapp->templateReady(WhatsAppBusiness::JOB_UPDATE)
                    && $this->whatsapp->sendTemplate(ltrim($job->customer_phone, '+'), WhatsAppBusiness::JOB_UPDATE, [$first, $business, Str::limit($job->subject, 60), Str::limit($news, 300), $link])->ok) {
                    return 'whatsapp';
                }
            } catch (Throwable) {
            }
            if ($this->messenger->channelActive('sms')) {
                $charge = 'job:'.$job->id.':'.$chargeKey;
                try {
                    $this->wallet->charge('sms', $charge, 'Job update (SMS)');
                    if ($this->messenger->sms($job->customer_phone, Str::limit("{$business}: {$news}", 110).' '.$link, 'job')->ok) {
                        return 'sms';
                    }
                    $this->wallet->refund($charge, 'Message not delivered');
                } catch (InsufficientCredits) {
                }
            }
        }
        if ($job->customer_email !== null) {
            try {
                Mail::to($job->customer_email)->queue(new JobMail("{$business}: {$job->subject}", ["Hi {$first},", '', $news, '', 'Follow your job, approve the quote or send us a message here:'], $link));

                return 'email';
            } catch (Throwable $e) {
                report($e);
            }
        }

        return 'none';
    }
}
