import { Head, Link } from '@inertiajs/react';
import { ShoppingBag } from 'lucide-react';
import { Badge } from '@/design-system/components/badge';
import { Card, CardContent } from '@/design-system/components/card';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/design-system/components/table';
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

/** HQ (124.5): every business that sells, the last 30 days. */
export default function ShopsOverview({ rows, totals }: Props) {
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
        <div className="grid gap-4 sm:grid-cols-4">
          {[
            ['Shops selling', String(totals.shops)],
            ['Sales', moneyShort(totals.revenue_cents)],
            ['Paid orders', String(totals.paid)],
            ['Brought back by cart reminders', moneyShort(totals.recovered_cents)],
          ].map(([label, value]) => (
            <Card key={label}>
              <CardContent className="grid gap-1 pt-6">
                <p className="text-fg-muted text-sm">{__(label as string)}</p>
                <p className="font-display text-2xl font-bold">{value}</p>
              </CardContent>
            </Card>
          ))}
        </div>
        {rows.length === 0 ? (
          <EmptyState
            icon={ShoppingBag}
            title={__('No shops yet')}
            description={__('Businesses appear here once they can sell online.')}
          />
        ) : (
          <Table label={__('Shops')}>
            <TableHeader>
              <TableRow>
                <TableHead>{__('Business')}</TableHead>
                <TableHead className="text-right">{__('Views')}</TableHead>
                <TableHead className="text-right">{__('Checkouts')}</TableHead>
                <TableHead className="text-right">{__('Paid')}</TableHead>
                <TableHead className="text-right">{__('Sales')}</TableHead>
                <TableHead className="text-right">{__('Views → paid')}</TableHead>
                <TableHead className="text-right">{__('Brought back')}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {rows.map((r) => (
                <TableRow key={r.id}>
                  <TableCell className="font-medium">
                    <Link
                      href={`/businesses/${r.id}`}
                      className="underline-offset-4 hover:underline"
                    >
                      {r.name}
                    </Link>
                    {r.views >= 50 && r.paid === 0 && (
                      <Badge tone="warning" dot className="ml-2">
                        {__('Needs help')}
                      </Badge>
                    )}
                  </TableCell>
                  <TableCell className="text-right tabular-nums">{r.views}</TableCell>
                  <TableCell className="text-right tabular-nums">{r.checkouts}</TableCell>
                  <TableCell className="text-right tabular-nums">{r.paid}</TableCell>
                  <TableCell className="text-right tabular-nums">
                    {moneyShort(r.revenue_cents)}
                  </TableCell>
                  <TableCell className="text-right tabular-nums">
                    {r.conversion === null ? '—' : `${r.conversion}%`}
                  </TableCell>
                  <TableCell className="text-right tabular-nums">
                    {moneyShort(r.recovered_cents)}
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        )}
      </div>
    </AppShell>
  );
}
