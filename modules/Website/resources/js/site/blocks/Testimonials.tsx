import { Star } from 'lucide-react';
import type { BlockDefinition } from '../types';
import { SectionTitle } from './shared';

export interface Testimonial {
  quote: string;
  name: string;
  detail: string;
  /** 0 = no rating shown, otherwise 1–5. */
  rating: number;
}

export interface TestimonialsProps extends Record<string, unknown> {
  heading: string;
  items: Testimonial[];
  /** A link to the business's reviews elsewhere (e.g. its Google listing), never copied in (Sprint 23.2). */
  moreLabel?: string;
  moreHref?: string;
  /**
   * The owner confirms these are real words from real customers (25.3). New sections start unconfirmed and show
   * nothing publicly until confirmed; sections saved before (version 1) were written by their owners and keep showing.
   */
  real?: string;
  /** Signature (Sprint 43): one large quote, centred, with the others beneath it. */
  layout?: 'cards' | 'spotlight' | 'band';
  kicker?: string;
}

function Stars({ rating }: { rating: number }) {
  if (rating < 1) return null;
  return (
    <p
      className="flex gap-0.5 text-[var(--s-brand)]"
      role="img"
      aria-label={`Rated ${rating} out of 5`}
    >
      {Array.from({ length: 5 }, (_, i) => (
        <Star
          key={i}
          aria-hidden
          className={`size-4 ${i < rating ? 'fill-current' : 'opacity-25'}`}
        />
      ))}
    </p>
  );
}

