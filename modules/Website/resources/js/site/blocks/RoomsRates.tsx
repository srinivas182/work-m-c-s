import { BedDouble, Check } from 'lucide-react';
import { rand } from '@/lib/money';
import type { BlockDefinition } from '../types';
import { EmptyHint, Heading, PhotoPrompt, photoSrcSet, Section, SignatureHeading } from './shared';

export interface Room {
  name: string;
  photo: string;
  photoAlt: string;
  sleeps: string;
  price: number;
  description: string;
  features: string;
  /** Sprint 133a: a short label on the photo, e.g. “Most booked” or “Families” (showcase look). */
  badge?: string;
}

export interface RoomsRatesProps extends Record<string, unknown> {
  heading: string;
  intro: string;
  rooms: Room[];
  buttonLabel: string;
  buttonHref: string;
  note: string;
  /** Sprint 46 (Signature): `suites` — each room a large photo with its story beside it, alternating sides. */
  layout?: 'cards' | 'suites' | 'showcase';
  kicker?: string;
}

const featureList = (room: Room) =>
  typeof room.features === 'string'
    ? room.features
        .split('\n')
        .map((f) => f.trim())
        .filter(Boolean)
    : [];

/** The enquiry link for one room: the form's prefill reads ?room= (Sprint 133a). */
const roomHref = (href: string, room: string) =>
  `${href}${href.includes('?') ? '&' : '?'}room=${encodeURIComponent(room)}`;

/**
 * Signature — showcase (Sprint 133a): rooms as tall photo cards — a label on the photo (“Most booked”), the name, one
 * line, the features as small chips, then the rate and “Book this room” on a ruled line, the way the best boutique
 * stays sell a room. Swipeable on phones.
 */
function Showcase({ p, editing }: { p: RoomsRatesProps; editing: boolean }) {
  return (
    <ul
      className={`-mx-5 mt-14 flex snap-x snap-mandatory scroll-px-5 gap-4 overflow-x-auto px-5 pb-2 sm:mx-0 sm:grid sm:gap-6 sm:overflow-visible sm:px-0 sm:pb-0 ${p.rooms.length === 2 || p.rooms.length === 4 ? 'sm:grid-cols-2' : 'sm:grid-cols-2 lg:grid-cols-3'}`}
    >
      {p.rooms.map((room, i) => {
        const features = featureList(room).slice(0, 4);
        return (
          <li
            key={i}
            className="flex w-[82%] shrink-0 snap-start flex-col overflow-hidden rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-surface)] sm:w-auto"
          >
            <div className="s-zoom relative overflow-hidden">
              {room.photo ? (
                <img
                  src={room.photo}
                  srcSet={photoSrcSet(room.photo)}
                  sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 82vw"
                  alt={room.photoAlt}
                  loading="lazy"
                  decoding="async"
                  className="aspect-[4/3] w-full object-cover"
                />
              ) : (
                <PhotoPrompt
                  editing={editing}
                  className="aspect-[4/3] w-full rounded-none border-0 border-b-2"
                  text="Add a photo of the room"
                />
              )}
              {room.badge && (
                <span className="absolute top-4 left-4 rounded-full bg-[var(--s-bg)]/95 px-3 py-1.5 text-xs font-bold tracking-wide text-[var(--s-fg)] uppercase shadow">
                  {room.badge}
                </span>
              )}
            </div>
            <div className="flex flex-1 flex-col gap-3 p-6">
              <h3 className="s-card-title">{room.name}</h3>
              {room.description && (
                <p className="leading-relaxed text-[var(--s-fg-muted)]">{room.description}</p>
              )}
              {(features.length > 0 || room.sleeps) && (
                <ul className="flex flex-wrap gap-2 text-sm" aria-label="In the room">
                  {room.sleeps && (
                    <li className="inline-flex items-center gap-1.5 rounded-full border border-[var(--s-border)] px-3 py-1">
                      <BedDouble className="size-3.5" aria-hidden /> Sleeps {room.sleeps}
                    </li>
                  )}
                  {features.map((f, j) => (
                    <li key={j} className="rounded-full border border-[var(--s-border)] px-3 py-1">
                      {f}
                    </li>
                  ))}
                </ul>
              )}
              <div className="mt-auto flex items-end justify-between gap-4 border-t border-[var(--s-border)] pt-4">
                <p>
                  <span className="block text-xs text-[var(--s-fg-muted)]">From, per night</span>
                  <span className="text-xl font-bold">
                    {room.price > 0 ? rand(room.price) : 'Ask us'}
                  </span>
                </p>
                {p.buttonLabel && (
                  <a
                    href={editing ? undefined : roomHref(p.buttonHref, room.name)}
                    className="font-semibold text-[var(--s-brand-text)] underline-offset-4 hover:underline"
                  >
                    {p.buttonLabel} →
                  </a>
                )}
              </div>
            </div>
          </li>
        );
      })}
    </ul>
  );
}

