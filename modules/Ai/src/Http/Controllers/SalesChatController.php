<?php

declare(strict_types=1);

namespace Wurk\Ai\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Wurk\Ai\Contracts\Ai;
use Wurk\Ai\Contracts\AiUnavailable;
use Wurk\Ai\Models\SalesConversation;
use Wurk\Ai\Support\SalesAssistant;

/** WURK's sales assistant on wurk.co.za (Sprint 19.5): whether it's on, and a visitor's message. */
final class SalesChatController
{
    /** Messages a day in all, a backstop against abuse (HQ's monthly cap is the real limit). */
    private const DAILY_CAP = 5000;

    /** The chat's set-up, in the website chat's own shape (19.5b reuses that chat); not found while it's off. */
    public function config(SalesAssistant $sales): JsonResponse
    {
        $s = $sales->settings();
        abort_unless($s['enabled'], 404);

        return (new JsonResponse([
            'greeting' => $s['greeting'], 'buttons' => [], 'keywords' => [],
            'fallback' => 'I can’t answer just now. See every package on the pricing page, or send us a message and we’ll reply within one working day.',
            'reply' => 'We’ll get back to you within one working day.',
            'ai' => ['greeting' => $s['greeting'], 'notice' => 'You’re chatting with WURK’s AI assistant. The conversation is kept for '.SalesConversation::KEEP_DAYS.' days.',
                'languages' => array_map(fn (string $c, string $n) => ['code' => $c, 'name' => $n], array_keys(SalesAssistant::OWN_NAMES), SalesAssistant::OWN_NAMES), 'voice' => true], // 75
            'handoff_url' => '/contact',
        ]))->setPublic()->setMaxAge(300);
    }

    public function message(Request $request, SalesAssistant $sales): JsonResponse
    {
        $d = $request->validate([
            'visitor' => ['required', 'string', 'min:16', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
            'message' => ['required', 'string', 'max:2000'],
            'conversation' => ['nullable', 'string', 'size:26'],
            'language' => ['nullable', 'string', 'in:'.implode(',', array_keys(SalesAssistant::LANGUAGE_NAMES))], // 75
        ]);
        $key = 'sales-chat:'.now()->format('Y-m-d');
        abort_if(RateLimiter::tooManyAttempts($key, self::DAILY_CAP), 429);
        RateLimiter::hit($key, 86400);

        return new JsonResponse($sales->reply($d['visitor'], $d['message'], $d['conversation'] ?? null, $d['language'] ?? null));
    }

    /** Sprint 75: the visitor speaks instead of typing; their words come back for the chat to send. WURK pays; never stored. */
    public function voice(Request $request, SalesAssistant $sales, Ai $ai): JsonResponse
    {
        abort_unless($sales->settings()['enabled'], 404);
        $request->validate([
            'visitor' => ['required', 'string', 'min:16', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
            'audio' => ['required', 'file', 'max:3000', 'mimetypes:audio/webm,audio/ogg,audio/mp4,audio/mpeg,audio/wav,audio/x-wav,audio/aac,video/webm,video/mp4,application/octet-stream'],
        ]);
        $key = 'sales-chat:'.now()->format('Y-m-d');
        abort_if(RateLimiter::tooManyAttempts($key, self::DAILY_CAP), 429);
        RateLimiter::hit($key, 86400);
        $file = $request->file('audio');
        abort_unless($file instanceof UploadedFile, 422);
        $mime = (string) $file->getMimeType();
        $mime = str_starts_with($mime, 'video/') ? 'audio/'.substr($mime, 6) : ($mime === 'application/octet-stream' ? 'audio/webm' : $mime);
        try {
            $heard = $ai->transcribe((string) file_get_contents($file->getRealPath()), $mime, null, null);
        } catch (AiUnavailable) {
            return new JsonResponse(['text' => '', 'unclear' => true, 'message' => 'Sorry, I couldn’t hear that just now. Please try again or type it.']);
        }

        return new JsonResponse(['text' => mb_substr(trim($heard->text), 0, 2000), 'language' => isset(SalesAssistant::LANGUAGE_NAMES[(string) $heard->language]) ? $heard->language : null,
            'unclear' => $heard->unclear(), 'message' => trim($heard->text) === '' ? 'I didn’t catch that. Please try again, a little closer to the phone.' : null]);
    }
}
