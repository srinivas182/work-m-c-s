import { Bath, BedDouble, Car, MapPin, Ruler } from 'lucide-react';
import { rand } from '@/lib/money';
import type { BlockDefinition } from '../types';
import { EmptyHint, Heading, PhotoPrompt, photoSrcSet, Section, SignatureHeading } from './shared';

export type ListingStatus = 'available' | 'under-offer' | 'sold' | 'let';

export interface Listing {
  title: string;
  photo: string;
  photoAlt: string;
  deal: 'sale' | 'rent';
  price: number;
  area: string;
  beds: string;
  baths: string;
  parking: string;
  size: string;
  status: ListingStatus;
  detailsHref: string;
}

export interface ListingsProps extends Record<string, unknown> {
  heading: string;
  intro: string;
  listings: Listing[];
  buttonLabel: string;
  buttonHref: string;
  /**
   * Sprint 56 (Signature): `grid` — cards in rows of three; `feature` — the first home large, with its price and facts on
   * the photo, the rest beside it; `rows` — one home per row, photo on the left and the facts in ruled columns.
   */
  layout?: 'grid' | 'feature' | 'rows';
  kicker?: string;
}

const STATUS: Record<ListingStatus, string> = {
  available: 'Available',
  'under-offer': 'Under offer',
  sold: 'Sold',
  let: 'Let',
};

const priceOf = (l: Listing) =>
  l.price > 0 ? `${rand(l.price)}${l.deal === 'rent' ? ' / month' : ''}` : 'Price on request';

function factsOf(l: Listing): [typeof BedDouble, string, string][] {
  return (
    [
      [BedDouble, l.beds, 'bedrooms'],
      [Bath, l.baths, 'bathrooms'],
      [Car, l.parking, 'parking'],
      [Ruler, l.size ? `${l.size} m²` : '', 'floor size'],
    ] as [typeof BedDouble, string, string][]
  ).filter(([, v]) => v);
}

function Facts({ l, className = '' }: { l: Listing; className?: string }) {
  return (
    <ul className={`flex flex-wrap gap-x-4 gap-y-1 text-sm ${className}`} aria-label="Features">
      {factsOf(l).map(([Icon, v, label]) => (
        <li key={label} className="flex items-center gap-1.5">
          <Icon className="size-4" aria-hidden />
          <span>
            {v}
            <span className="sr-only">{` ${label}`}</span>
          </span>
        </li>
      ))}
    </ul>
  );
}

function Badge({ l }: { l: Listing }) {
  if (l.status === 'available') return null;
  const done = l.status === 'sold' || l.status === 'let';
  return (
    <span
      className={`absolute top-3 left-3 rounded-full px-3 py-1 text-xs font-bold ${done ? 'bg-black/80 text-white' : 'bg-[var(--s-brand)] text-[var(--s-on-brand)]'}`}
    >
      {STATUS[l.status] ?? ''}
    </span>
  );
}

function ListingPhoto({
  l,
  sizes,
  className,
  editing,
}: {
  l: Listing;
  sizes: string;
  className: string;
  editing: boolean;
}) {
  return l.photo ? (
    <img
      src={l.photo}
      srcSet={photoSrcSet(l.photo)}
      sizes={sizes}
      alt={l.photoAlt}
      loading="lazy"
      decoding="async"
      className={className}
    />
  ) : (
    <PhotoPrompt
      editing={editing}
      className={`${className} rounded-none border-0`}
      text="Add a photo of the property"
    />
  );
}

/**
 * Property listings (Sprint 20.4d): homes for sale or to rent, with the facts buyers compare first — price, area,
 * bedrooms, bathrooms, parking and size. Each can link to a viewing form or the listing on a portal (as a link only).
 */
