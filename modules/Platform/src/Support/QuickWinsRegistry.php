<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Throwable;
use Wurk\Platform\Contracts\QuickWins;

final class QuickWinsRegistry implements QuickWins
{
    /** @var array<string, array{order: int, win: array<string, mixed>}> */
    private array $wins = [];

    public function register(string $key, int $order, array $win): void
    {
        $this->wins[$key] = ['order' => $order, 'win' => $win];
    }

    public function all(): array
    {
        $wins = $this->wins;
        uasort($wins, fn ($a, $b) => $a['order'] <=> $b['order']);
        $out = [];
        foreach ($wins as $key => $w) {
            $done = false;
            try {
                $done = isset($w['win']['done']) && (bool) ($w['win']['done'])();
            } catch (Throwable $e) {
                report($e);
            }
            $out[] = ['key' => (string) $key, 'title' => (string) $w['win']['title'], 'detail' => (string) $w['win']['detail'],
                'ask' => isset($w['win']['ask']) ? (string) $w['win']['ask'] : null, 'url' => isset($w['win']['url']) ? (string) $w['win']['url'] : null, 'done' => $done];
        }

        return $out;
    }
}
