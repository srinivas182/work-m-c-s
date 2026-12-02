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
  defaults: { kicker: 'Services', heading: 'What we do', intro: '', items: [] },
  render: (p, site) => (
    <Section>
      <SignatureHeading kicker={p.kicker} intro={p.intro} align="split">
        {p.heading}
      </SignatureHeading>
      {p.items.length === 0 ? (
        <div className="mt-10">
          <EmptyHint editing={site.editing}>Add your main services, each with a photo.</EmptyHint>
        </div>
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
