<?php

declare(strict_types=1);

namespace Wurk\Watchtower\Support;

use Illuminate\Support\Facades\DB;
use Wurk\Watchtower\Models\Incident;

/**
 * The "fix request" (Sprint 18.0): one self-contained Markdown report about an incident, written to be pasted to the
 * engineering team as-is — what broke, where, since which release, how often, and the trace. Personal data was
 * removed when the incident was recorded. The AI's analysis is added when there is one (18.0b).
 */
final class FixRequest
{
    public static function for(Incident $i): string
    {
        $tz = 'Africa/Johannesburg';
        $days = DB::table('watchtower_incident_days')->where('incident_id', $i->id)->where('day', '>=', now()->subDays(6)->toDateString())->orderBy('day')->pluck('count', 'day')->all();
        $lines = [
            "## WURK fix request — {$i->reference()}",
            '',
            "**Problem:** {$i->title}",
            '**Kind:** '.(Incident::KINDS[$i->kind] ?? $i->kind).' · **Severity:** '.(Incident::SEVERITIES[$i->severity] ?? $i->severity).' · **Status:** '.(Incident::STATUSES[$i->status] ?? $i->status)
                .($i->regressed_at !== null && $i->status === 'new' ? ' — **came back after being marked fixed'.($i->fixed_in !== null ? " in {$i->fixed_in}" : '').'**' : ''),
            "**Release:** first seen in {$i->first_release}, last seen in {$i->last_release}".(Release::commit() !== null ? ' (running commit '.Release::commit().')' : ''),
        ];
        if ($i->location !== null) {
            $lines[] = "**Where:** {$i->location}".($i->surface !== null ? " ({$i->surface})" : '');
        }
        if ($i->file !== null && $i->file !== '') {
            $lines[] = "**In our code at:** `{$i->file}:{$i->line}`";
        }
        $lines[] = "**How often:** {$i->occurrences} time".($i->occurrences === 1 ? '' : 's').' since '.$i->first_seen_at->copy()->setTimezone($tz)->format('j M Y H:i')
            .' SAST; '.$i->lastHour().' in the last hour'.($i->businesses > 0 ? "; {$i->businesses} business".($i->businesses === 1 ? '' : 'es').' affected' : '')
            .'; last at '.$i->last_seen_at->copy()->setTimezone($tz)->format('j M Y H:i').' SAST';
        if ($days !== []) {
            $lines[] = '**Last 7 days:** '.implode(', ', array_map(fn ($d, $n) => date('D j M', (int) strtotime((string) $d)).": {$n}", array_keys($days), $days));
        }
        if ($i->exception_class !== null) {
            $lines[] = '';
            $lines[] = "**Error:** `{$i->exception_class}`";
            if ($i->message !== null && $i->message !== '') {
                $lines[] = '> '.str_replace("\n", "\n> ", $i->message);
            }
        } elseif ($i->message !== null && $i->message !== '') {
            $lines[] = '';
            $lines[] = '**Details:** '.$i->message;
        }
        $context = array_filter((array) $i->context, fn ($v) => $v !== null && $v !== '' && $v !== []);
        if ($context !== []) {
            $lines[] = '';
            $lines[] = '**Context:** '.implode(' · ', array_map(fn ($k, $v) => "{$k}: ".(is_scalar($v) ? (string) $v : (string) json_encode($v)), array_keys($context), $context));
        }
        $analysis = (array) $i->analysis;
        if (($analysis['summary'] ?? '') !== '') {
            $lines = [...$lines, '', '### What WURK\'s AI thinks', (string) $analysis['summary']];
            foreach (['cause' => 'Likely cause', 'fix' => 'Suggested fix'] as $k => $label) {
                if (($analysis[$k] ?? '') !== '') {
                    $lines[] = "**{$label}:** ".$analysis[$k];
                }
            }
        }
        if ($i->trace !== null && $i->trace !== '') {
            $lines = [...$lines, '', '### Stack trace (top frames, arguments removed)', '```', $i->trace, '```'];
        }
        $lines = [...$lines, '', 'Please find the root cause and fix it in the WURK repository, with a test that fails before the fix, and put "Fixes '.$i->reference().'" in the commit message so it is marked fixed when released. Personal data has been removed from this report.'];

        return implode("\n", $lines);
    }
}
