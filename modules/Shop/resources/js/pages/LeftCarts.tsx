import { Head, useForm } from '@inertiajs/react';
import { ShoppingCart } from 'lucide-react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __, moneyShort } from '@/i18n';

interface CartRow {
  id: string;
  name: string | null;
  phone: string | null;
  email: boolean;
  items: string[];
  value_cents: number;
  at: string;
  remind: boolean;
  reminders_sent: number;
  ordered: boolean;
  recovered: boolean;
  source: string | null;
}

interface Props {
  carts: CartRow[];
  summary: { left: number; left_cents: number; recovered: number; recovered_cents: number };
  reminders: { on: boolean; coupon_percent: number | null; default_percent: number };
}

const when = (iso: string) =>
  new Date(iso).toLocaleString('en-ZA', {
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
  });

/** Sprint 124.3: carts customers left at checkout, the reminders WURK sent, and who came back. */
export default function LeftCarts({ carts, summary, reminders }: Props) {
  const form = useForm({
    on: reminders.on,
    coupon_percent: reminders.coupon_percent as number | null,
  });
  const whatsapp = (c: CartRow) =>
    `https://wa.me/${(c.phone ?? '').replace(/\D/g, '').replace(/^0/, '27')}?text=${encodeURIComponent(
      `Hi ${c.name ?? ''}, I saw you were looking at ${c.items[0] ?? 'something'} in our shop. Can I help you finish your order?`,
    )}`;
  return (
    <AppShell title={__('Left carts')}>
      <Head title={__('Left carts')} />
      <div className="grid gap-6">
        <PageHeader
          title={__('Left carts')}
          description={__(
            'Customers who started checking out but didn’t order, in the last 30 days. Those who agreed get up to three reminders; you can also message them yourself.',
          )}
        />
        <div className="grid gap-4 sm:grid-cols-2">
          <Card>
            <CardContent className="grid gap-1 pt-6">
              <p className="text-fg-muted text-sm">{__('Left without ordering')}</p>
              <p className="font-display text-3xl font-bold">
                {summary.left} · {moneyShort(summary.left_cents)}
              </p>
            </CardContent>
          </Card>
          <Card>
            <CardContent className="grid gap-1 pt-6">
              <p className="text-fg-muted text-sm">{__('Brought back by reminders')}</p>
              <p className="font-display text-success-11 text-3xl font-bold">
                {summary.recovered} · {moneyShort(summary.recovered_cents)}
              </p>
            </CardContent>
          </Card>
        </div>

        <Card>
          <CardHeader>
            <CardTitle>{__('Cart reminders')}</CardTitle>
            <CardDescription>
              {__(
                'After 1 hour, after 1 day, and after 2 days with a one-off coupon. Only to customers who ticked “Remind me”; they stop as soon as the customer orders or taps “stop”.',
              )}
            </CardDescription>
          </CardHeader>
          <CardContent>
            <form
              className="flex flex-wrap items-end gap-4"
              onSubmit={(e) => {
                e.preventDefault();
                form.put(`${window.location.pathname}/reminders`, { preserveScroll: true });
              }}
            >
              <label className="flex items-center gap-2 text-sm font-medium">
                <input
                  type="checkbox"
                  checked={form.data.on}
                  onChange={(e) => form.setData('on', e.target.checked)}
                />
                {__('Send cart reminders')}
              </label>
              <Field
                label={__('Coupon in the last reminder (%)')}
                hint={`Empty: WURK’s ${reminders.default_percent}%. 0: no coupon.`}
                error={form.errors.coupon_percent}
              >
                <Input
                  type="number"
                  min={0}
                  max={50}
                  className="w-32"
                  value={form.data.coupon_percent ?? ''}
                  onChange={(e) =>
                    form.setData(
                      'coupon_percent',
                      e.target.value === '' ? null : Number(e.target.value),
                    )
                  }
                />
              </Field>
              <Button type="submit" variant="secondary" loading={form.processing}>
                {__('Save')}
              </Button>
            </form>
          </CardContent>
        </Card>

        {carts.length === 0 ? (
          <EmptyState
            icon={ShoppingCart}
            title={__('No left carts')}
            description={__(
              'When a customer starts checking out and doesn’t finish, you’ll see it here.',
            )}
          />
        ) : (
          <ul className="grid gap-3">
            {carts.map((c) => (
              <li
                key={c.id}
                className="border-border bg-surface flex flex-col gap-3 rounded-xl border p-4 sm:flex-row sm:items-center sm:justify-between"
              >
                <div className="grid gap-1">
                  <p className="font-medium">
                    {c.name ?? __('A customer')}{' '}
                    <span className="text-fg-muted font-normal">
                      · {moneyShort(c.value_cents)} · {when(c.at)}
                    </span>
                  </p>
                  <p className="text-fg-muted text-sm">{c.items.join(', ')}</p>
                  <p className="flex flex-wrap gap-2 text-xs">
                    {c.recovered ? (
                      <Badge tone="success" dot>
                        {__('Came back and ordered')}
                      </Badge>
                    ) : c.ordered ? (
                      <Badge tone="success" dot>
                        {__('Ordered')}
                      </Badge>
                    ) : (
                      <Badge tone="warning" dot>
                        {__('Not ordered')}
                      </Badge>
                    )}
                    <Badge tone="neutral">
                      {c.remind
                        ? `${c.reminders_sent} of 3 reminders sent`
                        : __('Didn’t ask for reminders')}
                    </Badge>
                    {c.source && c.source !== 'direct' && <Badge tone="neutral">{c.source}</Badge>}
                  </p>
                </div>
                {!c.ordered && c.phone && (
                  <Button asChild size="sm" variant="secondary">
                    <a href={whatsapp(c)} target="_blank" rel="noopener noreferrer">
                      {__('WhatsApp them')}
                    </a>
                  </Button>
                )}
              </li>
            ))}
          </ul>
        )}
      </div>
    </AppShell>
  );
}
