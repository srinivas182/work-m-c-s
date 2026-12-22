import type { ProductPage, SiteContext } from '../types';
import type { BlockDefinition } from '../types';
import { Section, SectionTitle, photoSrcSet } from './shared';
import { moneyShort } from '@/i18n';

const rand = (c: number) => moneyShort(c); // the business's currency (25.1b)

/** A small grid of other products ("Often bought together", "You may also like"). */
function ProductRow({
  id,
  title,
  items,
  site,
}: {
  id: string;
  title: string;
  items: { name: string; slug: string; price_cents: number; photo: string | null }[];
  site: SiteContext;
}) {
  return (
    <section aria-labelledby={id} className="mt-14 grid gap-4">
      <h2 id={id} className="font-[family-name:var(--s-font-display)] text-2xl font-semibold">
        {title}
      </h2>
      <ul className="grid grid-cols-2 gap-4 sm:grid-cols-4">
        {items.map((t) => (
          <li key={t.slug}>
            <a
              href={site.editing ? undefined : `/shop/${t.slug}`}
              className="group grid gap-2 rounded-[var(--s-radius)] focus-visible:outline-2"
            >
              {t.photo ? (
                <img
                  src={t.photo}
                  srcSet={photoSrcSet(t.photo)}
                  sizes="(min-width: 640px) 25vw, 50vw"
                  alt=""
                  loading="lazy"
                  width={300}
                  height={300}
                  className="aspect-square w-full rounded-[var(--s-radius)] object-cover"
                />
              ) : (
                <div
                  aria-hidden="true"
                  className="aspect-square w-full rounded-[var(--s-radius)] bg-[var(--s-surface)]"
                />
              )}
              <span className="font-medium">{t.name}</span>
              <span className="text-[var(--s-fg-muted)]">{rand(t.price_cents)}</span>
            </a>
          </li>
        ))}
      </ul>
    </section>
  );
}

