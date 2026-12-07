<?php

declare(strict_types=1);

namespace Wurk\Ai\Support;

use Throwable;
use Wurk\Platform\Contracts\AssistantActionTool;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Platform\Contracts\AssistantTool;

/**
 * "Ask WURK" (Sprint 84): a plan — several changes the owner approves once ("December special": a banner on the
 * website, a discount code, a message to regulars, a post). Each step is an ordinary change the person may make,
 * previewed the same way. Done in order; if one can't be done, the ones before are undone, so it's all or nothing.
 * Undo undoes every step, last first.
 */
final readonly class PlanTool implements AssistantActionTool
{
    public const NAME = '_plan';

    /** @param array<string, AssistantTool> $tools what this person may use, by name */
    public function __construct(private array $tools) {}

    public function name(): string
    {
        return self::NAME;
    }

    public function description(): string
    {
        return 'Several changes, approved once.';
    }

    public function parameters(): array
    {
        return ['steps' => 'the changes, in order'];
    }

    public function permission(): ?string
    {
        return null; // each step checks its own
    }

    public function entitlement(): ?string
    {
        return null;
    }

    public function preview(array $params): array
    {
        $changes = [];
        $preview = null;
        foreach ($this->steps($params) as $i => [$tool, $p]) {
            $s = $tool->preview($p);
            $preview ??= $s['preview'] ?? null;
            $changes[] = ($i + 1).'. '.$s['summary'].($s['changes'] === [] ? '' : ': '.implode('; ', array_slice($s['changes'], 0, 4)));
        }

        return ['summary' => 'A plan in '.count($changes).' steps', 'changes' => $changes, ...($preview !== null ? ['preview' => $preview] : [])];
    }

    public function apply(array $params): array
    {
        $done = [];
        $link = null;
        foreach ($this->steps($params) as $i => [$tool, $p]) {
            try {
                $r = $tool->apply($p);
            } catch (Throwable $e) {
                foreach (array_reverse($done) as $d) {
                    try {
                        $undo = $this->tools[$d['tool']] ?? null;
                        if ($undo instanceof AssistantActionTool) {
                            $undo->undo($d['undo']);
                        }
                    } catch (Throwable $ignored) {
                        report($ignored);
                    }
                }
                if (! $e instanceof AssistantRefused) {
                    report($e);
                }
                throw new AssistantRefused('Step '.($i + 1).' couldn’t be done'.($e instanceof AssistantRefused ? ': '.$e->getMessage() : '.').' Nothing was changed.');
            }
            $done[] = ['tool' => $tool->name(), 'undo' => $r['undo']];
            $link ??= $r['link'];
        }

        return ['done' => 'Done — all '.count($done).' steps.', 'link' => $link, 'undo' => ['steps' => $done]];
    }

    public function undo(array $undo): bool
    {
        $all = true;
        foreach (array_reverse((array) ($undo['steps'] ?? [])) as $d) {
            $tool = $this->tools[(string) ($d['tool'] ?? '')] ?? null;
            $all = ($tool instanceof AssistantActionTool && $tool->undo((array) ($d['undo'] ?? []))) && $all;
        }

        return $all;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return list<array{0: AssistantActionTool, 1: array<string, mixed>}>
     */
    private function steps(array $params): array
    {
        $out = [];
        foreach (array_slice((array) ($params['steps'] ?? []), 0, 5) as $step) {
            $name = (string) ($step['name'] ?? '');
            $tool = $this->tools[$name] ?? null;
            if (! $tool instanceof AssistantActionTool || $name === self::NAME) {
                throw new AssistantRefused('Part of that is something you can’t change here ('.$name.'). Ask for the parts one at a time.');
            }
            $out[] = [$tool, (array) ($step['params'] ?? [])];
        }
        if (count($out) < 2) {
            throw new AssistantRefused('Tell me what the plan should include.');
        }

        return $out;
    }
}
