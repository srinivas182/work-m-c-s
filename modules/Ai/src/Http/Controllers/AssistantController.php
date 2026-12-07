<?php

declare(strict_types=1);

namespace Wurk\Ai\Http\Controllers;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Wurk\Ai\Contracts\Ai;
use Wurk\Ai\Contracts\AiUnavailable;
use Wurk\Ai\Support\Assistant;
use Wurk\Ai\Support\HouseRulesBook;
use Wurk\Credits\Contracts\CreditWallet;
use Wurk\Credits\Contracts\InsufficientCredits;
use Wurk\Credits\Contracts\SpendingLimitReached;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Platform\I18n\Locales;
use Wurk\Tenancy\Contracts\TenantContext;

/** The "Ask WURK" side panel (Sprint 16.2) in a business's back office. JSON only. */
final class AssistantController
{
    public function __construct(private readonly Assistant $assistant) {}

    public function show(Request $request): JsonResponse
    {
        $user = $this->user($request);

        return new JsonResponse(['usage' => $this->assistant->usage(), 'history' => $this->assistant->history($user), 'suggestions' => $this->assistant->suggestions($user)]);
    }

    public function ask(Request $request): JsonResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'min:2', 'max:500'],
            'screen' => ['nullable', 'string', 'max:100'],
            'accept_charge' => ['boolean'],
            'language' => ['nullable', 'string', 'max:5'], // 79: the language they spoke in
        ]);
        $language = isset($data['language']) && Locales::supported((string) $data['language']) ? (string) $data['language'] : null;
        $result = $this->assistant->ask($this->user($request), (string) $data['question'], (string) ($data['screen'] ?? ''), (bool) ($data['accept_charge'] ?? false), 'app', $language);

        return new JsonResponse($result, match ($result['status']) {
            'refused' => 422, 'failed' => 503, default => 200,
        });
    }

    /**
     * Sprint 79: speak instead of typing, in any of the eleven languages. What was heard comes back for the person to
     * see, then goes to ask() like typed words. Charged like any voice note (refunded when nothing was heard).
     */
    public function voice(Request $request, Ai $ai, CreditWallet $wallet, TenantContext $context): JsonResponse
    {
        $this->user($request);
        $request->validate([
            'audio' => ['required', 'file', 'max:3000', 'mimetypes:audio/webm,audio/ogg,audio/mp4,audio/mpeg,audio/wav,audio/x-wav,audio/aac,video/webm,video/mp4,application/octet-stream'],
        ]);
        $file = $request->file('audio');
        abort_unless($file instanceof UploadedFile, 422);
        $mime = (string) $file->getMimeType();
        $mime = str_starts_with($mime, 'video/') ? 'audio/'.substr($mime, 6) : ($mime === 'application/octet-stream' ? ($request->input('type') === 'audio/mp4' ? 'audio/mp4' : 'audio/webm') : $mime);
        $key = 'transcribe:assistant:'.Str::ulid();
        try {
            $wallet->charge('ai.transcribe', $key, 'Ask WURK — speech to text', (string) $request->user()?->getAuthIdentifier());
        } catch (InsufficientCredits|SpendingLimitReached) {
            return new JsonResponse(['text' => '', 'message' => 'Speaking needs credits. Top up your credits, or type your question.'], 422);
        }
        try {
            $heard = $ai->transcribe((string) file_get_contents($file->getRealPath()), $mime, null, $context->id());
        } catch (AiUnavailable) {
            $wallet->refund($key, 'Refund: not transcribed');

            return new JsonResponse(['text' => '', 'message' => 'Sorry, I couldn’t hear that just now. Please try again or type it.'], 503);
        }
        $text = trim($heard->text);
        if ($text === '') {
            $wallet->refund($key, 'Refund: nothing heard');
        }

        return new JsonResponse(['text' => mb_substr($text, 0, 500), 'language' => Locales::supported((string) $heard->language) ? $heard->language : null,
            'message' => $text === '' ? 'I didn’t catch that. Please try again, a little closer to the phone.' : null]);
    }

    /** Sprint 84: the house rules WURK AI keeps to, and whether this person may change them. */
    public function rules(Request $request, HouseRulesBook $rules): JsonResponse
    {
        $this->user($request);

        return new JsonResponse(['rules' => $rules->list(), 'can_change' => (bool) $request->user()?->can('assistant.rules')]);
    }

    public function addRule(Request $request, HouseRulesBook $rules): JsonResponse
    {
        abort_unless((bool) $request->user()?->can('assistant.rules'), 403);
        $rule = (string) $request->validate(['rule' => ['required', 'string', 'min:4', 'max:200']])['rule'];
        try {
            $rules->add($rule, (string) $request->user()?->getAuthIdentifier());
        } catch (AssistantRefused $e) {
            return new JsonResponse(['message' => $e->getMessage()], 422);
        }

        return new JsonResponse(['rules' => $rules->list()]);
    }

    public function removeRule(Request $request, HouseRulesBook $rules, string $rule): JsonResponse
    {
        abort_unless((bool) $request->user()?->can('assistant.rules'), 403);
        $rules->remove($rule);

        return new JsonResponse(['rules' => $rules->list()]);
    }

    public function confirm(Request $request, string $action): JsonResponse
    {
        // 83: publish now, later (a time in the business's own time) or keep a draft; and which ideas, by number.
        $o = $request->validate(['mode' => ['sometimes', 'in:now,later,draft'], 'at' => ['required_if:mode,later', 'nullable', 'date'],
            'only' => ['sometimes', 'array', 'max:20'], 'only.*' => ['integer', 'min:0', 'max:19']]);
        $options = array_filter(['mode' => $o['mode'] ?? null, 'at' => $o['at'] ?? null, 'only' => isset($o['only']) ? array_values(array_map('intval', $o['only'])) : null],
            fn ($v) => $v !== null);

        return $this->attempt(fn () => $this->assistant->confirm($this->user($request), $action, $options));
    }

    public function undo(Request $request, string $action): JsonResponse
    {
        return $this->attempt(fn () => $this->assistant->undo($this->user($request), $action));
    }

    public function cancel(Request $request, string $action): JsonResponse
    {
        $this->assistant->cancel($this->user($request), $action);

        return new JsonResponse(['status' => 'cancelled']);
    }

    /** @param \Closure(): array<string, mixed> $work */
    private function attempt(\Closure $work): JsonResponse
    {
        try {
            return new JsonResponse($work());
        } catch (AssistantRefused $e) {
            return new JsonResponse(['status' => 'refused', 'message' => $e->getMessage()], 422);
        }
    }

    private function user(Request $request): Authenticatable
    {
        $user = $request->user();
        abort_unless($user instanceof Authenticatable, 401);

        return $user;
    }
}
