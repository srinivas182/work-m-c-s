import { Head, router, useForm } from '@inertiajs/react';
import { CreditCard, Receipt } from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { cn } from '@/design-system/lib/cn';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { Checkbox } from '@/design-system/components/choice';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/design-system/components/select';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/design-system/components/table';
import { HelpTip } from '@/components/HelpTip';
import { JumpNav } from '@/components/page-kit/JumpNav';
import AppShell from '@/layouts/AppShell';
import { rand } from '@/lib/money';
import { __ } from '@/i18n';

interface Props {
  credits: {
    auto_top_up: boolean;
    pack_id: string | null;
    cap_cents: number | null;
    usage_summary: boolean;
    spent_cents: number;
  };
  subscription: {
    package_id: string;
    pending: { package: string; period: string } | null;
    package: string;
    status: string;
    period: string;
    period_total_cents: number;
    trial_ends_at: string | null;
    current_period_end: string | null;
    cancel_at: string | null;
    /** What the next payment takes: the package with its add-ons, or the pause price (30b). */
    charge_total_cents: number;
    paused: boolean;
  } | null;
  pause: {
    available: boolean;
    monthly_total_cents: number;
    max_months: number;
    from: string | null;
    until: string | null;
    on: boolean;
    starts: string | null;
  };
  addons: {
    module: string;
    monthly_total_cents: number;
    added: boolean;
    ends_at: string | null;
    on: boolean;
  }[];
  yearlyBonusCredits: number;
  yearlyBonusSite: boolean;
  /** The yearly bonus waiting to be claimed or delivered (30b). */
  bonus: {
    id: string;
    status: 'waiting' | 'requested';
    domain: string | null;
    wants_build: boolean;
  } | null;
  /** A closed business: its data is kept until… (30b). */
  closed: { keep_until: string; export_url: string | null } | null;
  needsPayment: boolean;
  /** Why only Billing is open (Sprint 30). */
  reason: 'card' | 'trial_ended' | 'unpaid' | 'overdue' | 'closed' | null;
  /** After an unpaid trial (Sprint 66): when the website pauses or paused, when the business closes, who it's missing. */
  website?: { paused: boolean; pauses_at: string; closes_at: string | null; missed: number } | null;
  trial: { ends_at: string | null; first_charge_cents: number; every_feature: boolean } | null;
  vatPercent: number;
  account: {
    billing_email: string;
    billing_name: string;
    vat_number: string | null;
    saved: boolean;
  };
  card: { brand: string | null; last4: string | null; expires: string | null } | null;
  packs: { id: string; name: string; credits: number; total_cents: number }[];
  creditPacksAllowed: boolean;
  payments: {
    id: string;
    at: string;
    purpose: string;
    total_cents: number;
    status: string;
    failure: string | null;
  }[];
  gatewayReady: boolean;
  payMethods: { provider: string; name: string }[];
  wurkEft: string | null;
  /** When the owner last said they'd paid by EFT, and how much (Sprint 90); cleared once WURK approves it. */
  eftSent: { at: string; total_cents: number } | null;
  reference: string;
  stage: 'none' | 'grace' | 'restricted' | 'suspended';
  /** Pay as you go: the plan is paid day by day from credits (Sprint 22.5). */
  prepaid: {
    daily_milli: number;
    days_left: number;
    ran_out_on: string | null;
    grace_days: number;
  } | null;
  minTopUp: number;
  packagesOnSale: {
    id: string;
    name: string;
    monthly_total_cents: number;
    yearly_total_cents: number;
  }[];
  invoices: {
    id: string;
    number: string;
    issued_at: string;
    total_cents: number;
    credited_cents: number;
  }[];
  creditNotes: { id: string; number: string; total_cents: number; issued_at: string }[];
  debitOrders: {
    available: boolean;
    simulated: boolean;
    banks: Record<string, string>;
    accountTypes: string[];
    method: 'card' | 'debit_order';
    mandate: {
      status: string;
      bank: string;
      account: string;
      day: number;
      failure: string | null;
    } | null;
  };
}

const date = (iso: string | null) =>
  iso
    ? new Date(iso).toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
      })
    : '—';
const PURPOSE: Record<string, string> = {
  subscription: 'Subscription',
  credits: 'WURK Credits',
  card_check: 'Card check (refunded)',
  addon: 'Add-on',
  upgrade: 'Package upgrade',
};
const STATUS_TONE: Record<string, 'success' | 'danger' | 'warning' | 'neutral'> = {
  succeeded: 'success',
  refunded: 'neutral',
  failed: 'danger',
  pending: 'warning',
};

function Details({ account }: Pick<Props, 'account'>) {
  const form = useForm({
    billing_email: account.billing_email,
    billing_name: account.billing_name,
    vat_number: account.vat_number ?? '',
  });
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.put('billing/account', { preserveScroll: true });
  };
  return (
    <Card id="details" className="scroll-mt-32">
      <CardHeader>
        <CardTitle>{__('Billing details')}</CardTitle>
        <CardDescription>
          {__('Shown on your tax invoices. Receipts go to this email.')}
        </CardDescription>
      </CardHeader>
      <CardContent>
        <form onSubmit={submit} className="grid gap-5 sm:grid-cols-2" noValidate>
          <Field label={__('Billing email')} error={form.errors.billing_email} required>
            <Input
              type="email"
              value={form.data.billing_email}
              onChange={(e) => form.setData('billing_email', e.target.value)}
              autoComplete="email"
            />
          </Field>
          <Field label={__('Name on invoices')} error={form.errors.billing_name} required>
            <Input
              value={form.data.billing_name}
              onChange={(e) => form.setData('billing_name', e.target.value)}
              autoComplete="organization"
            />
          </Field>
          <Field
            label={__('VAT number')}
            hint={__('If your business is VAT-registered')}
            error={form.errors.vat_number}
          >
            <Input
              value={form.data.vat_number}
              onChange={(e) => form.setData('vat_number', e.target.value)}
              inputMode="numeric"
            />
          </Field>
          <div className="flex items-end">
            <Button type="submit" variant="secondary" loading={form.processing}>
              {__('Save details')}
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>
  );
}

