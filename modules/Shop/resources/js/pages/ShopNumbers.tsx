import { Head } from '@inertiajs/react';
import { Lightbulb } from 'lucide-react';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { PageHeader } from '@/design-system/components/feedback';
import AppShell from '@/layouts/AppShell';
import { __, moneyShort } from '@/i18n';

type Totals = Record<
  'views' | 'adds' | 'checkouts' | 'orders' | 'paid' | 'revenue_cents' | 'recovered_cents',
  number
>;
interface Props {
  report: {
    days: number;
    now: Totals;
    before: Totals;
    products: { product_id: string; name: string; views: number; adds: number; orders: number }[];
    sources: { source: string; visits: number; orders: number; revenue_cents: number }[];
  };
  tips: { kind: string; text: string }[];
}

const SOURCE: Record<string, string> = {
  whatsapp: 'WhatsApp',
  facebook: 'Facebook',
  instagram: 'Instagram',
  google: 'Google',
  tiktok: 'TikTok',
  x: 'X',
  qr: 'QR code',
  email: 'Email',
  sms: 'SMS',
  direct: 'Typed in or a saved link',
  other: 'Other websites',
};

const pct = (a: number, b: number) => (b > 0 ? Math.round((a / b) * 100) : 0);
function Change({ now, before }: { now: number; before: number }) {
  if (before === 0) return null;
  const d = Math.round(((now - before) / before) * 100);
  return (
    <span className={d >= 0 ? 'text-success-11 text-sm' : 'text-danger-11 text-sm'}>
      {d >= 0 ? `▲ ${d}%` : `▼ ${-d}%`}{' '}
      <span className="sr-only">{__('on the 30 days before')}</span>
    </span>
  );
}

/** Sprint 124.4/124.5: how shoppers move through the shop, where buyers come from, and what to fix. */
export default function ShopNumbers({ report, tips }: Props) {
  const n = report.now;
  const steps: [string, keyof Totals][] = [
    ['Looked at a product', 'views'],
    ['Added to cart', 'adds'],
    ['Started checkout', 'checkouts'],
    ['Ordered', 'orders'],
    ['Paid', 'paid'],
  ];
  const top = Math.max(1, n.views);
  return (
    <AppShell title={__('Shop numbers')}>
      <Head title={__('Shop numbers')} />
      <div className="grid gap-6">
        <PageHeader
          title={__('Shop numbers')}
          description={__(
            'The last 30 days, counted by WURK itself — no trackers, and nothing about who your visitors are. Arrows compare with the 30 days before.',
          )}
        />
        <div className="grid gap-4 sm:grid-cols-4">
          {[
            ['Sales', moneyShort(n.revenue_cents), n.revenue_cents, report.before.revenue_cents],
            ['Paid orders', String(n.paid), n.paid, report.before.paid],
            ['Average order', moneyShort(n.paid ? Math.round(n.revenue_cents / n.paid) : 0), 0, 0],
            ['Brought back by reminders', moneyShort(n.recovered_cents), 0, 0],
          ].map(([label, value, a, b]) => (
            <Card key={label as string}>
              <CardContent className="grid gap-1 pt-6">
                <p className="text-fg-muted text-sm">{__(label as string)}</p>
                <p className="font-display text-2xl font-bold">{value}</p>
                <Change now={a as number} before={b as number} />
              </CardContent>
            </Card>
          ))}
        </div>

        <Card>
          <CardHeader>
            <CardTitle>{__('From looking to paying')}</CardTitle>
            <CardDescription>
              {`${pct(n.paid, n.views)}% of product views became a paid order.`}
            </CardDescription>
          </CardHeader>
          <CardContent>
            <ol className="grid gap-3">
              {steps.map(([label, key], i) => {
                const before = steps[i - 1];
                const prev = before ? n[before[1]] : null;
                return (
                  <li key={key} className="grid gap-1">
                    <div className="flex items-baseline justify-between text-sm">
                      <span className="font-medium">{__(label)}</span>
                      <span className="tabular-nums">
                        {n[key]}
                        {prev !== null && prev > 0 && (
                          <span className="text-fg-muted">{` · ${pct(n[key], prev)}% of the step before`}</span>
                        )}
                      </span>
                    </div>
                    <div className="bg-neutral-3 h-3 overflow-hidden rounded-full" aria-hidden>
                      <div
                        className="bg-primary h-full rounded-full"
                        style={{ width: `${Math.max(2, (n[key] / top) * 100)}%` }}
                      />
                    </div>
                  </li>
                );
              })}
            </ol>
          </CardContent>
        </Card>

        {tips.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('What to fix')}</CardTitle>
            </CardHeader>
            <CardContent>
              <ul className="grid gap-3">
                {tips.map((t) => (
                  <li key={t.text} className="flex gap-3 text-sm">
                    <Lightbulb className="text-warning-11 mt-0.5 size-4 shrink-0" aria-hidden />
                    {t.text}
                  </li>
                ))}
              </ul>
            </CardContent>
          </Card>
        )}

        <div className="grid gap-6 lg:grid-cols-2">
          <Card>
            <CardHeader>
              <CardTitle>{__('Where buyers come from')}</CardTitle>
              <CardDescription>
                {__('Share products from the Products list — WhatsApp shares are counted here.')}
              </CardDescription>
            </CardHeader>
            <CardContent>
              {report.sources.length === 0 ? (
                <p className="text-fg-muted text-sm">{__('No visits counted yet.')}</p>
              ) : (
                <table className="w-full text-sm">
                  <thead>
                    <tr className="text-fg-muted text-left">
                      <th className="py-1 font-medium">{__('Source')}</th>
                      <th className="py-1 text-right font-medium">{__('Visits')}</th>
                      <th className="py-1 text-right font-medium">{__('Orders')}</th>
                      <th className="py-1 text-right font-medium">{__('Sales')}</th>
                    </tr>
                  </thead>
                  <tbody>
                    {report.sources.map((s) => (
                      <tr key={s.source} className="border-border border-t">
                        <td className="py-2">{SOURCE[s.source] ?? s.source}</td>
                        <td className="py-2 text-right tabular-nums">{s.visits}</td>
                        <td className="py-2 text-right tabular-nums">{s.orders}</td>
                        <td className="py-2 text-right tabular-nums">
                          {moneyShort(s.revenue_cents)}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              )}
            </CardContent>
          </Card>
          <Card>
            <CardHeader>
              <CardTitle>{__('Products')}</CardTitle>
              <CardDescription>{__('Most looked at first.')}</CardDescription>
            </CardHeader>
            <CardContent>
              {report.products.length === 0 ? (
                <p className="text-fg-muted text-sm">{__('No product views counted yet.')}</p>
              ) : (
                <table className="w-full text-sm">
                  <thead>
                    <tr className="text-fg-muted text-left">
                      <th className="py-1 font-medium">{__('Product')}</th>
                      <th className="py-1 text-right font-medium">{__('Views')}</th>
                      <th className="py-1 text-right font-medium">{__('Added')}</th>
                      <th className="py-1 text-right font-medium">{__('Ordered')}</th>
                    </tr>
                  </thead>
                  <tbody>
                    {report.products.slice(0, 15).map((p) => (
                      <tr key={p.product_id} className="border-border border-t">
                        <td className="py-2">{p.name}</td>
                        <td className="py-2 text-right tabular-nums">{p.views}</td>
                        <td className="py-2 text-right tabular-nums">{p.adds}</td>
                        <td className="py-2 text-right tabular-nums">{p.orders}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              )}
            </CardContent>
          </Card>
        </div>
      </div>
    </AppShell>
  );
}
