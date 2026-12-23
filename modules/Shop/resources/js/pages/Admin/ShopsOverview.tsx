import { Head, Link } from '@inertiajs/react';
import { ShoppingBag } from 'lucide-react';
import { Badge } from '@/design-system/components/badge';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { RankBars } from '@/components/charts';
import { DataTable } from '@/components/page-kit/DataTable';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import AppShell from '@/layouts/AppShell';
import { __, moneyShort } from '@/i18n';

interface Row {
  id: string;
  name: string;
  handle: string;
  views: number;
  adds: number;
  checkouts: number;
  orders: number;
  paid: number;
  revenue_cents: number;
  recovered_cents: number;
  conversion: number | null;
}
interface Props {
  rows: Row[];
  totals: {
    shops: number;
    views: number;
    paid: number;
    revenue_cents: number;
    recovered_cents: number;
    checkouts: number;
    orders: number;
  };
}

const needsHelp = (r: Row) => r.views >= 50 && r.paid === 0;

/** HQ (124.5; 126.1 search, sort, filters, paging, phone cards): every business that sells, the last 30 days. */
export default function ShopsOverview({ rows, totals }: Props) {
  const top = [...rows]
    .filter((r) => r.revenue_cents > 0)
    .sort((a, b) => b.revenue_cents - a.revenue_cents)
    .slice(0, 5)
    .map((r) => ({ label: r.name, value: r.revenue_cents }));
  return (
    <AppShell title={__('Shops')}>
      <Head title={__('Shops')} />
      <div className="grid gap-6">
        <PageHeader
          title={__('Shops')}
          description={__(
            'Every business that sells online, the last 30 days (updated hourly). “Needs help” = people look but nobody buys.',
          )}
        />
        <KeyNumbers
          items={[
            { label: __('Shops selling'), value: String(totals.shops) },
            { label: __('Sales'), value: moneyShort(totals.revenue_cents) },
            {
              label: __('Paid orders'),
              value: String(totals.paid),
              hint: __(':n checkouts started', { n: totals.checkouts }),
            },
            {
              label: __('Brought back by cart reminders'),
              value: moneyShort(totals.recovered_cents),
            },
          ]}
        />
        {top.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Top shops by sales')}</CardTitle>
            </CardHeader>
            <CardContent>
              <RankBars title={__('Top shops by sales')} points={top} format={moneyShort} />
            </CardContent>
          </Card>
        )}
        <DataTable
          label={__('Shops')}
          rows={rows}
          rowKey={(r) => r.id}
          search={(r) => `${r.name} ${r.handle}`}
          searchPlaceholder={__('Find a business')}
          filters={[
            { key: 'help', label: __('Needs help'), test: needsHelp },
            { key: 'selling', label: __('Selling'), test: (r) => r.paid > 0 },
          ]}
          initialSort={{ key: 'sales', dir: 'desc' }}
          empty={
            <EmptyState
              icon={ShoppingBag}
              title={__('No shops yet')}
              description={__('Businesses appear here once they can sell online.')}
            />
          }
          columns={[
            {
              key: 'name',
              header: __('Business'),
              primary: true,
              sort: (r) => r.name,
              cell: (r) => (
                <>
                  <Link href={`/businesses/${r.id}`} className="underline-offset-4 hover:underline">
                    {r.name}
                  </Link>
                  {needsHelp(r) && (
                    <Badge tone="warning" dot className="ml-2">
                      {__('Needs help')}
                    </Badge>
                  )}
                </>
              ),
            },
            {
              key: 'views',
              header: __('Views'),
              align: 'right',
              sort: (r) => r.views,
              cell: (r) => r.views,
            },
            {
              key: 'checkouts',
              header: __('Checkouts'),
              align: 'right',
              sort: (r) => r.checkouts,
              cell: (r) => r.checkouts,
            },
            {
              key: 'paid',
              header: __('Paid'),
              align: 'right',
              sort: (r) => r.paid,
              cell: (r) => r.paid,
            },
            {
              key: 'sales',
              header: __('Sales'),
              align: 'right',
              sort: (r) => r.revenue_cents,
              cell: (r) => moneyShort(r.revenue_cents),
            },
            {
              key: 'conversion',
              header: __('Views → paid'),
              align: 'right',
              sort: (r) => r.conversion,
              cell: (r) => (r.conversion === null ? '—' : `${r.conversion}%`),
            },
            {
              key: 'recovered',
              header: __('Brought back'),
              align: 'right',
              sort: (r) => r.recovered_cents,
              cell: (r) => moneyShort(r.recovered_cents),
            },
          ]}
        />
      </div>
    </AppShell>
  );
}
