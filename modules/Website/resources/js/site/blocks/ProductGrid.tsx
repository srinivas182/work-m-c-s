import type { BlockDefinition, ProductSummary } from '../types';
import { EmptyHint, Heading, Section, SignatureHeading, photoSrcSet } from './shared';
import { moneyShort } from '@/i18n';

export interface ProductGridProps extends Record<string, unknown> {
  heading: string;
  intro: string;
  category: string;
  limit: string;
  /**
   * Sprint 44 (Signature): `shelf` — a row of tall product photos on a tinted plate, swipeable on phones, with a “shop
   * all” link; `feature` — the first product large beside the next four, as the best paid shop themes open a range.
   */
  layout?: 'grid' | 'shelf' | 'feature';
  kicker?: string;
  linkLabel?: string;
  linkHref?: string;
  /** A design's example products, set only by its sample business (Sprint 41) and shown only in previews. */
  samples?: {
    name: string;
    price_cents: number;
    compare_at_cents?: number | null;
    photo?: string;
    sizes?: string[];
  }[];
}

/** Shown only in template previews (no business yet), so shop templates still look right. */
const SAMPLES: ProductSummary[] = [
  {
    id: 's1',
    name: 'Sample product',
    slug: '',
    category: null,
    price_cents: 25000,
    varies: true,
    compare_at_cents: null,
    photo: null,
    in_stock: true,
  },
  {
    id: 's2',
    name: 'Sample product',
    slug: '',
    category: null,
    price_cents: 18000,
    varies: false,
    compare_at_cents: 22000,
    photo: null,
    in_stock: true,
  },
  {
    id: 's3',
    name: 'Sample product',
    slug: '',
    category: null,
    price_cents: 32000,
    varies: false,
    compare_at_cents: null,
    photo: null,
    in_stock: false,
  },
];
const rand = (c: number) => moneyShort(c); // the business's currency (25.1b)

