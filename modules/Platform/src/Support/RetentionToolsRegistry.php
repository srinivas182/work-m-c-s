<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Throwable;
use Wurk\Platform\Contracts\RetentionTools;

/** Sprint 121.1: the ways to bring customers back that modules offer. */
final class RetentionToolsRegistry implements RetentionTools
{
    /** @var array<string, array{order: int, tool: array<string, mixed>}> */
    private array $tools = [];

    public function register(string $key, int $order, array $tool): void
    {
        $this->tools[$key] = ['order' => $order, 'tool' => $tool];
    }

    public function all(?string $industry): array
    {
        $tools = $this->tools;
        uasort($tools, fn ($a, $b) => $a['order'] <=> $b['order']);
        $out = [];
        foreach ($tools as $key => ['tool' => $t]) {
            try {
                if (isset($t['applies']) && ! (bool) ($t['applies'])()) {
                    continue;
                }
                $url = $t['url'] instanceof \Closure ? ($t['url'])() : $t['url'];
                $on = (bool) ($t['on'])();
                $out[] = ['key' => (string) $key, 'title' => (string) $t['title'], 'why' => (string) $t['why'], 'url' => is_string($url) && $url !== '' ? $url : null,
                    'on' => $on, 'result' => isset($t['result']) ? ($t['result'])() : null,
                    'suggested' => ! $on && isset($t['suggest']) && (bool) ($t['suggest'])($industry),
                    'canEnable' => ! $on && isset($t['enable']), 'step' => isset($t['step']) ? (string) $t['step'] : null];
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $out;
    }

    public function enable(string $key, ?string $by): bool
    {
        $t = $this->tools[$key]['tool'] ?? null;
        if ($t === null || ! isset($t['enable']) || (isset($t['applies']) && ! (bool) ($t['applies'])())) {
            return false;
        }

        return (bool) ($t['enable'])($by);
    }
}
