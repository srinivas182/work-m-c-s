import type { BlockDefinition } from '../types';
import { Kicker, photoSrcSet, SectionTitle } from './shared';

export interface CallToActionProps extends Record<string, unknown> {
  heading: string;
  text: string;
  buttonLabel: string;
  buttonHref: string;
  /** Signature (Sprint 43): a full-width photo band instead of a coloured card. */
  layout?: 'card' | 'photo';
  kicker?: string;
  image?: string;
  imageAlt?: string;
  /** Sprint 133a: a second, quieter button beside the main one — e.g. “WhatsApp us” for guests who would rather ask. */
  secondaryLabel?: string;
  secondaryHref?: string;
}

export const CallToAction: BlockDefinition<CallToActionProps> = {
  type: 'CallToAction',
  version: 1,
  label: 'Call to action',
  description: 'A bold band that asks visitors to book, call or visit.',
  fields: {
    heading: { kind: 'text', inline: true, label: 'Heading', max: 80 },
    text: { kind: 'text', inline: true, label: 'Text', max: 200 },
    buttonLabel: { kind: 'text', inline: true, label: 'Button', max: 30 },
    buttonHref: { kind: 'link', label: 'Button link' },
    secondaryLabel: { kind: 'text', inline: true, label: 'Second button (optional)', max: 30 },
    secondaryHref: { kind: 'link', label: 'Second button link' },
    layout: {
      kind: 'select',
      label: 'Look',
      options: [
        { value: 'card', label: 'Colour card' },
        { value: 'photo', label: 'Full-width photo (Signature)' },
      ],
    },
    kicker: { kind: 'text', label: 'Small line above the heading', max: 48 },
    image: { kind: 'image', label: 'Photo (full-width look)' },
    imageAlt: { kind: 'text', label: 'Describe the photo', max: 140 },
  },
  defaults: {
    heading: 'Ready when you are',
    text: 'Book online in under a minute.',
    buttonLabel: 'Book now',
    buttonHref: '#book',
    layout: 'card',
    kicker: '',
    image: '',
    imageAlt: '',
    secondaryLabel: '',
    secondaryHref: '',
  },
  render: (p, site) =>
    p.layout === 'photo' && p.image ? (
      <section className="relative isolate overflow-hidden px-5 py-28 text-white sm:px-8 sm:py-40">
        <img
          src={p.image}
          srcSet={photoSrcSet(p.image)}
          sizes="100vw"
          alt={p.imageAlt ?? ''}
          loading="lazy"
          className="absolute inset-0 -z-20 size-full object-cover"
        />
        <div aria-hidden className="absolute inset-0 -z-10 bg-black/60" />
        <div className="mx-auto max-w-3xl text-center">
          {p.kicker && <Kicker className="mb-6 justify-center text-white/85">{p.kicker}</Kicker>}
          <SectionTitle className="s-display text-balance">{p.heading}</SectionTitle>
          {p.text && <p className="mx-auto mt-6 max-w-xl text-lg text-white/85">{p.text}</p>}
          <div className="mt-10 flex flex-wrap justify-center gap-3">
            {p.buttonLabel && (
              <a
                href={site.editing ? undefined : p.buttonHref}
                className="s-btn inline-flex min-h-13 items-center rounded-[var(--s-radius)] bg-white px-9 font-semibold text-neutral-950 hover:bg-white/90"
              >
                {p.buttonLabel}
              </a>
            )}
            {p.secondaryLabel && (
              <a
                href={site.editing ? undefined : p.secondaryHref}
                className="s-btn inline-flex min-h-13 items-center rounded-[var(--s-radius)] border border-white/60 px-9 font-semibold text-white hover:bg-white/10"
              >
                {p.secondaryLabel}
              </a>
            )}
          </div>
        </div>
      </section>
    ) : p.image ? (
      // Signature card (Sprint 43): words on the brand colour beside a photo, instead of a flat box.
      <section className="px-5 py-10 sm:px-8 sm:py-14">
        <div className="mx-auto grid max-w-6xl overflow-hidden rounded-[var(--s-radius)] bg-[var(--s-brand)] text-[var(--s-on-brand)] md:grid-cols-[1.1fr_1fr]">
          <div className="grid content-center gap-6 px-8 py-12 sm:px-12 sm:py-16">
            {p.kicker && <Kicker>{p.kicker}</Kicker>}
            <SectionTitle className="s-display text-balance">{p.heading}</SectionTitle>
            {p.text && <p className="max-w-md text-lg">{p.text}</p>}
            <div className="flex flex-wrap gap-3">
              {p.buttonLabel && (
                <a
                  href={site.editing ? undefined : p.buttonHref}
                  className="s-btn inline-flex min-h-13 w-fit items-center rounded-[var(--s-radius)] bg-[var(--s-on-brand)] px-8 font-semibold text-[var(--s-brand)]"
                >
                  {p.buttonLabel}
                </a>
              )}
              {p.secondaryLabel && (
                <a
                  href={site.editing ? undefined : p.secondaryHref}
                  className="s-btn inline-flex min-h-13 w-fit items-center rounded-[var(--s-radius)] border border-current px-8 font-semibold"
                >
                  {p.secondaryLabel}
                </a>
              )}
            </div>
          </div>
          <img
            src={p.image}
            srcSet={photoSrcSet(p.image)}
            sizes="(min-width: 768px) 45vw, 100vw"
            alt={p.imageAlt ?? ''}
            loading="lazy"
            className="aspect-[4/3] size-full object-cover md:aspect-auto"
          />
        </div>
      </section>
    ) : (
      <section className="px-5 py-10 sm:px-8 sm:py-14">
        <div className="mx-auto flex max-w-6xl flex-col items-start justify-between gap-8 rounded-[calc(var(--s-radius)*1.5)] bg-[var(--s-brand)] px-8 py-12 text-[var(--s-on-brand)] sm:px-12 md:flex-row md:items-center">
          <div className="max-w-2xl">
            <SectionTitle className="font-[family-name:var(--s-font-display)] text-3xl font-bold tracking-[-0.01em] text-balance sm:text-4xl">
              {p.heading}
            </SectionTitle>
            {p.text && <p className="mt-3 text-lg">{p.text}</p>}
          </div>
          <div className="flex shrink-0 flex-wrap gap-3">
            {p.buttonLabel && (
              <a
                href={site.editing ? undefined : p.buttonHref}
                className="inline-flex min-h-12 shrink-0 items-center rounded-[var(--s-radius)] bg-[var(--s-on-brand)] px-7 font-semibold text-[var(--s-brand)]"
              >
                {p.buttonLabel}
              </a>
            )}
            {p.secondaryLabel && (
              <a
                href={site.editing ? undefined : p.secondaryHref}
                className="inline-flex min-h-12 shrink-0 items-center rounded-[var(--s-radius)] border border-current px-7 font-semibold"
              >
                {p.secondaryLabel}
              </a>
            )}
          </div>
        </div>
      </section>
    ),
};
