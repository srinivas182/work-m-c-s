<?php

declare(strict_types=1);

namespace Wurk\Shifts\Assistant;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Wurk\Access\Contracts\TeamDirectory;
use Wurk\Platform\Contracts\AssistantActionTool;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Shifts\Support\Roster;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Ask WURK (Sprint 86): "Lindiwe works Saturday 9 to 5" — puts a shift on the roster as Team → Shifts does; the
 * person sees it in My shifts. Undo takes it off.
 */
final readonly class AddShiftTool implements AssistantActionTool
{
    public function __construct(private Roster $roster, private TeamDirectory $team, private TenantContext $context) {}

    public function name(): string
    {
        return 'add_shift';
    }

    public function description(): string
    {
        return 'Put a shift on the roster for someone on the team: the day, and from when to when.';
    }

    public function parameters(): array
    {
        return ['person' => 'their name, as on the team', 'date' => 'YYYY-MM-DD', 'starts' => 'HH:MM, 24-hour', 'ends' => 'HH:MM, 24-hour'];
    }

    public function permission(): string
    {
        return 'shifts.manage';
    }

    public function entitlement(): string
    {
        return 'shifts';
    }

    public function preview(array $params): array
    {
        $d = $this->check($params);

        return ['summary' => "Give {$d['name']} a shift on ".CarbonImmutable::parse($d['on'])->format('l j M'), 'changes' => ["{$d['starts']}–{$d['ends']}", 'They see it in My shifts']];
    }

    public function apply(array $params): array
    {
        $d = $this->check($params);
        try {
            $this->roster->add($d['member_id'], null, $d['on'], $d['starts'], $d['ends'], (string) auth()->id());
        } catch (ValidationException $e) {
            throw new AssistantRefused((string) collect($e->errors())->flatten()->first());
        }
        $id = (string) DB::connection($this->context->connectionName())->table('shifts')->where('tenant_id', $this->context->id())
            ->where('member_id', $d['member_id'])->where('on', $d['on'])->where('starts', $d['starts'])->value('id');

        return ['done' => "{$d['name']} works ".CarbonImmutable::parse($d['on'])->format('l j M')." {$d['starts']}–{$d['ends']}.", 'link' => route('tenant.shifts.roster'),
            'undo' => ['shift_id' => $id]];
    }

    public function undo(array $undo): bool
    {
        $id = (string) ($undo['shift_id'] ?? '');
        if ($id === '' || ! DB::connection($this->context->connectionName())->table('shifts')->where('tenant_id', $this->context->id())->where('id', $id)->exists()) {
            return false;
        }
        $this->roster->remove($id, (string) auth()->id());

        return true;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{member_id: string, name: string, on: string, starts: string, ends: string}
     */
    private function check(array $params): array
    {
        $needle = mb_strtolower(trim((string) ($params['person'] ?? '')));
        $team = array_values(array_filter($this->team->roster(), fn (array $m) => $m['active']));
        $exact = array_values(array_filter($team, fn (array $m) => mb_strtolower($m['name']) === $needle));
        $found = $exact !== [] ? $exact : array_values(array_filter($team, fn (array $m) => $needle !== '' && str_starts_with(mb_strtolower($m['name']), $needle)));
        if (count($found) !== 1) {
            throw new AssistantRefused($found === [] ? 'Who is the shift for? I can’t find them on the team.' : 'Which one — '.implode(' or ', array_slice(array_column($found, 'name'), 0, 5)).'?');
        }
        $on = (string) ($params['date'] ?? '');
        $today = CarbonImmutable::now($this->context->current()->timezone())->toDateString();
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $on) !== 1 || $on < $today || $on > CarbonImmutable::parse($today)->addDays(90)->toDateString()) {
            throw new AssistantRefused('Which day?');
        }
        $time = fn (string $key) => preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim((string) ($params[$key] ?? '')), $m) === 1 ? sprintf('%02d:%s', (int) $m[1], $m[2]) : null;
        $starts = $time('starts');
        $ends = $time('ends');
        if ($starts === null || $ends === null) {
            throw new AssistantRefused('From what time to what time?');
        }
        if ($ends <= $starts) {
            throw new AssistantRefused('The end must be after the start.');
        }

        return ['member_id' => $found[0]['id'], 'name' => $found[0]['name'], 'on' => $on, 'starts' => $starts, 'ends' => $ends];
    }
}
