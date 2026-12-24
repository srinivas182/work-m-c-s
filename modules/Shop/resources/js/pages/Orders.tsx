import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/design-system/components/button';
import { Badge } from '@/design-system/components/badge';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { BarChart } from '@/components/charts';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import AppShell from '@/layouts/AppShell';
import { ShoppingBag } from 'lucide-react';
import { __, money } from '@/i18n';

export const STATUS: Record<string, string> = {
  awaiting_payment: 'Awaiting payment',
  paid: 'Paid',
  packed: 'Packed',
  ready: 'Ready for collection',
  out_for_delivery: 'On its way',
  done: 'Done',
  cancelled: 'Cancelled',
  expired: 'Expired',
};
export const rand = (c: number) => money(c); // the business's currency (25.1b)

interface Row {
  id: string;
  number: number;
  customer: string;
  total_cents: number;
  status: string;
  payment: string;
  fulfilment: string;
  placed: string;
  branch: string | null;
  next?: { to: string; label: string }[];
}

const TABS: [string, string][] = [
  ['board', 'Board'],
  ['todo', 'To do'],
  ['awaiting', 'Awaiting payment'],
  ['sent', 'Ready / on its way'],
  ['done', 'Done'],
  ['cancelled', 'Cancelled'],
  ['all', 'All'],
];

export default function Orders({
  show,
  counts,
  orders,
  days = [],
}: {
  show: string;
  counts: Record<string, number>;
  orders: Row[];
  days?: { label: string; orders: number; cents: number }[];
}) {
  const base = window.location.pathname.replace(/\/$/, '');
  const week = days.slice(-7);
  const before = days.slice(0, 7);
  const sum = (d: typeof days, f: (x: (typeof days)[number]) => number) =>
    d.reduce((a, x) => a + f(x), 0);
  const weekCents = sum(week, (d) => d.cents);
  const beforeCents = sum(before, (d) => d.cents);
  return (
    <AppShell title={__('Orders')}>
      <Head title={__('Orders')} />
      <div className="grid max-w-5xl gap-6">
        <PageHeader
          title={__('Orders')}
          description={__(
            'Orders from your website. Card payments are confirmed automatically; mark EFT orders paid when the money arrives.',
          )}
        />
        {/* 126.3: what needs doing and how the week went, before the board. */}
        <KeyNumbers
          items={[
            {
              label: __('To pack or hand over'),
              value: String(counts.todo ?? 0),
              tone: (counts.todo ?? 0) > 0 ? 'warning' : undefined,
              href: `${base}?show=todo`,
              active: show === 'todo',
            },
            {
              label: __('Awaiting payment'),
              value: String(counts.awaiting ?? 0),
              href: `${base}?show=awaiting`,
              active: show === 'awaiting',
            },
            {
              label: __('On their way or ready'),
              value: String(counts.sent ?? 0),
              href: `${base}?show=sent`,
              active: show === 'sent',
            },
            {
              label: __('Sales, last 7 days'),
              value: rand(weekCents),
              change:
                beforeCents > 0
                  ? Math.round(((weekCents - beforeCents) / beforeCents) * 100)
                  : null,
              hint: __(':n orders', { n: sum(week, (d) => d.orders) }),
            },
          ]}
        />
        {days.some((d) => d.orders > 0) && (
          <section aria-labelledby="orders-days" className="grid gap-2">
            <h2 id="orders-days" className="text-sm font-medium">
              {__('Paid orders, the last 14 days')}
            </h2>
            <BarChart
              title={__('Paid orders, the last 14 days')}
              points={days.map((d) => ({ label: d.label, value: d.orders }))}
              format={(v) => String(v)}
              height={90}
            />
          </section>
        )}
        <nav aria-label={__('Show orders')} className="flex flex-wrap gap-2">
          {TABS.map(([key, label]) => (
            <Link
              key={key}
              href={`${base}?show=${key}`}
              aria-current={show === key ? 'page' : undefined}
              className={`rounded-full border px-3 py-1 text-sm ${show === key ? 'border-primary bg-primary text-primary-fg' : 'border-border'}`}
            >
              {label}
              {counts[key] !== undefined ? ` (${counts[key]})` : ''}
            </Link>
          ))}
        </nav>
        {show === 'board' ? (
          <Board orders={orders} base={base} />
        ) : orders.length === 0 ? (
          <EmptyState
            icon={ShoppingBag}
            title={__('No orders here')}
            description={__('Orders appear as soon as customers place them on your website.')}
          />
        ) : (
          <ul className="grid gap-2" aria-label={__('Orders')}>
            {orders.map((o) => (
              <li key={o.id}>
                <Link
                  href={`${base}/${o.id}`}
                  className="border-border hover:bg-surface flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3"
                >
                  <span>
                    <strong>#{o.number}</strong> · {o.customer} · {o.placed}
                    {o.branch ? ` · ${o.branch}` : ''}
                  </span>
                  <span className="flex items-center gap-2 text-sm">
                    {rand(o.total_cents)} · {o.payment === 'card' ? 'Card' : 'EFT'} ·{' '}
                    {o.fulfilment === 'delivery' ? 'Delivery' : 'Collection'}
                    <Badge
                      tone={
                        o.status === 'awaiting_payment'
                          ? 'warning'
                          : ['cancelled', 'expired'].includes(o.status)
                            ? 'neutral'
                            : 'success'
                      }
                    >
                      {STATUS[o.status] ?? o.status}
                    </Badge>
                  </span>
                </Link>
              </li>
            ))}
          </ul>
        )}
      </div>
    </AppShell>
  );
}

