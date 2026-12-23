import { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/design-system/components/button';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { PageHeader } from '@/design-system/components/feedback';
import AppShell from '@/layouts/AppShell';
import { type Method, MethodCard } from '../components/MethodCard';
import { __ } from '@/i18n';

export default function PaymentSettings({
  methods,
  branches,
  refundDays,
}: {
  methods: Method[];
  branches: { id: string; name: string }[];
  refundDays: number;
}) {
  const base = window.location.pathname.replace(/\/$/, '');
  const [branch, setBranch] = useState<string>('');
  // Sprint 116.2: the three most owners need first (bank transfer, Yoco, Paystack); the rest folded away.
  const usable = methods.filter((m) => m.allowed !== false);
  const rank = (m: Method) =>
    STARTERS.includes(m.provider) ? STARTERS.indexOf(m.provider) : STARTERS.length;
  const first = usable
    .filter((m) => STARTERS.includes(m.provider) || isOn(m))
    .sort((a, b) => rank(a) - rank(b));
  const more = usable.filter((m) => !first.includes(m));
  const anyOn = methods.some(isOn);
  const [showMore, setShowMore] = useState(() =>
    usable.some((m) => !STARTERS.includes(m.provider) && isOn(m)),
  );
  return (
    <AppShell title={__('How customers pay')}>
      <Head title={__('How customers pay')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('How customers pay')}
          description={__(
            'How customers pay you — for orders, deposits and classes. The money goes straight to your own account; WURK takes nothing. Try each method in test mode first.',
          )}
        />
        {branches.length > 1 && (
          <div className="grid gap-2">
            <label className="flex flex-wrap items-center gap-2 text-sm font-medium">
              {__('Accounts for')}
              <select
                className="border-border bg-bg h-10 rounded-md border px-3"
                value={branch}
                onChange={(e) => setBranch(e.target.value)}
              >
                <option value="">{__('The whole business')}</option>
                {branches.map((b) => (
                  <option key={b.id} value={b.id}>
                    {b.name}
                  </option>
                ))}
              </select>
            </label>
            {branch && (
              <p className="text-fg-muted text-sm">
                {__('A method this branch doesn’t have its own account for uses the business’s.')}
              </p>
            )}
          </div>
        )}
        {/* 126.1: what's switched on, at a glance; each one jumps to its card. */}
        {anyOn && (
          <ul aria-label={__('Your payment methods')} className="flex flex-wrap gap-2 text-sm">
            {first.map((m) => (
              <li key={m.provider}>
                <a
                  href={`#method-${m.provider}`}
                  className="border-border bg-surface hover:border-border-strong inline-flex items-center gap-2 rounded-full border px-3 py-1.5 font-medium"
                >
                  <span
                    aria-hidden
                    className={`size-2 rounded-full ${
                      !isOn(m)
                        ? 'bg-neutral-8'
                        : m.account?.mode === 'test'
                          ? 'bg-warning-9'
                          : 'bg-success-9'
                    }`}
                  />
                  {m.name}
                  <span className="text-fg-muted font-normal">
                    {!isOn(m)
                      ? __('Off')
                      : m.account?.mode === 'test'
                        ? __('Test mode')
                        : __('Taking payments')}
                  </span>
                </a>
              </li>
            ))}
            <li>
              <a
                href="#refunds-title"
                className="border-border bg-surface hover:border-border-strong inline-flex rounded-full border px-3 py-1.5 font-medium"
              >
                {refundDays === 0
                  ? __('No refunds')
                  : __('Refunds window: :n days', { n: refundDays })}
              </a>
            </li>
          </ul>
        )}
        {!anyOn && <GetPaidGuide methods={methods} />}
        {first.map((m) => (
          <div key={`${m.provider}-${branch}`} id={`method-${m.provider}`} className="scroll-mt-24">
            <MethodCard m={m} base={base} branch={branch || null} />
          </div>
        ))}
        {more.length > 0 && (
          // Not a <details>: cards inside a closed one aren't drawn, so their transitions never finish (and screen
          // readers can't reach them either). The others appear only when asked for.
          <section
            aria-labelledby="more-ways"
            className="border-border grid gap-4 rounded-lg border p-4"
          >
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div>
                <h2 id="more-ways" className="font-medium">
                  {__('More ways to get paid (:n)', { n: more.length })}
                </h2>
                <p className="text-fg-muted text-sm">
                  {__(
                    'Other payment companies and mobile money — only if you or your customers already use them.',
                  )}
                </p>
              </div>
              <Button
                variant="secondary"
                size="sm"
                aria-expanded={showMore}
                onClick={() => setShowMore((v) => !v)}
              >
                {showMore ? __('Hide') : __('Show them')}
              </Button>
            </div>
            {showMore &&
              more.map((m) => (
                <div
                  key={`${m.provider}-${branch}`}
                  id={`method-${m.provider}`}
                  className="scroll-mt-24"
                >
                  <MethodCard m={m} base={base} branch={branch || null} />
                </div>
              ))}
          </section>
        )}
        <RefundWindowCard days={refundDays} base={base} />
      </div>
    </AppShell>
  );
}

const STARTERS: Method['provider'][] = ['eft', 'yoco', 'paystack'];
const isOn = (m: Method) =>
  Boolean(m.account?.active) || Object.values(m.branches ?? {}).some((a) => a?.active);

/**
 * Sprint 116.2: nothing set up yet — which to choose, in plain words, each opening its card below. Bank transfer works
 * today with no sign-up; cards need a free account with the payment company and one key copied from it.
 */
function GetPaidGuide({ methods }: { methods: Method[] }) {
  const has = (p: Method['provider']) =>
    methods.some((m) => m.provider === p && m.allowed !== false);
  const options = [
    has('eft') && {
      p: 'eft',
      title: __('Start today: bank transfer (EFT)'),
      body: __(
        'Add your bank details. Customers pay into your account; you mark the order or deposit paid when it arrives. No sign-up, no fees from WURK.',
      ),
    },
    has('yoco') && {
      p: 'yoco',
      title: __('Cards with Yoco'),
      body: __(
        'Good if you already have a Yoco card machine. In your Yoco Business Portal, find your online payments (API) keys, copy the secret key and paste it here.',
      ),
    },
    has('paystack') && {
      p: 'paystack',
      title: __('Cards, EFT and more with Paystack'),
      body: __(
        'Sign up free at Paystack, then copy your secret key from Settings → API Keys & Webhooks in your Paystack dashboard and paste it here. Paystack also offers instant EFT and other ways to pay.',
      ),
    },
  ].filter(Boolean) as { p: string; title: string; body: string }[];
  if (options.length === 0) return null;
  return (
    <section aria-labelledby="get-paid" className="bg-brand-3 grid gap-4 rounded-lg p-4">
      <div>
        <h2 id="get-paid" className="text-lg font-semibold">
          {__('Choose how you get paid')}
        </h2>
        <p className="text-fg-muted text-sm">
          {__(
            'Most businesses start with bank transfer and add cards later. Try a card method in test mode first — no real money moves.',
          )}
        </p>
      </div>
      <ol className="grid gap-3 sm:grid-cols-3">
        {options.map((o) => (
          <li
            key={o.p}
            className="bg-surface border-border grid content-between gap-3 rounded-lg border p-3"
          >
            <div>
              <p className="font-medium">{o.title}</p>
              <p className="text-fg-muted mt-1 text-sm">{o.body}</p>
            </div>
            <Button size="sm" variant={o.p === 'eft' ? 'primary' : 'secondary'} asChild>
              <a href={`#method-${o.p}`}>
                {o.p === 'eft' ? __('Add my bank details') : __('Set it up')}
              </a>
            </Button>
          </li>
        ))}
      </ol>
    </section>
  );
}

/** Refunds and returns: WURK refuses refunds once this closes; referral rewards become available when it does. */
function RefundWindowCard({ days, base }: { days: number; base: string }) {
  const form = useForm<{ days: number | '' }>({ days });
  return (
    <section
      aria-labelledby="refunds-title"
      className="border-border grid gap-3 rounded-lg border p-4"
    >
      <h2 id="refunds-title" className="text-lg font-semibold">
        {__('Refunds and returns')}
      </h2>
      <p className="text-fg-muted text-sm">
        {__(
          'How long after payment you accept refunds (for bookings: after the appointment). After this, refunds can’t be made in WURK, and referral rewards become available to spend. Use 0 for no refunds — rewards are then available straight away.',
        )}
      </p>
      <form
        aria-label={__('Refunds and returns')}
        className="flex flex-wrap items-end gap-3"
        onSubmit={(e) => {
          e.preventDefault();
          form.put(`${base}/refunds`, { preserveScroll: true });
        }}
      >
        <Field label={__('Refunds accepted for (days)')} error={form.errors.days}>
          <Input
            type="number"
            inputMode="numeric"
            min="0"
            max="365"
            value={form.data.days}
            onChange={(e) =>
              form.setData('days', e.target.value === '' ? '' : Number(e.target.value))
            }
          />
        </Field>
        <Button type="submit" loading={form.processing}>
          {__('Save')}
        </Button>
      </form>
    </section>
  );
}
