import { rand } from '@/lib/money';
import type { BlockDefinition } from '../types';
import { EmptyHint, Heading, photoSrcSet, Section, SignatureHeading } from './shared';

const TAGS = ['Vegetarian', 'Vegan', 'Halaal', 'Gluten-free', 'Contains nuts', 'Spicy'] as const;

export interface Dish {
  name: string;
  description: string;
  price: number;
  tags: { tag: (typeof TAGS)[number] }[];
}

export interface MenuSection {
  name: string;
  dishes: Dish[];
  /** Sprint 46 (the café board): an optional round photo for the section. */
  photo?: string;
  photoAlt?: string;
}

export interface FoodMenuProps extends Record<string, unknown> {
  heading: string;
  intro: string;
  sections: MenuSection[];
  note: string;
  /**
   * Sprint 46 (Signature): `card` — a printed menu card, centred, two columns of sections; `board` — the café's
   * counter board, each section a tile with its round photo.
   */
  layout?: 'list' | 'card' | 'board' | 'tabs';
  kicker?: string;
  linkLabel?: string;
  linkHref?: string;
}

const price = (d: Dish) => (d.price > 0 ? rand(d.price) : '');

const Tags = ({ dish }: { dish: Dish }) =>
  dish.tags.length > 0 ? (
    <ul className="mt-2 flex flex-wrap gap-1.5" aria-label="Dietary information">
      {dish.tags.map((t, k) => (
        <li
          key={k}
          className="rounded-full border border-[var(--s-border)] px-2.5 py-0.5 text-xs font-medium"
        >
          {t.tag}
        </li>
      ))}
    </ul>
  ) : null;

/**
 * Signature — tabs (Sprint 133c): the menu as a restaurant's app shows it — a tab per section (the first one open), each
 * dish a card with its name, dietary tags, a line and the price. The tabs use the filter island; without JavaScript
 * every section shows, one after another.
 */
function Tabs({ p }: { p: FoodMenuProps }) {
  const names = p.sections.map((s) => (typeof s.name === 'string' ? s.name : ''));
  const first = names[0] ?? '';
  return (
    <div data-island={p.sections.length > 1 ? 'product-filter' : undefined} data-start={first}>
      {p.sections.length > 1 && (
        <div
          className="mt-10 flex gap-2 overflow-x-auto pb-1"
          role="group"
          aria-label="Menu sections"
        >
          {names.map((n, i) => (
            <button
              key={i}
              type="button"
              data-filter={n}
              aria-pressed={i === 0 ? 'true' : 'false'}
              className="min-h-11 shrink-0 rounded-full border border-[var(--s-border)] px-5 text-sm font-semibold aria-pressed:border-[var(--s-fg)] aria-pressed:bg-[var(--s-fg)] aria-pressed:text-[var(--s-bg)]"
            >
              {n}
            </button>
          ))}
        </div>
      )}
      <ul className="mt-8 grid gap-3 sm:grid-cols-2 lg:gap-4">
        {p.sections.flatMap((section, i) =>
          section.dishes.map((dish, j) => (
            <li
              key={`${i}-${j}`}
              data-cats={names[i]}
              className="flex items-start justify-between gap-4 rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-surface)] p-5 sm:p-6"
            >
              <div className="min-w-0">
                <h3 className="font-semibold">{dish.name}</h3>
                {dish.description && (
                  <p className="mt-1 text-[15px] leading-relaxed text-[var(--s-fg-muted)]">
                    {dish.description}
                  </p>
                )}
                <Tags dish={dish} />
              </div>
              <span className="shrink-0 font-semibold text-[var(--s-brand-text)] tabular-nums">
                {price(dish)}
              </span>
            </li>
          )),
        )}
      </ul>
    </div>
  );
}

