<?php

declare(strict_types=1);

namespace Wurk\Calls\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Wurk\Calls\Jobs\FollowUpCall;
use Wurk\Calls\Jobs\TranscribeVoicemail;
use Wurk\Calls\Models\Call;
use Wurk\Calls\Models\CallNumber;
use Wurk\Calls\Support\MissedCalls;
use Wurk\Messaging\Contracts\ProviderCredentials;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * Africa's Talking voice callbacks (Sprint 35): a call arriving on a business's WURK number (answered with its greeting
 * and a chance to leave a message, while the WhatsApp goes out), and the call ending (its length and recording). No
 * session or CSRF; a secret token in the address.
 */
final readonly class VoiceWebhookController
{
    public function __invoke(Request $request, string $token, ProviderCredentials $credentials, TenantDirectory $tenants, TenantContext $context): Response
    {
        $expected = (string) ($credentials->active('voice')['settings']['webhook_token'] ?? '');
        abort_if(strlen($expected) < 16 || ! hash_equals($expected, $token), 404);

        $to = '+'.ltrim(preg_replace('/[^\d+]/', '', (string) $request->input('destinationNumber')) ?? '', '+');
        $session = mb_substr((string) $request->input('sessionId'), 0, 120);
        $number = CallNumber::query()->find($to);
        $tenant = $number?->tenant_id === null ? null : $tenants->find($number->tenant_id);
        // Not in the business's package (Sprint 67: Missed calls is its own switch): the number answers as unused.
        if ($tenant === null || $session === '' || ! app(Entitlements::class)->entitled($tenant->tenantId(), 'missed-calls')) {
            return $this->xml('<Response><Say>This number is not in use. Goodbye.</Say></Response>');
        }
        $caller = preg_replace('/[^\d+]/', '', (string) $request->input('callerNumber')) ?: null;

        return $context->run($tenant, function () use ($request, $session, $caller, $tenant, $token): Response {
            $call = Call::query()->firstOrCreate(['session' => $session], ['caller' => $caller === null ? null : mb_substr($caller, 0, 20), 'started_at' => now()]);
            if ($request->input('isActive') === '1' || $request->input('isActive') === 1) {
                FollowUpCall::dispatch($tenant->tenantId(), $call->id)->afterResponse();

                return $this->xml(app(MissedCalls::class)->answer(route('webhooks.voice', ['token' => $token])));
            }
            $recording = (string) $request->input('recordingUrl', '');
            $call->update(['seconds' => (int) $request->input('durationInSeconds', 0) ?: $call->seconds,
                'recording' => str_starts_with($recording, 'https://') ? mb_substr($recording, 0, 1000) : $call->recording]);
            if ($call->recording !== null && $call->transcript === null) {
                TranscribeVoicemail::dispatch($tenant->tenantId(), $call->id);
            }

            return $this->xml('<Response/>');
        });
    }

    private function xml(string $body): Response
    {
        return response(str_starts_with($body, '<?xml') ? $body : '<?xml version="1.0" encoding="UTF-8"?>'.$body, 200, ['Content-Type' => 'application/xml']);
    }
}