export const ProductGrid: BlockDefinition<ProductGridProps> = {
  type: 'ProductGrid',
  version: 1,
  label: 'Products',
  description: 'Products from your shop, with prices — kept up to date automatically.',
  fields: {
    heading: { kind: 'text', inline: true, label: 'Heading', max: 60 },
    intro: { kind: 'text', inline: true, label: 'Introduction', max: 200 },
    category: { kind: 'text', label: 'Only this category (leave empty for all)', max: 80 },
    layout: {
      kind: 'select',
      label: 'Look',
      options: [
        { value: 'grid', label: 'Grid' },
        { value: 'shelf', label: 'A row of tall photos (Signature)' },
        { value: 'feature', label: 'One large product beside four (Signature)' },
      ],
    },
    kicker: { kind: 'text', label: 'Small line above the heading', max: 48 },
    linkLabel: { kind: 'text', label: 'Link text (e.g. “Shop all”)', max: 40 },
    linkHref: { kind: 'link', label: 'Link goes to' },
    limit: {
      kind: 'select',
      label: 'How many to show',
      options: [
        ...[3, 6, 9, 12].map((n) => ({ value: `up-to-${n}`, label: `Up to ${n}` })), // words, not numbers: the editor would coerce "3"
        { value: 'all', label: 'All of them (a shop page)' }, // 116.1
      ],
    },
  },
  defaults: {
    heading: 'Shop',
    intro: '',
    category: '',
    limit: 'up-to-6',
    layout: 'grid',
    kicker: '',
    linkLabel: '',
    linkHref: '',
  },
  render: (p, site) => {
    const examples = p.samples?.map((x, i): ProductSummary => ({
      id: `sample-${i}`,
      name: x.name,
      slug: '',
      category: null,
      price_cents: x.price_cents,
      varies: false,
      compare_at_cents: x.compare_at_cents ?? null,
      photo: x.photo ?? null,
      in_stock: true,
      sizes: x.sizes,
    }));
    const all = site.products ?? examples ?? SAMPLES;
    const items = all
      .filter(
        (x) =>
          !p.category || x.category === p.category || (x.categories ?? []).includes(p.category),
      )
      .slice(0, p.limit === 'all' ? undefined : Number(p.limit.replace('up-to-', '')) || 6);
    if (items.length === 0 && !site.editing) return null; // nothing to sell yet: hide rather than show an empty box
    // Sprint 117.1: a shop page (all products) offers its categories as filters — main categories first.
    const filters =
      p.limit === 'all' && !p.category
        ? [...new Set(items.flatMap((x) => (x.categories ?? []).slice().reverse()))]
        : [];
    if ((p.layout === 'shelf' || p.layout === 'feature') && items.length > 0) {
      const link = (p.linkLabel ?? '') !== '' && (
        <a
          href={site.editing ? undefined : p.linkHref || '/shop'}
          className="s-link-arrow inline-flex items-center gap-2 font-semibold text-[var(--s-brand-text)]"
        >
          {p.linkLabel}{' '}
          <span aria-hidden className="s-arrow">
            →
          </span>
        </a>
      );
      const feature = p.layout === 'feature' && items.length >= 3;
      return (
        <Section>
          <div className="flex flex-wrap items-end justify-between gap-6">
            <div className="max-w-3xl">
              <SignatureHeading kicker={p.kicker} intro={p.intro}>
                {p.heading}
              </SignatureHeading>
            </div>
            {link && <div className="hidden sm:block">{link}</div>}
          </div>
          {feature ? (
            <ul className="mt-14 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
              {items.slice(0, 5).map((x, i) => (
                <li key={x.id} className={i === 0 ? 'col-span-2 lg:row-span-2' : ''}>
                  <Tile x={x} big={i === 0} editing={site.editing} />
                </li>
              ))}
            </ul>
          ) : (
            <ul
              // A swipeable row on phones: keyboard users can focus it and scroll with the arrow keys.
              tabIndex={0}
              aria-label={p.heading}
              className="s-shelf -mx-5 mt-14 flex snap-x snap-mandatory scroll-px-5 gap-4 overflow-x-auto px-5 pb-2 sm:mx-0 sm:grid sm:grid-cols-3 sm:gap-6 sm:overflow-visible sm:px-0 sm:pb-0 lg:grid-cols-4"
            >
              {items.slice(0, Math.max(4, items.length >= 8 ? 8 : 4)).map((x) => (
                <li key={x.id} className="w-[64%] shrink-0 snap-start sm:w-auto">
                  <Tile x={x} editing={site.editing} />
                </li>
              ))}
            </ul>
          )}
          {link && <div className="mt-10 sm:hidden">{link}</div>}
        </Section>
      );
    }
    return (
      <Section>
        <Heading intro={p.intro}>{p.heading}</Heading>
        {items.length === 0 ? (
          <EmptyHint editing={site.editing}>
            Add products in Shop → Products, and they’ll appear here.
          </EmptyHint>
        ) : (
          <div data-island={filters.length > 1 ? 'product-filter' : undefined}>
            {filters.length > 1 && (
              // Sprint 117.1: the whole shop on one page — customers narrow it by category (works once the page loads).
              <div role="group" aria-label="Show" className="mt-8 flex flex-wrap gap-2">
                {['', ...filters].map((f) => (
                  <button
                    key={f || 'all'}
                    type="button"
                    data-filter={f}
                    aria-pressed={f === ''}
                    className="min-h-11 rounded-full border border-[var(--s-border)] px-4 text-sm font-medium aria-pressed:bg-[var(--s-brand)] aria-pressed:text-[var(--s-on-brand)]"
                  >
                    {f || 'All'}
                  </button>
                ))}
              </div>
            )}
            <ul className="mt-10 grid grid-cols-2 gap-4 sm:gap-6 md:grid-cols-3">
              {items.map((x) => (
                <li
                  key={x.id}
                  data-cats={
                    filters.length > 1
                      ? (x.categories ?? (x.category ? [x.category] : [])).join('|')
                      : undefined
                  }
                >
                  <a
                    href={site.editing || !x.slug ? undefined : `/shop/${x.slug}`}
                    className="group grid gap-3"
                  >
                    {x.photo ? (
                      <img
                        src={x.photo}
                        srcSet={photoSrcSet(x.photo)}
                        sizes="(min-width: 768px) 33vw, 50vw"
                        alt={x.name}
                        loading="lazy"
                        width={600}
                        height={600}
                        className="aspect-square w-full rounded-[var(--s-radius)] object-cover"
                      />
                    ) : (
                      <div
                        aria-hidden="true"
                        className="aspect-square w-full rounded-[var(--s-radius)] bg-[var(--s-surface)]"
                      />
                    )}
                    <span className="font-semibold group-hover:underline">{x.name}</span>
                    <span className="flex flex-wrap items-baseline gap-2">
                      <span>
                        {x.varies ? 'From ' : ''}
                        {rand(x.price_cents)}
                      </span>
                      {x.compare_at_cents !== null && (
                        <s className="text-sm text-[var(--s-fg-muted)]">
                          <span className="sr-only">Was </span>
                          {rand(x.compare_at_cents)}
                        </s>
                      )}
                      {!x.in_stock && <span className="text-sm font-semibold">Sold out</span>}
                    </span>
                    <Sizes sizes={x.sizes} />
                  </a>
                </li>
              ))}
            </ul>
          </div>
        )}
      </Section>
    );
  },
};

