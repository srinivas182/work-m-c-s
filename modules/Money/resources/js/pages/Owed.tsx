import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { PageHeader } from '@/design-system/components/feedback';
import { ShareBar } from '@/components/charts';
import AppShell from '@/layouts/AppShell';
import { __, currencySymbol, money } from '@/i18n';
import { MainAction } from '@/components/page-kit/MainAction';

interface Owed {
  key: string;
  kind: 'invoice' | 'deposit' | 'order' | 'sale';
  title: string;
  customer: string;
  phone: string | null;
  amount_cents: number;
  since: string;
  due: string | null;
  link: string;
  settle?: string;
}
interface InvoiceRow {
  id: string;
  label: string;
  customer: string;
  total_cents: number;
  status: 'draft' | 'sent' | 'quote' | 'paid' | 'void';
  /** A quote the customer accepts first (Sprint 86). */
  quote: boolean;
  due_on: string;
  overdue: boolean;
  sent_by: string | null;
  reminders_sent: number;
  reminders_on: boolean;
  paid_how: string | null;
  refunded_cents: number;
  link: string;
  whatsapp: string;
  has_phone: boolean;
}
interface Props {
  owed: Owed[];
  total_cents: number;
  invoices: InvoiceRow[];
  paidMethods: Record<string, string>;
  /** How a paid invoice can be paid back (25.5). */
  refundMethods: Record<string, string>;
  today: string;
  /** The business's country's tax today (Sprint 25.1), e.g. VAT 15%. */
  tax: { name: string; rate: number };
}

/** Refund all or part of a paid invoice (25.5): online payments go back the same way; others are recorded by hand. */
function RefundInvoice({
  invoice,
  methods,
}: {
  invoice: InvoiceRow;
  methods: Record<string, string>;
}) {
  const [open, setOpen] = useState(false);
  const left = invoice.total_cents - invoice.refunded_cents;
  const online = invoice.paid_how === 'online';
  const choices = Object.entries(methods).filter(([k]) =>
    online ? k === 'provider' || k === 'eft' : k !== 'provider',
  );
  const form = useForm({
    amount: (left / 100).toFixed(2),
    method: choices[0]?.[0] ?? '',
    reason: '',
    note: '',
  });
  if (left <= 0) return <span className="text-fg-muted">{__('Refunded in full')}</span>;
  if (!open)
    return (
      <Button
        size="sm"
        variant="ghost"
        aria-label={__('Refund :invoice', { invoice: invoice.label })}
        onClick={() => setOpen(true)}
      >
        {__('Refund')}
      </Button>
    );
  return (
    <form
      className="border-border grid w-full gap-3 rounded-md border p-3"
      onSubmit={(e) => {
        e.preventDefault();
        form.post(`${tenantBase()}/money/invoices/${invoice.id}/refund`, {
          preserveScroll: true,
          onSuccess: () => setOpen(false),
        });
      }}
    >
      <div className="grid gap-3 sm:grid-cols-2">
        <Field
          label={__('Amount (:currency)', { currency: currencySymbol() })}
          error={form.errors.amount}
        >
          <Input
            inputMode="decimal"
            value={form.data.amount}
            onChange={(e) => form.setData('amount', e.target.value)}
          />
        </Field>
        <Field label={__('Paid back by')} error={form.errors.method}>
          {(control) => (
            <select
              {...control}
              className="border-border bg-bg h-9 rounded-md border px-2 text-sm"
              value={form.data.method}
              onChange={(e) => form.setData('method', e.target.value)}
            >
              {choices.map(([k, label]) => (
                <option key={k} value={k}>
                  {label}
                </option>
              ))}
            </select>
          )}
        </Field>
      </div>
      <Field label={__('Why (kept with the refund)')} error={form.errors.reason}>
        <Input
          value={form.data.reason}
          maxLength={200}
          onChange={(e) => form.setData('reason', e.target.value)}
        />
      </Field>
      <Field label={__('Note for the customer (optional)')} error={form.errors.note}>
        <Input
          value={form.data.note}
          maxLength={500}
          onChange={(e) => form.setData('note', e.target.value)}
        />
      </Field>
      <div className="flex gap-2">
        <Button size="sm" type="submit" loading={form.processing}>
          {__('Refund')}
        </Button>
        <Button size="sm" variant="ghost" type="button" onClick={() => setOpen(false)}>
          {__('Cancel')}
        </Button>
      </div>
    </form>
  );
}

