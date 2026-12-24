import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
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
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import AppShell from '@/layouts/AppShell';
import { PhotoPicker } from '@modules/Website/resources/js/editor/PhotoPicker';
import { Package } from 'lucide-react';
import { __, currencySymbol, moneyShort } from '@/i18n';
import StartSelling, { type Selling } from '../components/StartSelling';
import { MainAction } from '@/components/page-kit/MainAction';

interface VariantRow {
  id?: string;
  values: Record<string, string>;
  sku: string | null;
  /** 123.6: this choice's photo (one of the product's own). */
  photo?: string | null;
  price_cents: number;
  compare_at_cents: number | null;
  stock: number | null;
  stock_at?: Record<string, number>; // several branches
  weight_kg?: number | null;
  length_cm?: number | null;
  width_cm?: number | null;
  height_cm?: number | null;
  prices?: Record<string, number | null>; // several branches: optional price there
}
interface ProductRow {
  id: string;
  name: string;
  slug: string;
  description: string | null;
  /** 123.6: a line or two beside the price. */
  summary?: string | null;
  /** 123.6: buy more, pay less. */
  price_breaks?: { min: number; percent: number }[];
  category_id: string | null;
  status: 'draft' | 'published';
  options: string[];
  photos: string[];
  variants: VariantRow[];
  weight_kg: number | null;
  length_cm: number | null;
  width_cm: number | null;
  height_cm: number | null;
}
interface Props {
  branches: { id: string; name: string }[];
  categories: { id: string; name: string; parent_id: string | null; label: string }[];
  products: ProductRow[];
  /** Courier delivery on: products using the default weight. */
  missingWeights: number | null;
}

const base = () => window.location.pathname.replace(/\/products\/?$/, '');
const selectClass = 'h-10 w-full rounded-md border border-border bg-bg px-3 text-sm';
const rand = (c: number) => moneyShort(c); // the business's currency (25.1b)
const blankVariant = (options: string[]): VariantRow => ({
  values: Object.fromEntries(options.map((o) => [o, ''])),
  sku: '',
  price_cents: 0,
  compare_at_cents: null,
  stock: null,
});

/** A number in kg or cm; empty means “not set”. */
function Measure({
  label,
  step,
  value,
  error,
  onChange,
}: {
  label: string;
  step: string;
  value: number | null;
  error?: string;
  onChange: (n: number | null) => void;
}) {
  return (
    <Field label={label} error={error}>
      <Input
        type="number"
        inputMode="decimal"
        min="0"
        step={step}
        value={value ?? ''}
        onChange={(e) => onChange(e.target.value === '' ? null : Number(e.target.value))}
      />
    </Field>
  );
}

interface Describe {
  url: string;
  cost: { credits: number; free: boolean; allowed: boolean; reason: string | null };
}

