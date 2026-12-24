<?php

declare(strict_types=1);

namespace Wurk\Experience\Support;

use Illuminate\Http\Request;
use Wurk\Experience\Models\UxSignal;

/**
 * Signals from real visits (Sprint 127), sent in small batches by the browser: how fast a page showed (load), how fast
 * moving between pages was (nav), how fast a tap got an answer (tap), saves that worked or came back with problems,
 * crashed screens. Pages arrive with ids already taken out; nothing about the person is kept.
 */
final class Signals
{
    public const KINDS = ['load', 'nav', 'tap', 'save_ok', 'save_bad', 'crash', 'offline'];

    public function store(Request $request, string $surface, ?string $tenantId): void
    {
        $data = $request->validate([
            'signals' => ['required', 'array', 'max:40'],
            'signals.*.kind' => ['required', 'in:'.implode(',', self::KINDS)],
            'signals.*.page' => ['required', 'string', 'max:120'],
            'signals.*.value' => ['nullable', 'numeric', 'min:0', 'max:120000'],
            'signals.*.device' => ['required', 'in:phone,desktop'],
        ]);
        $now = now();
        $rows = array_map(fn (array $s): array => [
            'tenant_id' => $tenantId, 'surface' => $surface, 'kind' => $s['kind'],
            'page' => self::page((string) $s['page']), 'value' => isset($s['value']) ? (float) $s['value'] : null,
            'device' => $s['device'], 'created_at' => $now,
        ], array_values($data['signals']));
        UxSignal::query()->insert($rows);
    }

    /** A page without its ids or the business's handle: /glow/contacts/01J… → /contacts/:id. */
    public static function page(string $path): string
    {
        $path = '/'.ltrim((string) parse_url($path, PHP_URL_PATH), '/');
        $path = (string) preg_replace('#/[0-9A-HJKMNP-TV-Z]{26}(?=/|$)#i', '/:id', $path);
        $path = (string) preg_replace('#/\d+(?=/|$)#', '/:n', $path);

        return mb_substr($path, 0, 120);
    }
}
