import { rand } from '@/lib/money';
import type { BlockDefinition } from '../types';
import { photoSrcSet, SectionTitle, SignatureHeading } from './shared';

export interface ServiceItem {
  name: string;
  description: string;
  duration: string;
  /** Price in cents (ZAR); 0 hides the price ("ask us"). */
  price: number;
  from: boolean;
}

export interface ServicesPricesProps extends Record<string, unknown> {
  heading: string;
  intro: string;
  items: ServiceItem[];
  note: string;
  /** Signature (Sprint 43): a printed salon menu beside a tall photo. */
  layout?: 'list' | 'menu' | 'columns';
  kicker?: string;
  image?: string;
  imageAlt?: string;
}

const price = (item: ServiceItem) =>
  item.price > 0 ? `${item.from ? 'from ' : ''}${rand(item.price)}` : 'Ask us';

/**
 * Signature (Sprint 43): the price list as a printed salon menu — names in the display face, hairlines between them,
 * prices aligned — beside a tall photo that stays in view while the list scrolls.
 */
function Menu({ p }: { p: ServicesPricesProps }) {
  return (
    <section id="prices" className="px-5 sm:px-8">
      <div
        className={`mx-auto grid max-w-6xl gap-14 ${p.image ? 'lg:grid-cols-[0.85fr_1.15fr] lg:gap-20' : 'max-w-4xl'}`}
      >
        {p.image && (
          <div className="lg:sticky lg:top-24 lg:self-start">
            <img
              src={p.image}
              srcSet={photoSrcSet(p.image)}
              sizes="(min-width: 1024px) 38vw, 100vw"
              alt={p.imageAlt ?? ''}
              loading="lazy"
              className="aspect-[4/5] w-full rounded-[var(--s-radius)] object-cover lg:aspect-[3/4.2]"
            />
          </div>
        )}
        <div>
          <SignatureHeading kicker={p.kicker} intro={p.intro}>
            {p.heading}
          </SignatureHeading>
          <ul className="mt-12 border-t border-[var(--s-fg)]/15">
            {p.items.map((item, i) => (
              <li key={i} className="grid gap-1 border-b border-[var(--s-fg)]/15 py-6">
                <div className="flex items-baseline justify-between gap-6">
                  <span className="s-menu-name">{item.name}</span>
                  <span className="s-menu-price shrink-0 tabular-nums">{price(item)}</span>
                </div>
                {(item.description || item.duration) && (
                  <p className="flex flex-wrap justify-between gap-x-6 text-[15px] text-[var(--s-fg-muted)]">
                    <span>{item.description}</span>
                    {item.duration && (
                      <span className="s-kicker !tracking-[0.12em]">{item.duration}</span>
                    )}
                  </p>
                )}
              </li>
            ))}
          </ul>
          {p.note && <p className="mt-8 text-sm text-[var(--s-fg-muted)]">{p.note}</p>}
        </div>
      </div>
    </section>
  );
}

/** Signature, clean (Sprint 43): heading beside its introduction, then the list in two balanced columns. */
function Columns({ p }: { p: ServicesPricesProps }) {
  return (
    <section id="prices" className="px-5 sm:px-8">
      <div className="mx-auto max-w-6xl">
        <SignatureHeading kicker={p.kicker} intro={p.intro} align="split">
          {p.heading}
        </SignatureHeading>
        <ul className="mt-12 grid gap-x-16 md:grid-cols-2">
          {p.items.map((item, i) => (
            <li key={i} className="grid gap-1 border-t border-[var(--s-border)] py-5">
              <div className="flex items-baseline justify-between gap-6">
                <span className="font-semibold">{item.name}</span>
                <span className="s-menu-price shrink-0">{price(item)}</span>
              </div>
              {(item.description || item.duration) && (
                <p className="text-[15px] text-[var(--s-fg-muted)]">
                  {item.description}
                  {item.description && item.duration ? ' · ' : ''}
                  {item.duration}
                </p>
              )}
            </li>
          ))}
        </ul>
        {p.note && <p className="mt-6 text-sm text-[var(--s-fg-muted)]">{p.note}</p>}
      </div>
    </section>
  );
}

