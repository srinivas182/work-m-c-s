import type { BlockDefinition } from '../types';
import { Heading, Kicker, photoSrcSet, Section, SectionTitle } from './shared';

const DAYS = [
  'Monday',
  'Tuesday',
  'Wednesday',
  'Thursday',
  'Friday',
  'Saturday',
  'Sunday',
] as const;

export interface OpeningHoursProps extends Record<string, unknown> {
  heading: string;
  /** One row per day, Monday first; empty opens = closed. */
  hours: { opens: string; closes: string }[];
  note: string;
  /** Signature (Sprint 43): “Visit us” — a photo of the place, the hours, and how to find it. */
  layout?: 'list' | 'visit';
  kicker?: string;
  image?: string;
  imageAlt?: string;
  address?: string;
  linkLabel?: string;
  linkHref?: string;
}

/**
 * Sprint 121.3: "Open now · closes 17:00" / "Closed · opens Monday 08:00" — worked out in the visitor's browser (the
 * page itself is the same for everyone), in the business's time zone. Empty until the page loads.
 */
function OpenNow({ p, tz }: { p: OpeningHoursProps; tz?: string }) {
  return (
    <p
      data-island="open-now"
      data-hours={JSON.stringify(p.hours.slice(0, 7))}
      data-tz={tz ?? 'Africa/Johannesburg'}
      aria-live="polite"
      className="mt-4 font-semibold empty:hidden"
    />
  );
}

/** The week's hours (Signature "Visit us"): today's row is not singled out, so the page renders the same for everyone. */
function Days({ p }: { p: OpeningHoursProps }) {
  return (
    <>
      <dl className="mt-8 grid divide-y divide-[var(--s-border)] border-y border-[var(--s-border)]">
        {DAYS.map((day, i) => {
          const h = p.hours[i];
          const open = h && h.opens !== '' && h.closes !== '';
          return (
            <div key={day} className="flex items-center justify-between py-3">
              <dt>{day}</dt>
              <dd className={`tabular-nums ${open ? '' : 'text-[var(--s-fg-muted)]'}`}>
                {open ? `${h.opens} – ${h.closes}` : 'Closed'}
              </dd>
            </div>
          );
        })}
      </dl>
      {p.note && <p className="mt-4 text-sm text-[var(--s-fg-muted)]">{p.note}</p>}
    </>
  );
}

export const OpeningHours: BlockDefinition<OpeningHoursProps> = {
  type: 'OpeningHours',
  version: 1,
  label: 'Opening hours',
  description: 'When you’re open, day by day, with a note for public holidays.',
  fields: {
    heading: { kind: 'text', inline: true, label: 'Heading', max: 60 },
    hours: {
      kind: 'list',
      label: 'Hours (Monday to Sunday)',
      max: 7,
      item: {
        opens: { kind: 'text', label: 'Opens (e.g. 08:00)', max: 5 },
        closes: { kind: 'text', label: 'Closes (e.g. 17:00)', max: 5 },
      },
    },
    note: { kind: 'text', inline: true, label: 'Note (e.g. public holidays)', max: 160 },
    layout: {
      kind: 'select',
      label: 'Look',
      options: [
        { value: 'list', label: 'Hours only' },
        { value: 'visit', label: 'Visit us: photo, hours and address (Signature)' },
      ],
    },
    kicker: { kind: 'text', label: 'Small line above the heading', max: 48 },
    image: { kind: 'image', label: 'Photo of your place' },
    imageAlt: { kind: 'text', label: 'Describe the photo', max: 140 },
    address: { kind: 'text', label: 'Address', multiline: true, max: 200 },
    linkLabel: { kind: 'text', label: 'Link (e.g. “Get directions”)', max: 40 },
    linkHref: { kind: 'link', label: 'Link goes to' },
  },
  defaults: {
    heading: 'Opening hours',
    hours: [
      ...Array(5).fill({ opens: '08:00', closes: '17:00' }),
      { opens: '08:00', closes: '13:00' },
      { opens: '', closes: '' },
    ],
    note: 'Closed on public holidays.',
    layout: 'list',
    kicker: '',
    image: '',
    imageAlt: '',
    address: '',
    linkLabel: '',
    linkHref: '',
  },
  render: (p, site) =>
    p.layout === 'visit' ? (
      <section className="px-5 sm:px-8">
        <div
          className={`mx-auto grid max-w-6xl items-center gap-12 ${p.image ? 'lg:grid-cols-2 lg:gap-20' : ''}`}
        >
          {p.image && (
            <img
              src={p.image}
              srcSet={photoSrcSet(p.image)}
              sizes="(min-width: 1024px) 45vw, 100vw"
              alt={p.imageAlt ?? ''}
              loading="lazy"
              className="aspect-[4/5] w-full rounded-[var(--s-radius)] object-cover lg:aspect-[5/6]"
            />
          )}
          <div>
            {p.kicker && <Kicker className="mb-5 text-[var(--s-brand-text)]">{p.kicker}</Kicker>}
            <SectionTitle className="s-display">{p.heading}</SectionTitle>
            {p.address && <p className="s-lede mt-6 whitespace-pre-line">{p.address}</p>}
            {!site.editing && <OpenNow p={p} tz={site.timezone} />}
            <Days p={p} />
            {p.linkLabel && p.linkHref && (
              <a
                href={site.editing ? undefined : p.linkHref}
                className="s-link-arrow s-btn mt-8 inline-flex items-center gap-3 font-semibold text-[var(--s-brand-text)]"
                rel="noopener"
              >
                {p.linkLabel}
                <span aria-hidden className="s-arrow">
                  →
                </span>
              </a>
            )}
          </div>
        </div>
      </section>
    ) : (
      <Section tone="surface" narrow>
        <Heading>{p.heading}</Heading>
        {!site.editing && <OpenNow p={p} tz={site.timezone} />}
        <dl className="mt-8 grid divide-y divide-[var(--s-border)] border-y border-[var(--s-border)]">
          {DAYS.map((day, i) => {
            const h = p.hours[i];
            const open = h && h.opens !== '' && h.closes !== '';
            return (
              <div key={day} className="flex items-center justify-between py-3.5">
                <dt className="font-medium">{day}</dt>
                <dd className={`tabular-nums ${open ? '' : 'text-[var(--s-fg-muted)]'}`}>
                  {open ? `${h.opens} – ${h.closes}` : 'Closed'}
                </dd>
              </div>
            );
          })}
        </dl>
        {p.note && <p className="mt-5 text-sm text-[var(--s-fg-muted)]">{p.note}</p>}
      </Section>
    ),
};