/** Sprint 117.4: the board's columns, left to right as an order moves. */
const COLUMNS: { key: string; title: string; statuses: string[]; hint: string }[] = [
  {
    key: 'awaiting',
    title: 'Awaiting payment',
    statuses: ['awaiting_payment'],
    hint: 'Card orders move on by themselves; mark EFT orders when the money arrives.',
  },
  { key: 'pack', title: 'To pack', statuses: ['paid'], hint: 'Paid — get these ready.' },
  { key: 'packed', title: 'Packed', statuses: ['packed'], hint: 'Ready to hand over or send.' },
  {
    key: 'sent',
    title: 'Ready / on its way',
    statuses: ['ready', 'out_for_delivery'],
    hint: 'The customer has been told.',
  },
  { key: 'done', title: 'Done', statuses: ['done'], hint: 'The last two days.' },
];

/**
 * Sprint 117.4: every open order on one board — each card shows who, what it's worth and how it goes out, with the
 * next step as one button (moving to Ready or On its way tells the customer). Columns scroll sideways on phones.
 */
function Board({ orders, base }: { orders: Row[]; base: string }) {
  const [busy, setBusy] = useState<string | null>(null);
  if (orders.length === 0) {
    return (
      <EmptyState
        icon={ShoppingBag}
        title={__('No open orders')}
        description={__('Orders appear here as soon as customers place them on your website.')}
      />
    );
  }
  const move = (o: Row, to: string) =>
    router.post(
      `${base}/${o.id}/advance`,
      { to },
      { preserveScroll: true, onStart: () => setBusy(o.id), onFinish: () => setBusy(null) },
    );
  return (
    <div className="-mx-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:px-0">
      <div className="grid min-w-[56rem] grid-cols-5 gap-3">
        {COLUMNS.map((c) => {
          const cards = orders.filter((o) => c.statuses.includes(o.status));
          return (
            <section
              key={c.key}
              aria-labelledby={`col-${c.key}`}
              className="bg-surface-sunken grid content-start gap-2 rounded-lg p-2"
            >
              <header className="px-1">
                <h2 id={`col-${c.key}`} className="text-sm font-semibold">
                  {__(c.title)} <span className="text-fg-muted">({cards.length})</span>
                </h2>
                <p className="text-fg-muted text-xs">{__(c.hint)}</p>
              </header>
              <ul className="grid gap-2" aria-label={__(c.title)}>
                {cards.map((o) => {
                  const [first] = o.next ?? [];
                  return (
                    <li
                      key={o.id}
                      className="bg-surface border-border grid gap-2 rounded-lg border p-3 text-sm"
                    >
                      <Link href={`${base}/${o.id}`} className="grid gap-0.5 hover:underline">
                        <strong>
                          #{o.number} · {o.customer}
                        </strong>
                        <span className="text-fg-muted">
                          {rand(o.total_cents)} ·{' '}
                          {o.fulfilment === 'delivery' ? __('Delivery') : __('Collection')}
                          {o.branch ? ` · ${o.branch}` : ''}
                        </span>
                        <span className="text-fg-muted text-xs">{o.placed}</span>
                      </Link>
                      {first && (
                        <Button
                          size="sm"
                          variant={c.key === 'awaiting' ? 'secondary' : 'primary'}
                          disabled={busy !== null}
                          loading={busy === o.id}
                          onClick={() => move(o, first.to)}
                          aria-label={`${first.label}: #${o.number}`}
                        >
                          {first.label}
                        </Button>
                      )}
                    </li>
                  );
                })}
              </ul>
            </section>
          );
        })}
      </div>
    </div>
  );
}
