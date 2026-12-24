import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { Sparkline, TrendChart } from '@/components/charts';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { __ } from '@/i18n';
import { rand } from '@/lib/money';

/** A measure from DashboardTrends (125.2): day by day, its total and the same length of time before. */
export interface Trend {
  key: string;
  label: string;
  format: 'money' | 'count' | string;
  total: number;
  previous: number;
  points: { label: string; value: number }[];
}

export const showTrend = (t: Pick<Trend, 'format'>, v: number) =>
  t.format === 'money' ? rand(v) : v.toLocaleString('en-ZA');

/** "▲ 12% on the 30 days before" — or nothing to compare with yet. */
export function Change({ now, before, period }: { now: number; before: number; period: string }) {
  if (before === 0) {
    return (
      <span className="text-fg-muted text-xs">
        {now === 0 ? __('Nothing yet') : __('First results')}
      </span>
    );
  }
  const pct = Math.round(((now - before) / Math.abs(before)) * 100);
  const up = pct >= 0;
  return (
    <span className={`text-xs font-medium ${up ? 'text-success-11' : 'text-danger-11'}`}>
      {up ? '▲' : '▼'} {Math.abs(pct)}% <span className="text-fg-muted font-normal">{period}</span>
    </span>
  );
}

/**
 * 125.2 — "How you're doing": a tile per measure (total, change, the shape of the days) and, for the one picked,
 * the chart day by day. Tiles are buttons, so the chart follows a tap or the keyboard.
 */
export function TrendPanel({
  trends,
  days,
  title,
  periods,
  report,
}: {
  trends: Trend[];
  days: number;
  title: string;
  /** 128.1: other lengths of time to show — each a link that reloads the page (`?days=7`). */
  periods?: { days: number; href: string }[];
  /** 128.1: "See the full report" for the same days. */
  report?: string | null;
}) {
  const [picked, setPicked] = useState(trends[0]?.key ?? '');
  const current = trends.find((t) => t.key === picked) ?? trends[0];
  if (!current) return null;
  const period = __('on the :days days before', { days: String(days) });
  return (
    <Card>
      <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-3">
        <CardTitle>{title}</CardTitle>
        {periods && periods.length > 1 && (
          <nav aria-label={__('Period')} className="flex gap-1">
            {periods.map((p) => (
              <Link
                key={p.days}
                href={p.href}
                preserveScroll
                aria-current={p.days === days ? 'true' : undefined}
                className={`rounded-full border px-3 py-1 text-sm ${p.days === days ? 'border-primary bg-primary text-primary-fg' : 'border-border hover:border-border-strong'}`}
              >
                {__(':n days', { n: String(p.days) })}
              </Link>
            ))}
          </nav>
        )}
      </CardHeader>
      <CardContent className="grid gap-5">
        <div role="tablist" aria-label={title} className="grid gap-3 sm:grid-cols-3">
          {trends.map((t) => (
            <button
              key={t.key}
              type="button"
              role="tab"
              aria-selected={t.key === current.key}
              onClick={() => setPicked(t.key)}
              className={`border-border hover:border-border-strong focus-visible:outline-ring grid gap-1 rounded-xl border p-4 text-left transition-colors focus-visible:outline-2 ${t.key === current.key ? 'bg-accent border-transparent' : 'bg-surface'}`}
            >
              <span className="text-fg-muted text-sm">{t.label}</span>
              <span className="text-2xl font-semibold tabular-nums">{showTrend(t, t.total)}</span>
              <Change now={t.total} before={t.previous} period={period} />
              <Sparkline points={t.points.map((p) => p.value)} label={`${t.label}: ${days} days`} />
            </button>
          ))}
        </div>
        <div role="tabpanel" aria-label={current.label}>
          <TrendChart
            title={__(':label, day by day', { label: current.label })}
            points={current.points}
            format={(v) => showTrend(current, v)}
          />
          {report && (
            <Link href={report} className="text-sm font-medium underline underline-offset-2">
              {__('See the full report for these :days days', { days: String(days) })}
            </Link>
          )}
        </div>
      </CardContent>
    </Card>
  );
}

/** Today's "This week": the same measures over 7 days, small, each linking to the home for the full picture. */
export function WeekStrip({ trends, href }: { trends: Trend[]; href: string }) {
  if (trends.length === 0) return null;
  return (
    <section aria-label={__('This week')} className="grid gap-3 sm:grid-cols-3">
      {trends.map((t) => (
        <a
          key={t.key}
          href={href}
          className="border-border bg-surface hover:border-border-strong grid gap-1 rounded-xl border p-4 transition-colors"
        >
          <span className="text-fg-muted text-sm">
            {t.label} · {__('last 7 days')}
          </span>
          <span className="text-xl font-semibold tabular-nums">{showTrend(t, t.total)}</span>
          <Change now={t.total} before={t.previous} period={__('on the week before')} />
          <Sparkline points={t.points.map((p) => p.value)} label={`${t.label}: 7 days`} />
        </a>
      ))}
    </section>
  );
}