export const Listings: BlockDefinition<ListingsProps> = {
  type: 'Listings',
  version: 1,
  label: 'Property listings',
  description: 'Homes for sale or to rent, with price, bedrooms, bathrooms and size.',
  fields: {
    heading: { kind: 'text', inline: true, label: 'Heading', max: 60 },
    intro: { kind: 'text', inline: true, label: 'Introduction', max: 200 },
    listings: {
      kind: 'list',
      label: 'Listings',
      max: 24,
      item: {
        title: { kind: 'text', label: 'Title (e.g. 3-bedroom house with garden)', max: 80 },
        photo: { kind: 'image', label: 'Photo' },
        photoAlt: { kind: 'text', label: 'Describe the photo', max: 140 },
        deal: {
          kind: 'select',
          label: 'For',
          options: [
            { value: 'sale', label: 'Sale' },
            { value: 'rent', label: 'Rent (per month)' },
          ],
        },
        price: { kind: 'money', label: 'Price' },
        area: { kind: 'text', label: 'Suburb / area', max: 60 },
        beds: { kind: 'text', label: 'Bedrooms', max: 4 },
        baths: { kind: 'text', label: 'Bathrooms', max: 4 },
        parking: { kind: 'text', label: 'Parking', max: 4 },
        size: { kind: 'text', label: 'Size (m²)', max: 8 },
        status: {
          kind: 'select',
          label: 'Status',
          options: [
            { value: 'available', label: 'Available' },
            { value: 'under-offer', label: 'Under offer' },
            { value: 'sold', label: 'Sold' },
            { value: 'let', label: 'Let' },
          ],
        },
        detailsHref: { kind: 'link', label: 'More details (a page, form or portal link)' },
      },
    },
    buttonLabel: { kind: 'text', inline: true, label: 'Button', max: 30 },
    buttonHref: { kind: 'link', label: 'Button goes to' },
    layout: {
      kind: 'select',
      label: 'Layout',
      options: [
        { value: 'grid', label: 'Cards in rows of three' },
        { value: 'feature', label: 'One home large, the rest beside it (Signature)' },
        { value: 'rows', label: 'One home per row, facts in columns (Signature)' },
      ],
    },
    kicker: { kind: 'text', label: 'Small line above the heading', max: 48 },
  },
  isEmpty: (p) => p.listings.length === 0,
  defaults: {
    heading: 'Properties',
    intro: '',
    listings: [],
    buttonLabel: '',
    buttonHref: '',
    layout: 'grid',
    kicker: '',
  },
  render: (p, site) =>
    (p.layout === 'feature' || p.layout === 'rows') && p.listings.length > 0 ? (
      <SignatureListings p={p} editing={site.editing} />
    ) : (
      <Section>
        <Heading intro={p.intro}>{p.heading}</Heading>
        {p.listings.length === 0 ? (
          <div className="mt-8">
            <EmptyHint editing={site.editing}>Add your properties.</EmptyHint>
          </div>
        ) : (
          <ul className="mt-10 grid gap-8 md:grid-cols-2 lg:grid-cols-3">
            {p.listings.map((l, i) => {
              const facts: [typeof BedDouble, string, string][] = [
                [BedDouble, l.beds, 'bedrooms'],
                [Bath, l.baths, 'bathrooms'],
                [Car, l.parking, 'parking'],
                [Ruler, l.size ? `${l.size} m²` : '', 'floor size'],
              ];
              const done = l.status === 'sold' || l.status === 'let';
              return (
                <li
                  key={i}
                  className="flex flex-col overflow-hidden rounded-[var(--s-radius)] border border-[var(--s-border)]"
                >
                  <div className="relative">
                    {l.photo ? (
                      <img
                        src={l.photo}
                        srcSet={photoSrcSet(l.photo)}
                        sizes="(min-width: 1024px) 33vw, (min-width: 768px) 50vw, 100vw"
                        alt={l.photoAlt}
                        loading="lazy"
                        decoding="async"
                        className="aspect-[4/3] w-full object-cover"
                      />
                    ) : (
                      <PhotoPrompt
                        editing={site.editing}
                        className="aspect-[4/3] w-full rounded-none border-0 border-b-2"
                        text="Add a photo of the property"
                      />
                    )}
                    {l.status !== 'available' && (
                      <span
                        className={`absolute top-3 left-3 rounded-full px-3 py-1 text-xs font-bold ${done ? 'bg-black/80 text-white' : 'bg-[var(--s-brand)] text-[var(--s-on-brand)]'}`}
                      >
                        {STATUS[l.status] ?? ''}
                      </span>
                    )}
                  </div>
                  <div className="flex flex-1 flex-col gap-3 p-6">
                    <p className="text-xl font-bold text-[var(--s-brand-text)]">
                      {l.price > 0
                        ? `${rand(l.price)}${l.deal === 'rent' ? ' / month' : ''}`
                        : 'Price on request'}
                    </p>
                    <h3 className="font-[family-name:var(--s-font-display)] text-lg leading-snug font-bold">
                      {l.title}
                    </h3>
                    {l.area && (
                      <p className="flex items-center gap-1.5 text-sm text-[var(--s-fg-muted)]">
                        <MapPin className="size-4" aria-hidden /> {l.area}
                      </p>
                    )}
                    <ul className="flex flex-wrap gap-x-4 gap-y-1 text-sm" aria-label="Features">
                      {facts
                        .filter(([, v]) => v)
                        .map(([Icon, v, label]) => (
                          <li key={label} className="flex items-center gap-1.5">
                            <Icon className="size-4 text-[var(--s-fg-muted)]" aria-hidden />
                            <span>
                              {v}
                              <span className="sr-only">{` ${label}`}</span>
                            </span>
                          </li>
                        ))}
                    </ul>
                    {l.detailsHref && (
                      <a
                        href={site.editing ? undefined : l.detailsHref}
                        className="mt-auto pt-2 font-semibold text-[var(--s-brand-text)] underline-offset-4 hover:underline"
                      >
                        View details<span className="sr-only">{`: ${l.title}`}</span>
                      </a>
                    )}
                  </div>
                </li>
              );
            })}
          </ul>
        )}
        {p.buttonLabel && (
          <div className="mt-10">
            <a
              href={site.editing ? undefined : p.buttonHref}
              className="s-btn inline-flex min-h-12 items-center rounded-[var(--s-radius)] bg-[var(--s-brand)] px-6 font-semibold text-[var(--s-on-brand)]"
            >
              {p.buttonLabel}
            </a>
          </div>
        )}
      </Section>
    ),
};