/** Rand as WURK writes it everywhere: R1 380.00 (the server's own format). */
const rand = (c: number) => money(c); // the business's currency (25.1b)
const tenantBase = () => '/' + window.location.pathname.split('/')[1];
const KIND: Record<Owed['kind'], string> = {
  invoice: 'Invoice',
  deposit: 'Deposit',
  order: 'Order',
  sale: 'On account',
};

/** Mark something paid in person or by EFT. */
function PaidButton({
  path,
  label,
  methods,
}: {
  path: string;
  label: string;
  methods: Props['paidMethods'];
}) {
  const [open, setOpen] = useState(false);
  if (!open) {
    return (
      <Button
        size="sm"
        variant="secondary"
        aria-label={`Mark paid: ${label}`}
        onClick={() => setOpen(true)}
      >
        {__('Mark paid')}
      </Button>
    );
  }
  return (
    <span className="flex flex-wrap gap-1">
      {Object.entries(methods).map(([how, name]) => (
        <Button
          key={how}
          size="sm"
          variant="secondary"
          aria-label={`${name}: ${label}`}
          onClick={() =>
            router.post(`${tenantBase()}${path}`, { how, to: 'paid' }, { preserveScroll: true })
          }
        >
          {name}
        </Button>
      ))}
    </span>
  );
}

/**
 * Sprint 144: "Send a quote" from a website enquiry (or a job, a chat) opens this form filled in:
 * ?new=quote&name=…&phone=…&email=…&line=…&amount=…
 */
export function prefilled(search: string) {
  const q = new URLSearchParams(search);
  const amount = Number(q.get('amount') ?? '');
  return {
    customer_name: (q.get('name') ?? '').slice(0, 120),
    customer_phone: (q.get('phone') ?? '').slice(0, 30),
    customer_email: (q.get('email') ?? '').slice(0, 255),
    line: (q.get('line') ?? '').slice(0, 200),
    unit: Number.isFinite(amount) && amount > 0 ? amount : '',
    quote: q.get('new') === 'quote',
  };
}

