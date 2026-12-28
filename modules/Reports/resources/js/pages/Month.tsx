import { Head, router } from '@inertiajs/react';
import { ArrowDownRight, ArrowUpRight, Lightbulb, Sparkles } from 'lucide-react';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { PageHeader } from '@/design-system/components/feedback';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Props {
  month: string;
  headline: string;
  brought: string[];
  numbers: { label: string; value: string; change: number | null; format: string }[];
  highlights: string[];
  next: { title: string; detail: string; url: string | null }[];
  chosen: string;
  months: { value: string; label: string }[];
}

/** Sprint 146: "Your month" — the monthly growth report in plain words, with what to do next month. */
export default function Month({
  month,
  headline,
  brought,
  numbers,
  highlights,
  next,
  chosen,
  months,
}: Props) {
  return (
    <AppShell title={__('Your month')}>
      <Head title={__('Your month')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('Your :month', { month })}
          description={headline}
          actions={
            <select
              aria-label={__('Month')}
              className="border-border bg-bg h-10 rounded-md border px-3"
              value={chosen}
              onChange={(e) => router.get(window.location.pathname, { month: e.target.value })}
            >
              {months.map((m) => (
                <option key={m.value} value={m.value}>
                  {m.label}
                </option>
              ))}
            </select>
          }
        />
        {numbers.length > 0 && (
          <ul aria-label={__('Your numbers')} className="grid grid-cols-2 gap-3 sm:grid-cols-4">
            {numbers.map((n) => (
              <li
                key={n.label}
                className="border-border bg-surface grid gap-1 rounded-xl border p-4"
              >
                <span className="text-fg-muted text-xs font-medium">{n.label}</span>
                <span className="text-xl font-semibold tabular-nums">{n.value}</span>
                {n.change !== null && (
                  <span
                    className={`flex items-center gap-0.5 text-xs font-medium ${n.change >= 0 ? 'text-success-11' : 'text-danger-11'}`}
                  >
                    {n.change >= 0 ? (
                      <ArrowUpRight aria-hidden className="size-3.5" />
                    ) : (
                      <ArrowDownRight aria-hidden className="size-3.5" />
                    )}
                    {`${n.change >= 0 ? '+' : ''}${Math.round(n.change)}%`}
                    <span className="sr-only"> {__('on the month before')}</span>
                  </span>
                )}
              </li>
            ))}
          </ul>
        )}
        {brought.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center gap-2">
                <Sparkles aria-hidden className="text-primary size-5" />{' '}
                {__('What WURK brought you')}
              </CardTitle>
            </CardHeader>
            <CardContent>
              <ul className="grid list-disc gap-1 pl-5 text-sm">
                {brought.map((b) => (
                  <li key={b}>{b}</li>
                ))}
              </ul>
            </CardContent>
          </Card>
        )}
        {highlights.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Worth knowing')}</CardTitle>
            </CardHeader>
            <CardContent>
              <ul className="grid list-disc gap-1 pl-5 text-sm">
                {highlights.map((h) => (
                  <li key={h}>{h}</li>
                ))}
              </ul>
            </CardContent>
          </Card>
        )}
        <Card className="border-brand-7">
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <Lightbulb aria-hidden className="text-primary size-5" /> {__('Do this next month')}
            </CardTitle>
          </CardHeader>
          <CardContent>
            <ol className="grid gap-4">
              {next.map((t, i) => (
                <li key={t.title} className="grid gap-1">
                  <span className="font-medium">
                    {i + 1}. {t.title}
                  </span>
                  <span className="text-fg-muted text-sm">{t.detail}</span>
                  {t.url && (
                    <Button size="sm" variant="secondary" className="w-fit" asChild>
                      <a href={t.url}>{__('Do it now')}</a>
                    </Button>
                  )}
                </li>
              ))}
            </ol>
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}