export const ServicesPrices: BlockDefinition<ServicesPricesProps> = {
  type: 'ServicesPrices',
  version: 1,
  label: 'Services and prices',
  description: 'A clear price list, set out like a printed menu.',
  fields: {
    heading: { kind: 'text', inline: true, label: 'Heading', max: 60 },
    intro: { kind: 'text', inline: true, label: 'Introduction', multiline: true, max: 240 },
    items: {
      kind: 'list',
      label: 'Services',
      max: 40,
      item: {
        name: { kind: 'text', inline: true, label: 'Service', max: 60 },
        description: { kind: 'text', inline: true, label: 'Description', max: 140 },
        duration: { kind: 'text', label: 'Duration', max: 20 },
        price: { kind: 'money', label: 'Price' },
        from: {
          kind: 'select',
          label: 'Price is',
          options: [
            { value: false, label: 'Fixed' },
            { value: true, label: 'From' },
          ],
        },
      },
    },
    note: { kind: 'text', inline: true, label: 'Note under the list', max: 160 },
    layout: {
      kind: 'select',
      label: 'Look',
      options: [
        { value: 'list', label: 'Price list' },
        { value: 'menu', label: 'Menu card with a photo (Signature)' },
        { value: 'columns', label: 'Two columns, clean (Signature)' },
      ],
    },
    kicker: { kind: 'text', label: 'Small line above the heading', max: 48 },
    image: { kind: 'image', label: 'Photo (menu card look)' },
    imageAlt: { kind: 'text', label: 'Describe the photo', max: 140 },
  },
  isEmpty: (p) => p.items.length === 0,
  defaults: {
    heading: 'Services and prices',
    intro: '',
    items: [{ name: 'Your first service', description: '', duration: '', price: 0, from: false }],
    note: '',
    layout: 'list',
    kicker: '',
    image: '',
    imageAlt: '',
  },
  render: (p) =>
    p.layout === 'menu' ? (
      <Menu p={p} />
    ) : p.layout === 'columns' ? (
      <Columns p={p} />
    ) : (
      <section id="prices" className="px-5 py-16 sm:px-8 sm:py-24">
        {/* Same left edge as the other sections; the list keeps a comfortable reading width. */}
        <div className="mx-auto max-w-6xl">
          <div className="max-w-3xl">
            <SectionTitle className="font-[family-name:var(--s-font-display)] text-3xl font-bold tracking-[-0.01em] sm:text-4xl">
              {p.heading}
            </SectionTitle>
            {p.intro && <p className="mt-4 text-lg text-[var(--s-fg-muted)]">{p.intro}</p>}
            <ul className="mt-10 grid gap-7">
              {p.items.map((item, i) => (
                <li key={i}>
                  <div className="flex items-baseline gap-3">
                    <span className="font-semibold">{item.name}</span>
                    <span
                      aria-hidden
                      className="min-w-6 flex-1 translate-y-[-0.3em] border-b-2 border-dotted border-[var(--s-border)]"
                    />
                    <span className="shrink-0 font-semibold text-[var(--s-brand-text)] tabular-nums">
                      {item.price > 0 ? `${item.from ? 'from ' : ''}${rand(item.price)}` : 'Ask us'}
                    </span>
                  </div>
                  {(item.description || item.duration) && (
                    <p className="mt-1 max-w-[85%] text-[15px] text-[var(--s-fg-muted)]">
                      {item.description}
                      {item.description && item.duration ? ' · ' : ''}
                      {item.duration}
                    </p>
                  )}
                </li>
              ))}
            </ul>
            {p.note && (
              <p className="mt-10 border-t border-[var(--s-border)] pt-5 text-sm text-[var(--s-fg-muted)]">
                {p.note}
              </p>
            )}
          </div>
        </div>
      </section>
    ),
};