function NewInvoice({ today, tax }: { today: string; tax: Props['tax'] }) {
  const due = new Date(Date.parse(today) + 7 * 86400000).toISOString().slice(0, 10);
  const pre = prefilled(typeof window === 'undefined' ? '' : window.location.search);
  const form = useForm({
    customer_name: pre.customer_name,
    customer_phone: pre.customer_phone,
    customer_email: pre.customer_email,
    lines: [{ description: pre.line, quantity: 1, unit: pre.unit as string | number }],
    due_on: due,
    vat: false,
    vat_number: '',
    send: true,
    quote: pre.quote,
  });
  const errors = form.errors as Record<string, string | undefined>;
  const total =
    form.data.lines.reduce((t, l) => t + Number(l.quantity || 0) * Number(l.unit || 0), 0) *
    (form.data.vat ? 1.15 : 1);
  const setLine = (i: number, k: 'description' | 'quantity' | 'unit', v: string) =>
    form.setData(
      'lines',
      form.data.lines.map((l, j) =>
        j === i ? { ...l, [k]: k === 'quantity' ? Number(v) : v } : l,
      ),
    );
  return (
    <form
      className="grid gap-3"
      onSubmit={(e) => {
        e.preventDefault();
        form.post(`${tenantBase()}/money/invoices`, {
          preserveScroll: true,
          onSuccess: () => form.reset(),
        });
      }}
    >
      <Field label={__('Customer’s name')} error={form.errors.customer_name}>
        <Input
          value={form.data.customer_name}
          onChange={(e) => form.setData('customer_name', e.target.value)}
        />
      </Field>
      <div className="grid gap-3 sm:grid-cols-2">
        <Field label={__('Mobile (for WhatsApp or SMS)')} error={form.errors.customer_phone}>
          <Input
            type="tel"
            value={form.data.customer_phone}
            onChange={(e) => form.setData('customer_phone', e.target.value)}
          />
        </Field>
        <Field label={__('Email')} error={form.errors.customer_email}>
          <Input
            type="email"
            value={form.data.customer_email}
            onChange={(e) => form.setData('customer_email', e.target.value)}
          />
        </Field>
      </div>
      <fieldset className="grid gap-2">
        <legend className="mb-1 text-sm font-medium">{__('What it’s for')}</legend>
        {form.data.lines.map((l, i) => (
          <div key={i} className="grid grid-cols-[1fr_4.5rem_6.5rem] gap-2">
            <Input
              aria-label={`Line ${i + 1}: description`}
              placeholder={__('e.g. Wedding hair, 3 people')}
              value={l.description}
              onChange={(e) => setLine(i, 'description', e.target.value)}
            />
            <Input
              aria-label={`Line ${i + 1}: quantity`}
              inputMode="numeric"
              value={String(l.quantity)}
              onChange={(e) => setLine(i, 'quantity', e.target.value)}
            />
            <Input
              aria-label={__('Line :n: price each (:currency)', {
                n: i + 1,
                currency: currencySymbol(),
              })}
              inputMode="decimal"
              placeholder={__('R')}
              value={String(l.unit)}
              onChange={(e) => setLine(i, 'unit', e.target.value)}
            />
          </div>
        ))}
        {(errors.lines ?? errors['lines.0.unit'] ?? errors['lines.0.description']) && (
          <p className="text-danger text-sm">
            {errors.lines ?? errors['lines.0.unit'] ?? errors['lines.0.description']}
          </p>
        )}
        <Button
          type="button"
          size="sm"
          variant="ghost"
          onClick={() =>
            form.setData('lines', [...form.data.lines, { description: '', quantity: 1, unit: '' }])
          }
        >
          {__('Add a line')}
        </Button>
      </fieldset>
      <div className="grid gap-3 sm:grid-cols-2">
        <Field
          label={form.data.quote ? __('Valid until') : __('Due on')}
          error={form.errors.due_on}
        >
          <Input
            type="date"
            value={form.data.due_on}
            onChange={(e) => form.setData('due_on', e.target.value)}
          />
        </Field>
        <div className="grid content-end gap-2 text-sm">
          <label className="flex items-center gap-2">
            <input
              type="checkbox"
              checked={form.data.quote}
              onChange={(e) => form.setData('quote', e.target.checked)}
            />
            {__('It’s a quote — the customer accepts it first')}
          </label>
          <label className="flex items-center gap-2">
            <input
              type="checkbox"
              checked={form.data.vat}
              onChange={(e) => form.setData('vat', e.target.checked)}
            />
            {__('Add :tax (:rate%) — I’m registered for it', { tax: tax.name, rate: tax.rate })}
          </label>
        </div>
      </div>
      {form.data.vat && (
        <Field label={__('Your :tax number', { tax: tax.name })} error={form.errors.vat_number}>
          <Input
            value={form.data.vat_number}
            onChange={(e) => form.setData('vat_number', e.target.value)}
          />
        </Field>
      )}
      <p className="text-sm font-medium">
        {__('Total:')} {rand(Math.round(total * 100))}
      </p>
      <div className="flex flex-wrap gap-2">
        <Button type="submit" loading={form.processing} onClick={() => form.setData('send', true)}>
          {__('Save and send')}
        </Button>
        <Button type="submit" variant="secondary" onClick={() => form.setData('send', false)}>
          {__('Save as a draft')}
        </Button>
      </div>
    </form>
  );
}