/** The Signature layouts (Sprint 56): a featured home with the rest beside it, or one home per row. */
function SignatureListings({ p, editing }: { p: ListingsProps; editing: boolean }) {
  const link = (l: Listing, cls: string) =>
    l.detailsHref && (
      <a href={editing ? undefined : l.detailsHref} className={cls}>
        View details<span className="sr-only">{`: ${l.title}`}</span>
        <span aria-hidden className="s-arrow">
          →
        </span>
      </a>
    );
  const button = p.buttonLabel && (
    <a
      href={editing ? undefined : p.buttonHref}
      className="s-link-arrow inline-flex items-center gap-2 font-semibold text-[var(--s-brand-text)]"
    >
      {p.buttonLabel}{' '}
      <span aria-hidden className="s-arrow">
        →
      </span>
    </a>
  );
  const arrow =
    's-link-arrow inline-flex items-center gap-2 font-semibold text-[var(--s-brand-text)]';
  return (
    <Section>
      <div className="flex flex-wrap items-end justify-between gap-6">
        <SignatureHeading kicker={p.kicker} intro={p.intro}>
          {p.heading}
        </SignatureHeading>
        {button && <div className="hidden sm:block">{button}</div>}
      </div>
      {p.layout === 'feature' ? (
        <ul className="mt-14 grid gap-6 lg:grid-cols-3">
          {p.listings.slice(0, 5).map((l, i) =>
            i === 0 ? (
              <li
                key={i}
                className="relative isolate overflow-hidden rounded-[var(--s-radius)] text-white lg:col-span-2 lg:row-span-2"
              >
                <ListingPhoto
                  l={l}
                  editing={editing}
                  sizes="(min-width: 1024px) 66vw, 100vw"
                  className="absolute inset-0 -z-20 size-full object-cover"
                />
                <div
                  aria-hidden
                  className="absolute inset-0 -z-10 bg-gradient-to-t from-black/85 via-black/25 to-transparent"
                />
                <Badge l={l} />
                <div className="flex min-h-[420px] flex-col justify-end p-6 sm:p-8 lg:min-h-[560px]">
                  <p className="font-[family-name:var(--s-font-display)] text-3xl font-bold sm:text-4xl">
                    {priceOf(l)}
                  </p>
                  <h3 className="mt-2 max-w-xl text-xl leading-snug font-semibold">{l.title}</h3>
                  {l.area && (
                    <p className="mt-2 flex items-center gap-1.5 text-white/85">
                      <MapPin className="size-4" aria-hidden /> {l.area}
                    </p>
                  )}
                  <Facts l={l} className="mt-4 text-white/90" />
                  {link(
                    l,
                    'mt-5 inline-flex items-center gap-2 font-semibold text-white underline-offset-4 hover:underline',
                  )}
                </div>
              </li>
            ) : (
              <li
                key={i}
                className="flex gap-4 border-b border-[var(--s-border)] pb-6 lg:flex-col lg:border-0 lg:pb-0"
              >
                <div className="relative w-2/5 shrink-0 overflow-hidden rounded-[var(--s-radius)] lg:w-full">
                  <ListingPhoto
                    l={l}
                    editing={editing}
                    sizes="(min-width: 1024px) 30vw, 40vw"
                    className="aspect-[4/3] w-full object-cover"
                  />
                  <Badge l={l} />
                </div>
                <div className="min-w-0">
                  <p className="text-lg font-bold text-[var(--s-brand-text)]">{priceOf(l)}</p>
                  <h3 className="mt-1 leading-snug font-semibold">{l.title}</h3>
                  {l.area && <p className="mt-1 text-sm text-[var(--s-fg-muted)]">{l.area}</p>}
                  <Facts l={l} className="mt-2 text-[var(--s-fg-muted)]" />
                </div>
              </li>
            ),
          )}
        </ul>
      ) : (
        <ul className="mt-14 border-t border-[var(--s-border)]">
          {p.listings.map((l, i) => (
            <li
              key={i}
              className="grid gap-6 border-b border-[var(--s-border)] py-8 md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] md:items-center md:gap-10"
            >
              <div className="relative overflow-hidden rounded-[var(--s-radius)]">
                <ListingPhoto
                  l={l}
                  editing={editing}
                  sizes="(min-width: 768px) 40vw, 100vw"
                  className="aspect-[3/2] w-full object-cover"
                />
                <Badge l={l} />
              </div>
              <div>
                <div className="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2">
                  <h3 className="font-[family-name:var(--s-font-display)] text-2xl leading-snug font-bold">
                    {l.title}
                  </h3>
                  <p className="text-xl font-bold whitespace-nowrap text-[var(--s-brand-text)]">
                    {priceOf(l)}
                  </p>
                </div>
                {l.area && (
                  <p className="mt-2 flex items-center gap-1.5 text-[var(--s-fg-muted)]">
                    <MapPin className="size-4" aria-hidden /> {l.area}
                  </p>
                )}
                <dl className="mt-5 grid grid-cols-4 divide-x divide-[var(--s-border)] border-y border-[var(--s-border)] py-3 text-center">
                  {[
                    ['Beds', l.beds],
                    ['Baths', l.baths],
                    ['Parking', l.parking],
                    ['Size', l.size ? `${l.size} m²` : ''],
                  ].map(([k, v]) => (
                    <div key={k} className="px-2">
                      <dt className="text-xs tracking-wide text-[var(--s-fg-muted)] uppercase">
                        {k}
                      </dt>
                      <dd className="mt-1 font-semibold">{v || '—'}</dd>
                    </div>
                  ))}
                </dl>
                <div className="mt-5">{link(l, arrow)}</div>
              </div>
            </li>
          ))}
        </ul>
      )}
      {button && <div className="mt-10 sm:hidden">{button}</div>}
    </Section>
  );
}
