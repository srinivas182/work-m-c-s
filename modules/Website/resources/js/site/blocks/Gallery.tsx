import { useEffect, useState } from 'react';
import type { BlockDefinition } from '../types';
import {
  Heading,
  Kicker,
  PhotoPrompt,
  Section,
  SectionTitle,
  photoSrcSet,
  SignatureHeading,
} from './shared';

export interface GalleryProps extends Record<string, unknown> {
  heading: string;
  intro: string;
  images: { src: string; alt: string }[];
  /** Signature (Sprint 43): an editorial grid of tall and wide photos. */
  layout?: 'mosaic' | 'editorial' | 'strip';
  kicker?: string;
  /** Strip only (Sprint 43): e.g. "Follow @maisonamara" and the Instagram link. */
  linkLabel?: string;
  linkHref?: string;
}

/** A balanced mosaic: the first photo is featured, the rest fill in around it. */
/** Column spans (as literal classes, for Tailwind) so the grid never leaves a gap. */
const COLS = {
  1: 'sm:col-span-1',
  2: 'sm:col-span-2',
  3: 'sm:col-span-3',
  4: 'sm:col-span-4',
} as const;

/**
 * The first photo is a 2×2 feature. Phones (2 columns): the last photo stretches if the
 * rest would leave a hole. Desktop (4 columns): the four cells beside the feature are
 * filled exactly, and the last row's final photo stretches to the end of its row.
 */
export function gallerySpan(i: number, n: number): string {
  if (i === 0) return 'col-span-2 row-span-2';
  const rest = n - 1;
  const phone = i === n - 1 && rest % 2 === 1 ? 'col-span-2' : '';
  const k = i - 1; // position among the rest
  let desktop: string;
  if (k < 4) {
    const beside = Math.min(rest, 4);
    desktop =
      beside === 1
        ? 'sm:col-span-2 sm:row-span-2'
        : beside === 2 || (beside === 3 && k === 2)
          ? COLS[2]
          : COLS[1];
  } else {
    const below = rest - 4;
    const inLast = below % 4;
    desktop = inLast !== 0 && k === rest - 1 ? COLS[(5 - inLast) as 2 | 3 | 4] : COLS[1];
  }
  return `${phone} ${desktop}`.trim();
}

/** Signature grid (Sprint 43): a repeating rhythm of tall and wide photos across 12 columns (2 on phones). */
const EDITORIAL = [
  'col-span-2 aspect-[4/3] lg:col-span-7 lg:aspect-auto lg:row-span-2',
  'aspect-[4/5] lg:col-span-5 lg:aspect-[5/4]',
  'aspect-[4/5] lg:col-span-5 lg:aspect-[5/4]',
  'aspect-[4/5] lg:col-span-4 lg:aspect-[4/5]',
  'aspect-[4/5] lg:col-span-4 lg:aspect-[4/5]',
  'col-span-2 aspect-[4/3] lg:col-span-4 lg:aspect-[4/5]',
];

type Photo = { src: string; alt: string };

/**
 * Photos that open full screen when tapped (Sprint 43) — on previews here, and on published sites through the
 * "lightbox" island, which mirrors this. Without JavaScript each photo is a plain link to the full-size image.
 * The viewer is a modal dialog: arrows and swipe-free buttons to move, Escape or the close button to leave.
 */
