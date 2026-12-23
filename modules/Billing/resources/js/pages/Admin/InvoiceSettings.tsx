import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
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
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Props {
  issuer: { name: string; address: string; vat_number: string; registration: string };
  placeholder: boolean;
  dunning: {
    retry_days: number[];
    restrict_from_day: number;
    suspend_on_day: number;
    prepaid_grace_days: number;
    eft_grace_days: number;
  };
  refundDays: number;
  trials: { card: boolean; all_features: boolean; one_per_person: boolean };
  /** 124.2: every shop's default coupon in the last cart reminder. */
  cartCouponPercent: number;
  extras: Extras;
}

interface Extras {
  pause_on: boolean;
  pause_rand: number;
  addons: Record<string, number | null>;
  yearly_bonus_site: boolean;
  yearly_bonus_credits: number;
  keep_days: number;
  delete: boolean;
}

const ADDON_NAMES: Record<string, string> = {
  shop: 'Online shop',
  loyalty: 'Loyalty cards',
  marketing: 'Marketing campaigns',
  referrals: 'Referrals',
  'multi-branch': 'More branches',
  shifts: 'Staff shifts',
};

/** Package extras (Sprint 30b): pause, add-ons, the yearly bonus and closed businesses' data. */
function ExtrasSettings({ extras }: { extras: Extras }) {
  const form = useForm(extras);
  const num = (v: string) => (v === '' ? 0 : Number(v));
  return (
    <form
      onSubmit={(e) => {
        e.preventDefault();
        form.put('/billing/extras', { preserveScroll: true });
      }}
    >
      <Card id="extras" className="scroll-mt-24">
        <CardHeader>
          <CardTitle>{__('Package extras')}</CardTitle>
          <CardDescription>
            {__(
              'Prices in rand a month, VAT included. A new price applies to every business with the add-on from its next payment.',
            )}
          </CardDescription>
        </CardHeader>
        <CardContent className="grid gap-5">
          <fieldset className="grid gap-3">
            <legend className="mb-2 font-medium">{__('Pause instead of closing')}</legend>
            <label className="flex items-start gap-3 text-sm">
              <input
                type="checkbox"
                className="mt-1"
                checked={form.data.pause_on}
                onChange={(e) => form.setData('pause_on', e.target.checked)}
              />
              <span>
                {__(
                  'Owners on a monthly package can pause for 1–3 months. Their website and chat stay on; everything else rests.',
                )}
              </span>
            </label>
            <Field label={__('Pause price a month (R)')} error={form.errors.pause_rand}>
              <Input
                type="number"
                min={0}
                className="w-32"
                value={form.data.pause_rand}
                onChange={(e) => form.setData('pause_rand', num(e.target.value))}
              />
            </Field>
          </fieldset>
          <fieldset className="grid gap-3">
            <legend className="mb-2 font-medium">{__('Add-ons')}</legend>
            <p className="text-fg-muted text-sm">
              {__(
                'One feature added to a package that doesn’t include it. Leave a price empty to stop selling it.',
              )}
            </p>
            <div className="grid gap-3 sm:grid-cols-2">
              {Object.keys(form.data.addons).map((m) => (
                <Field key={m} label={`${__(ADDON_NAMES[m] ?? m)} (R)`}>
                  <Input
                    type="number"
                    min={1}
                    className="w-32"
                    value={form.data.addons[m] ?? ''}
                    onChange={(e) =>
                      form.setData('addons', {
                        ...form.data.addons,
                        [m]: e.target.value === '' ? null : Number(e.target.value),
                      })
                    }
                  />
                </Field>
              ))}
            </div>
          </fieldset>
          <label className="flex items-start gap-3 text-sm">
            <input
              type="checkbox"
              className="mt-1"
              checked={form.data.yearly_bonus_site}
              onChange={(e) => form.setData('yearly_bonus_site', e.target.checked)}
            />
            <span>
              <span className="font-medium">
                {__('Yearly bonus: a free .co.za domain and a website built by WURK')}
              </span>
              <span className="text-fg-muted block">
                {__('After each yearly payment the owner chooses a name; requests wait in')}{' '}
                <a className="text-link underline" href="/billing/bonuses">
                  {__('Yearly bonuses')}
                </a>
                .
              </span>
            </span>
          </label>
          <Field
            label={__('Bonus AI credits with every yearly payment')}
            error={form.errors.yearly_bonus_credits}
          >
            <Input
              type="number"
              min={0}
              className="w-32"
              value={form.data.yearly_bonus_credits}
              onChange={(e) => form.setData('yearly_bonus_credits', num(e.target.value))}
            />
          </Field>
          <fieldset className="grid gap-3">
            <legend className="mb-2 font-medium">{__('Closed businesses’ data')}</legend>
            <Field label={__('Keep it for (days)')} error={form.errors.keep_days}>
              <Input
                type="number"
                min={30}
                className="w-32"
                value={form.data.keep_days}
                onChange={(e) => form.setData('keep_days', num(e.target.value))}
              />
            </Field>
            <label className="flex items-start gap-3 text-sm">
              <input
                type="checkbox"
                className="mt-1"
                checked={form.data.delete}
                onChange={(e) => form.setData('delete', e.target.checked)}
              />
              <span>
                <span className="font-medium">{__('Remove it for good after that')}</span>
                <span className="text-fg-muted block">
                  {__(
                    'Owners are emailed a week before, with how to download it or start again. Removed data can’t be brought back. Switch off to keep it until someone removes it.',
                  )}
                </span>
              </span>
            </label>
          </fieldset>
          <Button type="submit" variant="secondary" className="w-fit" loading={form.processing}>
            {__('Save package extras')}
          </Button>
        </CardContent>
      </Card>
    </form>
  );
}