/** 123.2: the photos — one large, the rest as thumbnails; the island makes them a swipeable gallery with zoom. */
function Gallery({ x }: { x: ProductPage }) {
  const photos = x.photos;
  const [first] = photos;
  if (!first)
    return (
      <div
        aria-hidden="true"
        className="aspect-square w-full rounded-[var(--s-radius)] bg-[var(--s-surface)]"
      />
    );
  return (
    <div data-island="product-gallery" className="grid gap-3">
      <div className="relative overflow-hidden rounded-[var(--s-radius)] bg-[var(--s-surface)]">
        <img
          data-main
          src={first}
          srcSet={photoSrcSet(first)}
          sizes="(min-width: 768px) 50vw, 100vw"
          alt={x.name}
          width={900}
          height={900}
          className="aspect-square w-full object-cover"
        />
      </div>
      {photos.length > 1 && (
        <ul className="grid grid-cols-5 gap-2" aria-label="More photos">
          {photos.map((src, i) => (
            <li key={src}>
              <button
                type="button"
                data-thumb={src}
                aria-label={`Show photo ${i + 1} of ${photos.length}`}
                aria-pressed={i === 0}
                className="block w-full overflow-hidden rounded-[var(--s-radius)] ring-[var(--s-brand)] aria-pressed:ring-2"
              >
                <img
                  src={src}
                  srcSet={photoSrcSet(src)}
                  sizes="20vw"
                  alt=""
                  loading="lazy"
                  width={200}
                  height={200}
                  className="aspect-square w-full object-cover"
                />
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

/**
 * A product's own page — internal: the renderer knows it, the editor's library never lists it (it only
 * makes sense on /shop/{slug}, where the site context carries the product).
 * Sprint 123: gallery, short and full description, colour circles and size buttons, buy more pay less, sharing,
 * "only a few left", "tell me when it's back", and "you may also like".
 */
export const ProductDetail: BlockDefinition<Record<string, never>> = {
  type: 'ProductDetail',
  version: 1,
  label: 'Product',
  description: 'A product’s own page.',
  fields: {},
  defaults: {},
  render: (_p, site) => {
    const x = site.product;
    if (!x) return null;
    const breaks = x.price_breaks ?? [];
    const paragraphs = (x.description ?? '').split(/\n{2,}/).filter((para) => para.trim() !== '');
    return (
      <Section>
        <div className="grid gap-8 md:grid-cols-2 md:gap-12">
          <Gallery x={x} />
          <div className="grid content-start gap-5">
            <SectionTitle className="font-[family-name:var(--s-font-display)] text-3xl font-bold tracking-[-0.01em] text-balance sm:text-4xl">
              {x.name}
            </SectionTitle>
            <p className="flex flex-wrap items-baseline gap-3 text-2xl" data-price>
              <span>
                {x.varies ? 'From ' : ''}
                {rand(x.price_cents)}
              </span>
              {x.compare_at_cents !== null && (
                <s className="text-lg text-[var(--s-fg-muted)]">
                  <span className="sr-only">Was </span>
                  {rand(x.compare_at_cents)}
                </s>
              )}
            </p>
            {x.summary && (
              <p className="text-lg leading-relaxed text-[var(--s-fg-muted)]">{x.summary}</p>
            )}
            {breaks.length > 0 && (
              <div className="grid gap-2 rounded-[var(--s-radius)] border border-[var(--s-border)] p-4">
                <p className="font-semibold">Buy more, pay less</p>
                <ul className="flex flex-wrap gap-2 text-sm">
                  {breaks.map((b) => (
                    <li
                      key={b.min}
                      className="rounded-full bg-[var(--s-surface)] px-3 py-1 font-medium"
                    >{`${b.min}+ items: ${b.percent}% off each`}</li>
                  ))}
                </ul>
              </div>
            )}
            <p className="font-semibold" data-stock>
              {x.in_stock ? 'In stock' : 'Sold out'}
            </p>
            {x.can_order && !site.editing ? (
              <div
                data-island="add-to-cart"
                data-product={x.name}
                data-options={JSON.stringify(x.options)}
                data-breaks={JSON.stringify(breaks)}
                data-variants={JSON.stringify(
                  x.variants.map((v) => ({
                    id: v.id,
                    label: v.label,
                    price_cents: v.price_cents,
                    compare_at_cents: v.compare_at_cents,
                    in_stock: v.in_stock,
                    values: v.values ?? {},
                    photo: v.photo ?? null,
                    left: v.left ?? null,
                  })),
                )}
              >
                {/* Without JavaScript: */}
                <a
                  href={x.contact_href ?? '/'}
                  data-chat-ask={`Hi, I'd like to ask about ${x.name}.`}
                  className="s-btn inline-flex min-h-12 items-center rounded-[var(--s-radius)] bg-[var(--s-brand)] px-7 font-semibold text-[var(--s-on-brand)]"
                >
                  Ask about this product
                </a>
              </div>
            ) : (
              <a
                href={site.editing ? undefined : (x.contact_href ?? '/')}
                data-chat-ask={site.editing ? undefined : `Hi, I'd like to ask about ${x.name}.`}
                className="s-btn inline-flex min-h-12 items-center justify-self-start rounded-[var(--s-radius)] bg-[var(--s-brand)] px-7 font-semibold text-[var(--s-on-brand)]"
              >
                Ask about this product
              </a>
            )}
            {!site.editing && (
              <div
                data-island="share"
                data-title={x.name}
                className="flex flex-wrap items-center gap-2 text-sm"
              />
            )}
          </div>
        </div>
        {(paragraphs.length > 0 || x.variants.length > 1) && (
          <section aria-labelledby="product-details" className="mt-14 grid max-w-3xl gap-4">
            <h2
              id="product-details"
              className="font-[family-name:var(--s-font-display)] text-2xl font-semibold"
            >
              Details
            </h2>
            {paragraphs.map((para, i) => (
              <p key={i} className="leading-relaxed text-[var(--s-fg-muted)]">
                {para}
              </p>
            ))}
            {x.variants.length > 1 && (
              <div className="overflow-x-auto">
                <table className="w-full text-left">
                  <caption className="mb-2 text-left font-semibold">Options and prices</caption>
                  <thead>
                    <tr className="border-b border-[var(--s-border)]">
                      <th scope="col" className="py-2 pr-4 font-medium">
                        {x.options.join(' / ') || 'Option'}
                      </th>
                      <th scope="col" className="py-2 pr-4 font-medium">
                        Price
                      </th>
                      <th scope="col" className="py-2 font-medium">
                        Available
                      </th>
                    </tr>
                  </thead>
                  <tbody>
                    {x.variants.map((v) => (
                      <tr key={v.id} className="border-b border-[var(--s-border)]">
                        <th scope="row" className="py-2 pr-4 font-normal">
                          {v.label ?? x.name}
                        </th>
                        <td className="py-2 pr-4">{rand(v.price_cents)}</td>
                        <td className="py-2">{v.in_stock ? 'Yes' : 'Sold out'}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </section>
        )}
        {x.together && x.together.length > 0 && (
          <ProductRow
            id="bought-together"
            title="Often bought together"
            items={x.together}
            site={site}
          />
        )}
        {x.related && x.related.length > 0 && (
          <ProductRow id="you-may-like" title="You may also like" items={x.related} site={site} />
        )}
        {!site.editing && (
          <div
            data-island="recently-viewed"
            data-slug={x.slug}
            data-name={x.name}
            data-photo={x.photos[0] ?? ''}
            data-price={x.price_cents}
          />
        )}
      </Section>
    );
  },
};