function Editor({
  product,
  categories,
  branches,
  onDone,
  describe,
}: {
  product: ProductRow | null;
  categories: Props['categories'];
  branches: Props['branches'];
  onDone: () => void;
  describe?: Describe;
}) {
  const several = branches.length > 1;
  const form = useForm({
    name: product?.name ?? '',
    description: product?.description ?? '',
    summary: product?.summary ?? '',
    price_breaks: product?.price_breaks ?? [],
    category_id: product?.category_id ?? '',
    status: product?.status ?? 'draft',
    options: product?.options ?? [],
    photos: product?.photos ?? [],
    variants: product?.variants.length ? product.variants : [blankVariant([])],
    weight_kg: product?.weight_kg ?? null,
    length_cm: product?.length_cm ?? null,
    width_cm: product?.width_cm ?? null,
    height_cm: product?.height_cm ?? null,
  });
  const errors = form.errors as Record<string, string | undefined>;
  const setOptions = (options: string[]) =>
    form.setData((d) => ({
      ...d,
      options,
      variants: d.variants.map((v) => ({
        ...v,
        values: Object.fromEntries(options.map((o) => [o, v.values[o] ?? ''])),
      })),
    }));
  const setVariant = (i: number, patch: Partial<VariantRow>) =>
    form.setData(
      'variants',
      form.data.variants.map((v, j) => (j === i ? { ...v, ...patch } : v)),
    );
  const cents = (s: string) => (s === '' ? null : Math.round(Number(s) * 100));
  return (
    <Card>
      <CardHeader>
        <CardTitle>{product ? `Edit ${product.name}` : 'Add a product'}</CardTitle>
        <CardDescription>
          {__('Prices include VAT. Leave stock empty if you don’t track it.')}
        </CardDescription>
      </CardHeader>
      <CardContent>
        <form
          aria-label={product ? `Edit ${product.name}` : 'Add a product'}
          className="grid gap-4"
          onSubmit={(e) => {
            e.preventDefault();
            form.transform((d) => ({
              ...d,
              category_id: d.category_id || null,
              // Several branches: stock per branch (all empty = not tracked) and optional prices there.
              variants: several
                ? d.variants.map((v) => {
                    const at = Object.fromEntries(
                      Object.entries(v.stock_at ?? {}).filter(
                        ([, q]) => q !== null && !Number.isNaN(q),
                      ),
                    );
                    return {
                      ...v,
                      stock: Object.keys(at).length
                        ? Object.values(at).reduce((a, b) => a + b, 0)
                        : null,
                      stock_at: Object.keys(at).length ? at : undefined,
                    };
                  })
                : d.variants.map(
                    (v) =>
                      Object.fromEntries(
                        Object.entries(v).filter(([k]) => k !== 'stock_at' && k !== 'prices'),
                      ) as VariantRow,
                  ), // one branch: just the total
            }));
            const opts = { preserveScroll: true, onSuccess: onDone };
            if (product) form.put(`${base()}/products/${product.id}`, opts);
            else form.post(`${base()}/products`, opts);
          }}
        >
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label={__('Name')} error={errors.name}>
              <Input
                value={form.data.name}
                maxLength={120}
                onChange={(e) => form.setData('name', e.target.value)}
              />
            </Field>
            <Field label={__('Category')} error={errors.category_id}>
              <select
                className={selectClass}
                value={form.data.category_id}
                onChange={(e) => form.setData('category_id', e.target.value)}
              >
                <option value="">{__('None')}</option>
                {categories.map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.label}
                  </option>
                ))}
              </select>
            </Field>
          </div>
          <Field
            label={__('Short description')}
            hint={__('One or two lines beside the price — what it is and why people love it.')}
            error={errors.summary}
          >
            <Input
              maxLength={300}
              value={form.data.summary}
              onChange={(e) => form.setData('summary', e.target.value)}
            />
          </Field>
          <Field label={__('Full description')} error={errors.description}>
            <textarea
              className="border-border bg-bg min-h-24 w-full rounded-md border p-3 text-sm"
              maxLength={5000}
              value={form.data.description}
              onChange={(e) => form.setData('description', e.target.value)}
            />
          </Field>
          <fieldset className="grid gap-3">
            <legend className="mb-1 text-sm font-medium">
              {__('Weight and size (for courier delivery)')}
            </legend>
            <p className="text-fg-muted text-sm">
              {__(
                'Optional. Without a weight, delivery uses your default weight (Settings → Delivery); sizes help choose the right box.',
              )}
            </p>
            <div className="grid gap-3 sm:grid-cols-4">
              <Measure
                label={__('Weight (kg)')}
                step="0.001"
                value={form.data.weight_kg}
                error={errors.weight_kg}
                onChange={(n) => form.setData('weight_kg', n)}
              />
              <Measure
                label={__('Length (cm)')}
                step="0.1"
                value={form.data.length_cm}
                error={errors.length_cm}
                onChange={(n) => form.setData('length_cm', n)}
              />
              <Measure
                label={__('Width (cm)')}
                step="0.1"
                value={form.data.width_cm}
                error={errors.width_cm}
                onChange={(n) => form.setData('width_cm', n)}
              />
              <Measure
                label={__('Height (cm)')}
                step="0.1"
                value={form.data.height_cm}
                error={errors.height_cm}
                onChange={(n) => form.setData('height_cm', n)}
              />
            </div>
          </fieldset>
          <fieldset className="grid gap-2">
            <legend className="mb-1 text-sm font-medium">
              {__('Photos (the first is the main one)')}
            </legend>
            <PhotoPicker
              value={form.data.photos.map((src) => ({ src, alt: form.data.name }))}
              onChange={(next) =>
                form.setData(
                  'photos',
                  next.map((p) => p.src),
                )
              }
              max={10}
              photosUrl={`${base()}/photos`}
              withAlt={false}
            />
            {describe && (
              <FromPhoto
                describe={describe}
                photo={form.data.photos[0] ?? null}
                onSuggest={(x) => {
                  form.setData((d) => ({
                    ...d,
                    name: x.name || d.name,
                    description: x.description || d.description,
                    category_id: x.category_id ?? d.category_id,
                  }));
                }}
              />
            )}
          </fieldset>
          <fieldset className="grid gap-2">
            <legend className="mb-1 text-sm font-medium">
              {__('Options (e.g. Size, Colour)')}
            </legend>
            <div className="flex flex-wrap items-end gap-2">
              {form.data.options.map((o, i) => (
                <span key={i} className="flex items-end gap-1">
                  <Input
                    aria-label={`Option ${i + 1} name`}
                    className="w-36"
                    value={o}
                    maxLength={30}
                    onChange={(e) =>
                      setOptions(form.data.options.map((x, j) => (j === i ? e.target.value : x)))
                    }
                  />
                  <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    aria-label={`Remove option ${o || i + 1}`}
                    onClick={() => setOptions(form.data.options.filter((_, j) => j !== i))}
                  >
                    {__('Remove')}
                  </Button>
                </span>
              ))}
              {form.data.options.length < 3 && (
                <Button
                  type="button"
                  size="sm"
                  variant="secondary"
                  onClick={() =>
                    setOptions([
                      ...form.data.options,
                      form.data.options.length === 0
                        ? 'Size'
                        : form.data.options.length === 1
                          ? 'Colour'
                          : 'Material',
                    ])
                  }
                >
                  {__('Add an option')}
                </Button>
              )}
            </div>
            {errors['options.0'] && <p className="text-danger text-sm">{errors['options.0']}</p>}
          </fieldset>
          <fieldset className="grid gap-3">
            <legend className="mb-1 text-sm font-medium">
              {form.data.options.length ? 'Variants' : 'Price and stock'}
            </legend>
            {form.data.variants.map((v, i) => (
              <div
                key={v.id ?? i}
                className="border-border grid gap-2 rounded-lg border p-3 sm:grid-cols-6 sm:items-end"
              >
                {form.data.options.map((o) => (
                  <Field key={o} label={o || 'Option'} error={errors[`variants.${i}.values`]}>
                    <Input
                      value={v.values[o] ?? ''}
                      maxLength={40}
                      onChange={(e) =>
                        setVariant(i, { values: { ...v.values, [o]: e.target.value } })
                      }
                    />
                  </Field>
                ))}
                <Field
                  label={__('Price (:currency)', { currency: currencySymbol() })}
                  error={errors[`variants.${i}.price_cents`]}
                >
                  <Input
                    type="number"
                    min={0}
                    step={0.01}
                    value={v.price_cents / 100}
                    onChange={(e) => setVariant(i, { price_cents: cents(e.target.value) ?? 0 })}
                  />
                </Field>
                <Field
                  label={__('Was (:currency)', { currency: currencySymbol() })}
                  error={errors[`variants.${i}.compare_at_cents`]}
                >
                  <Input
                    type="number"
                    min={0}
                    step={0.01}
                    value={v.compare_at_cents === null ? '' : v.compare_at_cents / 100}
                    onChange={(e) => setVariant(i, { compare_at_cents: cents(e.target.value) })}
                  />
                </Field>
                <Field label={__('SKU')}>
                  <Input
                    value={v.sku ?? ''}
                    maxLength={60}
                    onChange={(e) => setVariant(i, { sku: e.target.value })}
                  />
                </Field>
                {form.data.variants.length > 1 && form.data.photos.length > 1 && (
                  <Field
                    label={__('Photo for this choice')}
                    hint={__('Shown when a customer picks it (e.g. the red one).')}
                  >
                    {(control) => (
                      <select
                        {...control}
                        className={selectClass}
                        value={v.photo ?? ''}
                        onChange={(e) => setVariant(i, { photo: e.target.value || null })}
                      >
                        <option value="">{__('The main photo')}</option>
                        {form.data.photos.map((src, n) => (
                          <option key={src} value={src}>
                            {`Photo ${n + 1}`}
                          </option>
                        ))}
                      </select>
                    )}
                  </Field>
                )}
                {form.data.variants.length > 1 && (
                  <fieldset className="grid gap-3 sm:col-span-2 sm:grid-cols-4">
                    <legend className="text-sm font-medium">
                      {__('Own weight and size (optional — otherwise the product’s)')}
                    </legend>
                    <Measure
                      label={__('Own weight (kg)')}
                      step="0.001"
                      value={v.weight_kg ?? null}
                      error={errors[`variants.${i}.weight_kg`]}
                      onChange={(n) => setVariant(i, { weight_kg: n })}
                    />
                    <Measure
                      label={__('Own length (cm)')}
                      step="0.1"
                      value={v.length_cm ?? null}
                      error={errors[`variants.${i}.length_cm`]}
                      onChange={(n) => setVariant(i, { length_cm: n })}
                    />
                    <Measure
                      label={__('Own width (cm)')}
                      step="0.1"
                      value={v.width_cm ?? null}
                      error={errors[`variants.${i}.width_cm`]}
                      onChange={(n) => setVariant(i, { width_cm: n })}
                    />
                    <Measure
                      label={__('Own height (cm)')}
                      step="0.1"
                      value={v.height_cm ?? null}
                      error={errors[`variants.${i}.height_cm`]}
                      onChange={(n) => setVariant(i, { height_cm: n })}
                    />
                  </fieldset>
                )}
                {several ? (
                  <fieldset className="grid gap-2 sm:col-span-2">
                    <legend className="text-sm font-medium">
                      {__('Stock and price by branch')}
                    </legend>
                    {branches.map((b) => (
                      <div key={b.id} className="flex flex-wrap items-end gap-3 text-sm">
                        <span className="w-28 font-medium">{b.name}</span>
                        <Field label={`Stock at ${b.name}`}>
                          <Input
                            type="number"
                            min={0}
                            className="w-24"
                            value={v.stock_at?.[b.id] ?? ''}
                            onChange={(e) => {
                              const next = Object.fromEntries(
                                Object.entries(v.stock_at ?? {}).filter(([id]) => id !== b.id),
                              );
                              setVariant(i, {
                                stock_at:
                                  e.target.value === ''
                                    ? next
                                    : { ...next, [b.id]: Number(e.target.value) },
                              });
                            }}
                          />
                        </Field>
                        <Field label={`Price at ${b.name} (R, optional)`}>
                          <Input
                            type="number"
                            min={0}
                            step={0.01}
                            className="w-28"
                            value={v.prices?.[b.id] != null ? (v.prices[b.id] as number) / 100 : ''}
                            onChange={(e) =>
                              setVariant(i, {
                                prices: { ...(v.prices ?? {}), [b.id]: cents(e.target.value) },
                              })
                            }
                          />
                        </Field>
                      </div>
                    ))}
                    <p className="text-fg-muted text-xs">
                      {__('Leave every stock box empty if you don’t track stock.')}
                    </p>
                  </fieldset>
                ) : (
                  <Field label={__('Stock')} error={errors[`variants.${i}.stock`]}>
                    <Input
                      type="number"
                      min={0}
                      value={v.stock ?? ''}
                      onChange={(e) =>
                        setVariant(i, {
                          stock: e.target.value === '' ? null : Number(e.target.value),
                        })
                      }
                    />
                  </Field>
                )}
                {form.data.variants.length > 1 && (
                  <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    aria-label={`Remove variant ${i + 1}`}
                    onClick={() =>
                      form.setData(
                        'variants',
                        form.data.variants.filter((_, j) => j !== i),
                      )
                    }
                  >
                    {__('Remove')}
                  </Button>
                )}
              </div>
            ))}
            {form.data.options.length > 0 && (
              <Button
                type="button"
                size="sm"
                variant="secondary"
                className="justify-self-start"
                onClick={() =>
                  form.setData('variants', [...form.data.variants, blankVariant(form.data.options)])
                }
              >
                {__('Add a variant')}
              </Button>
            )}
          </fieldset>
          <fieldset className="grid gap-3">
            <legend className="mb-1 text-sm font-medium">
              {__('Buy more, pay less (optional)')}
            </legend>
            <p className="text-fg-muted text-sm">
              {__(
                'Money off each item when a customer buys several (any colours and sizes count). Shown on the product page and taken off in the cart.',
              )}
            </p>
            {form.data.price_breaks.map((b, n) => (
              <div key={n} className="flex flex-wrap items-end gap-3">
                <Field label={__('From (items)')} error={errors[`price_breaks.${n}.min`]}>
                  <Input
                    type="number"
                    min={2}
                    className="w-28"
                    value={b.min}
                    onChange={(e) =>
                      form.setData(
                        'price_breaks',
                        form.data.price_breaks.map((x, k) =>
                          k === n ? { ...x, min: Number(e.target.value) } : x,
                        ),
                      )
                    }
                  />
                </Field>
                <Field label={__('% off each')} error={errors[`price_breaks.${n}.percent`]}>
                  <Input
                    type="number"
                    min={1}
                    max={90}
                    className="w-28"
                    value={b.percent}
                    onChange={(e) =>
                      form.setData(
                        'price_breaks',
                        form.data.price_breaks.map((x, k) =>
                          k === n ? { ...x, percent: Number(e.target.value) } : x,
                        ),
                      )
                    }
                  />
                </Field>
                <Button
                  type="button"
                  size="sm"
                  variant="ghost"
                  onClick={() =>
                    form.setData(
                      'price_breaks',
                      form.data.price_breaks.filter((_, k) => k !== n),
                    )
                  }
                >
                  {__('Remove')}
                </Button>
              </div>
            ))}
            {form.data.price_breaks.length < 5 && (
              <Button
                type="button"
                size="sm"
                variant="secondary"
                className="justify-self-start"
                onClick={() => {
                  const last = form.data.price_breaks[form.data.price_breaks.length - 1];
                  form.setData('price_breaks', [
                    ...form.data.price_breaks,
                    last
                      ? { min: last.min * 2, percent: Math.min(90, last.percent + 5) }
                      : { min: 5, percent: 10 },
                  ]);
                }}
              >
                {__('Add a price break')}
              </Button>
            )}
          </fieldset>
          <label className="flex items-center gap-2 text-sm">
            <input
              type="checkbox"
              checked={form.data.status === 'published'}
              onChange={(e) => form.setData('status', e.target.checked ? 'published' : 'draft')}
            />
            {__('Show in the shop')}
          </label>
          <span className="flex gap-2">
            <Button type="submit" loading={form.processing}>
              {__('Save product')}
            </Button>
            <Button type="button" variant="ghost" onClick={onDone}>
              {__('Cancel')}
            </Button>
          </span>
        </form>
      </CardContent>
    </Card>
  );
}

