import { Head, router } from '@inertiajs/react';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { PageHeader } from '@/design-system/components/feedback';
import { PairBars, RankBars, ShareBar } from '@/components/charts';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import AppShell from '@/layouts/AppShell';
import { rand } from '@/lib/money';
import { __, moneyShort } from '@/i18n';

interface Props {
  period: string;
  periods: Record<string, string>;
  cost: {
    sales_cents: number;
    cashback_cents: number;
    referral_cents: number;
    months: {
      month: string;
      sales_cents: number;
      cashback_cents: number;
      referral_cents: number;
    }[];
  };
  top: { name: string; earned_cents: number; brought: number }[];
  liability: {
    wallets_cents: number;
    pending_cents: number;
    payouts_waiting_cents: number;
    expiring_30_days_cents: number;
  };
  payouts: { paid: number; paid_cents: number; declined: number };
}

const monthLabel = (ym: string) =>
  new Date(`${ym}-01T00:00:00`).toLocaleDateString('en-ZA', { month: 'short' });
const share = (part: number, of: number) => (of > 0 ? `${((part / of) * 100).toFixed(1)}%` : '—');

/** Customers → Partner reports. */
export default function Reports({ period, periods, cost, top, liability, payouts }: Props) {
  const base = window.location.pathname.replace(/\/$/, '');
  const total = cost.cashback_cents + cost.referral_cents;
  return (
    <AppShell title={__('Partner reports')}>
      <Head title={__('Partner reports')} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          title={__('Partner reports')}
          description={__(
            'What your referral programme brings in, what it costs, and what you owe in wallets.',
          )}
        />
        <label className="flex items-center gap-2 text-sm">
          {__('Period')}
          <select
            className="border-border bg-bg h-10 rounded-md border px-3"
            value={period}
            onChange={(e) => router.get(base, { period: e.target.value }, { preserveScroll: true })}
          >
            {Object.entries(periods).map(([k, label]) => (
              <option key={k} value={k}>
                {label}
              </option>
            ))}
          </select>
        </label>

        {/* 126.2: the four answers first, then each as a chart instead of sentences of sums. */}
        <KeyNumbers
          items={[
            { label: __('Sales to referred customers'), value: rand(cost.sales_cents) },
            {
              label: __('Rewards given'),
              value: rand(total),
              hint: __(':share of those sales', { share: share(total, cost.sales_cents) }),
            },
            {
              label: __('Owed in wallets now'),
              value: rand(liability.wallets_cents + liability.pending_cents),
              hint: __(':soon expire in 30 days', { soon: rand(liability.expiring_30_days_cents) }),
            },
            {
              label: __('Payouts this period'),
              value: rand(payouts.paid_cents),
              hint: __(':paid paid · :declined declined', {
                paid: payouts.paid,
                declined: payouts.declined,
              }),
            },
          ]}
        />

        <Card>
          <CardHeader>
            <CardTitle>{__('Referral sales and what they cost')}</CardTitle>
            <CardDescription>
              {__(':cashback back on own purchases, :referral for referrals.', {
                cashback: rand(cost.cashback_cents),
                referral: rand(cost.referral_cents),
              })}
            </CardDescription>
          </CardHeader>
          <CardContent>
            {cost.months.length === 0 ? (
              <p className="text-fg-muted text-sm">
                {__(
                  'No referral sales in this period yet. When referred customers buy, each month shows here: what they spent next to what you gave back.',
                )}
              </p>
            ) : (
              <PairBars
                title={__('Referral sales and rewards, by month')}
                points={cost.months.map((m) => ({
                  label: monthLabel(m.month),
                  a: m.sales_cents,
                  b: m.cashback_cents + m.referral_cents,
                }))}
                names={[__('Referral sales'), __('Rewards')]}
                format={moneyShort}
              />
            )}
          </CardContent>
        </Card>

        <div className="grid gap-6 md:grid-cols-2">
          <Card>
            <CardHeader>
              <CardTitle>{__('Top referrers')}</CardTitle>
            </CardHeader>
            <CardContent className="text-sm">
              {top.length === 0 ? (
                <p className="text-fg-muted">{__('No referral rewards in this period.')}</p>
              ) : (
                <RankBars
                  title={__('Top referrers')}
                  points={top.map((t) => ({
                    label: `${t.name} · ${t.brought === 1 ? __('1 person') : __(':n people', { n: t.brought })}`,
                    value: t.earned_cents,
                  }))}
                  format={moneyShort}
                />
              )}
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>{__('What you owe in wallets (now)')}</CardTitle>
              <CardDescription>
                {__('Expiring in the next 30 days if unused: :n', {
                  n: rand(liability.expiring_30_days_cents),
                })}
              </CardDescription>
            </CardHeader>
            <CardContent>
              <ShareBar
                title={__('What you owe in wallets (now)')}
                points={[
                  { label: __('Available to spend'), value: liability.wallets_cents },
                  { label: __('On its way (return window)'), value: liability.pending_cents },
                  { label: __('Payouts waiting'), value: liability.payouts_waiting_cents },
                ]}
                format={moneyShort}
              />
            </CardContent>
          </Card>
        </div>
      </div>
    </AppShell>
  );
}