/** Signature — card: the evening's menu on good stock — section names in small capitals between hairlines. */
function Card({ p }: { p: FoodMenuProps }) {
  return (
    <div className="s-menu-card mt-14 rounded-[var(--s-radius)] bg-[var(--s-surface)] px-6 py-12 sm:px-14 sm:py-16">
      <div className="grid gap-x-16 gap-y-14 lg:grid-cols-2">
        {p.sections.map((section, i) => (
          <section key={i} aria-label={typeof section.name === 'string' ? section.name : undefined}>
            <h3 className="s-kicker flex items-center gap-4 text-[var(--s-brand-text)]">
              <span aria-hidden className="h-px flex-1 bg-[var(--s-border)]" />
              {section.name}
              <span aria-hidden className="h-px flex-1 bg-[var(--s-border)]" />
            </h3>
            <ul className="mt-8 grid gap-7">
              {section.dishes.map((dish, j) => (
                <li key={j}>
                  <div className="flex items-baseline justify-between gap-6">
                    <span className="s-menu-name">{dish.name}</span>
                    <span className="s-menu-price shrink-0">{price(dish)}</span>
                  </div>
                  {dish.description && (
                    <p className="mt-1 text-[15px] text-[var(--s-fg-muted)]">{dish.description}</p>
                  )}
                  <Tags dish={dish} />
                </li>
              ))}
            </ul>
          </section>
        ))}
      </div>
      {p.note && <p className="mt-14 text-center text-sm text-[var(--s-fg-muted)]">{p.note}</p>}
    </div>
  );
}

/** Signature — board: the café counter — a tile per section with its round photo, the dishes short and priced. */
function Board({ p }: { p: FoodMenuProps }) {
  return (
    <>
      <div className="mt-14 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
        {p.sections.map((section, i) => (
          <section
            key={i}
            aria-label={typeof section.name === 'string' ? section.name : undefined}
            className="s-plate rounded-[var(--s-radius)] p-6 sm:p-8"
          >
            <div className="flex items-center gap-4">
              {section.photo && (
                <img
                  src={section.photo}
                  srcSet={photoSrcSet(section.photo)}
                  sizes="80px"
                  alt={section.photoAlt ?? ''}
                  loading="lazy"
                  decoding="async"
                  className="size-16 shrink-0 rounded-full object-cover sm:size-20"
                />
              )}
              <h3 className="s-card-title">{section.name}</h3>
            </div>
            <ul className="mt-6 divide-y divide-[var(--s-border)]">
              {section.dishes.map((dish, j) => (
                <li key={j} className="py-3.5">
                  <div className="flex items-baseline justify-between gap-4">
                    <span className="font-semibold">{dish.name}</span>
                    <span className="s-menu-price shrink-0">{price(dish)}</span>
                  </div>
                  {dish.description && (
                    <p className="mt-0.5 text-sm text-[var(--s-fg-muted)]">{dish.description}</p>
                  )}
                  <Tags dish={dish} />
                </li>
              ))}
            </ul>
          </section>
        ))}
      </div>
      {p.note && <p className="mt-8 text-sm text-[var(--s-fg-muted)]">{p.note}</p>}
    </>
  );
}