/** Signature — suites: a room per row — the photo large, the name, who it sleeps and the rate set like a hotel card. */
function Suites({ p, editing }: { p: RoomsRatesProps; editing: boolean }) {
  return (
    <ol className="mt-14 grid gap-16 sm:gap-24">
      {p.rooms.map((room, i) => {
        const features = featureList(room);
        const flip = i % 2 === 1;
        return (
          <li
            key={i}
            className={`grid items-center gap-8 lg:gap-16 ${flip ? 'lg:grid-cols-[1fr_1.35fr]' : 'lg:grid-cols-[1.35fr_1fr]'}`}
          >
            <div
              className={`s-zoom overflow-hidden rounded-[var(--s-radius)] ${flip ? 'lg:order-2' : ''}`}
            >
              {room.photo ? (
                <img
                  src={room.photo}
                  srcSet={photoSrcSet(room.photo)}
                  sizes="(min-width: 1024px) 58vw, 100vw"
                  alt={room.photoAlt}
                  loading="lazy"
                  decoding="async"
                  className="aspect-[3/2] w-full object-cover"
                />
              ) : (
                <PhotoPrompt
                  editing={editing}
                  className="aspect-[3/2] w-full"
                  text="Add a photo of the room"
                />
              )}
            </div>
            <div>
              <p className="s-numeral text-[var(--s-brand-text)]">
                {String(i + 1).padStart(2, '0')}
              </p>
              <h3 className="s-display mt-3 text-balance">{room.name}</h3>
              {room.description && (
                <p className="mt-5 text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)]">
                  {room.description}
                </p>
              )}
              {features.length > 0 && (
                <ul className="mt-6 flex flex-wrap gap-2 text-sm">
                  {features.map((f, j) => (
                    <li key={j} className="rounded-full border border-[var(--s-border)] px-3 py-1">
                      {f}
                    </li>
                  ))}
                </ul>
              )}
              <dl className="mt-8 grid grid-cols-2 border-y border-[var(--s-border)]">
                <div className="py-4 pr-4">
                  <dt className="s-kicker text-[var(--s-fg-muted)]">Sleeps</dt>
                  <dd className="mt-1 font-semibold">{room.sleeps || '—'}</dd>
                </div>
                <div className="border-l border-[var(--s-border)] py-4 pl-4">
                  <dt className="s-kicker text-[var(--s-fg-muted)]">From, per night</dt>
                  <dd className="s-menu-price mt-1">
                    {room.price > 0 ? rand(room.price) : 'Ask us'}
                  </dd>
                </div>
              </dl>
              {p.buttonLabel && (
                <a
                  href={editing ? undefined : p.buttonHref}
                  className="s-link-arrow s-btn mt-8 inline-flex items-center gap-3 font-semibold"
                >
                  {p.buttonLabel}
                  <span aria-hidden className="s-arrow">
                    →
                  </span>
                </a>
              )}
            </div>
          </li>
        );
      })}
    </ol>
  );
}

/**
 * Rooms and nightly rates. "Check availability" links to the enquiry form or the
 * guesthouse's own booking engine — opened as a link, never embedded, so visitors'
 * browsers make no third-party requests (POPIA).
 */