export const Testimonials: BlockDefinition<TestimonialsProps> = {
  type: 'Testimonials',
  version: 2, // 2 (25.3): `real` — the owner confirms the words are real
  label: 'Testimonials',
  description: 'What customers say — one featured, others alongside.',
  fields: {
    heading: { kind: 'text', inline: true, label: 'Heading', max: 60 },
    items: {
      kind: 'list',
      label: 'Testimonials',
      max: 6,
      item: {
        quote: { kind: 'text', inline: true, label: 'What they said', multiline: true, max: 320 },
        name: { kind: 'text', inline: true, label: 'Name', max: 60 },
        detail: { kind: 'text', inline: true, label: 'Detail (e.g. “Client since 2021”)', max: 60 },
        rating: {
          kind: 'select',
          label: 'Rating',
          options: [
            { value: 0, label: 'None' },
            ...[5, 4, 3, 2, 1].map((n) => ({ value: n, label: `${n} stars` })),
          ],
        },
      },
    },
    layout: {
      kind: 'select',
      label: 'Look',
      options: [
        { value: 'cards', label: 'Cards' },
        { value: 'spotlight', label: 'One large quote (Signature)' },
        { value: 'band', label: 'A bold quote on your brand colour (Signature)' },
      ],
    },
    kicker: { kind: 'text', label: 'Small line above', max: 48 },
    moreLabel: {
      kind: 'text',
      label: 'Link to more reviews (e.g. “Read our reviews on Google”)',
      max: 60,
    },
    moreHref: { kind: 'link', label: 'Reviews link goes to' },
    real: {
      kind: 'select',
      label: 'Are these real words from real customers?',
      options: [
        { value: 'yes', label: 'Yes — customers really said these' },
        { value: 'not-yet', label: 'Not yet (hidden on your website)' },
      ],
    },
  },
  isEmpty: (p) => p.items.length === 0 && !p.moreHref,
  defaults: {
    heading: 'What our customers say',
    items: [],
    moreLabel: '',
    moreHref: '',
    real: 'not-yet',
    layout: 'cards',
    kicker: '',
  },
  // v1 had no confirmation: those sections were the owner's own words, so they stay shown.
  upgrade: (props, from) => (from === 1 ? { ...props, real: 'yes' } : props),
  render: (p, site) => {
    // Only words the owner confirms are real are shown publicly (25.3); the editor shows them with a reminder.
    const unconfirmed = p.real === 'not-yet' && p.items.length > 0;
    const [featured, ...rest] = unconfirmed && !site.editing ? [] : p.items;
    const more =
      p.moreHref && p.moreLabel ? (
        <a
          href={site.editing ? undefined : p.moreHref}
          className="mt-8 inline-block font-semibold text-[var(--s-brand-text)] underline underline-offset-4"
          rel="noopener"
        >
          {p.moreLabel}
        </a>
      ) : null;
    if (!featured) {
      if (more) {
        return (
          <section className="px-5 py-16 sm:px-8 sm:py-24">
            <div className="mx-auto max-w-6xl">
              <SectionTitle className="font-[family-name:var(--s-font-display)] text-3xl font-bold tracking-[-0.01em] sm:text-4xl">
                {p.heading}
              </SectionTitle>
              {more}
            </div>
          </section>
        );
      }
      return site.editing ? (
        <section className="px-5 py-16 text-center text-[var(--s-fg-muted)] sm:px-8">
          Add a testimonial from a real customer.
        </section>
      ) : null;
    }
    if (p.layout === 'band') {
      return (
        <section className="bg-[var(--s-brand)] px-5 py-20 text-[var(--s-on-brand)] sm:px-8 sm:py-28">
          <div className="mx-auto grid max-w-6xl gap-10 lg:grid-cols-[1fr_2fr] lg:gap-20">
            <div>
              <SectionTitle className="s-kicker flex items-center gap-3">
                <span aria-hidden className="h-px w-8 bg-current/60" />
                {p.kicker || p.heading}
              </SectionTitle>
              {unconfirmed && (
                <p className="mt-6 rounded-[var(--s-radius)] border border-dashed border-current/40 p-3 text-sm">
                  Hidden on your website until you confirm these are real words from real customers
                  (in this section’s settings).
                </p>
              )}
              <div className="mt-8 grid gap-1">
                <span className="s-card-title">{featured.name}</span>
                {featured.detail && <span className="text-sm">{featured.detail}</span>}
              </div>
            </div>
            <figure>
              <blockquote className="s-statement text-balance">“{featured.quote}”</blockquote>
              {rest.length > 0 && (
                <div className="mt-14 grid gap-8 border-t border-current/25 pt-10 sm:grid-cols-2">
                  {rest.slice(0, 2).map((t, i) => (
                    <div key={i} className="grid content-start gap-3">
                      <p className="text-[17px] leading-relaxed">“{t.quote}”</p>
                      <p className="text-sm font-semibold">
                        {t.name}
                        {t.detail ? ` · ${t.detail}` : ''}
                      </p>
                    </div>
                  ))}
                </div>
              )}
              {more}
            </figure>
          </div>
        </section>
      );
    }
    if (p.layout === 'spotlight') {
      return (
        <section className="px-5 py-20 sm:px-8 sm:py-28">
          <div className="mx-auto max-w-5xl text-center">
            <SectionTitle className="s-kicker flex items-center justify-center gap-3 text-[var(--s-brand-text)]">
              <span aria-hidden className="h-px w-8 bg-current/60" />
              {p.kicker || p.heading}
              <span aria-hidden className="h-px w-8 bg-current/60" />
            </SectionTitle>
            {unconfirmed && (
              <p className="mx-auto mt-6 max-w-xl rounded-[var(--s-radius)] border border-dashed border-[var(--s-border)] p-3 text-sm text-[var(--s-fg-muted)]">
                Hidden on your website until you confirm these are real words from real customers
                (in this section’s settings).
              </p>
            )}
            <figure className="mt-10">
              <span aria-hidden className="s-quote-mark text-[var(--s-brand)]">
                “
              </span>
              <blockquote className="s-statement -mt-6 text-balance">{featured.quote}</blockquote>
              <figcaption className="mt-10 grid justify-items-center gap-3">
                <Stars rating={featured.rating} />
                <span className="s-kicker text-[var(--s-fg)]">{featured.name}</span>
                {featured.detail && (
                  <span className="text-sm text-[var(--s-fg-muted)]">{featured.detail}</span>
                )}
              </figcaption>
            </figure>
            {rest.length > 0 && (
              <div className="mt-20 flex flex-wrap justify-center gap-10 border-t border-[var(--s-fg)]/15 pt-12 text-left">
                {rest.slice(0, 3).map((t, i) => (
                  <figure key={i} className="grid max-w-xs content-start gap-4">
                    <Stars rating={t.rating} />
                    <blockquote className="text-[17px] leading-relaxed">“{t.quote}”</blockquote>
                    <figcaption className="text-sm">
                      <span className="font-semibold">{t.name}</span>
                      {t.detail && <span className="text-[var(--s-fg-muted)]"> · {t.detail}</span>}
                    </figcaption>
                  </figure>
                ))}
              </div>
            )}
            {more}
          </div>
        </section>
      );
    }
    return (
      <section className="px-5 py-16 sm:px-8 sm:py-24">
        <div className="mx-auto max-w-6xl">
          <SectionTitle className="font-[family-name:var(--s-font-display)] text-3xl font-bold tracking-[-0.01em] sm:text-4xl">
            {p.heading}
          </SectionTitle>
          {unconfirmed && (
            <p className="mt-4 rounded-[var(--s-radius)] border border-dashed border-[var(--s-border)] p-3 text-sm text-[var(--s-fg-muted)]">
              Hidden on your website until you confirm these are real words from real customers (in
              this section’s settings).
            </p>
          )}
          {/* A lone quote keeps a readable line length instead of spanning the page. */}
          <div
            className={`mt-10 grid gap-6 ${rest.length > 0 ? 'lg:grid-cols-[1.4fr_1fr]' : 'max-w-3xl'}`}
          >
            <figure className="flex flex-col justify-between gap-8 rounded-[var(--s-radius)] bg-[var(--s-brand-softer)] p-8 sm:p-10">
              <div className="grid gap-5">
                <Stars rating={featured.rating} />
                <blockquote className="font-[family-name:var(--s-font-display)] text-2xl leading-snug sm:text-[1.75rem]">
                  “{featured.quote}”
                </blockquote>
              </div>
              <figcaption>
                <span className="block font-semibold">{featured.name}</span>
                {featured.detail && (
                  <span className="text-sm text-[var(--s-fg-muted)]">{featured.detail}</span>
                )}
              </figcaption>
            </figure>
            {rest.length > 0 && (
              <div className="grid content-start gap-6">
                {rest.slice(0, 4).map((t, i) => (
                  <figure
                    key={i}
                    className="grid gap-4 rounded-[var(--s-radius)] border border-[var(--s-border)] p-6"
                  >
                    <Stars rating={t.rating} />
                    <blockquote className="text-[17px] leading-relaxed">“{t.quote}”</blockquote>
                    <figcaption className="text-sm">
                      <span className="font-semibold">{t.name}</span>
                      {t.detail && <span className="text-[var(--s-fg-muted)]"> · {t.detail}</span>}
                    </figcaption>
                  </figure>
                ))}
              </div>
            )}
          </div>
          {more}
        </div>
      </section>
    );
  },
};
