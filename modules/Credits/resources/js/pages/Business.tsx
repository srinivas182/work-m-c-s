import { Head, useForm } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { PageHeader } from '@/design-system/components/feedback';
import { RankBars } from '@/components/charts';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import AppShell from '@/layouts/AppShell';
import { rand } from '@/lib/money';
import { CreditOverview, type CreditSummary } from './Summary';
import { __ } from '@/i18n';

const day = (iso: string) =>
  new Date(iso).toLocaleDateString('en-ZA', { day: 'numeric', month: 'long', year: 'numeric' });
const num = (n: number) => (Number.isInteger(n) ? String(n) : n.toFixed(1));

/** Used vs included, as an accessible progress bar. */
function Meter({
  label,
  used,
  included,
  unit,
}: {
  label: string;
  used: number;
  included: number | null;
  unit: string;
}) {
  const pct = included ? Math.min(100, Math.round((used / included) * 100)) : 0;
  // No limit in the package (e.g. unlimited staff, 28.2): say so rather than leave the number on its own.
  const text = `${num(used)}${unit ? ` ${unit}` : ''}${included ? ` of ${num(included)}${unit ? ` ${unit}` : ''}` : ` · ${__('no limit')}`}`;
  return (
    <div className="grid gap-1.5">
      <div className="flex justify-between gap-3 text-sm">
        <span className="font-medium">{label}</span>
        <span className="text-fg-muted tabular-nums">{text}</span>
      </div>
      {included ? (
        <div
          role="progressbar"
          aria-label={label}
          aria-valuenow={pct}
          aria-valuemin={0}
          aria-valuemax={100}
          aria-valuetext={text}
          className="bg-surface h-2 overflow-hidden rounded-full"
        >
          <div
            className={`h-full rounded-full ${pct >= 100 ? 'bg-danger-9' : pct >= 80 ? 'bg-warning-9' : 'bg-brand-9'}`}
            style={{ width: `${pct}%` }}
          />
        </div>
      ) : null}
    </div>
  );
}

