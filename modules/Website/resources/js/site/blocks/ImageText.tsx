import type { BlockDefinition } from '../types';
import {
  DisplayTitle,
  Kicker,
  paragraphs,
  PhotoPrompt,
  Section,
  photoSrcSet,
  SectionTitle,
} from './shared';

export interface ImageTextProps extends Record<string, unknown> {
  heading: string;
  text: string;
  image: string;
  imageAlt: string;
  imageSide: 'left' | 'right';
  buttonLabel: string;
  buttonHref: string;
  /** Signature (Sprint 43): two overlapping photos and a kicker. */
  layout?: 'standard' | 'overlap';
  kicker?: string;
  image2?: string;
  image2Alt?: string;
}

/**
 * Signature (Sprint 43): a tall photo with a second one overlapping its corner, and the story beside it under a
 * kicker and a large heading — the way magazines lay out a profile.
 */
function Overlap({ p, editing }: { p: ImageTextProps; editing: boolean }) {
  const right = p.imageSide === 'right';
  const img = (src: string, alt: string, cls: string, sizes: string) => (
    <img
      src={src}
      srcSet={photoSrcSet(src)}
      sizes={sizes}
      alt={alt}
      loading="lazy"
      className={cls}
    />
  );
  return (
    <Section>
      <div className="grid items-center gap-16 lg:grid-cols-2 lg:gap-24">
        <div
          className={`relative pb-16 ${right ? 'lg:order-2' : ''} ${right ? 'pl-10 sm:pl-16' : 'pr-10 sm:pr-16'}`}
        >
          {p.image ? (
            img(
              p.image,
              p.imageAlt,
              'aspect-[4/5] w-full rounded-[var(--s-radius)] object-cover',
              '(min-width: 1024px) 40vw, 90vw',
            )
          ) : (
            <PhotoPrompt editing={editing} className="aspect-[4/5] w-full" />
          )}
          {p.image2 &&
            img(
              p.image2,
              p.image2Alt ?? '',
              `absolute bottom-0 aspect-[4/5] w-[46%] rounded-[var(--s-radius)] border-8 border-[var(--s-bg)] object-cover shadow-xl ${right ? 'left-0' : 'right-0'}`,
              '(min-width: 1024px) 20vw, 45vw',
            )}
        </div>
        <div>
          {p.kicker && <Kicker className="mb-5 text-[var(--s-brand-text)]">{p.kicker}</Kicker>}
          <DisplayTitle>{p.heading}</DisplayTitle>
          <div className="mt-8 grid gap-5 text-lg leading-relaxed text-[var(--s-fg-muted)]">
            {paragraphs(p.text).map((t, i) => (
              <p key={i} className={i === 0 ? 's-lede text-[var(--s-fg)]' : ''}>
                {t}
              </p>
            ))}
          </div>
          {p.buttonLabel && (
            <a
              href={editing ? undefined : p.buttonHref}
              className="s-link-arrow s-btn mt-10 inline-flex min-h-12 items-center gap-3 font-semibold text-[var(--s-brand-text)]"
            >
              {p.buttonLabel}
              <span aria-hidden className="s-arrow">
                →
              </span>
            </a>
          )}
        </div>
      </div>
    </Section>
  );
}

export const ImageText: BlockDefinition<ImageTextProps> = {
  type: 'ImageText',
  version: 1,
  label: 'Photo and text',
  description: 'A photo beside a short story — your space, your team, your work.',
  fields: {
    heading: { kind: 'text', inline: true, label: 'Heading', max: 80 },
    text: { kind: 'text', label: 'Text', multiline: true, max: 1200 },
    image: { kind: 'image', label: 'Photo' },
    imageAlt: { kind: 'text', label: 'Describe the photo (for screen readers)', max: 140 },
    imageSide: {
      kind: 'select',
      label: 'Photo on the',
      options: [
        { value: 'left', label: 'Left' },
        { value: 'right', label: 'Right' },
      ],
    },
    buttonLabel: { kind: 'text', inline: true, label: 'Button (optional)', max: 30 },
    buttonHref: { kind: 'link', label: 'Button link' },
    layout: {
      kind: 'select',
      label: 'Look',
      options: [
        { value: 'standard', label: 'Photo beside text' },
        { value: 'overlap', label: 'Two overlapping photos (Signature)' },
      ],
    },
    kicker: { kind: 'text', label: 'Small line above the heading', max: 48 },
    image2: { kind: 'image', label: 'Second photo (overlapping look)' },
    image2Alt: { kind: 'text', label: 'Describe the second photo', max: 140 },
  },
  defaults: {
    heading: 'About us',
    text: 'Tell visitors who you are and what makes you different.',
    image: '',
    imageAlt: '',
    imageSide: 'left',
    buttonLabel: '',
    buttonHref: '',
    layout: 'standard',
    kicker: '',
    image2: '',
    image2Alt: '',
  },
  render: (p, site) => {
    if (p.layout === 'overlap') return <Overlap p={p} editing={site.editing} />;
    const photo = p.image ? (
      <img
        src={p.image}
        srcSet={photoSrcSet(p.image)}
        sizes="(min-width: 768px) 50vw, 100vw"
        alt={p.imageAlt}
        loading="lazy"
        className="aspect-[4/3] w-full rounded-[var(--s-radius)] object-cover"
      />
    ) : (
      <PhotoPrompt editing={site.editing} className="aspect-[4/3] w-full" />
    );
    const hasPhoto = p.image !== '' || site.editing;
    return (
      <Section>
        <div
          className={`grid items-center gap-10 lg:gap-16 ${hasPhoto ? 'md:grid-cols-2' : 'max-w-3xl'}`}
        >
          {hasPhoto && <div className={p.imageSide === 'right' ? 'md:order-2' : ''}>{photo}</div>}
          <div>
            <SectionTitle className="font-[family-name:var(--s-font-display)] text-3xl font-bold tracking-[-0.01em] text-balance sm:text-4xl">
              {p.heading}
            </SectionTitle>
            <div className="mt-5 grid gap-4 text-lg leading-relaxed text-[var(--s-fg-muted)]">
              {paragraphs(p.text).map((t, i) => (
                <p key={i}>{t}</p>
              ))}
            </div>
            {p.buttonLabel && (
              <a
                href={site.editing ? undefined : p.buttonHref}
                className="mt-8 inline-flex min-h-12 items-center rounded-[var(--s-radius)] border-2 border-[var(--s-brand)] px-6 font-semibold text-[var(--s-brand-text)]"
              >
                {p.buttonLabel}
              </a>
            )}
          </div>
        </div>
      </Section>
    );
  },
};