/** Trials (Sprint 30): a card at the start, and every feature while trying. */
function TrialSettings({ trials }: { trials: Props['trials'] }) {
  const form = useForm(trials);
  return (
    <form
      onSubmit={(e) => {
        e.preventDefault();
        form.put('/billing/trials', { preserveScroll: true });
      }}
    >
      <Card id="trials" className="scroll-mt-24">
        <CardHeader>
          <CardTitle>{__('Free trials')}</CardTitle>
          <CardDescription>
            {__('For new sign-ups. Businesses already on a trial keep what they started with.')}
          </CardDescription>
        </CardHeader>
        <CardContent className="grid gap-3">
          <label className="flex items-start gap-3 text-sm">
            <input
              type="checkbox"
              className="mt-1"
              checked={form.data.card}
              onChange={(e) => form.setData('card', e.target.checked)}
            />
            <span>
              <span className="font-medium">{__('Ask for a card when a trial starts')}</span>
              <span className="text-fg-muted block">
                {__(
                  'Owners see the date and amount of the first payment, get a reminder 3 days before, and can cancel any time before it. Only when card payments are set up.',
                )}
              </span>
            </span>
          </label>
          <label className="flex items-start gap-3 text-sm">
            <input
              type="checkbox"
              className="mt-1"
              checked={form.data.all_features}
              onChange={(e) => form.setData('all_features', e.target.checked)}
            />
            <span>
              <span className="font-medium">{__('Every feature during the trial')}</span>
              <span className="text-fg-muted block">
                {__(
                  'Trials have everything in the most complete package; from the first payment, the chosen package decides.',
                )}
              </span>
            </span>
          </label>
          <label className="flex items-start gap-3 text-sm">
            <input
              type="checkbox"
              className="mt-1"
              checked={form.data.one_per_person}
              onChange={(e) => form.setData('one_per_person', e.target.checked)}
            />
            <span>
              <span className="font-medium">{__('One free trial per person')}</span>
              <span className="text-fg-muted block">
                {__(
                  'A second business with the same email or mobile number starts unpaid. Switch off on a test server so testers can sign up as often as they like.',
                )}
              </span>
            </span>
          </label>
          <Button type="submit" variant="secondary" className="w-fit" loading={form.processing}>
            {__('Save trial settings')}
          </Button>
        </CardContent>
      </Card>
    </form>
  );
}