/** A Signature product tile: the photo on a plate tinted by the brand, a sale or sold-out tag, the name and price. */
function Tile({ x, big = false, editing }: { x: ProductSummary; big?: boolean; editing: boolean }) {
  const sale = x.compare_at_cents !== null && x.compare_at_cents > x.price_cents;
  return (
    <a href={editing || !x.slug ? undefined : `/shop/${x.slug}`} className="group block">
      <div
        className={`s-zoom s-plate relative overflow-hidden rounded-[var(--s-radius)] ${big ? 'aspect-square lg:aspect-[4/5]' : 'aspect-[4/5]'}`}
      >
        {x.photo && (
          <img
            src={x.photo}
            srcSet={photoSrcSet(x.photo)}
            sizes={
              big
                ? '(min-width: 1024px) 50vw, 100vw'
                : '(min-width: 1024px) 25vw, (min-width: 640px) 33vw, 64vw'
            }
            alt={x.name}
            loading="lazy"
            className="absolute inset-0 size-full object-cover"
          />
        )}
        {(sale || !x.in_stock) && (
          <span className="s-tag absolute top-3 left-3 rounded-full px-3 py-1 text-xs font-semibold tracking-wide uppercase">
            {x.in_stock ? 'Sale' : 'Sold out'}
          </span>
        )}
      </div>
      <div
        className={`mt-4 grid gap-1 sm:flex sm:items-baseline sm:justify-between sm:gap-4 ${big ? 'lg:mt-5' : ''}`}
      >
        <h3 className={`s-product-name ${big ? 'text-xl lg:text-2xl' : ''}`}>{x.name}</h3>
        <p className="s-menu-price shrink-0 sm:text-right">
          {x.varies ? 'From ' : ''}
          {rand(x.price_cents)}
          {sale && (
            <s className="ml-2 text-sm text-[var(--s-fg-muted)]">
              <span className="sr-only">Was </span>
              {rand(x.compare_at_cents as number)}
            </s>
          )}
        </p>
      </div>
      <Sizes sizes={x.sizes} />
    </a>
  );
}

/** 134a: the sizes in stock, at a glance on the card (the product page has the size buttons). */
function Sizes({ sizes }: { sizes?: string[] }) {
  if (!sizes?.length) return null;
  return (
    <p className="mt-2 flex flex-wrap gap-1.5 text-xs">
      <span className="sr-only">Sizes in stock: </span>
      {sizes.map((s) => (
        <span
          key={s}
          className="inline-flex min-w-7 items-center justify-center rounded-[calc(var(--s-radius)*0.5)] border border-[var(--s-border)] px-1.5 py-0.5 font-medium text-[var(--s-fg-muted)]"
        >
          {s}
        </span>
      ))}
    </p>
  );
}
