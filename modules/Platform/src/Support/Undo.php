<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Illuminate\Support\Facades\Route;

/**
 * Sprint 128.4: Undo instead of "Are you sure?". Something removed into Recently deleted (16.6b) comes back with one
 * tap: the page's message carries an Undo that restores it. Flash `['undo' => Undo::restore('services', $id)]`.
 */
final class Undo
{
    /** @return array{url: string}|null Recently deleted's restore for this item, where that screen exists */
    public static function restore(string $type, string $id): ?array
    {
        return Route::has('tenant.data.restore') ? ['url' => route('tenant.data.restore', ['type' => $type, 'id' => $id], false)] : null;
    }
}