export default function InvoiceSettings({
  issuer,
  placeholder,
  dunning,
  refundDays,
  trials,
  cartCouponPercent,
  extras,
}: Props) {
  const form = useForm({
    ...issuer,
    retry_days: dunning.retry_days.join(', '),
    restrict_from_day: dunning.restrict_from_day,
    suspend_on_day: dunning.suspend_on_day,
    prepaid_grace_days: dunning.prepaid_grace_days,
    eft_grace_days: dunning.eft_grace_days,
    refund_days: refundDays,
    shop_cart_coupon_percent: cartCouponPercent,
  });
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.transform((d) => ({
      ...d,
      retry_days: d.retry_days
        .split(/[,\s]+/)
        .filter(Boolean)
        .map(Number),
    }));
    form.put('/billing/settings', { preserveScroll: true });
  };
  const errors = form.errors as Record<string, string>;

  return (
    <AppShell title={__('Invoice settings')}>
      <Head title={__('Invoice settings')} />
      <form onSubmit={submit} className="grid max-w-3xl gap-8" noValidate>
        <PageHeader
          title={__('Invoice settings')}
          description={__(
            'The supplier details printed on every tax invoice, how WURK chases failed payments, free trials and package extras.',
          )}
        />
        {/* 125.4: a long page — jump straight to the part you need. */}
        <nav aria-label={__('On this page')} className="flex flex-wrap gap-2 text-sm">
          {[
            ['supplier', __('Supplier on invoices')],
            ['failed', __('Failed payments')],
            ['trials', __('Free trials')],
            ['extras', __('Package extras')],
          ].map(([id, label]) => (
            <a
              key={id}
              href={`#${id}`}
              className="border-border bg-surface hover:border-border-strong rounded-full border px-3 py-1.5 font-medium"
            >
              {label}
            </a>
          ))}
        </nav>
        {placeholder && (
          <div role="alert" className="border-danger-6 bg-danger-3 rounded-2xl border p-5 text-sm">
            <p className="font-semibold">{__('These are placeholder company details.')}</p>
            <p className="mt-1">
              {__(
                'Issued tax invoices can never be edited, so replace them with WURK’s registered name, address and VAT number before invoicing real customers.',
              )}
            </p>
          </div>
        )}
        <Card id="supplier" className="scroll-mt-24">
          <CardHeader>
            <CardTitle>{__('Supplier on invoices')}</CardTitle>
            <CardDescription>
              {__(
                'Changes apply to new invoices only; issued invoices keep the details they were issued with.',
              )}
            </CardDescription>
          </CardHeader>
          <CardContent className="grid gap-5 sm:grid-cols-2">
            <Field
              label={__('Registered name')}
              error={errors.name}
              required
              className="sm:col-span-2"
            >
              <Input
                value={form.data.name}
                onChange={(e) => form.setData('name', e.target.value)}
              />
            </Field>
            <Field label={__('Address')} error={errors.address} required className="sm:col-span-2">
              <Input
                value={form.data.address}
                onChange={(e) => form.setData('address', e.target.value)}
              />
            </Field>
            <Field label={__('VAT number')} error={errors.vat_number} required>
              <Input
                value={form.data.vat_number}
                onChange={(e) => form.setData('vat_number', e.target.value)}
                inputMode="numeric"
              />
            </Field>
            <Field label={__('Company registration')} error={errors.registration}>
              <Input
                value={form.data.registration}
                onChange={(e) => form.setData('registration', e.target.value)}
              />
            </Field>
          </CardContent>
        </Card>
        <Card id="failed" className="scroll-mt-24">
          <CardHeader>
            <CardTitle>{__('Failed payments')}</CardTitle>
            <CardDescription>
              {__('Day 0 is the day a payment fails. Owners are told at once and on each retry.')}
            </CardDescription>
          </CardHeader>
          <CardContent className="grid gap-5 sm:grid-cols-3">
            <Field
              label={__('Retry on days')}
              hint={__('e.g. 3, 5, 7')}
              error={errors.retry_days ?? errors['retry_days.0']}
            >
              <Input
                value={form.data.retry_days}
                onChange={(e) => form.setData('retry_days', e.target.value)}
              />
            </Field>
            <Field label={__('Only Billing open from day')} error={errors.restrict_from_day}>
              <Input
                type="number"
                value={form.data.restrict_from_day}
                onChange={(e) => form.setData('restrict_from_day', Number(e.target.value))}
              />
            </Field>
            <Field label={__('Suspend on day')} error={errors.suspend_on_day}>
              <Input
                type="number"
                value={form.data.suspend_on_day}
                onChange={(e) => form.setData('suspend_on_day', Number(e.target.value))}
              />
            </Field>
            <Field
              label={__('Pay as you go: days a business keeps working with no credits')}
              error={(errors as Record<string, string | undefined>).prepaid_grace_days}
            >
              <Input
                type="number"
                min="0"
                value={form.data.prepaid_grace_days}
                onChange={(e) => form.setData('prepaid_grace_days', Number(e.target.value))}
              />
            </Field>
            <Field
              label={__('Bank transfer: days a business keeps working after saying it paid')}
              error={(errors as Record<string, string | undefined>).eft_grace_days}
            >
              <Input
                type="number"
                min="0"
                max="14"
                value={form.data.eft_grace_days}
                onChange={(e) => form.setData('eft_grace_days', Number(e.target.value))}
              />
            </Field>
            <Field
              label={__('Shops: coupon in the last cart reminder (%)')}
              hint={__(
                'Every shop’s default; owners can change it or switch it off (0 = no coupon).',
              )}
              error={(errors as Record<string, string | undefined>).shop_cart_coupon_percent}
            >
              <Input
                type="number"
                min="0"
                max="50"
                value={form.data.shop_cart_coupon_percent}
                onChange={(e) => form.setData('shop_cart_coupon_percent', Number(e.target.value))}
              />
            </Field>
            <Field
              label={__('Refund window (days after payment; 0 = no refunds)')}
              error={(errors as Record<string, string | undefined>).refund_days}
            >
              <Input
                type="number"
                min="0"
                max="365"
                value={form.data.refund_days}
                onChange={(e) => form.setData('refund_days', Number(e.target.value))}
              />
            </Field>
            <p className="text-fg-muted text-sm">
              {__(
                'No credit notes once a payment’s window has closed. Agents’ commission on a payment becomes payable when it closes.',
              )}
            </p>
          </CardContent>
        </Card>
        <Button type="submit" size="lg" className="w-fit" loading={form.processing}>
          {__('Save settings')}
        </Button>
      </form>
      <div className="mt-8 max-w-3xl">
        <TrialSettings trials={trials} />
      </div>
      <div className="mt-8 max-w-3xl">
        <ExtrasSettings extras={extras} />
      </div>
    </AppShell>
  );
}
