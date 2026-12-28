<?php

declare(strict_types=1);

namespace Wurk\Reports\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;
use Throwable;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Platform\Contracts\BusinessReports;
use Wurk\Platform\Contracts\QuickWins;
use Wurk\Platform\Contracts\RetentionTools;
use Wurk\Platform\Contracts\WurkResults;
use Wurk\Platform\Support\ReportPeriod;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Sprint 146: "Your month" — the monthly growth report in plain words. On the 1st, for the month before against the
 * month before that: one sentence on how it went, what WURK brought in, the numbers that matter with their change, the
 * report's own highlights, and up to three things to do next month — each with where to do it.
 */
final readonly class MonthlyReport
{
    public function __construct(private TenantContext $context, private BusinessReports $reports, private WurkResults $results) {}

    /**
     * @return array{month: string, headline: string, brought: list<string>, numbers: list<array{label: string, value: string, change: float|null, format: string}>, highlights: list<string>, next: list<array{title: string, detail: string, url: string|null}>}
     */
    public function build(CarbonImmutable $monthStart): array
    {
        $tz = $this->context->current()->timezone();
        $stored = (string) config('app.timezone');
        $from = $monthStart->setTimezone($tz)->startOfMonth();
        $to = $from->addMonth();
        $period = new ReportPeriod($from->setTimezone($stored), $to->setTimezone($stored), null, forOwners: true);
        $sections = $this->reports->sections($period);

        $numbers = [];
        foreach ($sections as $s) {
            foreach (array_slice((array) $s['metrics'], 0, 3) as $m) {
                if (! empty($m['snapshot']) || ((float) ($m['value'] ?? 0) === 0.0 && (float) ($m['previous'] ?? 0) === 0.0)) {
                    continue; // a stock figure, or nothing either month
                }
                $numbers[] = ['label' => (string) $m['label'], 'value' => ReportExport::value($m, 'value'),
                    'change' => is_numeric($m['value'] ?? null) && is_numeric($m['previous'] ?? null) ? ReportPeriod::change((float) $m['value'], (float) $m['previous']) : null,
                    'format' => (string) ($m['format'] ?? 'count'), 'raw' => (float) ($m['value'] ?? 0)];
            }
        }
        $numbers = array_slice($numbers, 0, 8);
        $highlights = array_slice(array_values(array_merge(...array_map(fn ($s) => array_map('strval', (array) ($s['highlights'] ?? [])), $sections ?: [[]]))), 0, 5);
        $brought = array_values(array_map(fn (array $r): string => (string) ($r['cents'] > 0
            ? __(':label: :count (R:amount)', ['label' => $r['label'], 'count' => $r['count'], 'amount' => number_format($r['cents'] / 100, 0, '.', ' ')])
            : __(':label: :count', ['label' => $r['label'], 'count' => $r['count']])),
            array_filter($this->results->between($period->from, $period->to), fn (array $r) => $r['count'] > 0)));

        return ['month' => $from->format('F Y'), 'headline' => self::headline($from->format('F'), $numbers), 'brought' => $brought,
            'numbers' => array_values(array_map(fn (array $n): array => ['label' => $n['label'], 'value' => $n['value'], 'change' => $n['change'], 'format' => $n['format']], $numbers)), 'highlights' => $highlights, 'next' => $this->next($numbers)];
    }

    /**
     * One plain sentence: the month went up, down or held, naming the two biggest moves.
     *
     * @param  list<array{label: string, value: string, change: float|null, format: string, raw: float}>  $numbers
     */
    public static function headline(string $month, array $numbers): string
    {
        $moves = array_values(array_filter($numbers, fn (array $n) => $n['change'] !== null && $n['raw'] > 0));
        if ($moves === []) {
            return $numbers === [] ? __(':month was quiet — here’s how to make next month busier.', ['month' => $month])
                : __('Here’s your :month at a glance.', ['month' => $month]);
        }
        usort($moves, fn (array $a, array $b) => abs((float) $b['change']) <=> abs((float) $a['change']));
        $up = count(array_filter($moves, fn (array $n) => $n['change'] > 0));
        $phrase = fn (array $n) => mb_strtolower($n['label']).' '.($n['change'] >= 0 ? 'up' : 'down').' '.abs((int) round((float) $n['change'])).'% to '.$n['value'];
        $lead = match (true) {
            $up > count($moves) / 2 => __(':month was better than the month before', ['month' => $month]),
            $up < count($moves) / 2 => __(':month was slower than the month before', ['month' => $month]),
            default => __(':month was much like the month before', ['month' => $month]),
        };

        return $lead.': '.implode(__(' and '), array_map($phrase, array_slice($moves, 0, 2))).'.';
    }

    /**
     * Up to three things to do next month, from the business's real state.
     *
     * @param  list<array{label: string, value: string, change: float|null, format: string, raw: float}>  $numbers
     * @return list<array{title: string, detail: string, url: string|null}>
     */
    private function next(array $numbers): array
    {
        $next = [];
        $visitors = collect($numbers)->firstWhere('label', 'Visitors');
        if (is_array($visitors) && $visitors['change'] !== null && $visitors['change'] <= -10) {
            $next[] = ['title' => __('Get more people to your website'), 'detail' => __('Visitors fell :n%. Share your link on WhatsApp Status and print a poster with your QR code.', ['n' => abs((int) round((float) $visitors['change']))]),
                'url' => self::route('tenant.website.share')];
        }
        try {
            $industry = app(BusinessFacts::class)->category();
            foreach (app(RetentionTools::class)->all($industry) as $t) {
                if ($t['suggested'] && count($next) < 2) {
                    $next[] = ['title' => __('Switch on: :tool', ['tool' => $t['title']]), 'detail' => $t['why'], 'url' => $t['url'] ?? self::route('tenant.retention')];
                    break;
                }
            }
            foreach (app(QuickWins::class)->all() as $w) {
                if (! $w['done'] && count($next) < 3) {
                    $next[] = ['title' => $w['title'], 'detail' => $w['detail'], 'url' => $w['url']];
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
        if ($next === []) {
            $next[] = ['title' => __('Ask happy customers for a review'), 'detail' => __('New customers choose businesses with recent reviews — reply to each one, too.'), 'url' => self::route('tenant.reviews')];
        }

        return array_slice($next, 0, 3);
    }

    private static function route(string $name): ?string
    {
        return Route::has($name) ? route($name) : null;
    }
}
