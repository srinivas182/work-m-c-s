import { Head, router, useForm } from '@inertiajs/react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { Switch } from '@/design-system/components/choice';
import { PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { rand } from '@/lib/money';
import { __ } from '@/i18n';

interface Plan {
  id: string;
  kind: 'membership' | 'pack';
  name: string;
  description: string | null;
  price_cents: number;
  sessions: number | null;
  valid_days: number | null;
  active: boolean;
  url: string;
  members: number;
}

interface Props {
  canTakePayments: boolean;
  settings: { vouchers_on: boolean; amounts: number[] };
  giftUrl: string;
  plans: Plan[];
  // Sprint 111: the names the server sends (the page read "members"/"vouchers", found nothing and went blank).
  regulars_members: {
    id: string;
    name: string;
    phone: string | null;
    plan: string;
    kind: string;
    status: string;
    sessions_left: number | null;
    paid_until: string | null;
  }[];
  gift_vouchers: {
    code: string;
    amount_cents: number;
    balance_cents: number;
    buyer: string;
    for: string | null;
    status: string;
    expires_at: string | null;
  }[];
}

const base = () => '/' + window.location.pathname.split('/')[1] + '/regulars';
const day = (iso: string | null) => (iso ? new Date(iso).toLocaleDateString() : '—');

function NewPlan() {
  const form = useForm({
    kind: 'membership',
    name: '',
    description: '',
    price: '',
    sessions: '',
    valid_days: '90',
    active: true,
  });
  return (
    <form
      className="grid gap-3"
      onSubmit={(e) => {
        e.preventDefault();
        form.post(`${base()}/plans`, { preserveScroll: true, onSuccess: () => form.reset() });
      }}
    >
      <div className="flex gap-4 text-sm">
        {(['membership', 'pack'] as const).map((k) => (
          <label key={k} className="flex items-center gap-2">
            <input
              type="radio"
              checked={form.data.kind === k}
              onChange={() => form.setData('kind', k)}
            />
            {k === 'membership' ? __('Monthly membership') : __('Pack of sessions')}
          </label>
        ))}
      </div>
      <div className="grid gap-3 sm:grid-cols-2">
        <Field label={__('Name')} error={form.errors.name}>
          <Input
            value={form.data.name}
            placeholder={
              form.data.kind === 'pack' ? __('e.g. 10 classes') : __('e.g. Gold membership')
            }
            onChange={(e) => form.setData('name', e.target.value)}
          />
        </Field>
        <Field
          label={form.data.kind === 'pack' ? __('Price (R)') : __('Price a month (R)')}
          error={form.errors.price}
        >
          <Input
            inputMode="decimal"
            value={form.data.price}
            onChange={(e) => form.setData('price', e.target.value)}
          />
        </Field>
        <Field
          label={
            form.data.kind === 'pack'
              ? __('Sessions in the pack')
              : __('Sessions a month (optional)')
          }
          error={form.errors.sessions}
        >
          <Input
            inputMode="numeric"
            value={form.data.sessions}
            onChange={(e) => form.setData('sessions', e.target.value)}
          />
        </Field>
        {form.data.kind === 'pack' && (
          <Field label={__('Use within (days)')} error={form.errors.valid_days}>
            <Input
              inputMode="numeric"
              value={form.data.valid_days}
              onChange={(e) => form.setData('valid_days', e.target.value)}
            />
          </Field>
        )}
      </div>
      <Field label={__('What’s included (optional)')}>
        <Input
          value={form.data.description}
          maxLength={500}
          onChange={(e) => form.setData('description', e.target.value)}
        />
      </Field>
      <Button type="submit" className="w-fit" loading={form.processing}>
        {__('Add')}
      </Button>
    </form>
  );
}

/** Customers → Memberships & vouchers (Sprint 36). */
export default function Regulars({
  canTakePayments,
  settings,
  giftUrl,
  plans,
  regulars_members: members,
  gift_vouchers: vouchers,
}: Props) {
  const s = useForm({
    vouchers_on: settings.vouchers_on,
    amounts: settings.amounts.map((c) => Math.round(c / 100)),
  });
  const redeem = useForm({ code: '', amount: '' });
  return (
    <AppShell title={__('Memberships & vouchers')}>
      <Head title={__('Memberships & vouchers')} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          title={__('Memberships & vouchers')}
          description={__(
            'Money that comes back every month: memberships, packs of sessions and gift vouchers, sold on your website and paid straight into your own account.',
          )}
        />
        {!canTakePayments && (
          <p role="status" className="bg-warning-3 rounded-lg p-3 text-sm">
            {__(
              'Switch on online payments (PayFast or Yoco) in Settings → How customers pay so customers can pay on your website.',
            )}
          </p>
        )}

        <Card>
          <CardHeader>
            <CardTitle>{__('Memberships and packs')}</CardTitle>
            <CardDescription>
              {__(
                'Members get a payment link a few days before each month — no debit order needed. Tick off sessions as they’re used.',
              )}
            </CardDescription>
          </CardHeader>
          <CardContent className="grid gap-4">
            {plans.length > 0 && (
              <ul className="grid gap-2">
                {plans.map((p) => (
                  <li
                    key={p.id}
                    className="border-border flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3"
                  >
                    <span>
                      <span className="font-medium">{p.name}</span>{' '}
                      <span className="text-fg-muted text-sm">
                        {rand(p.price_cents)}
                        {p.kind === 'membership' ? __(' a month') : ''}
                        {p.sessions ? ` · ${p.sessions} ${__('sessions')}` : ''} · {p.members}{' '}
                        {__('members')}
                      </span>
                      <span className="text-fg-muted block text-xs">{p.url}</span>
                    </span>
                    <Button
                      size="sm"
                      variant="ghost"
                      onClick={() => void navigator.clipboard?.writeText(p.url)}
                    >
                      {__('Copy link')}
                    </Button>
                  </li>
                ))}
              </ul>
            )}
            <NewPlan />
          </CardContent>
        </Card>

        {members.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Members')}</CardTitle>
            </CardHeader>
            <CardContent>
              <ul className="divide-border grid divide-y">
                {members.map((m) => (
                  <li key={m.id} className="flex flex-wrap items-center justify-between gap-2 py-3">
                    <span>
                      <span className="font-medium">{m.name}</span>{' '}
                      <span className="text-fg-muted text-sm">· {m.plan}</span>
                      <span className="text-fg-muted block text-sm">
                        {m.sessions_left !== null ? `${m.sessions_left} ${__('left')} · ` : ''}
                        {m.kind === 'pack' ? __('use by') : __('paid until')} {day(m.paid_until)}
                      </span>
                    </span>
                    <span className="flex items-center gap-2">
                      {m.status === 'overdue' && <Badge tone="warning">{__('Not paid')}</Badge>}
                      <Button
                        size="sm"
                        variant="secondary"
                        disabled={m.sessions_left === 0}
                        onClick={() =>
                          router.post(`${base()}/members/${m.id}/use`, {}, { preserveScroll: true })
                        }
                      >
                        {__('Tick off a session')}
                      </Button>
                      <Button
                        size="sm"
                        variant="ghost"
                        onClick={() =>
                          router.post(`${base()}/members/${m.id}/end`, {}, { preserveScroll: true })
                        }
                      >
                        {__('End')}
                      </Button>
                    </span>
                  </li>
                ))}
              </ul>
            </CardContent>
          </Card>
        )}

        <Card>
          <CardHeader>
            <CardTitle>{__('Gift vouchers')}</CardTitle>
            <CardDescription>
              {__(
                'Sold on your website at :url. Valid for 3 years (as the Consumer Protection Act requires) and can be used in parts.',
                {
                  url: giftUrl,
                },
              )}
            </CardDescription>
          </CardHeader>
          <CardContent className="grid gap-5">
            <form
              className="flex flex-wrap items-end gap-3"
              onSubmit={(e) => {
                e.preventDefault();
                s.put(`${base()}/settings`, { preserveScroll: true });
              }}
            >
              <label className="flex items-center gap-2 text-sm">
                <Switch
                  checked={s.data.vouchers_on}
                  onCheckedChange={(v) => s.setData('vouchers_on', v)}
                />
                {__('Sell gift vouchers')}
              </label>
              <Field label={__('Amounts (R, comma-separated)')} error={s.errors.amounts}>
                <Input
                  value={s.data.amounts.join(', ')}
                  onChange={(e) =>
                    s.setData(
                      'amounts',
                      e.target.value
                        .split(',')
                        .map((x) => Number(x.trim()))
                        .filter((n) => n > 0),
                    )
                  }
                />
              </Field>
              <Button type="submit" variant="secondary" loading={s.processing}>
                {__('Save')}
              </Button>
            </form>
            <form
              className="flex flex-wrap items-end gap-3"
              onSubmit={(e) => {
                e.preventDefault();
                redeem.post(`${base()}/vouchers/redeem`, {
                  preserveScroll: true,
                  onSuccess: () => redeem.reset(),
                });
              }}
            >
              <Field label={__('Voucher code')} error={redeem.errors.code}>
                <Input
                  value={redeem.data.code}
                  onChange={(e) => redeem.setData('code', e.target.value.toUpperCase())}
                />
              </Field>
              <Field label={__('Amount to use (R)')} error={redeem.errors.amount}>
                <Input
                  inputMode="decimal"
                  className="w-32"
                  value={redeem.data.amount}
                  onChange={(e) => redeem.setData('amount', e.target.value)}
                />
              </Field>
              <Button type="submit" loading={redeem.processing}>
                {__('Use voucher')}
              </Button>
            </form>
            {vouchers.length > 0 && (
              <ul className="grid gap-1 text-sm">
                {vouchers.map((v) => (
                  <li key={v.code} className="flex flex-wrap justify-between gap-2">
                    <span className="font-mono">{v.code}</span>
                    <span className="text-fg-muted">
                      {rand(v.balance_cents)} / {rand(v.amount_cents)} · {v.buyer}
                      {v.for ? ` → ${v.for}` : ''} · {__('until')} {day(v.expires_at)}
                    </span>
                  </li>
                ))}
              </ul>
            )}
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}