export default function Products({
  categories,
  products,
  branches,
  missingWeights,
  canOrder = true,
  selling,
  urls,
  describeCost,
}: Props & {
  canOrder?: boolean;
  selling?: Selling;
  urls?: { start: string; describe?: string };
  describeCost?: Describe['cost'];
}) {
  const [editing, setEditing] = useState<ProductRow | 'new' | null>(null);
  const [onlyMissing, setOnlyMissing] = useState(false);
  const unweighed = (p: ProductRow) =>
    p.weight_kg === null && p.variants.every((v) => (v.weight_kg ?? null) === null);
  // 126.3: find a product among many — search, a few quick filters, and an order that suits the job.
  // 128.2: opened from the top bar's search (?find=name), it starts filtered to that product.
  const [q, setQ] = useState(
    () =>
      (typeof window !== 'undefined' && new URLSearchParams(window.location.search).get('find')) ||
      '',
  );
  const [view, setView] = useState<'all' | 'live' | 'draft' | 'out'>('all');
  const [order, setOrder] = useState<'name' | 'cheap' | 'dear'>('name');
  const isOut = (p: ProductRow) =>
    p.variants.some((v) => v.stock !== null) &&
    p.variants.filter((v) => v.stock !== null).reduce((n, v) => n + (v.stock ?? 0), 0) <= 0;
  const low = (p: ProductRow) => Math.min(...p.variants.map((v) => v.price_cents));
  const counts = {
    all: products.length,
    live: products.filter((p) => p.status === 'published').length,
    draft: products.filter((p) => p.status === 'draft').length,
    out: products.filter(isOut).length,
  };
  const shown = (onlyMissing ? products.filter(unweighed) : products)
    .filter((p) =>
      view === 'live'
        ? p.status === 'published'
        : view === 'draft'
          ? p.status === 'draft'
          : view === 'out'
            ? isOut(p)
            : true,
    )
    .filter((p) => q.trim() === '' || p.name.toLowerCase().includes(q.trim().toLowerCase()))
    .sort((a, b) =>
      order === 'cheap'
        ? low(a) - low(b)
        : order === 'dear'
          ? low(b) - low(a)
          : a.name.localeCompare(b.name),
    );
  const category = useForm({ name: '', parent_id: '' });
  const mains = categories.filter((c) => c.parent_id === null);
  return (
    <AppShell title={__('Products')}>
      <Head title={__('Products')} />
      {!editing && <MainAction label={__('Add a product')} onClick={() => setEditing('new')} />}
      <div className="grid max-w-5xl gap-6">
        <PageHeader
          title={__('Products')}
          description={__(
            'What you sell online. Customers buy from your website; payments go straight to your bank.',
          )}
          actions={
            editing ? undefined : (
              // 128.4: on phones the same button sits at thumb reach (MainAction), so it's shown here from tablets up.
              <Button className="hidden md:inline-flex" onClick={() => setEditing('new')}>
                {__('Add a product')}
              </Button>
            )
          }
        />
        {selling && urls && !editing && (
          <StartSelling
            selling={selling}
            startUrl={urls.start}
            onAddProduct={() => setEditing('new')}
          />
        )}
        {!selling && !canOrder && products.some((p) => p.status === 'published') && (
          // Sprint 107: say why the website shows "Ask about this product" and no Add to cart.
          <p role="status" className="bg-warning-3 text-warning-12 rounded-lg p-3 text-sm">
            {__(
              'Customers can’t order online yet: connect card payments or add your EFT details, and Add to cart appears on your website.',
            )}{' '}
            <a
              className="font-medium underline"
              href={`${window.location.pathname.split('/').slice(0, 2).join('/')}/settings/payments`}
            >
              {__('Set up payments')}
            </a>
          </p>
        )}
        {editing && (
          <Editor
            product={editing === 'new' ? null : editing}
            categories={categories}
            branches={branches}
            onDone={() => setEditing(null)}
            describe={
              urls?.describe && describeCost
                ? { url: urls.describe, cost: describeCost }
                : undefined
            }
          />
        )}
        {missingWeights !== null && missingWeights > 0 && !editing && (
          <p className="border-border rounded-lg border p-3 text-sm" role="note">
            {missingWeights === 1 ? '1 product uses' : `${missingWeights} products use`}{' '}
            {__(
              'your default weight for courier delivery. Add real weights for accurate delivery prices — or change the default in',
            )}{' '}
            <a className="underline" href={`${base().replace(/\/shop$/, '')}/settings/shipping`}>
              {__('Settings → Delivery')}
            </a>
            .{' '}
            <button
              type="button"
              className="underline"
              aria-pressed={onlyMissing}
              onClick={() => setOnlyMissing(!onlyMissing)}
            >
              {onlyMissing ? 'Show all products' : 'Show them'}
            </button>
          </p>
        )}
        {products.length > 0 && !editing && (
          <>
            <KeyNumbers
              items={[
                {
                  label: __('Products'),
                  value: String(counts.all),
                  onSelect: () => setView('all'),
                  active: view === 'all',
                },
                {
                  label: __('In the shop'),
                  value: String(counts.live),
                  tone: 'success',
                  onSelect: () => setView('live'),
                  active: view === 'live',
                },
                {
                  label: __('Drafts'),
                  value: String(counts.draft),
                  onSelect: () => setView('draft'),
                  active: view === 'draft',
                },
                {
                  label: __('Out of stock'),
                  value: String(counts.out),
                  tone: counts.out > 0 ? 'danger' : undefined,
                  onSelect: () => setView('out'),
                  active: view === 'out',
                },
              ]}
            />
            <div className="flex flex-wrap items-center gap-2">
              <Input
                type="search"
                value={q}
                onChange={(e) => setQ(e.target.value)}
                placeholder={__('Find a product')}
                aria-label={__('Find a product')}
                className="sm:max-w-xs"
              />
              <div role="group" aria-label={__('Show')} className="flex flex-wrap gap-1.5">
                {(
                  [
                    ['all', __('All')],
                    ['live', __('In the shop')],
                    ['draft', __('Drafts')],
                    ['out', __('Out of stock')],
                  ] as const
                ).map(([k, label]) => (
                  <button
                    key={k}
                    type="button"
                    aria-pressed={view === k}
                    onClick={() => setView(k)}
                    className={`rounded-full border px-3 py-1.5 text-sm font-medium ${
                      view === k
                        ? 'border-brand-9 bg-brand-9 text-white'
                        : 'border-border bg-surface hover:border-border-strong'
                    }`}
                  >
                    {label}{' '}
                    <span className={view === k ? undefined : 'text-fg-muted'}>{counts[k]}</span>
                  </button>
                ))}
              </div>
              <label className="ml-auto flex items-center gap-2 text-sm">
                <span className="text-fg-muted">{__('Sort by')}</span>
                <select
                  className="border-border bg-surface h-9 rounded-lg border px-2 text-sm"
                  value={order}
                  onChange={(e) => setOrder(e.target.value as typeof order)}
                >
                  <option value="name">{__('Name')}</option>
                  <option value="cheap">{__('Price: low to high')}</option>
                  <option value="dear">{__('Price: high to low')}</option>
                </select>
              </label>
            </div>
            {shown.length === 0 && (
              <p className="text-fg-muted text-sm">
                {__('Nothing matches. Try a different search or filter.')}
              </p>
            )}
          </>
        )}
        {products.length === 0 && !editing ? (
          <EmptyState
            icon={Package}
            title={__('No products yet')}
            description={__('Add your first product to start selling.')}
          />
        ) : (
          <ul className="grid gap-2" aria-label={__('Products')}>
            {shown.map((p) => {
              const prices = p.variants.map((v) => v.price_cents);
              const tracked = p.variants.filter((v) => v.stock !== null);
              const stock = tracked.reduce((n, v) => n + (v.stock ?? 0), 0);
              return (
                <li
                  key={p.id}
                  className="border-border flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3"
                >
                  {/* 125.3: the product's first photo, so owners find it at a glance. */}
                  <div className="flex min-w-0 flex-1 items-center gap-3">
                    {p.photos[0] ? (
                      <img
                        src={p.photos[0]}
                        alt=""
                        loading="lazy"
                        className="border-border size-14 shrink-0 rounded-md border object-cover"
                      />
                    ) : (
                      <span aria-hidden="true" className="bg-sunken size-14 shrink-0 rounded-md" />
                    )}
                    <div className="min-w-0">
                      <p className="font-medium">
                        {p.name}{' '}
                        <Badge tone={p.status === 'published' ? 'success' : 'neutral'}>
                          {p.status === 'published' ? 'In the shop' : 'Draft'}
                        </Badge>
                      </p>
                      <p className="text-fg-muted text-sm">
                        {Math.min(...prices) === Math.max(...prices)
                          ? rand(prices[0] ?? 0)
                          : `${rand(Math.min(...prices))}–${rand(Math.max(...prices))}`}
                        {p.variants.length > 1 ? ` · ${p.variants.length} variants` : ''}
                        {tracked.length > 0
                          ? stock > 0
                            ? ` · ${stock} in stock`
                            : ' · Out of stock'
                          : ''}
                      </p>
                    </div>
                  </div>
                  <span className="flex gap-1">
                    {p.status === 'published' && selling?.shop_url && (
                      // 123.6: share it on WhatsApp in one tap (status, groups, a customer).
                      <Button size="sm" variant="ghost" asChild>
                        <a
                          href={`https://wa.me/?text=${encodeURIComponent(`${p.name} — ${selling.shop_url}/${p.slug}?ref=whatsapp`)}`}
                          target="_blank"
                          rel="noopener noreferrer"
                          aria-label={`Share ${p.name} on WhatsApp`}
                        >
                          {__('Share')}
                        </a>
                      </Button>
                    )}
                    <Button
                      size="sm"
                      variant="secondary"
                      aria-label={`Edit ${p.name}`}
                      onClick={() => setEditing(p)}
                    >
                      {__('Edit')}
                    </Button>
                    <Button
                      size="sm"
                      variant="ghost"
                      aria-label={`Delete ${p.name}`}
                      onClick={() =>
                        router.delete(`${base()}/products/${p.id}`, { preserveScroll: true })
                      }
                    >
                      {__('Delete')}
                    </Button>
                  </span>
                </li>
              );
            })}
          </ul>
        )}
        <Card>
          <CardHeader>
            <CardTitle>{__('Categories')}</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-3">
            <p className="text-fg-muted text-sm">
              {__(
                'Group your products so customers find them — e.g. Women, then Dresses inside it. Your Shop page lets customers filter by them.',
              )}
            </p>
            <ul className="grid gap-2" aria-label={__('Categories')}>
              {mains.map((c) => {
                const subs = categories.filter((x) => x.parent_id === c.id);
                return (
                  <li key={c.id} className="grid gap-1">
                    <CategoryChip c={c} />
                    {subs.length > 0 && (
                      <ul
                        className="ml-6 flex flex-wrap gap-2"
                        aria-label={__('Inside :name', { name: c.name })}
                      >
                        {subs.map((x) => (
                          <li key={x.id}>
                            <CategoryChip c={x} />
                          </li>
                        ))}
                      </ul>
                    )}
                  </li>
                );
              })}
            </ul>
            <form
              aria-label={__('Add a category')}
              className="flex flex-wrap items-end gap-2"
              onSubmit={(e) => {
                e.preventDefault();
                category.transform((d) => ({ name: d.name, parent_id: d.parent_id || null }));
                category.post(`${base()}/categories`, {
                  preserveScroll: true,
                  onSuccess: () => category.reset(),
                });
              }}
            >
              <Field label={__('New category')} error={category.errors.name}>
                <Input
                  value={category.data.name}
                  maxLength={80}
                  onChange={(e) => category.setData('name', e.target.value)}
                />
              </Field>
              {mains.length > 0 && (
                <Field label={__('Inside (optional)')} error={category.errors.parent_id}>
                  <select
                    className={selectClass}
                    value={category.data.parent_id}
                    onChange={(e) => category.setData('parent_id', e.target.value)}
                  >
                    <option value="">{__('A main category')}</option>
                    {mains.map((c) => (
                      <option key={c.id} value={c.id}>
                        {c.name}
                      </option>
                    ))}
                  </select>
                </Field>
              )}
              <Button type="submit" variant="secondary" loading={category.processing}>
                {__('Add category')}
              </Button>
            </form>
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}

/** A category (or sub-category) with its Remove button. */
function CategoryChip({ c }: { c: { id: string; name: string } }) {
  return (
    <span className="border-border inline-flex items-center gap-1 rounded-full border px-3 py-1 text-sm">
      {c.name}
      <Button
        size="sm"
        variant="ghost"
        aria-label={`Remove category ${c.name}`}
        onClick={() => router.delete(`${base()}/categories/${c.id}`, { preserveScroll: true })}
      >
        {__('Remove')}
      </Button>
    </span>
  );
}

/**
 * Sprint 117.2: "Fill in from the photo" — WURK AI suggests the name, description and category from the main photo.
 * The owner checks the words and adds the price and stock (never suggested).
 */
function FromPhoto({
  describe,
  photo,
  onSuggest,
}: {
  describe: Describe;
  photo: string | null;
  onSuggest: (s: { name: string; description: string; category_id: string | null }) => void;
}) {
  const [busy, setBusy] = useState(false);
  const [note, setNote] = useState<string | null>(null);
  const run = async () => {
    if (!photo) return;
    setBusy(true);
    setNote(null);
    try {
      const token = decodeURIComponent(
        document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/)?.[1] ?? '',
      );
      const res = await fetch(describe.url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          'X-XSRF-TOKEN': token,
        },
        body: JSON.stringify({ photo }),
      });
      const body = (await res.json().catch(() => ({}))) as {
        name?: string;
        description?: string;
        category_id?: string | null;
        message?: string;
        errors?: Record<string, string[]>;
      };
      if (!res.ok) {
        setNote(
          body.message ??
            Object.values(body.errors ?? {})[0]?.[0] ??
            __('WURK AI couldn’t look at the photo just now. Please try again.'),
        );
        return;
      }
      onSuggest({
        name: body.name ?? '',
        description: body.description ?? '',
        category_id: body.category_id ?? null,
      });
      setNote(
        __(
          'Filled in from your photo — check the words, then add your price and how many you have.',
        ),
      );
    } catch {
      setNote(__('No connection — that didn’t go through. Check your signal and try again.'));
    } finally {
      setBusy(false);
    }
  };
  return (
    <div className="grid gap-1">
      <div className="flex flex-wrap items-center gap-2">
        <Button
          type="button"
          size="sm"
          variant="secondary"
          disabled={!photo || busy || !describe.cost.allowed}
          loading={busy}
          onClick={() => void run()}
        >
          {__('Fill in from the photo')}
        </Button>
        <span className="text-fg-muted text-sm">
          {!photo
            ? __('Add a photo first — WURK AI can then write the name and description.')
            : describe.cost.allowed
              ? describe.cost.free
                ? __('Free')
                : __('Uses :n WURK Credits', { n: describe.cost.credits })
              : describe.cost.reason === 'not_included'
                ? __('WURK AI isn’t in your package.')
                : describe.cost.reason === 'insufficient'
                  ? __('Not enough WURK Credits — top up in Plan & usage.')
                  : __('Over this month’s spending limit for WURK AI.')}
        </span>
      </div>
      {note && (
        <p role="status" className="text-sm">
          {note}
        </p>
      )}
    </div>
  );
}