/** Money owed by how long since it was due (or since it started, when there's no due date). */
function ageing(owed: Owed[]): { label: string; value: number }[] {
  const now = Date.now();
  const buckets = [
    { label: __('Under 30 days'), value: 0 },
    { label: __('30–60 days'), value: 0 },
    { label: __('60–90 days'), value: 0 },
    { label: __('Over 90 days'), value: 0 },
  ];
  for (const o of owed) {
    const days = Math.max(0, Math.floor((now - Date.parse(o.due ?? o.since)) / 86_400_000));
    const b = buckets[days < 30 ? 0 : days < 60 ? 1 : days < 90 ? 2 : 3];
    if (b) b.value += o.amount_cents;
  }
  return buckets;
}

export default function Owed({
  owed,
  total_cents,
  invoices,
  paidMethods,
  refundMethods,
  today,
  tax,
}: Props) {
  const warning = (usePage().props.flash as { warning?: string | null } | undefined)?.warning;
  const post = (path: string, data: Record<string, string> = {}) =>
    router.post(`${tenantBase()}${path}`, data, { preserveScroll: true });
  return (
    <AppShell title={__('Who owes me')}>
      <Head title={__('Who owes me')} />
      <MainAction label={__('New invoice')} target="new-invoice" />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          title={__('Who owes me')}
          description={__(
            'Money customers still owe you: deposits, pay-later orders, sales on account and invoices — in one list.',
          )}
        />
        {warning && (
          <p role="alert" className="text-danger text-sm">
            {warning}
          </p>
        )}
        <Card>
          <CardHeader>
            <CardTitle>
              {owed.length === 0
                ? 'Nobody owes you anything'
                : `${rand(total_cents)} owed by ${owed.length} ${owed.length === 1 ? 'customer' : 'customers'}`}
            </CardTitle>
          </CardHeader>
          {owed.length > 0 && (
            <CardContent className="grid gap-5">
              {/* 125.2: how long it's been owed — the older it is, the less likely it's paid. */}
              <ShareBar title={__('How long it’s been owed')} points={ageing(owed)} format={rand} />
              <ul className="grid gap-3 text-sm">
                {owed.map((o) => (
                  <li
                    key={o.key}
                    className="border-border flex flex-wrap items-center justify-between gap-2 border-b pb-3 last:border-0"
                  >
                    <div>
                      <p className="font-medium">
                        {o.customer} · {rand(o.amount_cents)}
                      </p>
                      <p className="text-fg-muted">
                        {KIND[o.kind]}: {o.title}
                        {o.due ? ` · due ${o.due}` : ` · since ${o.since}`}
                        {o.due && o.due < today ? ' · overdue' : ''}
                      </p>
                    </div>
                    <span className="flex flex-wrap gap-2">
                      <Button size="sm" variant="ghost" asChild>
                        <a
                          href={`${tenantBase()}${o.link}`}
                          aria-label={`Open: ${o.title}, ${o.customer}`}
                        >
                          {__('Open')}
                        </a>
                      </Button>
                      {o.settle && (
                        <PaidButton
                          path={o.settle}
                          label={`${o.title}, ${o.customer}`}
                          methods={paidMethods}
                        />
                      )}
                    </span>
                  </li>
                ))}
              </ul>
            </CardContent>
          )}
        </Card>
        <Card id="new-invoice" className="scroll-mt-24">
          <CardHeader>
            <CardTitle>
              {typeof window !== 'undefined' && prefilled(window.location.search).quote
                ? __('New quote')
                : __('New invoice')}
            </CardTitle>
          </CardHeader>
          <CardContent>
            <NewInvoice today={today} tax={tax} />
          </CardContent>
        </Card>
        {invoices.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Invoices')}</CardTitle>
            </CardHeader>
            <CardContent>
              <ul className="grid gap-3 text-sm">
                {invoices.map((i) => (
                  <li
                    id={`invoice-${i.id}`}
                    key={i.id}
                    className="border-border target:bg-accent target:ring-primary grid scroll-mt-24 gap-2 rounded-md border-b pb-3 last:border-0 target:ring-2"
                  >
                    <p className="flex flex-wrap justify-between gap-2">
                      <span className="font-medium">
                        {i.label} · {i.customer} · {rand(i.total_cents)}
                      </span>
                      <span className={i.overdue ? 'text-danger' : 'text-fg-muted'}>
                        {i.status === 'paid'
                          ? `Paid${i.paid_how ? ` (${i.paid_how.replace('_', ' ')})` : ''}`
                          : i.status === 'void'
                            ? 'Cancelled'
                            : i.status === 'draft'
                              ? i.quote
                                ? __('Draft quote')
                                : 'Draft'
                              : i.status === 'quote'
                                ? __('Quote sent · valid until :date', { date: i.due_on })
                                : `${i.overdue ? 'Overdue' : 'Due'} ${i.due_on}${i.reminders_sent > 0 ? ` · ${i.reminders_sent} reminder${i.reminders_sent === 1 ? '' : 's'}` : ''}`}
                      </span>
                    </p>
                    {i.status === 'paid' && (
                      <div className="flex flex-wrap gap-2">
                        <RefundInvoice invoice={i} methods={refundMethods} />
                      </div>
                    )}
                    {(i.status === 'draft' || i.status === 'sent' || i.status === 'quote') && (
                      <div className="flex flex-wrap gap-2">
                        {i.status === 'quote' ? null : i.status === 'draft' ? (
                          <Button
                            size="sm"
                            aria-label={`Send ${i.label}`}
                            onClick={() => post(`/money/invoices/${i.id}/send`)}
                          >
                            {__('Send')}
                          </Button>
                        ) : (
                          <Button
                            size="sm"
                            variant="secondary"
                            aria-label={`Send a reminder for ${i.label}`}
                            onClick={() => post(`/money/invoices/${i.id}/remind`)}
                          >
                            {__('Send a reminder')}
                          </Button>
                        )}
                        {i.has_phone && (
                          <Button size="sm" variant="secondary" asChild>
                            <a
                              href={i.whatsapp}
                              target="_blank"
                              rel="noopener noreferrer"
                              aria-label={`Share on WhatsApp: ${i.label}`}
                            >
                              {__('Share on WhatsApp')}
                            </a>
                          </Button>
                        )}
                        <Button
                          size="sm"
                          variant="ghost"
                          aria-label={`Copy link: ${i.label}`}
                          onClick={() => void navigator.clipboard?.writeText(i.link)}
                        >
                          {__('Copy link')}
                        </Button>
                        {!i.quote && (
                          <PaidButton
                            path={`/money/invoices/${i.id}/paid`}
                            label={i.label}
                            methods={paidMethods}
                          />
                        )}
                        {i.status === 'sent' && (
                          <label className="flex items-center gap-2">
                            <input
                              type="checkbox"
                              checked={i.reminders_on}
                              onChange={(e) =>
                                router.put(
                                  `${tenantBase()}/money/invoices/${i.id}/reminders`,
                                  { on: e.target.checked },
                                  { preserveScroll: true },
                                )
                              }
                            />
                            {__('Automatic reminders')}
                          </label>
                        )}
                        <Button
                          size="sm"
                          variant="ghost"
                          aria-label={`Cancel invoice ${i.label}`}
                          onClick={() => post(`/money/invoices/${i.id}/void`)}
                        >
                          {__('Cancel invoice')}
                        </Button>
                      </div>
                    )}
                  </li>
                ))}
              </ul>
            </CardContent>
          </Card>
        )}
      </div>
    </AppShell>
  );
}