function Lightbox({
  photos,
  editing,
  className,
  item,
  sizes,
}: {
  photos: Photo[];
  editing: boolean;
  className: string;
  item: (i: number) => string;
  sizes: string;
}) {
  const [open, setOpen] = useState<number | null>(null);
  const count = photos.length;
  useEffect(() => {
    if (open === null) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') setOpen(null);
      if (e.key === 'ArrowRight') setOpen((i) => (i === null ? i : (i + 1) % count));
      if (e.key === 'ArrowLeft') setOpen((i) => (i === null ? i : (i - 1 + count) % count));
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [open, count]);
  const shown = open === null ? null : photos[open];
  return (
    <>
      <ul data-island="lightbox" className={className}>
        {photos.map((ph, i) => (
          <li key={i} className={`s-zoom relative overflow-hidden ${item(i)}`}>
            <a
              href={editing ? undefined : ph.src}
              data-lb-item={i}
              aria-label={`Open photo: ${ph.alt || `${i + 1} of ${count}`}`}
              onClick={(e) => {
                if (editing) return;
                e.preventDefault();
                setOpen(i);
              }}
              className="absolute inset-0 block cursor-zoom-in"
            >
              <img
                src={ph.src}
                srcSet={photoSrcSet(ph.src)}
                sizes={sizes}
                alt={ph.alt}
                loading="lazy"
                className="absolute inset-0 size-full object-cover"
              />
            </a>
          </li>
        ))}
      </ul>
      {shown && open !== null && (
        <div
          role="dialog"
          aria-modal="true"
          aria-label={`Photo ${open + 1} of ${count}`}
          className="s-lightbox fixed inset-0 z-50 grid place-items-center bg-black/90 p-4"
          onClick={(e) => e.target === e.currentTarget && setOpen(null)}
        >
          <img
            src={shown.src}
            alt={shown.alt}
            className="max-h-[86vh] max-w-full rounded-[var(--s-radius)] object-contain"
          />
          <button
            type="button"
            onClick={() => setOpen(null)}
            className="s-lb-btn absolute top-4 right-4"
            aria-label="Close"
          >
            ✕
          </button>
          {count > 1 && (
            <>
              <button
                type="button"
                onClick={() => setOpen((open - 1 + count) % count)}
                className="s-lb-btn absolute top-1/2 left-3 -translate-y-1/2"
                aria-label="Previous photo"
              >
                ←
              </button>
              <button
                type="button"
                onClick={() => setOpen((open + 1) % count)}
                className="s-lb-btn absolute top-1/2 right-3 -translate-y-1/2"
                aria-label="Next photo"
              >
                →
              </button>
            </>
          )}
          {shown.alt && (
            <p className="absolute inset-x-4 bottom-4 text-center text-sm text-white/80">
              {shown.alt}
            </p>
          )}
        </div>
      )}
    </>
  );
}

export const Gallery: BlockDefinition<GalleryProps> = {
  type: 'Gallery',
  version: 1,
  label: 'Gallery',
  description: 'Show your work — up to 12 photos in a balanced mosaic.',
  fields: {
    heading: { kind: 'text', inline: true, label: 'Heading', max: 60 },
    intro: { kind: 'text', inline: true, label: 'Introduction', max: 200 },
    layout: {
      kind: 'select',
      label: 'Look',
      options: [
        { value: 'mosaic', label: 'Mosaic' },
        { value: 'editorial', label: 'Editorial grid (Signature)' },
        { value: 'strip', label: 'One row, like an Instagram feed (Signature)' },
      ],
    },
    linkLabel: {
      kind: 'text',
      label: 'Link under the photos (e.g. “Follow us on Instagram”)',
      max: 60,
    },
    linkHref: { kind: 'link', label: 'Link goes to' },
    kicker: { kind: 'text', label: 'Small line above the heading', max: 48 },
    images: {
      kind: 'list',
      label: 'Photos',
      max: 12,
      item: {
        src: { kind: 'image', label: 'Photo' },
        alt: { kind: 'text', label: 'Describe the photo', max: 140 },
      },
    },
  },
  isEmpty: (p) => p.images.filter((i) => i.src).length === 0,
  defaults: {
    heading: 'Our work',
    intro: '',
    images: [],
    layout: 'mosaic',
    kicker: '',
    linkLabel: '',
    linkHref: '',
  },
  render: (p, site) => {
    const photos = p.images.filter((i) => i.src);
    if (photos.length === 0 && !site.editing) return null;
    if (p.layout === 'strip' && photos.length > 0) {
      return (
        <section className="s-strip pt-4">
          <div className="px-5 text-center sm:px-8">
            {p.kicker && (
              <Kicker className="justify-center text-[var(--s-brand-text)]">{p.kicker}</Kicker>
            )}
            <SectionTitle className="s-card-title mt-3">{p.heading}</SectionTitle>
          </div>
          <Lightbox
            photos={photos.slice(0, 6)}
            editing={site.editing}
            className="mt-10 grid grid-cols-3 gap-1 sm:grid-cols-6"
            item={() => 'aspect-square'}
            sizes="(min-width: 640px) 17vw, 33vw"
          />
          {p.linkLabel && p.linkHref && (
            <p className="px-5 pt-8 text-center">
              <a
                href={site.editing ? undefined : p.linkHref}
                className="s-link-arrow s-btn inline-flex items-center gap-3 font-semibold text-[var(--s-brand-text)]"
                rel="noopener"
              >
                {p.linkLabel}
                <span aria-hidden className="s-arrow">
                  →
                </span>
              </a>
            </p>
          )}
        </section>
      );
    }
    if (p.layout === 'editorial' && photos.length > 0) {
      return (
        <Section>
          <SignatureHeading kicker={p.kicker} intro={p.intro} align="split">
            {p.heading}
          </SignatureHeading>
          <Lightbox
            photos={photos}
            editing={site.editing}
            className="mt-14 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-12"
            item={(i) => `rounded-[var(--s-radius)] ${EDITORIAL[i % EDITORIAL.length]}`}
            sizes="(min-width: 1024px) 45vw, 50vw"
          />
        </Section>
      );
    }
    return (
      <Section>
        <Heading intro={p.intro}>{p.heading}</Heading>
        {photos.length === 0 ? (
          <div className="mt-10 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <PhotoPrompt
              editing
              className="col-span-2 row-span-2 aspect-square"
              text="Add up to 12 photos"
            />
            <PhotoPrompt editing className="aspect-square" text="" />
            <PhotoPrompt editing className="aspect-square" text="" />
          </div>
        ) : (
          <ul className="mt-10 grid auto-rows-[160px] grid-cols-2 gap-3 sm:auto-rows-[220px] sm:grid-cols-4 sm:gap-4">
            {photos.map((ph, i) => (
              <li key={i} className={gallerySpan(i, photos.length)}>
                <img
                  src={ph.src}
                  srcSet={photoSrcSet(ph.src)}
                  sizes="(min-width: 768px) 33vw, 50vw"
                  alt={ph.alt}
                  loading="lazy"
                  className="size-full rounded-[var(--s-radius)] object-cover"
                />
              </li>
            ))}
          </ul>
        )}
      </Section>
    );
  },
};