export const FoodMenu: BlockDefinition<FoodMenuProps> = {
  type: 'FoodMenu',
  version: 1,
  label: 'Food menu',
  description: 'Your menu with prices and dietary tags.',
  fields: {
    heading: { kind: 'text', inline: true, label: 'Heading', max: 60 },
    intro: { kind: 'text', inline: true, label: 'Introduction', max: 200 },
    sections: {
      kind: 'list',
      label: 'Menu sections (e.g. Starters, Mains)',
      max: 12,
      item: {
        name: { kind: 'text', inline: true, label: 'Section', max: 40 },
        photo: { kind: 'image', label: 'Photo (counter board look)' },
        photoAlt: { kind: 'text', label: 'Describe the photo', max: 140 },
        dishes: {
          kind: 'list',
          label: 'Dishes',
          max: 30,
          item: {
            name: { kind: 'text', inline: true, label: 'Dish', max: 60 },
            description: { kind: 'text', inline: true, label: 'Description', max: 160 },
            price: { kind: 'money', label: 'Price' },
            tags: {
              kind: 'list',
              label: 'Dietary tags',
              max: 4,
              item: {
                tag: {
                  kind: 'select',
                  label: 'Tag',
                  options: TAGS.map((t) => ({ value: t, label: t })),
                },
              },
            },
          },
        },
      },
    },
    note: { kind: 'text', inline: true, label: 'Note (e.g. allergies, service charge)', max: 200 },
    layout: {
      kind: 'select',
      label: 'Look',
      options: [
        { value: 'list', label: 'A simple list' },
        { value: 'card', label: 'A printed menu card (Signature)' },
        { value: 'board', label: 'A counter board, a tile per section (Signature)' },
        { value: 'tabs', label: 'Tabs per section, dishes as cards (Signature)' },
      ],
    },
    kicker: { kind: 'text', label: 'Small line above the heading', max: 48 },
    linkLabel: { kind: 'text', label: 'Link under the menu', max: 40 },
    linkHref: { kind: 'link', label: 'Link goes to' },
  },
  isEmpty: (p) => !p.sections.some((s) => s.dishes.length > 0),
  defaults: {
    heading: 'Menu',
    intro: '',
    sections: [],
    note: '',
    layout: 'list',
    kicker: '',
    linkLabel: '',
    linkHref: '',
  },
  render: (p, site) => {
    if (p.layout === 'tabs' && p.sections.length > 0) {
      return (
        <Section>
          <SignatureHeading kicker={p.kicker} intro={p.intro} align="split">
            {p.heading}
          </SignatureHeading>
          <Tabs p={p} />
          {(p.note || p.linkLabel) && (
            <div className="mt-8 flex flex-wrap items-center justify-between gap-4">
              {p.note && <p className="text-sm text-[var(--s-fg-muted)]">{p.note}</p>}
              {p.linkLabel && (
                <a
                  href={site.editing ? undefined : p.linkHref}
                  className="s-btn inline-flex min-h-12 items-center rounded-[var(--s-radius)] bg-[var(--s-brand)] px-6 font-semibold text-[var(--s-on-brand)]"
                >
                  {p.linkLabel}
                </a>
              )}
            </div>
          )}
        </Section>
      );
    }
    if ((p.layout === 'card' || p.layout === 'board') && p.sections.length > 0) {
      return (
        <Section>
          <SignatureHeading
            kicker={p.kicker}
            intro={p.intro}
            align={p.layout === 'card' ? 'center' : 'split'}
          >
            {p.heading}
          </SignatureHeading>
          {p.layout === 'card' ? <Card p={p} /> : <Board p={p} />}
          {p.linkLabel && (
            <p className={`mt-10 ${p.layout === 'card' ? 'text-center' : ''}`}>
              <a
                href={site.editing ? undefined : p.linkHref}
                className="s-link-arrow s-btn inline-flex items-center gap-3 font-semibold"
              >
                {p.linkLabel}
                <span aria-hidden className="s-arrow">
                  →
                </span>
              </a>
            </p>
          )}
        </Section>
      );
    }
    return (
      <Section narrow>
        <Heading intro={p.intro}>{p.heading}</Heading>
        {p.sections.length === 0 ? (
          <div className="mt-8">
            <EmptyHint editing={site.editing}>Add a menu section and its dishes.</EmptyHint>
          </div>
        ) : (
          <div className="mt-10 grid gap-12">
            {p.sections.map((section, i) => (
              <section
                key={i}
                aria-label={typeof section.name === 'string' ? section.name : undefined}
              >
                <h3 className="border-b border-[var(--s-border)] pb-3 font-[family-name:var(--s-font-display)] text-2xl font-bold">
                  {section.name}
                </h3>
                <ul className="mt-6 grid gap-6">
                  {section.dishes.map((dish, j) => (
                    <li key={j}>
                      <div className="flex items-baseline gap-3">
                        <span className="font-semibold">{dish.name}</span>
                        <span
                          aria-hidden
                          className="min-w-6 flex-1 translate-y-[-0.3em] border-b-2 border-dotted border-[var(--s-border)]"
                        />
                        <span className="shrink-0 font-semibold text-[var(--s-brand-text)] tabular-nums">
                          {dish.price > 0 ? rand(dish.price) : ''}
                        </span>
                      </div>
                      {dish.description && (
                        <p className="mt-1 text-[15px] text-[var(--s-fg-muted)]">
                          {dish.description}
                        </p>
                      )}
                      {dish.tags.length > 0 && (
                        <ul
                          className="mt-2 flex flex-wrap gap-1.5"
                          aria-label="Dietary information"
                        >
                          {dish.tags.map((t, k) => (
                            <li
                              key={k}
                              className="rounded-full bg-[var(--s-brand-softer)] px-2.5 py-0.5 text-xs font-medium text-[var(--s-brand-text)]"
                            >
                              {t.tag}
                            </li>
                          ))}
                        </ul>
                      )}
                    </li>
                  ))}
                </ul>
              </section>
            ))}
          </div>
        )}
        {p.note && (
          <p className="mt-10 border-t border-[var(--s-border)] pt-5 text-sm text-[var(--s-fg-muted)]">
            {p.note}
          </p>
        )}
      </Section>
    );
  },
};
