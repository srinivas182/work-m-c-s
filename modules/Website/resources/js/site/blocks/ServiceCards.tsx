import { rand } from '@/lib/money';
import type { BlockDefinition } from '../types';
import { EmptyHint, photoSrcSet, Section, SignatureHeading } from './shared';

export interface ServiceCard {
  title: string;
  text: string;
  image: string;
  imageAlt: string;
  /** Starting price in cents (ZAR); 0 hides it. */
  price: number;
  linkHref: string;
}

export interface ServiceCardsProps extends Record<string, unknown> {
  kicker: string;
  heading: string;
  intro: string;
  items: ServiceCard[];
  /** Sprint 133a: 'mosaic' — one large photo and two stacked beside it, the words on the photos. */
  layout?: 'cards' | 'mosaic';
}

/**
 * Signature (Sprint 43): the services as photo cards — what the best paid salon themes lead with. Each card has a tall
 * photo, a name, one line, a "from" price and a link to its page; on phones they become a swipeable row.
 */
export const ServiceCards: BlockDefinition<ServiceCardsProps> = {
  type: 'ServiceCards',
  version: 1,
  label: 'Service cards',
  description:
    'Your main services as photo cards with a “from” price — the quickest way to show what you do.',
  fields: {
    kicker: { kind: 'text', inline: true, label: 'Small line above the heading', max: 48 },
    heading: { kind: 'text', inline: true, label: 'Heading', max: 60 },
    intro: { kind: 'text', inline: true, label: 'Introduction', max: 200 },
    layout: {
      kind: 'select',
      label: 'Look',
      options: [
        { value: 'cards', label: 'Photo cards' },
        { value: 'mosaic', label: 'One large photo, two beside it (Signature)' },
      ],
    },
    items: {
      kind: 'list',
      label: 'Services',
      max: 6,
      item: {
        title: { kind: 'text', inline: true, label: 'Service', max: 40 },
        text: { kind: 'text', inline: true, label: 'One line about it', max: 120 },
        image: { kind: 'image', label: 'Photo' },
        imageAlt: { kind: 'text', label: 'Describe the photo', max: 140 },
        price: { kind: 'money', label: 'From (optional)' },
        linkHref: { kind: 'link', label: 'Links to' },
      },
    },
  },
  isEmpty: (p) => p.items.length === 0,
  defaults: { kicker: 'Services', heading: 'What we do', intro: '', items: [], layout: 'cards' },
  render: (p, site) => (
    <Section>
      <SignatureHeading kicker={p.kicker} intro={p.intro} align="split">
        {p.heading}
      </SignatureHeading>
      {p.items.length === 0 ? (
        <div className="mt-10">
          <EmptyHint editing={site.editing}>Add your main services, each with a photo.</EmptyHint>
        </div>
      ) : p.layout === 'mosaic' ? (
        <Mosaic items={p.items} editing={site.editing} />
      ) : (
        <ul
          className={`s-cards -mx-5 mt-14 flex snap-x snap-mandatory scroll-px-5 gap-4 overflow-x-auto px-5 pb-2 sm:mx-0 sm:grid sm:gap-6 sm:overflow-visible sm:px-0 sm:pb-0 ${
            p.items.length === 4 ? 'sm:grid-cols-2 lg:grid-cols-4' : 'sm:grid-cols-2 lg:grid-cols-3'
          }`}
        >
          {p.items.map((c, i) => (
            <li key={i} className="w-[78%] shrink-0 snap-start sm:w-auto">
              <a href={site.editing ? undefined : c.linkHref || undefined} className="group block">
                <div className="s-zoom relative aspect-[3/4] overflow-hidden rounded-[var(--s-radius)] bg-[var(--s-surface-2)]">
                  {c.image && (
                    <img
                      src={c.image}
                      srcSet={photoSrcSet(c.image)}
                      sizes="(min-width: 1024px) 30vw, (min-width: 640px) 45vw, 78vw"
                      alt={c.imageAlt}
                      loading="lazy"
                      className="absolute inset-0 size-full object-cover"
                    />
                  )}
                  {c.price > 0 && (
                    <span className="absolute top-4 left-4 rounded-full bg-[var(--s-bg)]/90 px-3 py-1.5 text-sm font-semibold text-[var(--s-fg)] backdrop-blur">
                      from {rand(c.price)}
                    </span>
                  )}
                </div>
                <h3 className="s-card-title mt-5 flex items-baseline justify-between gap-3">
                  {c.title}
                  <span aria-hidden className="s-arrow text-base text-[var(--s-brand-text)]">
                    →
                  </span>
                </h3>
                {c.text && (
                  <p className="mt-2 leading-relaxed text-[var(--s-fg-muted)]">{c.text}</p>
                )}
              </a>
            </li>
          ))}
        </ul>
      )}
    </Section>
  ),
};

/**
 * Mosaic (Sprint 133a): the first service as a large photo, the next two stacked beside it, any others in a row beneath —
 * the name, a line and the price on the photo, over a soft shade so the words stay readable on any picture.
 */
function Mosaic({ items, editing }: { items: ServiceCard[]; editing: boolean }) {
  const tile = (c: ServiceCard, i: number, size: string, sizes: string) => (
    <li key={i} className={size}>
      <a
        href={editing ? undefined : c.linkHref || undefined}
        className="s-zoom group relative block size-full min-h-[260px] overflow-hidden rounded-[var(--s-radius)] bg-[var(--s-surface-2)] text-white"
      >
        {c.image && (
          <img
            src={c.image}
            srcSet={photoSrcSet(c.image)}
            sizes={sizes}
            alt={c.imageAlt}
            loading="lazy"
            className="absolute inset-0 size-full object-cover"
          />
        )}
        <span
          aria-hidden
          className="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"
        />
        {c.price > 0 && (
          <span className="absolute top-4 left-4 rounded-full bg-black/45 px-3 py-1.5 text-sm font-semibold backdrop-blur">
            from {rand(c.price)}
          </span>
        )}
        <span className="absolute inset-x-0 bottom-0 grid gap-1.5 p-6 sm:p-7">
          <span className="s-card-title flex items-baseline justify-between gap-3 text-white">
            {c.title}
            <span aria-hidden className="s-arrow text-base">
              →
            </span>
          </span>
          {c.text && <span className="max-w-md leading-relaxed text-white/85">{c.text}</span>}
        </span>
      </a>
    </li>
  );
  const [first, ...rest] = items;
  const beside = rest.slice(0, 2);
  const below = rest.slice(2);
  return (
    <ul className="mt-14 grid gap-4 sm:gap-6 lg:grid-cols-[1.25fr_1fr] lg:grid-rows-2">
      {first &&
        tile(
          first,
          0,
          'min-h-[420px] lg:row-span-2 lg:min-h-[580px]',
          '(min-width: 1024px) 55vw, 100vw',
        )}
      {beside.map((c, i) => tile(c, i + 1, '', '(min-width: 1024px) 45vw, 100vw'))}
      {below.length > 0 && (
        <li className="lg:col-span-2">
          <ul
            className={`grid gap-4 sm:gap-6 ${below.length === 2 ? 'sm:grid-cols-2' : below.length > 2 ? 'sm:grid-cols-3' : ''}`}
          >
            {below.map((c, i) => tile(c, i + 3, '', '(min-width: 640px) 33vw, 100vw'))}
          </ul>
        </li>
      )}
    </ul>
  );
}
