import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { RankBars } from '@/components/charts';
import { DataTable } from '@/components/page-kit/DataTable';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import AppShell from '@/layouts/AppShell';
import { __, money, moneyShort } from '@/i18n';

interface Row {
  member_id: string;
  name: string;
  hours: number;
  services_cents: number;
  products_cents: number;
  commission_cents: number;
  tips_cents: number;
  earned_cents: number;
  services_bp: number;
  products_bp: number;
}
interface Props {
  month: { value: string; label: string; previous: string; next: string };
  rows: Row[];
  totals: {
    services_cents: number;
    products_cents: number;
    commission_cents: number;
    tips_cents: number;
  };
  members: { id: string; name: string }[];
}

const base = () => '/' + window.location.pathname.split('/')[1] + '/shifts';

function Rate({ row }: { row: Row }) {
  const [services, setServices] = useState(String(row.services_bp / 100));
  const [products, setProducts] = useState(String(row.products_bp / 100));
  return (
    <form
      className="flex flex-wrap items-end gap-2"
      onSubmit={(e) => {
        e.preventDefault();
        router.put(
          `${base()}/rates/${row.member_id}`,
          { services, products },
          { preserveScroll: true },
        );
      }}
    >
      <Field label={`${__('Services %')}: ${row.name}`}>
        <Input
          inputMode="decimal"
          className="w-24"
          value={services}
          onChange={(e) => setServices(e.target.value)}
        />
      </Field>
      <Field label={`${__('Products %')}: ${row.name}`}>
        <Input
          inputMode="decimal"
          className="w-24"
          value={products}
          onChange={(e) => setProducts(e.target.value)}
        />
      </Field>
      <Button type="submit" size="sm" variant="secondary">
        {__('Save')}
      </Button>
    </form>
  );
}

/**
 * Settings → Team earnings (Sprint 26.4): what each person earned this month — hours clocked, services done, products
 * sold, commission at their rates, and tips — to export for the bookkeeper. Not payroll: no PAYE or UIF.
 */
export default function Earnings({ month, rows, totals, members }: Props) {
  const tip = useForm({ member_id: members[0]?.id ?? '', amount: '' });
  return (
    <AppShell title={__('Team earnings')}>
      <Head title={__('Team earnings')} />
      <div className="grid gap-6">
        <PageHeader
          title={__('Team earnings')}
          description={__(
            'Commission and tips for the month. Not payroll: no PAYE, UIF or other deductions.',
          )}
        />
        <Card>
          <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-3">
            <CardTitle>{month.label}</CardTitle>
            <div className="flex flex-wrap gap-2">
              <Button variant="secondary" size="sm" asChild>
                <Link href={`${base()}/earnings?month=${month.previous}`}>
                  {__('Previous month')}
                </Link>
              </Button>
              <Button variant="secondary" size="sm" asChild>
                <Link href={`${base()}/earnings?month=${month.next}`}>{__('Next month')}</Link>
              </Button>
              <Button size="sm" asChild>
                <a href={`${base()}/earnings/export?month=${month.value}`}>
                  {__('Download spreadsheet')}
                </a>
              </Button>
            </div>
          </CardHeader>
          <CardContent className="grid gap-6">
            {/* 126.2: the month in four numbers, who brought in what, then the sortable table. */}
            <KeyNumbers
              items={[
                {
                  label: __('Sales by the team'),
                  value: moneyShort(totals.services_cents + totals.products_cents),
                  hint: __(':s services · :p products', {
                    s: moneyShort(totals.services_cents),
                    p: moneyShort(totals.products_cents),
                  }),
                },
                { label: __('Commission'), value: moneyShort(totals.commission_cents) },
                { label: __('Tips'), value: moneyShort(totals.tips_cents) },
                {
                  label: __('Hours clocked'),
                  value: String(Math.round(rows.reduce((a, r) => a + r.hours, 0))),
                },
              ]}
            />
            {rows.some((r) => r.services_cents + r.products_cents > 0) && (
              <div className="grid gap-2">
                <h3 className="text-sm font-medium">{__('Who brought in the most')}</h3>
                <RankBars
                  title={__('Who brought in the most')}
                  points={[...rows]
                    .sort(
                      (x, y) =>
                        y.services_cents + y.products_cents - (x.services_cents + x.products_cents),
                    )
                    .slice(0, 8)
                    .map((r) => ({ label: r.name, value: r.services_cents + r.products_cents }))}
                  format={moneyShort}
                />
              </div>
            )}
            <DataTable
              label={__('Team earnings for :month', { month: month.label })}
              rows={rows}
              rowKey={(r) => r.member_id}
              initialSort={{ key: 'earned', dir: 'desc' }}
              empty={
                <p className="text-fg-muted text-sm">
                  {__('Nobody on the team has clocked in or sold anything this month yet.')}
                </p>
              }
              columns={[
                {
                  key: 'name',
                  header: __('Team member'),
                  primary: true,
                  sort: (r) => r.name,
                  cell: (r) => r.name,
                },
                {
                  key: 'hours',
                  header: __('Hours'),
                  align: 'right',
                  sort: (r) => r.hours,
                  cell: (r) => r.hours,
                },
                {
                  key: 'services',
                  header: __('Services'),
                  align: 'right',
                  sort: (r) => r.services_cents,
                  cell: (r) => money(r.services_cents),
                },
                {
                  key: 'products',
                  header: __('Products'),
                  align: 'right',
                  sort: (r) => r.products_cents,
                  cell: (r) => money(r.products_cents),
                },
                {
                  key: 'commission',
                  header: __('Commission'),
                  align: 'right',
                  sort: (r) => r.commission_cents,
                  cell: (r) => money(r.commission_cents),
                },
                {
                  key: 'tips',
                  header: __('Tips'),
                  align: 'right',
                  sort: (r) => r.tips_cents,
                  cell: (r) => money(r.tips_cents),
                },
                {
                  key: 'earned',
                  header: __('Earned'),
                  align: 'right',
                  sort: (r) => r.earned_cents,
                  cell: (r) => <strong>{money(r.earned_cents)}</strong>,
                },
              ]}
            />
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>{__('Commission rates')}</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-3">
            {rows.map((r) => (
              <Rate key={r.member_id} row={r} />
            ))}
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>{__('Record a tip')}</CardTitle>
          </CardHeader>
          <CardContent>
            <form
              className="flex flex-wrap items-end gap-3"
              onSubmit={(e) => {
                e.preventDefault();
                tip.post(`${base()}/tips`, {
                  preserveScroll: true,
                  onSuccess: () => tip.reset('amount'),
                });
              }}
            >
              <Field label={__('For')} error={tip.errors.member_id}>
                <select
                  className="border-border bg-surface h-10 rounded-md border px-2"
                  value={tip.data.member_id}
                  onChange={(e) => tip.setData('member_id', e.target.value)}
                >
                  {members.map((m) => (
                    <option key={m.id} value={m.id}>
                      {m.name}
                    </option>
                  ))}
                </select>
              </Field>
              <Field label={__('Amount')} error={tip.errors.amount}>
                <Input
                  inputMode="decimal"
                  className="w-32"
                  value={tip.data.amount}
                  onChange={(e) => tip.setData('amount', e.target.value)}
                />
              </Field>
              <Button type="submit" variant="secondary" disabled={tip.processing}>
                {__('Record')}
              </Button>
            </form>
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}