export default function Business(
  summary: CreditSummary & { upgrade?: string | null; extras?: { label: string; href: string }[] },
) {
  const alert = useForm({ low_balance: summary.lowBalance });
  const limit = useForm<{ monthly: number | '' }>({ monthly: summary.limits?.monthly ?? '' });
  const base = window.location.pathname;
  const value = summary.randPerCredit
    ? ` (about ${rand(Math.round(summary.balance * summary.randPerCredit * 100))})`
    : '';
  const near = (summary.meters ?? []).filter((m) => m.included && m.used / m.included >= 0.8);

  return (
    <AppShell title="Plan & usage">
      <Head title="Plan & usage" />
      <div className="grid max-w-5xl gap-8">
        <PageHeader
          title="Plan & usage"
          description={__(
            'What your package includes, what you’ve used this month, and what things cost.',
          )}
          actions={
            summary.upgrade ? (
              <Button asChild>
                <a href={summary.upgrade}>{__('Change package')}</a>
              </Button>
            ) : undefined
          }
        />

        {/* 126.3: the month in four numbers, and where the credits went, before the detail. */}
        <KeyNumbers
          items={[
            {
              label: __('Credits left'),
              value: num(summary.balance),
              tone: summary.balance < summary.lowBalance ? 'warning' : undefined,
              hint:
                summary.balance < summary.lowBalance
                  ? __('Below your alert level')
                  : value.trim() || undefined,
            },
            {
              label: __('Used this month'),
              value: num(summary.spentThisMonth ?? 0),
              hint: summary.included
                ? __(':p% of your monthly credits', {
                    p: Math.round(((summary.spentThisMonth ?? 0) / summary.included) * 100),
                  })
                : undefined,
            },
            {
              label: __('Close to a limit'),
              value: String(near.length),
              hint: near.map((m) => m.label).join(', ') || __('Nothing near its limit'),
              tone: near.length > 0 ? 'warning' : undefined,
            },
            {
              label: __('Renews'),
              value: summary.nextPayment
                ? new Date(summary.nextPayment.date).toLocaleDateString('en-ZA', {
                    day: 'numeric',
                    month: 'short',
                  })
                : '—',
              hint: summary.nextPayment ? rand(summary.nextPayment.total_cents) : undefined,
            },
          ]}
        />
        {summary.usage.some((u) => u.credits > 0) && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Where your credits went this month')}</CardTitle>
            </CardHeader>
            <CardContent>
              <RankBars
                title={__('Where your credits went this month')}
                points={[...summary.usage]
                  .filter((u) => u.credits > 0)
                  .sort((a, b) => b.credits - a.credits)
                  .map((u) => ({
                    label: `${summary.rates[u.channel]?.label ?? u.channel} · ${__(':n sent', { n: u.messages })}`,
                    value: u.credits,
                  }))}
                format={(v) => `${num(v)} ${__('credits')}`}
              />
            </CardContent>
          </Card>
        )}
        {(summary.extras ?? []).length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Also in your package')}</CardTitle>
              <CardDescription>
                {__(
                  'Not in your menu — most businesses like yours don’t use them, or you took them out in Your menu. They all still work: open one to use it.',
                )}
              </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-wrap gap-2">
              {(summary.extras ?? []).map((x) => (
                <Button key={x.href} variant="secondary" size="sm" asChild>
                  <a href={x.href}>{x.label}</a>
                </Button>
              ))}
            </CardContent>
          </Card>
        )}
        <Card>
          <CardHeader>
            <CardTitle>{__('Your plan this month')}</CardTitle>
            {summary.nextPayment && (
              <CardDescription>
                {__('Renews on')} {day(summary.nextPayment.date)} —{' '}
                {rand(summary.nextPayment.total_cents)} {__('including VAT.')}
              </CardDescription>
            )}
          </CardHeader>
          <CardContent className="grid gap-5">
            {summary.included ? (
              <Meter
                label={__('Monthly WURK Credits')}
                used={summary.spentThisMonth ?? 0}
                included={summary.included}
                unit="credits"
              />
            ) : null}
            {(summary.meters ?? []).map((m) => (
              <Meter key={m.label} {...m} />
            ))}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>
              {num(summary.balance)} {__('credits')}
              {value}
            </CardTitle>
            <CardDescription>
              {summary.allowance > 0 && summary.allowanceExpires
                ? `${num(summary.allowance)} monthly credits expire on ${day(summary.allowanceExpires)} — they’re used first. Bought credits never expire.`
                : 'Bought credits never expire. Monthly credits are used first.'}
            </CardDescription>
          </CardHeader>
          <CardContent>
            <Button variant="secondary" size="sm" asChild>
              <a href={`${base}/statement.csv`}>
                <Download /> {__('Download statement (CSV)')}
              </a>
            </Button>
          </CardContent>
        </Card>

        <CreditOverview summary={summary} stats={false} />

        {summary.canManage && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Monthly spending limit')}</CardTitle>
              <CardDescription>
                {__(
                  'Stops spending once this many credits are used in a month — including messages to customers. Leave empty for no limit.',
                )}
              </CardDescription>
            </CardHeader>
            <CardContent>
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  limit.transform((d) => ({ monthly: d.monthly === '' ? null : d.monthly }));
                  limit.put(`${base}/limits`, { preserveScroll: true });
                }}
                className="flex flex-col gap-3 sm:flex-row sm:items-end"
              >
                <Field
                  label={__('Limit (credits per month)')}
                  error={limit.errors.monthly}
                  className="sm:w-56"
                >
                  <Input
                    type="number"
                    min={1}
                    value={limit.data.monthly}
                    onChange={(e) =>
                      limit.setData('monthly', e.target.value === '' ? '' : Number(e.target.value))
                    }
                  />
                </Field>
                <Button type="submit" loading={limit.processing}>
                  {__('Save')}
                </Button>
              </form>
            </CardContent>
          </Card>
        )}

        <Card>
          <CardHeader>
            <CardTitle>{__('Low-balance alert')}</CardTitle>
            <CardDescription>
              {__(
                'We’ll let you know when your balance drops below this, so you can buy more in time.',
              )}
            </CardDescription>
          </CardHeader>
          <CardContent>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                alert.put(`${base}/alert`, { preserveScroll: true });
              }}
              className="flex flex-col gap-3 sm:flex-row sm:items-end"
            >
              <Field
                label={__('Alert below (credits)')}
                error={alert.errors.low_balance}
                className="sm:w-56"
              >
                <Input
                  type="number"
                  min={0}
                  value={alert.data.low_balance}
                  onChange={(e) => alert.setData('low_balance', Number(e.target.value))}
                />
              </Field>
              <Button type="submit" loading={alert.processing}>
                {__('Save')}
              </Button>
            </form>
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}
