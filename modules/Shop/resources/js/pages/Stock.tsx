import { Head, router, useForm } from '@inertiajs/react';
import { Camera, ScanLine } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { ShareBar } from '@/components/charts';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import AppShell from '@/layouts/AppShell';
import { __, moneyShort } from '@/i18n';

interface Item {
  id: string;
  name: string;
  sku: string | null;
  barcode: string | null;
  quantity: number;
  /** 126.2: selling price, for what the stock on the shelf is worth. */
  price_cents: number;
  low_at: number | null;
  reorder_qty: number | null;
  supplier_id: string | null;
}

interface LowItem {
  variant_id: string;
  name: string;
  code: string | null;
  have: number;
  order: number;
}

interface Props {
  branch: string;
  branches: { id: string; name: string }[];
  items: Item[];
  suppliers: {
    id: string;
    name: string;
    whatsapp: string | null;
    email: string | null;
    low: LowItem[];
    reorder: { text: string; link: string | null } | null;
  }[];
  lowWithoutSupplier: LowItem[];
}

interface Detector {
  detect(source: HTMLVideoElement): Promise<{ rawValue: string }[]>;
}

const base = () => '/' + window.location.pathname.split('/')[1] + '/shop/stock';

/** The phone's camera reads barcodes where the browser can (Chrome on Android); a handheld scanner types into the box. */
function CameraScanner({
  onCode,
  onClose,
}: {
  onCode: (code: string) => void;
  onClose: () => void;
}) {
  const video = useRef<HTMLVideoElement>(null);
  useEffect(() => {
    const Ctor = (
      window as unknown as { BarcodeDetector?: new (o: { formats: string[] }) => Detector }
    ).BarcodeDetector;
    if (!Ctor) return;
    const detector = new Ctor({
      formats: ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39', 'qr_code'],
    });
    let stream: MediaStream | null = null;
    let stop = false;
    void navigator.mediaDevices
      .getUserMedia({ video: { facingMode: 'environment' } })
      .then(async (s) => {
        stream = s;
        if (!video.current) return;
        video.current.srcObject = s;
        await video.current.play();
        const tick = async () => {
          if (stop || !video.current) return;
          const found = await detector.detect(video.current).catch(() => []);
          if (found[0]?.rawValue) {
            onCode(found[0].rawValue);
            return;
          }
          window.setTimeout(() => void tick(), 250);
        };
        void tick();
      })
      .catch(() => onClose());
    return () => {
      stop = true;
      stream?.getTracks().forEach((t) => t.stop());
    };
  }, [onCode, onClose]);
  return (
    <div className="grid gap-2">
      <video ref={video} className="aspect-video w-full rounded-lg bg-black" muted playsInline />
      <Button variant="ghost" size="sm" className="w-fit" onClick={onClose}>
        {__('Close the camera')}
      </Button>
    </div>
  );
}