export const RoomsRates: BlockDefinition<RoomsRatesProps> = {
  type: 'RoomsRates',
  version: 1,
  label: 'Rooms & rates',
  description: 'Your rooms, who they sleep and the price per night.',
  fields: {
    heading: { kind: 'text', inline: true, label: 'Heading', max: 60 },
    intro: { kind: 'text', inline: true, label: 'Introduction', max: 200 },
    rooms: {
      kind: 'list',
      label: 'Rooms',
      max: 12,
      item: {
        name: { kind: 'text', inline: true, label: 'Room', max: 50 },
        photo: { kind: 'image', label: 'Photo' },
        photoAlt: { kind: 'text', label: 'Describe the photo', max: 140 },
        sleeps: { kind: 'text', inline: true, label: 'Sleeps (e.g. 2 adults)', max: 40 },
        price: { kind: 'money', label: 'From, per night' },
        description: {
          kind: 'text',
          inline: true,
          label: 'Description',
          multiline: true,
          max: 300,
        },
        features: { kind: 'text', label: 'Features (one per line)', multiline: true, max: 300 },
        badge: { kind: 'text', label: 'Label on the photo (optional), e.g. Most booked', max: 24 },
      },
    },
    buttonLabel: { kind: 'text', inline: true, label: 'Button', max: 30 },
    buttonHref: { kind: 'link', label: 'Button goes to (enquiry form or your booking engine)' },
    note: {
      kind: 'text',
      inline: true,
      label: 'Note (e.g. breakfast included, check-in 14:00)',
      max: 200,
    },
    layout: {
      kind: 'select',
      label: 'Look',
      options: [
        { value: 'cards', label: 'Room cards' },
        { value: 'suites', label: 'A room per row, large photos (Signature)' },
        { value: 'showcase', label: 'Photo cards with a label, rate and booking link (Signature)' },
      ],
    },
    kicker: { kind: 'text', label: 'Small line above the heading', max: 48 },
  },
  isEmpty: (p) => p.rooms.length === 0,
  defaults: {
    heading: 'Rooms & rates',
    intro: '',
    rooms: [],
    buttonLabel: 'Check availability',
    buttonHref: '#contact',
    note: '',
    layout: 'cards',
    kicker: '',
  },
  render: (p, site) => {
    if (p.layout === 'showcase' && p.rooms.length > 0) {
      return (
        <Section>
          <SignatureHeading kicker={p.kicker} intro={p.intro} align="split">
            {p.heading}
          </SignatureHeading>
          <Showcase p={p} editing={site.editing} />
          {p.note && <p className="mt-10 text-sm text-[var(--s-fg-muted)]">{p.note}</p>}
        </Section>
      );
    }
    if (p.layout === 'suites' && p.rooms.length > 0) {
      return (
        <Section>
          <SignatureHeading kicker={p.kicker} intro={p.intro} align="split">
            {p.heading}
          </SignatureHeading>
          <Suites p={p} editing={site.editing} />
          {p.note && (
            <p className="mt-14 border-t border-[var(--s-border)] pt-6 text-[var(--s-fg-muted)]">
              {p.note}
            </p>
          )}
        </Section>
      );
    }
    return (
      <Section>
        <Heading intro={p.intro}>{p.heading}</Heading>
        {p.rooms.length === 0 ? (
          <div className="mt-8">
            <EmptyHint editing={site.editing}>Add your rooms.</EmptyHint>
          </div>
        ) : (
          <div className="mt-10 grid gap-8 md:grid-cols-2 lg:grid-cols-3">
            {p.rooms.map((room, i) => {
              const features =
                typeof room.features === 'string'
                  ? room.features
                      .split('\n')
                      .map((f) => f.trim())
                      .filter(Boolean)
                  : [];
              return (
                <article
                  key={i}
                  className="flex flex-col overflow-hidden rounded-[var(--s-radius)] border border-[var(--s-border)]"
                >
                  {room.photo ? (
                    <img
                      src={room.photo}
                      srcSet={photoSrcSet(room.photo)}
                      sizes="(min-width: 1024px) 33vw, (min-width: 768px) 50vw, 100vw"
                      alt={room.photoAlt}
                      loading="lazy"
                      decoding="async"
                      className="aspect-[4/3] w-full object-cover"
                    />
                  ) : (
                    <PhotoPrompt
                      editing={site.editing}
                      className="aspect-[4/3] w-full rounded-none border-0 border-b-2"
                      text="Add a photo of the room"
                    />
                  )}
                  <div className="flex flex-1 flex-col gap-3 p-6">
                    <h3 className="font-[family-name:var(--s-font-display)] text-xl font-bold">
                      {room.name}
                    </h3>
                    {room.sleeps && (
                      <p className="flex items-center gap-1.5 text-sm text-[var(--s-fg-muted)]">
                        <BedDouble className="size-4" aria-hidden /> Sleeps {room.sleeps}
                      </p>
                    )}
                    {room.description && (
                      <p className="text-[var(--s-fg-muted)]">{room.description}</p>
                    )}
                    {features.length > 0 && (
                      <ul className="grid gap-1.5 text-sm">
                        {features.map((f, j) => (
                          <li key={j} className="flex gap-2">
                            <Check className="size-4 shrink-0 text-[var(--s-brand)]" aria-hidden />
                            {f}
                          </li>
                        ))}
                      </ul>
                    )}
                    <p className="mt-auto pt-2 text-lg font-bold text-[var(--s-brand-text)]">
                      {room.price > 0 ? `from ${rand(room.price)} / night` : 'Ask for rates'}
                    </p>
                  </div>
                </article>
              );
            })}
          </div>
        )}
        {(p.buttonLabel || p.note) && (
          <div className="mt-10 flex flex-wrap items-center gap-x-6 gap-y-3">
            {p.buttonLabel && (
              <a
                href={site.editing ? undefined : p.buttonHref}
                className="s-btn inline-flex min-h-12 items-center rounded-[var(--s-radius)] bg-[var(--s-brand)] px-6 font-semibold text-[var(--s-on-brand)]"
              >
                {p.buttonLabel}
              </a>
            )}
            {p.note && <p className="text-sm text-[var(--s-fg-muted)]">{p.note}</p>}
          </div>
        )}
      </Section>
    );
  },
};
