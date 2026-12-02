import { createContext, useContext } from 'react';
import { ImagePlus } from 'lucide-react';
import type { ReactNode } from 'react';

/** Section shell: consistent width and rhythm for every block. */
export function Section({
  id,
  tone = 'plain',
  children,
  narrow = false,
}: {
  id?: string;
  tone?: 'plain' | 'surface' | 'brand';
  children: ReactNode;
  narrow?: boolean;
}) {
  // Alternate backgrounds come from the page's rhythm and the style (site.css), not from each section (20.1).
  const bg = tone === 'brand' ? 'bg-[var(--s-brand)] text-[var(--s-on-brand)]' : '';
  return (
    <section id={id} data-tone={tone} className={`s-section px-5 sm:px-8 ${bg}`}>
      <div className="mx-auto max-w-6xl">
        {narrow ? <div className="max-w-3xl">{children}</div> : children}
      </div>
    </section>
  );
}

/**
 * Section headings are level 2. On a page without a Hero, the renderer marks the
 * first section so its heading becomes the page's main heading (exactly one h1).
 */
export const MainHeading = createContext(false);

/** A section title keeping its block's own styling; the page's main heading when its section is marked. */
export function SectionTitle({ className, children }: { className: string; children: ReactNode }) {
  const Tag = useContext(MainHeading) ? 'h1' : 'h2';
  return <Tag className={className}>{children}</Tag>;
}

export function Heading({ children, intro }: { children: ReactNode; intro?: string }) {
  const Tag = useContext(MainHeading) ? 'h1' : 'h2';
  return (
    <>
      <Tag className="font-[family-name:var(--s-font-display)] text-3xl font-bold tracking-[-0.01em] text-balance sm:text-4xl">
        {children}
      </Tag>
      {intro && <p className="mt-4 max-w-2xl text-lg text-[var(--s-fg-muted)]">{intro}</p>}
    </>
  );
}

/** Editor-only prompt where a photo will go; nothing is shown on a live site. */
export function PhotoPrompt({
  editing,
  className = '',
  text = 'Add a photo',
}: {
  editing: boolean;
  className?: string;
  text?: string;
}) {
  if (!editing) return null;
  return (
    <div
      className={`grid place-items-center rounded-[var(--s-radius)] border-2 border-dashed border-[var(--s-border)] bg-[var(--s-brand-softer)] text-[var(--s-brand-text)] ${className}`}
    >
      <span className="flex flex-col items-center gap-2 px-4 text-center text-sm font-medium">
        <ImagePlus className="size-6" aria-hidden />
        {text}
      </span>
    </div>
  );
}

export function EmptyHint({ editing, children }: { editing: boolean; children: ReactNode }) {
  return editing ? (
    <p className="rounded-[var(--s-radius)] border border-dashed border-[var(--s-border)] p-6 text-center text-[var(--s-fg-muted)]">
      {children}
    </p>
  ) : null;
}

export const paragraphs = (text: string) =>
  text
    .split(/\n\s*\n/)
    .map((t) => t.trim())
    .filter(Boolean);

/**
 * Uploaded photos are stored as "<id>-<width>.webp", with a 640px version whenever
 * the largest is wider than that (Sprint 4.3). Derive srcset from the URL so phones
 * download the small file; other URLs are left as they are.
 */
export function photoSrcSet(src: string): string | undefined {
  const match = src.match(/^(.*)-(\d+)\.webp$/);
  const width = match ? Number(match[2]) : 0;
  if (!match || width <= 640) return undefined;
  return `${match[1]}-640.webp 640w, ${src} ${width}w`;
}

/**
 * A small uppercase line above a heading ("Est. 2016 · Soweto"), the editorial touch of the Signature layouts
 * (Sprint 43). Decorative rule before it; nothing at all when empty.
 */
export function Kicker({ children, className = '' }: { children: ReactNode; className?: string }) {
  if (!children) return null;
  return (
    <p className={`s-kicker flex items-center gap-3 ${className}`}>
      <span aria-hidden className="h-px w-8 bg-current/60" />
      {children}
    </p>
  );
}

/** The Signature layouts' display heading: very large, tight, balanced (Sprint 43). */
export function DisplayTitle({
  className = '',
  children,
}: {
  className?: string;
  children: ReactNode;
}) {
  return <SectionTitle className={`s-display text-balance ${className}`}>{children}</SectionTitle>;
}

/**
 * The Signature layouts' section heading (Sprint 43): kicker, a large display heading and an optional introduction,
 * either stacked or — on wide screens — heading left, introduction right.
 */
export function SignatureHeading({
  kicker,
  intro,
  children,
  align = 'start',
}: {
  kicker?: string;
  intro?: string;
  children: ReactNode;
  align?: 'start' | 'center' | 'split';
}) {
  const center = align === 'center';
  const head = (
    <div className={center ? 'mx-auto max-w-3xl text-center' : 'max-w-3xl'}>
      {kicker && (
        <Kicker className={`mb-5 text-[var(--s-brand-text)] ${center ? 'justify-center' : ''}`}>
          {kicker}
        </Kicker>
      )}
      <DisplayTitle>{children}</DisplayTitle>
    </div>
  );
  if (align === 'split' && intro) {
    return (
      <div className="grid items-end gap-6 lg:grid-cols-[1.4fr_1fr] lg:gap-16">
        {head}
        <p className="text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] lg:pb-2">
          {intro}
        </p>
      </div>
    );
  }
  return (
    <>
      {head}
      {intro && (
        <p
          className={`mt-6 max-w-2xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] ${center ? 'mx-auto text-center' : ''}`}
        >
          {intro}
        </p>
      )}
    </>
  );
}