function ItemRow({
  item,
  suppliers,
  branch,
  highlight,
}: {
  item: Item;
  suppliers: Props['suppliers'];
  branch: string;
  highlight: boolean;
}) {
  const [qty, setQty] = useState('');
  const [open, setOpen] = useState(false);
  const settings = useForm({
    barcode: item.barcode ?? '',
    low_at: item.low_at === null ? '' : String(item.low_at),
    reorder_qty: item.reorder_qty === null ? '' : String(item.reorder_qty),
    supplier_id: item.supplier_id ?? '',
  });
  const send = (reason: 'received' | 'counted') =>
    router.post(
      base(),
      { variant_id: item.id, quantity: Number(qty), reason, branch_id: branch },
      { preserveScroll: true, onSuccess: () => setQty('') },
    );
  const low = item.low_at !== null && item.quantity <= item.low_at;
  return (
    <li
      id={`item-${item.id}`}
      className={`border-border grid gap-2 rounded-lg border p-3 ${highlight ? 'ring-brand-9 ring-2' : ''}`}
    >
      <div className="flex flex-wrap items-center justify-between gap-2">
        <span>
          <span className="font-medium">{item.name}</span>
          <span className="text-fg-muted block text-xs">
            {[item.sku, item.barcode].filter(Boolean).join(' · ')}
          </span>
        </span>
        <span className="flex items-center gap-2">
          <span className="text-lg font-semibold tabular-nums">{item.quantity}</span>
          {item.quantity <= 0 ? (
            <Badge tone="danger">{__('Out of stock')}</Badge>
          ) : (
            low && <Badge tone="warning">{__('Running low')}</Badge>
          )}
        </span>
      </div>
      <div className="flex flex-wrap items-end gap-2">
        <Input
          aria-label={__('How many')}
          inputMode="numeric"
          className="w-24"
          value={qty}
          onChange={(e) => setQty(e.target.value.replace(/[^0-9]/g, ''))}
        />
        <Button size="sm" disabled={qty === ''} onClick={() => send('received')}>
          {__('Delivery in (+)')}
        </Button>
        <Button size="sm" variant="secondary" disabled={qty === ''} onClick={() => send('counted')}>
          {__('Counted (set to)')}
        </Button>
        <Button size="sm" variant="ghost" onClick={() => setOpen(!open)}>
          {__('Barcode, low level, supplier')}
        </Button>
      </div>
      {open && (
        <form
          className="grid gap-2 sm:grid-cols-4 sm:items-end"
          onSubmit={(e) => {
            e.preventDefault();
            settings.transform((d) => ({
              ...d,
              low_at: d.low_at === '' ? null : Number(d.low_at),
              reorder_qty: d.reorder_qty === '' ? null : Number(d.reorder_qty),
              supplier_id: d.supplier_id || null,
            }));
            settings.put(`${base()}/items/${item.id}`, { preserveScroll: true });
          }}
        >
          <Field label={__('Barcode')}>
            <Input
              value={settings.data.barcode}
              onChange={(e) => settings.setData('barcode', e.target.value)}
            />
          </Field>
          <Field label={__('Running low at')}>
            <Input
              inputMode="numeric"
              value={settings.data.low_at}
              onChange={(e) => settings.setData('low_at', e.target.value)}
            />
          </Field>
          <Field label={__('Order how many')}>
            <Input
              inputMode="numeric"
              value={settings.data.reorder_qty}
              onChange={(e) => settings.setData('reorder_qty', e.target.value)}
            />
          </Field>
          <Field label={__('Supplier')}>
            <select
              className="border-border bg-bg h-9 rounded-md border px-2 text-sm"
              value={settings.data.supplier_id}
              onChange={(e) => settings.setData('supplier_id', e.target.value)}
            >
              <option value="">{__('None')}</option>
              {suppliers.map((s) => (
                <option key={s.id} value={s.id}>
                  {s.name}
                </option>
              ))}
            </select>
          </Field>
          <Button
            type="submit"
            size="sm"
            variant="secondary"
            className="w-fit"
            loading={settings.processing}
          >
            {__('Save')}
          </Button>
        </form>
      )}
    </li>
  );
}

