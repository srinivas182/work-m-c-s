import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { PageHeader } from '@/design-system/components/feedback';
import CounterQr, { type Charge, startCharge } from '@/components/CounterQr';
import AppShell from '@/layouts/AppShell';
import { rand } from '@/lib/money';
import { __, currencySymbol } from '@/i18n';

interface SaleRow {
  id: string;
  customer: string;
  amount_cents: number;
  method: string;
  method_key: string;
  status: 'recorded' | 'pending' | 'declined';
  by: string;
  refunded_cents: number;
  at: string;
  note: string | null;
  items?: string | null;
}
interface Product {
  id: string;
  name: string;
  price_cents: number;
  stock: number | null;
}
interface Props {
  branches: { id: string; name: string }[];
  methods: Record<string, string>;
  threshold: number;
  canApprove: boolean;
  canManage: boolean;
  sales: SaleRow[];
  counter: { providers: { key: string; name: string }[]; tap: string | null };
  products?: Product[];
}

export default function RecordSale({
  branches,
  methods,
  threshold,
  canApprove,
  canManage,
  sales,
  counter,
  products = [],
}: Props) {
  const base = window.location.pathname.replace(/\/$/, '');
  const errors = (usePage().props.errors ?? {}) as Record<string, string | undefined>;
  const form = useForm({
    name: '',
    phone: '',
    email: '',
    amount: '',
    method: 'cash',
    note: '',
    branch_id: branches[0]?.id ?? '',
    customer_code: '',
    charge_id: '',
    items: [] as { id: string; quantity: number }[],
  });
  // Sprint 109: what they bought, from the shop's products — the amount follows, and stock comes off.
  const [pick, setPick] = useState('');
  const lineTotal = (items: { id: string; quantity: number }[]) =>
    items.reduce(
      (t, l) => t + (products.find((p) => p.id === l.id)?.price_cents ?? 0) * l.quantity,
      0,
    );
  const setItems = (items: { id: string; quantity: number }[]) => {
    form.setData((d) => ({
      ...d,
      items,
      amount: items.length > 0 ? (lineTotal(items) / 100).toFixed(2) : d.amount,
    }));
  };
  // Sprint 40: a QR for the exact amount when the customer pays with SnapScan or Zapper.
  const [charge, setCharge] = useState<Charge | null>(null);
  const [qrError, setQrError] = useState<string | null>(null);
  const qrLive = form.data.method === 'qr' && counter.providers.length > 0;
  const done = () => {
    form.reset();
    setFound(null);
    setProven(null);
    setCharge(null);
  };
  const [proven, setProven] = useState<{ name: string; email: boolean } | null>(null);
  const [codeError, setCodeError] = useState<string | null>(null);
  const video = useRef<HTMLVideoElement>(null);
  const canScan =
    typeof window !== 'undefined' &&
    'BarcodeDetector' in window &&
    !!navigator.mediaDevices?.getUserMedia;
  const identify = async (code: string) => {
    const token =
      (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content ?? '';
    const r = await fetch(`${base}/identify`, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
      },
      body: JSON.stringify({ code }),
    });
    const body = (await r.json().catch(() => ({}))) as {
      customer?: { name: string; email: boolean };
      message?: string;
    };
    setProven(r.ok && body.customer ? body.customer : null);
    setCodeError(r.ok ? null : (body.message ?? 'That code couldn’t be checked.'));
  };
  type Detector = { detect: (v: HTMLVideoElement) => Promise<{ rawValue: string }[]> };
  const scan = async () => {
    const stream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: 'environment' },
    });
    if (!video.current) return;
    video.current.srcObject = stream;
    await video.current.play();
    const Ctor = (
      window as unknown as { BarcodeDetector: new (o: { formats: string[] }) => Detector }
    ).BarcodeDetector;
    const detector = new Ctor({ formats: ['qr_code'] });
    const stop = () => stream.getTracks().forEach((t) => t.stop());
    for (let i = 0; i < 300; i++) {
      // about 30 seconds
      const found = (await detector.detect(video.current).catch(() => []))[0]?.rawValue;
      if (found) {
        stop();
        form.setData('customer_code', found);
        await identify(found);
        return;
      }
      await new Promise((r) => setTimeout(r, 100));
    }
    stop();
  };
  const [found, setFound] = useState<{ name: string; email: boolean } | null | 'new'>(null);
  const [refund, setRefund] = useState<{
    id: string;
    amount: string;
    method: string;
    reason: string;
  } | null>(null);
  // How a sale paid each way can be paid back (Sprint 25.5); store credit only if the customer agrees.
  const CASH_BACK: [string, string][] = [
    ['cash', __('Cash')],
    ['store_credit', __('Store credit')],
  ];
  const backFor = (method: string) => BACK[method] ?? CASH_BACK;
  const BACK: Record<string, [string, string][]> = {
    cash: [
      ['cash', __('Cash')],
      ['store_credit', __('Store credit')],
    ],
    card: [
      ['card_machine', __('Card machine')],
      ['eft', __('EFT')],
      ['store_credit', __('Store credit')],
    ],
    eft: [
      ['eft', __('EFT')],
      ['cash', __('Cash')],
      ['store_credit', __('Store credit')],
    ],
    qr: [
      ['eft', __('EFT')],
      ['cash', __('Cash')],
      ['store_credit', __('Store credit')],
    ],
    account: [
      ['cash', __('Cash')],
      ['eft', __('EFT')],
      ['store_credit', __('Store credit')],
    ],
  };
  const find = async () => {
    const q = new URLSearchParams(
      form.data.phone ? { phone: form.data.phone } : { email: form.data.email },
    );
    const r = await fetch(`${base}/find?${q}`, { headers: { Accept: 'application/json' } });
    const c = r.ok
      ? ((await r.json()) as { customer: { name: string; email: boolean } | null }).customer
      : null;
    setFound(c ?? 'new');
    if (c) form.setData('name', c.name);
  };
  const act = (id: string, what: 'approve' | 'decline') =>
    router.post(`${base}/${id}/${what}`, {}, { preserveScroll: true });
  return (
    <AppShell title={__('Record sale')}>
      <Head title={__('Record sale')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('Record sale')}
          description={__(
            'An in-store sale, linked to the customer — it counts towards their rewards and the person who referred them.',
          )}
        />
        {errors.sale && (
          <p role="alert" className="text-danger text-sm">
            {errors.sale}
          </p>
        )}
        <Card>
          <CardContent className="pt-6">
            <form
              aria-label={__('Record a sale')}
              className="grid gap-4"
              onSubmit={(e) => {
                e.preventDefault();
                if (qrLive) {
                  return; // the QR buttons below take the payment first
                }
                form.post(base, { preserveScroll: true, onSuccess: done });
              }}
            >
              <div className="flex flex-wrap items-end gap-2">
                <Field
                  label={__('Customer’s code (from their account)')}
                  error={codeError ?? form.errors.customer_code}
                >
                  <Input
                    autoComplete="off"
                    value={form.data.customer_code}
                    onChange={(e) => {
                      form.setData('customer_code', e.target.value);
                      setProven(null);
                      setCodeError(null);
                    }}
                    onBlur={(e) => {
                      if (e.target.value.trim()) void identify(e.target.value.trim());
                    }}
                  />
                </Field>
                {canScan && (
                  <Button type="button" variant="secondary" onClick={() => void scan()}>
                    {__('Scan with camera')}
                  </Button>
                )}
              </div>
              {canScan && (
                <video
                  ref={video}
                  className="max-w-xs rounded-md"
                  muted
                  playsInline
                  aria-hidden="true"
                />
              )}
              {proven && (
                <p role="status" className="text-sm font-medium">
                  {__('Customer:')} {proven.name}
                  {proven.email ? ' (receipt by email)' : ''}
                </p>
              )}
              <div className="flex flex-wrap items-end gap-2" hidden={!!proven}>
                <Field label={__('Customer’s phone')} error={form.errors.phone}>
                  <Input
                    type="tel"
                    inputMode="tel"
                    autoComplete="off"
                    value={form.data.phone}
                    onChange={(e) => {
                      form.setData('phone', e.target.value);
                      setFound(null);
                    }}
                  />
                </Field>
                <Button
                  type="button"
                  variant="secondary"
                  onClick={() => void find()}
                  disabled={!form.data.phone && !form.data.email}
                >
                  {__('Find')}
                </Button>
              </div>
              <p aria-live="polite" className="text-sm">
                {found === 'new' && 'New customer — enter their name.'}
                {found !== null &&
                  found !== 'new' &&
                  `Found: ${found.name}${found.email ? ' (receipt by email)' : ''}`}
              </p>
              <div className="grid gap-4 sm:grid-cols-2">
                <Field label={__('Name')} error={form.errors.name}>
                  <Input
                    value={form.data.name}
                    maxLength={80}
                    onChange={(e) => form.setData('name', e.target.value)}
                  />
                </Field>
                <Field label={__('Email (optional — for their receipt)')} error={form.errors.email}>
                  <Input
                    type="email"
                    value={form.data.email}
                    maxLength={120}
                    onChange={(e) => form.setData('email', e.target.value)}
                  />
                </Field>
                {products.length > 0 && (
                  <fieldset className="grid gap-2 sm:col-span-2">
                    <legend className="mb-1 text-sm font-medium">
                      {__('What did they buy? (optional — stock comes off)')}
                    </legend>
                    <div className="flex flex-wrap gap-2">
                      <select
                        aria-label={__('Product')}
                        className="border-border bg-bg h-10 min-w-0 flex-1 rounded-md border px-3 text-sm"
                        value={pick}
                        onChange={(e) => setPick(e.target.value)}
                      >
                        <option value="">{__('Choose a product')}</option>
                        {products.map((p) => (
                          <option
                            key={p.id}
                            value={p.id}
                            disabled={p.stock !== null && p.stock <= 0}
                          >
                            {p.name} · {rand(p.price_cents)}
                            {p.stock !== null ? ` · ${p.stock} ${__('in stock')}` : ''}
                          </option>
                        ))}
                      </select>
                      <Button
                        type="button"
                        variant="secondary"
                        disabled={pick === ''}
                        onClick={() => {
                          const have = form.data.items.find((l) => l.id === pick);
                          setItems(
                            have
                              ? form.data.items.map((l) =>
                                  l.id === pick ? { ...l, quantity: l.quantity + 1 } : l,
                                )
                              : [...form.data.items, { id: pick, quantity: 1 }],
                          );
                          setPick('');
                        }}
                      >
                        {__('Add')}
                      </Button>
                    </div>
                    {form.data.items.length > 0 && (
                      <ul className="grid gap-1 text-sm" aria-label={__('Items in this sale')}>
                        {form.data.items.map((l) => {
                          const p = products.find((x) => x.id === l.id);
                          return (
                            <li key={l.id} className="flex items-center gap-2">
                              <input
                                type="number"
                                min={1}
                                aria-label={__('Quantity of :name', { name: p?.name ?? '' })}
                                className="border-border bg-bg h-8 w-16 rounded-md border px-2"
                                value={l.quantity}
                                onChange={(e) =>
                                  setItems(
                                    form.data.items.map((x) =>
                                      x.id === l.id
                                        ? {
                                            ...x,
                                            quantity: Math.max(1, Number(e.target.value) || 1),
                                          }
                                        : x,
                                    ),
                                  )
                                }
                              />
                              <span className="flex-1">{p?.name}</span>
                              <span>{rand((p?.price_cents ?? 0) * l.quantity)}</span>
                              <Button
                                type="button"
                                size="sm"
                                variant="ghost"
                                aria-label={__('Remove :name', { name: p?.name ?? '' })}
                                onClick={() =>
                                  setItems(form.data.items.filter((x) => x.id !== l.id))
                                }
                              >
                                ×
                              </Button>
                            </li>
                          );
                        })}
                      </ul>
                    )}
                    {(form.errors as Record<string, string | undefined>).items && (
                      <p role="alert" className="text-danger text-sm">
                        {(form.errors as Record<string, string | undefined>).items}
                      </p>
                    )}
                  </fieldset>
                )}
                <Field
                  label={__('Amount paid (:currency)', { currency: currencySymbol() })}
                  error={form.errors.amount}
                >
                  <Input
                    type="number"
                    inputMode="decimal"
                    min="0.01"
                    step="0.01"
                    value={form.data.amount}
                    onChange={(e) => form.setData('amount', e.target.value)}
                  />
                </Field>
                {branches.length > 0 && (
                  <Field label={__('Branch')} error={form.errors.branch_id}>
                    <select
                      className="border-border bg-bg h-10 w-full rounded-md border px-3 text-sm"
                      value={form.data.branch_id}
                      onChange={(e) => form.setData('branch_id', e.target.value)}
                    >
                      {branches.map((b) => (
                        <option key={b.id} value={b.id}>
                          {b.name}
                        </option>
                      ))}
                    </select>
                  </Field>
                )}
              </div>
              <fieldset className="grid gap-2">
                <legend className="text-sm font-medium">{__('How they paid')}</legend>
                <div className="flex flex-wrap gap-2">
                  {Object.entries(methods).map(([key, label]) => (
                    <label
                      key={key}
                      className={`border-border flex min-h-11 items-center gap-2 rounded-md border px-4 text-sm ${form.data.method === key ? 'ring-2' : ''}`}
                    >
                      <input
                        type="radio"
                        name="method"
                        value={key}
                        checked={form.data.method === key}
                        onChange={() => form.setData('method', key)}
                      />
                      {label}
                    </label>
                  ))}
                </div>
              </fieldset>
              <Field label={__('Note (optional)')} error={form.errors.note}>
                <Input
                  value={form.data.note}
                  maxLength={200}
                  onChange={(e) => form.setData('note', e.target.value)}
                />
              </Field>
              {threshold > 0 && !canApprove && (
                <p className="text-fg-muted text-sm">
                  {__('Sales over')} {rand(threshold)} {__('need a manager’s approval.')}
                </p>
              )}
              {form.data.method === 'card' && counter.tap && (
                <p className="text-fg-muted text-sm">
                  {__('Tap their card on your phone in the :app app, then record the sale here.', {
                    app: counter.tap,
                  })}
                </p>
              )}
              {qrLive && !charge && (
                <div className="flex flex-wrap gap-2">
                  {counter.providers.map((p) => (
                    <Button
                      key={p.key}
                      type="button"
                      disabled={form.data.amount === ''}
                      onClick={async () => {
                        const c = await startCharge(p.key, form.data.amount, form.data.branch_id);
                        if (typeof c === 'string') setQrError(c);
                        else {
                          setQrError(null);
                          setCharge(c);
                        }
                      }}
                    >
                      {__('Show :app QR code', { app: p.name })}
                    </Button>
                  ))}
                </div>
              )}
              {qrError && (
                <p role="alert" className="text-danger text-sm">
                  {qrError}
                </p>
              )}
              {charge && (
                <CounterQr
                  charge={charge}
                  onCancel={() => setCharge(null)}
                  onPaid={(c) => {
                    form.transform((d) => ({ ...d, charge_id: c.id }));
                    form.post(base, { preserveScroll: true, onSuccess: done });
                  }}
                />
              )}
              {!qrLive && (
                <Button type="submit" className="justify-self-start" loading={form.processing}>
                  {__('Record sale')}
                </Button>
              )}
            </form>
          </CardContent>
        </Card>

        <section aria-labelledby="recent-title" className="grid gap-3">
          <h2 id="recent-title" className="text-lg font-semibold">
            {__('Today and waiting for approval')}
          </h2>
          {sales.length === 0 ? (
            <p className="text-fg-muted text-sm">{__('No sales recorded today.')}</p>
          ) : (
            <ul aria-label={__('Recent sales')} className="grid gap-2">
              {sales.map((s) => (
                <li key={s.id} className="border-border grid gap-2 rounded-lg border p-3 text-sm">
                  <div className="flex flex-wrap items-center gap-2">
                    <strong>{s.customer}</strong> {rand(s.amount_cents)} · {s.method} · {s.at}{' '}
                    {s.items ? `· ${s.items} ` : ''}
                    {__('· by')} {s.by}
                    {s.status === 'pending' && <Badge tone="warning">{__('Needs approval')}</Badge>}
                    {s.status === 'declined' && <Badge tone="neutral">{__('Declined')}</Badge>}
                    {s.refunded_cents > 0 && (
                      <Badge tone="neutral">
                        {__('Refunded')} {rand(s.refunded_cents)}
                      </Badge>
                    )}
                  </div>
                  {s.note && <span className="text-fg-muted">{s.note}</span>}
                  {canApprove && s.status === 'pending' && (
                    <div className="flex gap-2">
                      <Button size="sm" onClick={() => act(s.id, 'approve')}>
                        {__('Approve')}
                      </Button>
                      <Button size="sm" variant="ghost" onClick={() => act(s.id, 'decline')}>
                        {__('Decline')}
                      </Button>
                    </div>
                  )}
                  {canApprove &&
                    s.status === 'recorded' &&
                    s.refunded_cents < s.amount_cents &&
                    (refund?.id === s.id ? (
                      <form
                        aria-label={`Refund ${s.customer}’s sale`}
                        className="flex flex-wrap items-end gap-2"
                        onSubmit={(e) => {
                          e.preventDefault();
                          router.post(
                            `${base}/${s.id}/refund`,
                            {
                              amount: refund.amount,
                              method: refund.method,
                              reason: refund.reason || null,
                            },
                            { preserveScroll: true, onSuccess: () => setRefund(null) },
                          );
                        }}
                      >
                        <Field label={__('Refund (:currency)', { currency: currencySymbol() })}>
                          <Input
                            type="number"
                            inputMode="decimal"
                            min="0.01"
                            step="0.01"
                            value={refund.amount}
                            onChange={(e) => setRefund({ ...refund, amount: e.target.value })}
                          />
                        </Field>
                        <Field label={__('Paid back by')}>
                          {(control) => (
                            <select
                              {...control}
                              className="border-border bg-bg h-9 rounded-md border px-2 text-sm"
                              value={refund.method}
                              onChange={(e) => setRefund({ ...refund, method: e.target.value })}
                            >
                              {backFor(s.method_key).map(([k, label]) => (
                                <option key={k} value={k}>
                                  {label}
                                </option>
                              ))}
                            </select>
                          )}
                        </Field>
                        <Field label={__('Why')}>
                          <Input
                            value={refund.reason}
                            maxLength={200}
                            onChange={(e) => setRefund({ ...refund, reason: e.target.value })}
                          />
                        </Field>
                        <Button size="sm" type="submit">
                          {__('Refund')}
                        </Button>
                        <Button size="sm" variant="ghost" onClick={() => setRefund(null)}>
                          {__('Cancel')}
                        </Button>
                      </form>
                    ) : (
                      <Button
                        size="sm"
                        variant="ghost"
                        className="justify-self-start"
                        onClick={() =>
                          setRefund({
                            id: s.id,
                            amount: String((s.amount_cents - s.refunded_cents) / 100),
                            method: backFor(s.method_key)[0]?.[0] ?? 'cash',
                            reason: '',
                          })
                        }
                      >
                        {__('Refund…')}
                      </Button>
                    ))}
                </li>
              ))}
            </ul>
          )}
        </section>

        {canManage && <ApprovalLimit threshold={threshold} />}
      </div>
    </AppShell>
  );
}

function ApprovalLimit({ threshold }: { threshold: number }) {
  const settings = `${window.location.pathname.replace(/\/sales\/?$/, '')}/settings/sales`;
  const form = useForm({ amount: String(threshold / 100) });
  return (
    <Card>
      <CardHeader>
        <CardTitle>{__('Approval')}</CardTitle>
      </CardHeader>
      <CardContent>
        <form
          aria-label={__('Approval limit')}
          className="flex flex-wrap items-end gap-3"
          onSubmit={(e) => {
            e.preventDefault();
            form.put(settings, { preserveScroll: true });
          }}
        >
          <Field
            label={__('Sales over this amount need a manager (R; 0 = never)')}
            error={form.errors.amount}
          >
            <Input
              type="number"
              inputMode="decimal"
              min="0"
              step="0.01"
              value={form.data.amount}
              onChange={(e) => form.setData('amount', e.target.value)}
            />
          </Field>
          <Button type="submit" loading={form.processing}>
            {__('Save')}
          </Button>
        </form>
      </CardContent>
    </Card>
  );
}