function ChangePackage({
  subscription,
  packagesOnSale,
}: {
  subscription: NonNullable<Props['subscription']>;
  packagesOnSale: Props['packagesOnSale'];
}) {
  const [choice, setChoice] = useState({
    package_id: subscription.package_id,
    period: subscription.period,
  });
  const [quote, setQuote] = useState<{ kind: string; charge_cents: number } | null>(null);
  const form = useForm({});
  const unchanged =
    choice.package_id === subscription.package_id && choice.period === subscription.period;

  useEffect(() => {
    if (unchanged) return;
    const ctrl = new AbortController();
    fetch(
      `billing/change/quote?package_id=${encodeURIComponent(choice.package_id)}&period=${choice.period}`,
      { headers: { Accept: 'application/json' }, signal: ctrl.signal },
    )
      .then((r) => (r.ok ? r.json() : null))
      .then((q) => setQuote(q))
      .catch(() => undefined);
    return () => ctrl.abort();
  }, [choice, unchanged]);
  const shown = unchanged ? null : quote;

  return (
    <Card id="change" className="scroll-mt-32">
      <CardHeader>
        <CardTitle>{__('Change package')}</CardTitle>
        <CardDescription>
          {__(
            'Upgrades start now and you pay only for the rest of this period. Downgrades start at your next renewal.',
          )}
        </CardDescription>
      </CardHeader>
      <CardContent className="grid gap-4">
        {subscription.pending && (
          <div className="bg-sunken flex flex-wrap items-center justify-between gap-3 rounded-xl p-4 text-sm">
            <span>
              {subscription.pending.package}, {subscription.pending.period}
              {__(', starts at your next renewal.')}
            </span>
            <Button
              size="sm"
              variant="ghost"
              onClick={() => router.post('billing/change/cancel', {}, { preserveScroll: true })}
            >
              {__('Keep my current package')}
            </Button>
          </div>
        )}
        <div className="grid gap-4 sm:grid-cols-[1.5fr_1fr_auto] sm:items-end">
          <Field label={__('Package')}>
            {(control) => (
              <Select
                value={choice.package_id}
                onValueChange={(v) => setChoice((c) => ({ ...c, package_id: v }))}
              >
                <SelectTrigger {...control}>
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  {packagesOnSale.map((p) => (
                    <SelectItem
                      key={p.id}
                      value={p.id}
                    >{`${p.name} — ${rand(p.monthly_total_cents)}/month`}</SelectItem>
                  ))}
                </SelectContent>
              </Select>
            )}
          </Field>
          <Field label={__('Billing')}>
            {(control) => (
              <Select
                value={choice.period}
                onValueChange={(v) => setChoice((c) => ({ ...c, period: v }))}
              >
                <SelectTrigger {...control}>
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="monthly">{__('Monthly')}</SelectItem>
                  <SelectItem value="yearly">{__('Yearly')}</SelectItem>
                </SelectContent>
              </Select>
            )}
          </Field>
          <Button
            disabled={unchanged || form.processing}
            loading={form.processing}
            onClick={() => {
              form.transform(() => choice);
              form.post('billing/change', { preserveScroll: true });
            }}
          >
            {shown?.kind === 'upgrade' && shown.charge_cents > 0
              ? `Upgrade and pay ${rand(shown.charge_cents)} + VAT`
              : shown?.kind === 'scheduled'
                ? 'Change at renewal'
                : 'Change package'}
          </Button>
        </div>
        {(form.errors as Record<string, string>).package && (
          <p role="alert" className="text-danger-11 text-sm">
            {(form.errors as Record<string, string>).package}
          </p>
        )}
      </CardContent>
    </Card>
  );
}

function Documents({ invoices, creditNotes }: Pick<Props, 'invoices' | 'creditNotes'>) {
  if (invoices.length === 0) return null;
  return (
    <Table label={__('Tax invoices')}>
      <TableHeader>
        <TableRow>
          <TableHead>{__('Invoice')}</TableHead>
          <TableHead>{__('Date')}</TableHead>
          <TableHead className="text-right">{__('Amount')}</TableHead>
          <TableHead>
            <span className="sr-only">{__('Download')}</span>
          </TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        {invoices.map((i) => (
          <TableRow key={i.id}>
            <TableCell className="font-medium">
              {i.number}
              {i.credited_cents > 0 && (
                <Badge className="ml-2">
                  {__('Credited')} {rand(i.credited_cents)}
                </Badge>
              )}
            </TableCell>
            <TableCell className="text-fg-muted">{date(i.issued_at)}</TableCell>
            <TableCell className="text-right tabular-nums">{rand(i.total_cents)}</TableCell>
            <TableCell className="text-right">
              <a
                className="text-accent-fg font-medium underline-offset-4 hover:underline"
                href={`billing/invoices/${i.id}`}
              >
                {__('PDF')}
                <span className="sr-only">
                  {' '}
                  {__('of')} {i.number}
                </span>
              </a>
            </TableCell>
          </TableRow>
        ))}
        {creditNotes.map((n) => (
          <TableRow key={n.id}>
            <TableCell className="font-medium">{n.number}</TableCell>
            <TableCell className="text-fg-muted">{date(n.issued_at)}</TableCell>
            <TableCell className="text-right tabular-nums">−{rand(n.total_cents)}</TableCell>
            <TableCell className="text-right">
              <a
                className="text-accent-fg font-medium underline-offset-4 hover:underline"
                href={`billing/credit-notes/${n.id}`}
              >
                {__('PDF')}
                <span className="sr-only">
                  {' '}
                  {__('of')} {n.number}
                </span>
              </a>
            </TableCell>
          </TableRow>
        ))}
      </TableBody>
    </Table>
  );
}