/** Shop → Stock (Sprint 38). */
export default function Stock({ branch, branches, items, suppliers, lowWithoutSupplier }: Props) {
  const [search, setSearch] = useState('');
  const [found, setFound] = useState<string | null>(null);
  const [notFound, setNotFound] = useState(false);
  const [camera, setCamera] = useState(false);
  const [view, setView] = useState<'all' | 'low' | 'out'>('all');
  const canScan =
    typeof window !== 'undefined' && 'BarcodeDetector' in window && !!navigator.mediaDevices;
  const supplier = useForm({ name: '', whatsapp: '', email: '' });
  const lookUp = async (code: string) => {
    setCamera(false);
    setSearch(code);
    const r = await fetch(`${base()}/find?code=${encodeURIComponent(code)}`, {
      headers: { Accept: 'application/json' },
    });
    if (!r.ok) {
      setFound(null);
      setNotFound(true);
      return;
    }
    const d = (await r.json()) as { id: string };
    setNotFound(false);
    setFound(d.id);
    document
      .getElementById(`item-${d.id}`)
      ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
  };
  // 126.2: what needs attention first — out of stock and running low, counted and listed up front.
  const isOut = (i: Item) => i.quantity <= 0;
  const isLow = (i: Item) => !isOut(i) && i.low_at !== null && i.quantity <= i.low_at;
  const out = items.filter(isOut);
  const low = items.filter(isLow);
  const supplierName = (id: string | null) => suppliers.find((s) => s.id === id)?.name ?? null;
  const worth = items.reduce((a, i) => a + Math.max(0, i.quantity) * i.price_cents, 0);
  const shown = (
    search.trim() === '' || found
      ? items
      : items.filter((i) => i.name.toLowerCase().includes(search.toLowerCase()))
  ).filter((i) => (view === 'low' ? isLow(i) : view === 'out' ? isOut(i) : true));
  return (
    <AppShell title={__('Stock')}>
      <Head title={__('Stock')} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          title={__('Stock')}
          description={__(
            'Scan or search, then add a delivery or set what you counted — it works without signal and sends when it’s back. You get a message when something runs low, and can reorder from your supplier on WhatsApp in one tap.',
          )}
        />
        {items.length > 0 && (
          <>
            <KeyNumbers
              items={[
                {
                  label: __('Items tracked'),
                  value: String(items.length),
                  onSelect: () => setView('all'),
                  active: view === 'all',
                },
                {
                  label: __('Out of stock'),
                  value: String(out.length),
                  tone: out.length > 0 ? 'danger' : undefined,
                  onSelect: () => setView('out'),
                  active: view === 'out',
                },
                {
                  label: __('Running low'),
                  value: String(low.length),
                  tone: low.length > 0 ? 'warning' : undefined,
                  onSelect: () => setView('low'),
                  active: view === 'low',
                },
                {
                  label: __('Stock on the shelf'),
                  value: moneyShort(worth),
                  hint: __('at your selling prices'),
                },
              ]}
            />
            <Card>
              <CardHeader>
                <CardTitle>{__('Needs you')}</CardTitle>
                <CardDescription>
                  {out.length + low.length === 0
                    ? __(
                        'Nothing is out or running low. Set “Running low at” on an item to be told in time.',
                      )
                    : __('Out of stock first, then what’s running low — with how many to order.')}
                </CardDescription>
              </CardHeader>
              <CardContent className="grid gap-4">
                <ShareBar
                  title={__('Your stock')}
                  points={[
                    { label: __('Fine'), value: items.length - out.length - low.length },
                    { label: __('Running low'), value: low.length },
                    { label: __('Out of stock'), value: out.length },
                  ]}
                  format={(v) => String(v)}
                  colors={[
                    'var(--color-success-9)',
                    'var(--color-warning-9)',
                    'var(--color-danger-9)',
                  ]}
                />
                {out.length + low.length > 0 && (
                  <div
                    tabIndex={0}
                    role="region"
                    aria-label={__('Out of stock and running low')}
                    className="overflow-x-auto"
                  >
                    <table className="w-full text-sm">
                      <caption className="sr-only">{__('Out of stock and running low')}</caption>
                      <thead>
                        <tr className="text-fg-muted border-border border-b text-left text-xs uppercase">
                          <th scope="col" className="py-2 pr-3 font-medium">
                            {__('Item')}
                          </th>
                          <th scope="col" className="py-2 pr-3 text-right font-medium">
                            {__('Have')}
                          </th>
                          <th scope="col" className="py-2 pr-3 text-right font-medium">
                            {__('Low at')}
                          </th>
                          <th scope="col" className="py-2 pr-3 text-right font-medium">
                            {__('Order')}
                          </th>
                          <th scope="col" className="py-2 font-medium">
                            {__('Supplier')}
                          </th>
                        </tr>
                      </thead>
                      <tbody>
                        {[...out, ...low].slice(0, 12).map((i) => (
                          <tr key={i.id} className="border-border border-b last:border-0">
                            <td className="py-2 pr-3">
                              <a
                                href={`#item-${i.id}`}
                                className="font-medium underline-offset-4 hover:underline"
                              >
                                {i.name}
                              </a>
                            </td>
                            <td
                              className={`py-2 pr-3 text-right tabular-nums ${isOut(i) ? 'text-danger-11 font-semibold' : 'text-warning-11'}`}
                            >
                              {i.quantity}
                            </td>
                            <td className="text-fg-muted py-2 pr-3 text-right tabular-nums">
                              {i.low_at ?? '—'}
                            </td>
                            <td className="py-2 pr-3 text-right tabular-nums">
                              {i.reorder_qty ?? '—'}
                            </td>
                            <td className="text-fg-muted py-2">
                              {supplierName(i.supplier_id) ?? __('None yet')}
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                    {lowWithoutSupplier.length > 0 && (
                      <p className="text-fg-muted mt-2 text-sm">
                        {__(
                          ':n of these have no supplier yet. Open an item below and choose one, and you can reorder in one tap.',
                          { n: lowWithoutSupplier.length },
                        )}
                      </p>
                    )}
                    {out.length + low.length > 12 && (
                      <p className="text-fg-muted mt-2 text-sm">
                        {__(
                          ':n more below — use “Running low” or “Out of stock” to see them all.',
                          {
                            n: out.length + low.length - 12,
                          },
                        )}
                      </p>
                    )}
                  </div>
                )}
              </CardContent>
            </Card>
          </>
        )}
        {branches.length > 1 && (
          <select
            aria-label={__('Branch')}
            className="border-border bg-bg h-9 w-60 rounded-md border px-2 text-sm"
            value={branch}
            onChange={(e) => router.get(base(), { branch: e.target.value })}
          >
            {branches.map((b) => (
              <option key={b.id} value={b.id}>
                {b.name}
              </option>
            ))}
          </select>
        )}
        <form
          className="flex flex-wrap items-end gap-2"
          onSubmit={(e) => {
            e.preventDefault();
            void lookUp(search.trim());
          }}
        >
          <Field
            label={__('Scan or search')}
            hint={__('A handheld scanner types straight into this box.')}
          >
            <Input
              autoFocus
              className="w-72"
              value={search}
              onChange={(e) => {
                setSearch(e.target.value);
                setFound(null);
                setNotFound(false);
              }}
            />
          </Field>
          <Button type="submit" variant="secondary">
            <ScanLine /> {__('Find')}
          </Button>
          {canScan && (
            <Button type="button" variant="secondary" onClick={() => setCamera(true)}>
              <Camera /> {__('Use the camera')}
            </Button>
          )}
        </form>
        {camera && (
          <CameraScanner onCode={(c) => void lookUp(c)} onClose={() => setCamera(false)} />
        )}
        {notFound && (
          <p role="status" className="bg-warning-3 rounded-lg p-3 text-sm">
            {__('No item has that barcode yet. Open an item below and add its barcode.')}
          </p>
        )}

        {/* 126.2: "Needs you" above lists what's low; this card is only the one-tap reorders. */}
        {suppliers.some((s) => s.low.length > 0) && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Reorder from your suppliers')}</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-3">
              {suppliers
                .filter((s) => s.low.length > 0)
                .map((s) => (
                  <div key={s.id} className="border-border grid gap-2 rounded-lg border p-3">
                    <p className="font-medium">{s.name}</p>
                    <p className="text-fg-muted text-sm whitespace-pre-line">{s.reorder?.text}</p>
                    <div className="flex gap-2">
                      {s.reorder?.link && (
                        <Button asChild size="sm">
                          <a href={s.reorder.link} target="_blank" rel="noreferrer">
                            {__('Reorder on WhatsApp')}
                          </a>
                        </Button>
                      )}
                      <Button
                        size="sm"
                        variant="ghost"
                        onClick={() =>
                          router.post(
                            `${base()}/suppliers/${s.id}/ordered`,
                            {},
                            { preserveScroll: true },
                          )
                        }
                      >
                        {__('Ordered')}
                      </Button>
                    </div>
                  </div>
                ))}
            </CardContent>
          </Card>
        )}

        {items.length > 0 && (
          <div role="group" aria-label={__('Show')} className="flex flex-wrap gap-1.5">
            {(
              [
                ['all', __('All'), items.length],
                ['low', __('Running low'), low.length],
                ['out', __('Out of stock'), out.length],
              ] as const
            ).map(([key, label, n]) => (
              <button
                key={key}
                type="button"
                aria-pressed={view === key}
                onClick={() => setView(key)}
                className={`rounded-full border px-3 py-1.5 text-sm font-medium ${
                  view === key
                    ? 'border-brand-9 bg-brand-9 text-white'
                    : 'border-border bg-surface hover:border-border-strong'
                }`}
              >
                {label} <span className={view === key ? undefined : 'text-fg-muted'}>{n}</span>
              </button>
            ))}
          </div>
        )}
        <ul className="grid gap-2">
          {shown.map((item) => (
            <ItemRow
              key={item.id}
              item={item}
              suppliers={suppliers}
              branch={branch}
              highlight={found === item.id}
            />
          ))}
        </ul>
        {items.length === 0 && (
          <p className="text-fg-muted text-sm">
            {__('Switch on stock tracking for a product (Shop → Products) and it shows here.')}
          </p>
        )}

        <Card>
          <CardHeader>
            <CardTitle>{__('Suppliers')}</CardTitle>
            <CardDescription>
              {__(
                'Reorders open in your own WhatsApp with the list filled in — nothing is sent until you press send.',
              )}
            </CardDescription>
          </CardHeader>
          <CardContent>
            <form
              className="flex flex-wrap items-end gap-2"
              onSubmit={(e) => {
                e.preventDefault();
                supplier.post(`${base()}/suppliers`, {
                  preserveScroll: true,
                  onSuccess: () => supplier.reset(),
                });
              }}
            >
              <Field label={__('Name')} error={supplier.errors.name}>
                <Input
                  value={supplier.data.name}
                  onChange={(e) => supplier.setData('name', e.target.value)}
                />
              </Field>
              <Field label={__('WhatsApp number')} error={supplier.errors.whatsapp}>
                <Input
                  inputMode="tel"
                  value={supplier.data.whatsapp}
                  onChange={(e) => supplier.setData('whatsapp', e.target.value)}
                />
              </Field>
              <Button type="submit" variant="secondary" loading={supplier.processing}>
                {__('Add supplier')}
              </Button>
            </form>
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}