function DebitOrder({ debitOrders }: Pick<Props, 'debitOrders'>) {
  const firstBank = Object.keys(debitOrders.banks)[0] ?? '';
  const form = useForm({
    holder_name: '',
    id_number: '',
    bank: firstBank,
    branch_code: debitOrders.banks[firstBank] ?? '',
    account_number: '',
    account_type: 'cheque',
    collection_day: 1,
  });
  const m = debitOrders.mandate;
  // Most owners pay by card: keep the seven-field form closed until asked for (open again after errors).
  const [open, setOpen] = useState(false);
  const showForm = open || Object.keys(form.errors).length > 0;
  const post = (url: string, data: Record<string, unknown> = {}) =>
    router.post(url, data as never, { preserveScroll: true });

  if (!debitOrders.available) {
    return (
      <Card>
        <CardHeader>
          <CardTitle>{__('Debit order')}</CardTitle>
          <CardDescription>
            {__('DebiCheck debit orders open soon. Pay by card until then.')}
          </CardDescription>
        </CardHeader>
      </Card>
    );
  }

  return (
    <Card>
      <CardHeader>
        <CardTitle>{__('Debit order')}</CardTitle>
        <CardDescription>
          {__('Pay each renewal by DebiCheck debit order. You approve it once with your bank.')}
        </CardDescription>
      </CardHeader>
      <CardContent className="grid gap-5">
        {m && (
          <div role="status" className="bg-sunken rounded-xl p-4 text-sm">
            {m.status === 'active' && (
              <p>
                <strong className="font-semibold">{__('Active:')}</strong> {m.bank} {m.account}
                {__(', collected around day')} {m.day} {__('of the month')}
                {debitOrders.method === 'debit_order'
                  ? '.'
                  : ' (renewals currently go to your card).'}
              </p>
            )}
            {m.status === 'pending_authentication' && (
              <p>
                {__('Waiting for you to approve the debit order with')} {m.bank}{' '}
                {__('— check your banking app or SMS.')}
              </p>
            )}
            {m.status === 'rejected' && (
              <p>
                {__('The bank didn’t approve the debit order')}
                {m.failure ? `: ${m.failure}` : ''}
                {__('. You can try again below.')}
              </p>
            )}
          </div>
        )}
        {debitOrders.method === 'debit_order' && (
          <Button
            variant="secondary"
            className="w-fit"
            onClick={() => post('billing/debit-order/use-card')}
          >
            {__('Charge renewals to my card instead')}
          </Button>
        )}
        {(!m || m.status === 'rejected') && !showForm && (
          <Button variant="secondary" className="w-fit" onClick={() => setOpen(true)}>
            {__('Set up a debit order')}
          </Button>
        )}
        {(!m || m.status === 'rejected') && showForm && (
          <form
            onSubmit={(e) => {
              e.preventDefault();
              form.post('billing/debit-order', { preserveScroll: true });
            }}
            className="grid gap-5 sm:grid-cols-2"
            noValidate
          >
            <Field label={__('Account holder')} error={form.errors.holder_name} required>
              <Input
                value={form.data.holder_name}
                onChange={(e) => form.setData('holder_name', e.target.value)}
                autoComplete="name"
              />
            </Field>
            <Field label={__('Account holder’s ID number')} error={form.errors.id_number} required>
              <Input
                value={form.data.id_number}
                onChange={(e) => form.setData('id_number', e.target.value)}
                inputMode="numeric"
                autoComplete="off"
              />
            </Field>
            <Field label={__('Bank')} error={form.errors.bank}>
              {(control) => (
                <Select
                  value={form.data.bank}
                  onValueChange={(v) =>
                    form.setData((d) => ({
                      ...d,
                      bank: v,
                      branch_code: debitOrders.banks[v] ?? d.branch_code,
                    }))
                  }
                >
                  <SelectTrigger {...control}>
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    {Object.keys(debitOrders.banks).map((b) => (
                      <SelectItem key={b} value={b}>
                        {b}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              )}
            </Field>
            <Field
              label={__('Branch code')}
              hint={__('Universal code filled in for you')}
              error={form.errors.branch_code}
              required
            >
              <Input
                value={form.data.branch_code}
                onChange={(e) => form.setData('branch_code', e.target.value)}
                inputMode="numeric"
              />
            </Field>
            <Field label={__('Account number')} error={form.errors.account_number} required>
              <Input
                value={form.data.account_number}
                onChange={(e) => form.setData('account_number', e.target.value)}
                inputMode="numeric"
                autoComplete="off"
              />
            </Field>
            <Field label={__('Account type')} error={form.errors.account_type}>
              {(control) => (
                <Select
                  value={form.data.account_type}
                  onValueChange={(v) => form.setData('account_type', v)}
                >
                  <SelectTrigger {...control}>
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    {debitOrders.accountTypes.map((t) => (
                      <SelectItem key={t} value={t}>
                        {t[0]?.toUpperCase() + t.slice(1)}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              )}
            </Field>
            <Field
              label={__('Collection day of the month')}
              hint={__('1 to 28')}
              error={form.errors.collection_day}
            >
              <Input
                type="number"
                min={1}
                max={28}
                value={form.data.collection_day}
                onChange={(e) => form.setData('collection_day', Number(e.target.value))}
              />
            </Field>
            <div className="flex items-end">
              <Button type="submit" loading={form.processing}>
                {__('Set up debit order')}
              </Button>
            </div>
          </form>
        )}
        {debitOrders.simulated && m && (
          <div className="border-border grid gap-2 rounded-xl border border-dashed p-4">
            <p className="text-sm font-medium">{__('Development only — act as the bank')}</p>
            <div className="flex flex-wrap gap-2">
              {[
                'mandate.approved',
                'mandate.rejected',
                'collection.succeeded',
                'collection.failed',
              ].map((t) => (
                <Button
                  key={t}
                  size="sm"
                  variant="ghost"
                  onClick={() => post('billing/debit-order/simulate', { type: t })}
                >
                  {t}
                </Button>
              ))}
            </div>
          </div>
        )}
      </CardContent>
    </Card>
  );
}

const ADDON: Record<string, { name: string; what: string }> = {
  shop: {
    name: 'Online shop',
    what: 'Sell products on your website, with delivery or collection.',
  },
  loyalty: { name: 'Loyalty cards', what: 'Stamps and rewards that bring customers back.' },
  marketing: {
    name: 'Marketing campaigns',
    what: 'WhatsApp, SMS and email campaigns to your customers.',
  },
  referrals: { name: 'Referrals', what: 'Customers earn rewards for bringing friends.' },
  'multi-branch': { name: 'More branches', what: 'Run more than one branch from one account.' },
  shifts: { name: 'Staff shifts', what: 'Rosters, clock-in and hours for your team.' },
};

/** One feature added to the package, instead of upgrading the whole package (Sprint 30b). */
function AddOns({ addons, period }: { addons: Props['addons']; period: string }) {
  const [busy, setBusy] = useState<string | null>(null);
  if (addons.length === 0) return null;
  const done = { preserveScroll: true, onFinish: () => setBusy(null) };
  // 123.1: "Want to sell online too?" opens here with ?add=shop: that row is picked out.
  const wanted =
    typeof window === 'undefined' ? null : new URLSearchParams(window.location.search).get('add');
  return (
    <Card id="addons" className="scroll-mt-32">
      <CardHeader>
        <CardTitle>{__('Add one feature')}</CardTitle>
        <CardDescription>
          {period === 'yearly'
            ? __(
                'Need just one more thing? Add it without changing package. Yearly packages pay 10 months of it a year.',
              )
            : __('Need just one more thing? Add it without changing package. Remove it any time.')}
        </CardDescription>
      </CardHeader>
      <CardContent>
        <ul className="divide-border grid divide-y">
          {addons.map((a) => (
            <li
              key={a.module}
              className={cn(
                'flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between',
                wanted === a.module && !a.added && 'bg-accent/60 -mx-3 rounded-lg px-3',
              )}
            >
              <div>
                <p className="font-medium">
                  {__(ADDON[a.module]?.name ?? a.module)}{' '}
                  <span className="text-fg-muted font-normal">
                    {rand(a.monthly_total_cents)} {__('a month')}
                  </span>
                </p>
                <p className="text-fg-muted text-sm">
                  {a.added && a.ends_at
                    ? `Removed: on until ${date(a.ends_at)}.`
                    : __(ADDON[a.module]?.what ?? '')}
                </p>
              </div>
              {a.added && !a.ends_at ? (
                <Button
                  variant="secondary"
                  loading={busy === a.module}
                  onClick={() => {
                    setBusy(a.module);
                    router.delete(`billing/addons/${a.module}`, done);
                  }}
                >
                  {__('Remove')}
                </Button>
              ) : (
                <Button
                  variant={wanted === a.module ? 'primary' : 'secondary'}
                  loading={busy === a.module}
                  aria-label={`Add ${ADDON[a.module]?.name ?? a.module}`}
                  onClick={() => {
                    setBusy(a.module);
                    router.post('billing/addons', { module: a.module }, done);
                  }}
                >
                  {a.added ? __('Add it back') : __('Add')}
                </Button>
              )}
            </li>
          ))}
        </ul>
      </CardContent>
    </Card>
  );
}

/** The yearly bonus (30b): a free .co.za domain and a website built by WURK. */
function YearlyBonus({ bonus }: { bonus: NonNullable<Props['bonus']> }) {
  const form = useForm({ domain: bonus.domain ?? '', wants_build: bonus.wants_build, notes: '' });
  return (
    <Card>
      <CardHeader>
        <CardTitle>{__('Your yearly bonus')}</CardTitle>
        <CardDescription>
          {bonus.status === 'requested'
            ? `Thanks — WURK is registering ${bonus.domain ?? 'your domain'}${bonus.wants_build ? ' and building your website' : ''}. We’ll be in touch within 2 working days.`
            : __(
                'Thank you for paying yearly. Choose a free .co.za web address for this year, and WURK can build your website for you.',
              )}
        </CardDescription>
      </CardHeader>
      {bonus.status === 'waiting' && (
        <CardContent>
          <form
            className="grid gap-3"
            onSubmit={(e) => {
              e.preventDefault();
              form.post('billing/bonus', { preserveScroll: true });
            }}
          >
            <Field
              label={__('Web address you’d like')}
              hint={__('e.g. glowsalon.co.za')}
              error={form.errors.domain}
            >
              <Input
                value={form.data.domain}
                onChange={(e) => form.setData('domain', e.target.value.trim().toLowerCase())}
              />
            </Field>
            <label className="flex items-center gap-2 text-sm">
              <Checkbox
                checked={form.data.wants_build}
                onCheckedChange={(v) => form.setData('wants_build', v === true)}
              />
              {__('Build my website for me')}
            </label>
            <Field label={__('Anything we should know? (optional)')}>
              <Input
                value={form.data.notes}
                maxLength={1000}
                onChange={(e) => form.setData('notes', e.target.value)}
              />
            </Field>
            <Button type="submit" className="w-fit" loading={form.processing}>
              {__('Claim my bonus')}
            </Button>
          </form>
        </CardContent>
      )}
    </Card>
  );
}

/** Pause for a quiet season instead of closing (Sprint 30b). */
function Pause({ pause }: { pause: Props['pause'] }) {
  const [months, setMonths] = useState('1');
  const [error, setError] = useState<string | null>(null);
  if (!pause.until && !pause.available) return null;
  return (
    <Card id="pause">
      <CardHeader>
        <CardTitle>{pause.on ? __('Paused') : __('Pause instead of closing')}</CardTitle>
        <CardDescription>
          {pause.until
            ? pause.on
              ? `Paused until ${date(pause.until)} for ${rand(pause.monthly_total_cents)} a month. Your website and chat are on, and new enquiries reach your customer list; bookings, the shop and the rest are resting.`
              : `Pausing from ${date(pause.from)} until ${date(pause.until)}, for ${rand(pause.monthly_total_cents)} a month. Until then everything works as usual.`
            : `Quiet season, renovating or on leave? Pause for up to ${pause.max_months} months for ${rand(pause.monthly_total_cents)} a month. Your website and chat stay on and every customer, booking and photo is kept. The pause starts ${date(pause.starts)}, when your paid month ends.`}
        </CardDescription>
      </CardHeader>
      <CardContent className="flex flex-wrap items-end gap-3">
        {pause.until ? (
          <Button onClick={() => router.post('billing/resume', {}, { preserveScroll: true })}>
            {pause.on ? __('Resume now') : __('Don’t pause')}
          </Button>
        ) : (
          <>
            <Field label={__('How long')} error={error ?? undefined}>
              <Select value={months} onValueChange={setMonths}>
                <SelectTrigger className="w-40">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  {Array.from({ length: pause.max_months }, (_, i) => String(i + 1)).map((m) => (
                    <SelectItem key={m} value={m}>
                      {m === '1' ? __('1 month') : `${m} months`}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </Field>
            <Button
              variant="secondary"
              onClick={() =>
                router.post(
                  'billing/pause',
                  { months: Number(months) },
                  { preserveScroll: true, onError: (e) => setError(e.months ?? null) },
                )
              }
            >
              {__('Pause my business')}
            </Button>
          </>
        )}
      </CardContent>
    </Card>
  );
}

/** Cancel at the end of the trial or the paid period, or change your mind before then (Sprint 30.4). */
function CancelOrKeep({ cancelAt, trial }: { cancelAt: string | null; trial: boolean }) {
  const [sure, setSure] = useState(false);
  const post = (url: string) => router.post(url, {}, { preserveScroll: true });
  return (
    <Card>
      <CardHeader>
        <CardTitle>
          {cancelAt ? __('Closing') : trial ? __('Cancel your trial') : __('Cancel')}
        </CardTitle>
        <CardDescription>
          {cancelAt
            ? `Your business closes on ${date(cancelAt)}. Changed your mind? Keep it and nothing changes.`
            : trial
              ? __(
                  'Cancel before your trial ends and you pay nothing. Your business closes when the trial ends.',
                )
              : __(
                  'Your business keeps working until the end of the period you’ve paid for; you won’t be charged again.',
                )}
        </CardDescription>
      </CardHeader>
      <CardContent className="flex flex-wrap gap-3">
        {cancelAt ? (
          <Button onClick={() => post('billing/keep')}>{__('Keep my business')}</Button>
        ) : sure ? (
          <>
            <Button variant="danger" onClick={() => post('billing/cancel')}>
              {__('Yes, cancel')}
            </Button>
            <Button variant="secondary" onClick={() => setSure(false)}>
              {__('No, keep it')}
            </Button>
          </>
        ) : (
          <Button variant="secondary" onClick={() => setSure(true)}>
            {trial ? __('Cancel my trial') : __('Cancel my subscription')}
          </Button>
        )}
      </CardContent>
    </Card>
  );
}

/** Paying WURK by bank transfer (Sprint 90): the bank details, the reference, and "I've paid" so finance checks. */
function EftBox({
  instructions,
  reference,
  sent,
  only,
  dueCents,
}: {
  instructions: string;
  reference: string;
  sent: { at: string; total_cents: number } | null;
  only: boolean;
  dueCents: number | null;
}) {
  const form = useForm({ amount: dueCents ? (dueCents / 100).toFixed(2) : '' });
  return (
    <div className="border-border grid gap-3 rounded-2xl border p-4 text-sm">
      <div>
        <p className="font-semibold">
          {only ? __('Pay WURK by bank transfer (EFT)') : __('Or pay WURK by EFT')}
        </p>
        <p className="mt-1 whitespace-pre-line">{instructions}</p>
        <p className="mt-1">
          {__('Use')} <strong>{reference}</strong>{' '}
          {__('as the reference. We’ll confirm it once it reaches our account.')}
        </p>
      </div>
      {sent ? (
        <p role="status" className="bg-success-3 rounded-xl p-3">
          {`Thanks — you told us on ${date(sent.at)} that you paid ${rand(sent.total_cents)}. We’ll switch everything on as soon as it reaches our account, usually within one working day.`}
        </p>
      ) : (
        <form
          className="flex flex-wrap items-end gap-3"
          onSubmit={(e) => {
            e.preventDefault();
            form.post('billing/eft-sent', { preserveScroll: true });
          }}
          noValidate
        >
          <Field label={__('Amount you paid (R)')} error={form.errors.amount} className="w-44">
            <Input
              inputMode="decimal"
              value={form.data.amount}
              onChange={(e) => form.setData('amount', e.target.value)}
            />
          </Field>
          <Button type="submit" variant="secondary" loading={form.processing}>
            {__('I’ve paid — let WURK know')}
          </Button>
        </form>
      )}
    </div>
  );
}

export default function Billing({
  subscription,
  needsPayment,
  reason,
  website = null,
  trial,
  vatPercent,
  account,
  card,
  packs,
  credits,
  creditPacksAllowed,
  payments,
  gatewayReady,
  payMethods,
  wurkEft,
  eftSent = null,
  reference,
  debitOrders,
  stage,
  prepaid,
  minTopUp,
  packagesOnSale,
  invoices,
  creditNotes,
  pause,
  addons,
  yearlyBonusCredits,
  yearlyBonusSite,
  bonus,
  closed,
}: Props) {
  const [payWith, setPayWith] = useState<string>(
    gatewayReady ? '' : (payMethods[0]?.provider ?? ''),
  );
  const canPay = (gatewayReady || payMethods.length > 0) && account.saved;
  const [topUp, setTopUp] = useState('');
  const post = (url: string, data: Record<string, unknown> = {}) =>
    router.post(url, { ...data, method: payWith || null } as never, { preserveScroll: true });

  return (
    <AppShell title={__('Billing')}>
      <Head title={__('Billing')} />
      <div className="grid max-w-4xl gap-8">
        <PageHeader
          title={__('Billing')}
          description={`Your package, payments and WURK Credits. Prices include ${vatPercent}% VAT.`}
        />
        {/* 126.1: a long page — every part one tap away. */}
        <JumpNav
          items={(
            [
              subscription && ['plan', __('Your package')],
              subscription &&
                packagesOnSale.length > 0 &&
                !subscription.cancel_at && ['change', __('Change package')],
              subscription && ['addons', __('Add a feature')],
              ['details', __('Billing details')],
              ['card', __('Card')],
              ['credits', __('Credits')],
            ] as ([string, string] | false | null)[]
          ).filter((x): x is [string, string] => Array.isArray(x))}
        />

        {reason === 'card' && subscription && trial && (
          <div role="alert" className="border-brand-6 bg-brand-3 rounded-2xl border p-5">
            <p className="font-semibold">{__('Add a card to start your free trial.')}</p>
            <p className="mt-1 text-sm">
              {`Free until ${date(trial.ends_at)}. Then ${rand(trial.first_charge_cents)} ${subscription.period === 'yearly' ? 'a year' : 'a month'} for ${subscription.package}, VAT included. We’ll remind you 3 days before. Cancel any time before then and you pay nothing.`}
            </p>
            <Button className="mt-3" disabled={!canPay} onClick={() => post('billing/card')}>
              {__('Add a card')}
            </Button>
            <p className="text-fg-muted mt-2 text-xs">
              {__('A R1 check is refunded straight away. Prefer a debit order? Set one up below.')}
            </p>
          </div>
        )}
        {needsPayment && reason !== 'card' && (
          <div role="alert" className="border-warning-6 bg-warning-3 rounded-2xl border p-5">
            <p className="font-semibold">
              {stage === 'suspended'
                ? 'Your business is suspended because the subscription hasn’t been paid. Pay now and everything comes back at once — nothing has been deleted.'
                : stage === 'restricted'
                  ? 'Your last payment didn’t go through, so only Billing is open. Pay now to restore everything.'
                  : reason === 'closed'
                    ? `Your business is closed. Everything is kept until ${date(closed?.keep_until ?? null)}: pay for a period to open it again as you left it.`
                    : subscription?.status === 'trial'
                      ? 'Your free trial has ended.'
                      : 'Your business is ready — pay for your first period to start using it.'}
            </p>
            {website && reason !== 'closed' && (
              <p className="mt-1 text-sm">
                {website.paused
                  ? `Your website is paused: visitors see only your name and “temporarily unavailable”. ${website.missed === 1 ? '1 person has' : `${website.missed} people have`} visited since ${date(website.pauses_at)} and couldn’t book, order or find your number.`
                  : `Your website stays live until ${date(website.pauses_at)}. After that it’s paused, and customers who visit can’t book, order or find your number.`}
                {website.closes_at
                  ? ` If it isn’t paid by ${date(website.closes_at)}, the business closes.`
                  : ''}
              </p>
            )}
            <p className="text-fg-muted mt-1 text-sm">
              {!gatewayReady && payMethods.length === 0 && wurkEft
                ? 'Pay by bank transfer (EFT) below and tell us when you have — everything switches back on as soon as WURK confirms the payment, exactly as you left it.'
                : account.saved
                  ? 'Pay by card below — everything switches back on as soon as the payment is confirmed, exactly as you left it.'
                  : 'Add your billing details below, then pay by card. Everything switches back on as soon as the payment is confirmed.'}
            </p>
            {closed?.export_url && (
              <a className="text-link mt-2 inline-block text-sm underline" href={closed.export_url}>
                {__('Download all your data')}
              </a>
            )}
          </div>
        )}
        {!gatewayReady && payMethods.length === 0 && (
          <p role="status" className="bg-sunken text-fg-muted rounded-2xl p-4 text-sm">
            {wurkEft
              ? __('Card payments open shortly. Until then, pay WURK by bank transfer (EFT).')
              : __('Card payments are being set up and open shortly.')}
          </p>
        )}
        {(gatewayReady ? 1 : 0) + payMethods.length > 1 && (
          <fieldset className="border-border grid gap-2 rounded-2xl border p-4 text-sm">
            <legend className="px-1 font-semibold">{__('Pay with')}</legend>
            {gatewayReady && (
              <label className="flex items-center gap-2">
                <input
                  type="radio"
                  name="pay-with"
                  checked={payWith === ''}
                  onChange={() => setPayWith('')}
                />
                {__('Card (you can save it for automatic payments)')}
              </label>
            )}
            {payMethods.map((m) => (
              <label key={m.provider} className="flex items-center gap-2">
                <input
                  type="radio"
                  name="pay-with"
                  checked={payWith === m.provider}
                  onChange={() => setPayWith(m.provider)}
                />
                {m.name}
              </label>
            ))}
          </fieldset>
        )}
        {wurkEft && (
          <EftBox
            instructions={wurkEft}
            reference={reference}
            sent={eftSent}
            only={!gatewayReady && payMethods.length === 0}
            dueCents={subscription?.charge_total_cents ?? subscription?.period_total_cents ?? null}
          />
        )}

        {subscription && (
          <Card id="plan" className="scroll-mt-32">
            <CardHeader>
              <div className="flex items-start justify-between gap-4">
                <div>
                  <CardTitle>{subscription.package}</CardTitle>
                  <CardDescription>
                    {rand(subscription.period_total_cents)}{' '}
                    {subscription.period === 'yearly' ? 'a year' : 'a month'} {__('incl. VAT')}
                  </CardDescription>
                </div>
                <Badge
                  tone={
                    subscription.status === 'active'
                      ? 'success'
                      : subscription.status === 'trial'
                        ? 'brand'
                        : 'warning'
                  }
                  dot
                >
                  {subscription.status === 'pending_payment'
                    ? 'Waiting for payment'
                    : subscription.status === 'past_due'
                      ? 'Payment overdue'
                      : subscription.status === 'trial'
                        ? 'Free trial'
                        : 'Active'}
                </Badge>
              </div>
            </CardHeader>
            <CardContent className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
              <p className="text-fg-muted text-sm">
                {subscription.cancel_at &&
                  `Cancelled: everything keeps working until ${date(subscription.cancel_at)}, and nothing more is charged. `}
                {subscription.status === 'trial' &&
                  !subscription.cancel_at &&
                  (trial?.every_feature
                    ? `Trial with every feature until ${date(subscription.trial_ends_at)}, then ${subscription.package}. `
                    : `Trial ends ${date(subscription.trial_ends_at)}. `)}
                {subscription.status === 'trial' &&
                  !subscription.cancel_at &&
                  trial &&
                  (card
                    ? `First payment: ${rand(trial.first_charge_cents)} on ${date(subscription.trial_ends_at)} to your ${card.brand ?? 'card'} ending ${card.last4}.`
                    : `First payment: ${rand(trial.first_charge_cents)} on ${date(subscription.trial_ends_at)} — add a card or a debit order so it happens by itself.`)}
                {subscription.status === 'active' &&
                  !subscription.cancel_at &&
                  `Renews ${date(subscription.current_period_end)}: ${rand(subscription.charge_total_cents)}${card ? ` on your ${card.brand ?? 'card'} ending ${card.last4}` : ''}.`}
                {(subscription.status === 'pending_payment' ||
                  subscription.status === 'past_due') &&
                  'Not paid yet.'}
              </p>
              {(needsPayment ||
                subscription.status === 'trial' ||
                subscription.status === 'past_due') && (
                <Button disabled={!canPay} onClick={() => post('billing/pay')}>
                  {subscription.status === 'trial' && !needsPayment
                    ? 'Pay now to continue after the trial'
                    : `Pay ${rand(subscription.charge_total_cents)}`}
                </Button>
              )}
            </CardContent>
          </Card>
        )}

        {subscription && packagesOnSale.length > 0 && !subscription.cancel_at && (
          <ChangePackage subscription={subscription} packagesOnSale={packagesOnSale} />
        )}

        {subscription && <AddOns addons={addons} period={subscription.period} />}

        {subscription &&
          subscription.period === 'monthly' &&
          subscription.status === 'active' &&
          (yearlyBonusSite || yearlyBonusCredits > 0) &&
          !subscription.cancel_at && (
            <p className="text-fg-muted text-sm">
              {[
                'Pay yearly and get 2 months free',
                yearlyBonusSite && ', a free .co.za domain and a website built by WURK',
                yearlyBonusCredits > 0 && `, plus ${yearlyBonusCredits} bonus AI credits`,
                '. Switch under Change package.',
              ]
                .filter(Boolean)
                .join('')}
            </p>
          )}

        {bonus && <YearlyBonus bonus={bonus} />}

        {subscription && <Pause pause={pause} />}

        {subscription && ['trial', 'active', 'past_due'].includes(subscription.status) && (
          <CancelOrKeep cancelAt={subscription.cancel_at} trial={subscription.status === 'trial'} />
        )}

        <Details account={account} />

        <Card id="card" className="scroll-mt-32">
          <CardHeader>
            <CardTitle>{__('Card')}</CardTitle>
            <CardDescription>
              {__('We keep a secure token from Paystack, never your card number.')}
            </CardDescription>
          </CardHeader>
          <CardContent className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <p className="flex items-center gap-2.5">
              <CreditCard className="text-fg-muted size-5" aria-hidden />
              {card
                ? `${card.brand ?? 'Card'} ending ${card.last4}, expires ${card.expires}`
                : 'No card saved yet.'}
            </p>
            <Button variant="secondary" disabled={!canPay} onClick={() => post('billing/card')}>
              {card ? 'Use a different card' : 'Add a card'}
            </Button>
          </CardContent>
          <CardContent className="text-fg-muted pt-0 text-sm">
            {__('Adding a card makes a R1 check that is refunded straight away.')}
          </CardContent>
        </Card>

        <DebitOrder debitOrders={debitOrders} />

        {!creditPacksAllowed && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Need more WURK Credits?')}</CardTitle>
              <CardDescription>
                {__(
                  'Your package doesn’t include buying credit packs. Upgrade for more monthly credits.',
                )}
              </CardDescription>
            </CardHeader>
          </Card>
        )}

        {prepaid && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Pay as you go')}</CardTitle>
              <CardDescription>
                {__('Your plan is paid day by day from your WURK credits:')}{' '}
                {(prepaid.daily_milli / 1000).toLocaleString(undefined, {
                  maximumFractionDigits: 1,
                })}{' '}
                {__('credits a day.')}
              </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-3 text-sm">
              {prepaid.ran_out_on ? (
                <p role="alert" className="text-danger">
                  {__('Your credits ran out on')} {prepaid.ran_out_on}
                  {__('. Everything keeps working for')} {prepaid.grace_days}{' '}
                  {__('days from then. Top up to carry on.')}
                </p>
              ) : (
                <p>
                  {__('Your plan is paid until today, with credits for about')}{' '}
                  <strong>
                    {prepaid.days_left} {__('more')} {prepaid.days_left === 1 ? 'day' : 'days'}
                  </strong>
                  .
                </p>
              )}
              <form
                className="flex flex-wrap items-end gap-2"
                onSubmit={(e) => {
                  e.preventDefault();
                  post('billing/credits', { amount: topUp });
                }}
              >
                <Field label={`Top up any amount (from R${minTopUp})`}>
                  <Input
                    inputMode="decimal"
                    value={topUp}
                    onChange={(e) => setTopUp(e.target.value)}
                    placeholder={String(minTopUp)}
                  />
                </Field>
                <Button type="submit" disabled={!canPay || Number(topUp) < minTopUp}>
                  {__('Top up')}
                </Button>
              </form>
            </CardContent>
          </Card>
        )}

        <CreditSettings credits={credits} packs={packs} />

        {packs.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Buy WURK Credits')}</CardTitle>
              <CardDescription>
                {__('Bought credits never expire. Your monthly allowance is used first.')}
              </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-3 sm:grid-cols-3">
              {packs.map((p) => (
                <div key={p.id} className="border-border flex flex-col gap-3 rounded-xl border p-4">
                  <p>
                    <span className="block font-semibold">
                      {p.credits.toLocaleString()} {__('credits')}
                    </span>
                    <span className="text-fg-muted text-sm">
                      {rand(p.total_cents)} {__('incl. VAT')}
                    </span>
                  </p>
                  <Button
                    size="sm"
                    disabled={!canPay}
                    onClick={() =>
                      post('billing/credits', { pack_id: p.id, saved_card: card !== null })
                    }
                  >
                    {card ? `Buy with card ending ${card.last4}` : 'Buy'}
                  </Button>
                </div>
              ))}
            </CardContent>
          </Card>
        )}

        <Documents invoices={invoices} creditNotes={creditNotes} />

        {payments.length === 0 ? (
          <EmptyState
            icon={Receipt}
            title={__('No payments yet')}
            description={__('Your payments and receipts will appear here.')}
          />
        ) : (
          <Table label={__('Payments')}>
            <TableHeader>
              <TableRow>
                <TableHead>{__('Date')}</TableHead>
                <TableHead>{__('For')}</TableHead>
                <TableHead className="text-right">{__('Amount')}</TableHead>
                <TableHead>{__('Status')}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {payments.map((p) => (
                <TableRow key={p.id}>
                  <TableCell className="text-fg-muted">{date(p.at)}</TableCell>
                  <TableCell>{PURPOSE[p.purpose] ?? p.purpose}</TableCell>
                  <TableCell className="text-right tabular-nums">{rand(p.total_cents)}</TableCell>
                  <TableCell>
                    <Badge tone={STATUS_TONE[p.status] ?? 'neutral'} title={p.failure ?? undefined}>
                      {p.status === 'succeeded'
                        ? 'Paid'
                        : p.status === 'failed'
                          ? 'Failed'
                          : p.status === 'refunded'
                            ? 'Refunded'
                            : 'Waiting'}
                    </Badge>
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

/** Auto top-up and the monthly usage summary (Sprint 15.5b). */
function CreditSettings({ credits, packs }: { credits: Props['credits']; packs: Props['packs'] }) {
  const form = useForm({
    auto_top_up: credits.auto_top_up,
    pack_id: credits.pack_id ?? '',
    cap: credits.cap_cents === null ? '' : (credits.cap_cents / 100).toFixed(2),
    usage_summary: credits.usage_summary,
  });
  return (
    <Card id="credits" className="scroll-mt-32">
      <CardHeader>
        <CardTitle>{__('Credits')}</CardTitle>
      </CardHeader>
      <CardContent>
        <form
          aria-label={__('Credit settings')}
          className="grid gap-3 text-sm"
          onSubmit={(e) => {
            e.preventDefault();
            form.put(`${window.location.pathname.replace(/\/$/, '')}/credit-settings`, {
              preserveScroll: true,
            });
          }}
        >
          {packs.length > 0 && (
            <>
              <label className="flex items-center gap-2">
                <Checkbox
                  checked={form.data.auto_top_up}
                  onCheckedChange={(on) => form.setData('auto_top_up', on === true)}
                />
                {__('Top up automatically with my saved card when credits run low')}{' '}
                <HelpTip>
                  {__(
                    'When your credits drop below your low-balance warning, we buy the pack you choose with your saved card — never more than your monthly limit — and email you each time.',
                  )}
                </HelpTip>
              </label>
              {form.data.auto_top_up && (
                <div className="grid gap-3 sm:grid-cols-2">
                  <Field label={__('Pack to buy')} error={form.errors.pack_id}>
                    <select
                      className="border-border bg-bg h-10 w-full rounded-md border px-3"
                      value={form.data.pack_id}
                      onChange={(e) => form.setData('pack_id', e.target.value)}
                    >
                      <option value="">{__('Choose a pack')}</option>
                      {packs.map((p) => (
                        <option key={p.id} value={p.id}>
                          {p.name} — {p.credits} {__('credits')}
                        </option>
                      ))}
                    </select>
                  </Field>
                  <Field
                    label={__('Most to spend a month, excl. VAT (R, optional)')}
                    error={form.errors.cap}
                  >
                    <Input
                      inputMode="decimal"
                      value={form.data.cap}
                      onChange={(e) => form.setData('cap', e.target.value)}
                    />
                  </Field>
                  <p className="text-fg-muted sm:col-span-2">
                    {__('We email you every time we top up. Topped up this month:')}{' '}
                    {rand(credits.spent_cents)} {__('excl. VAT.')}
                  </p>
                </div>
              )}
            </>
          )}
          <label className="flex items-center gap-2">
            <Checkbox
              checked={form.data.usage_summary}
              onCheckedChange={(on) => form.setData('usage_summary', on === true)}
            />
            {__('Email me a monthly summary of the credits we used')}
          </label>
          <Button type="submit" className="justify-self-start" loading={form.processing}>
            {__('Save')}
          </Button>
        </form>
      </CardContent>
    </Card>
  );
}
