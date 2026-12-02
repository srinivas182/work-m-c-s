import { Kicker, photoSrcSet } from './shared';
import { ImagePlus } from 'lucide-react';
import type { ReactNode } from 'react';
import type { BlockDefinition, SiteContext, VideoValue } from '../types';
import { HeroSlideshow, type Photo } from './HeroSlideshow';

export type HeroLayout =
  | 'photo'
  | 'video'
  | 'split'
  | 'collage'
  | 'slideshow'
  | 'centered'
  | 'editorial'
  | 'arch'
  | 'poster'
  | 'bleed'
  | 'diptych'
  | 'panel'
  | 'ledger';

export interface HeroProps extends Record<string, unknown> {
  layout: HeroLayout;
  /** A small line above the heading, e.g. "Rosebank · Since 2016" (Signature layouts, Sprint 43). */
  kicker?: string;
  heading: string;
  text: string;
  primaryLabel: string;
  primaryHref: string;
  secondaryLabel: string;
  secondaryHref: string;
  /** Practical facts a local customer looks for first, e.g. "Open today until 18:00". */
  facts: { text: string }[];
  /** Up to 5; how many are used depends on the layout. */
  images: Photo[];
  /** Slideshow only: advance on its own (slowly, pausable, never with reduced motion). */
  autoplay: boolean;
  /** Video layout only (Sprint 20.2): a short muted loop behind the text; its poster (or the first photo) otherwise. */
  video: VideoValue;
}

const PHOTOS_USED: Record<HeroLayout, number> = {
  photo: 1,
  video: 1,
  split: 1,
  collage: 3,
  slideshow: 5,
  centered: 0,
  editorial: 1,
  arch: 2,
  poster: 1,
  bleed: 1,
  diptych: 2,
  panel: 1,
  ledger: 1,
};

function AddPhotos({
  count,
  className = '',
  video = false,
}: {
  count: number;
  className?: string;
  video?: boolean;
}) {
  return (
    <div
      className={`grid place-items-center rounded-[var(--s-radius)] border-2 border-dashed border-[var(--s-border)] bg-[var(--s-brand-softer)] text-[var(--s-brand-text)] ${className}`}
    >
      <span className="flex flex-col items-center gap-2 px-6 text-center text-sm font-medium">
        <ImagePlus className="size-7" aria-hidden />
        {video
          ? 'Add a short video of your business (and a photo, shown until it plays)'
          : count > 1
            ? `Add up to ${count} photos of your business`
            : 'Add a photo of your business'}
      </span>
    </div>
  );
}

function Copy({
  p,
  site,
  align = 'start',
  onPhoto = false,
}: {
  p: HeroProps;
  site: SiteContext;
  align?: 'start' | 'center';
  onPhoto?: boolean;
}) {
  const center = align === 'center';
  const muted = onPhoto ? 'text-white/85' : 'text-[var(--s-fg-muted)]';
  return (
    <div className={center ? 'mx-auto max-w-2xl text-center' : 'max-w-2xl'}>
      {p.kicker && (
        <Kicker
          className={`mb-5 ${center ? 'justify-center' : ''} ${onPhoto ? 'text-white/85' : 'text-[var(--s-brand-text)]'}`}
        >
          {p.kicker}
        </Kicker>
      )}
      <h1 className="font-[family-name:var(--s-font-display)] text-[2.5rem] leading-[1.05] font-bold tracking-[-0.02em] text-balance sm:text-6xl">
        {p.heading}
      </h1>
      <p className={`mt-5 text-lg leading-relaxed text-pretty ${muted}`}>{p.text}</p>
      <div
        className={`mt-8 flex flex-wrap items-center gap-x-6 gap-y-3 ${center ? 'justify-center' : ''}`}
      >
        {p.primaryLabel && (
          <a
            href={site.editing ? undefined : p.primaryHref}
            className="s-btn inline-flex min-h-12 items-center rounded-[var(--s-radius)] bg-[var(--s-brand)] px-6 font-semibold text-[var(--s-on-brand)] underline-offset-4 shadow-sm transition-opacity hover:underline"
          >
            {p.primaryLabel}
          </a>
        )}
        {p.secondaryLabel && (
          <a
            href={site.editing ? undefined : p.secondaryHref}
            className={`inline-flex min-h-12 items-center font-semibold underline-offset-4 hover:underline ${onPhoto ? 'text-white' : 'text-[var(--s-brand-text)]'}`}
          >
            {p.secondaryLabel}
          </a>
        )}
      </div>
      {p.facts.length > 0 && (
        <ul
          className={`mt-8 flex flex-wrap gap-x-5 gap-y-2 text-sm ${muted} ${center ? 'justify-center' : ''}`}
          aria-label="Quick facts"
        >
          {p.facts.map((f, i) => (
            <li key={i} className="flex items-center gap-2">
              <span
                aria-hidden
                className={`size-1.5 rounded-full ${onPhoto ? 'bg-white' : 'bg-[var(--s-brand)]'}`}
              />
              {f.text}
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

/** The Signature layouts' buttons: a solid one and a quiet underlined link with an arrow (Sprint 43). */
function SignatureActions({
  p,
  site,
  onPhoto,
}: {
  p: HeroProps;
  site: SiteContext;
  onPhoto: boolean;
}) {
  return (
    <div className="mt-10 flex flex-wrap items-center gap-x-8 gap-y-4">
      {p.primaryLabel && (
        <a
          href={site.editing ? undefined : p.primaryHref}
          className={`s-btn inline-flex min-h-13 items-center rounded-[var(--s-radius)] px-8 font-semibold transition-colors ${
            onPhoto
              ? 'bg-white text-neutral-950 hover:bg-white/90'
              : 'bg-[var(--s-brand)] text-[var(--s-on-brand)] hover:brightness-110'
          }`}
        >
          {p.primaryLabel}
        </a>
      )}
      {p.secondaryLabel && (
        <a
          href={site.editing ? undefined : p.secondaryHref}
          className={`s-link-arrow s-btn inline-flex min-h-12 items-center gap-3 font-semibold ${onPhoto ? 'text-white' : 'text-[var(--s-fg)]'}`}
        >
          {p.secondaryLabel}
          <span aria-hidden className="s-arrow">
            →
          </span>
        </a>
      )}
    </div>
  );
}

/**
 * Signature — full-screen photo (Sprint 43): the photo fills the first screen, the name of the game is the type —
 * a small kicker, a very large heading — and the practical facts sit along the bottom like a magazine's footer.
 */
function Editorial({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-editorial relative isolate flex min-h-[640px] flex-col justify-end overflow-hidden text-white sm:min-h-[min(100svh,980px)]">
      {photo ? (
        <img
          src={photo.src}
          srcSet={photoSrcSet(photo.src)}
          sizes="100vw"
          alt={photo.alt}
          fetchPriority="high"
          className="s-kenburns absolute inset-0 -z-20 size-full object-cover object-[center_28%]"
        />
      ) : (
        <AddPhotos
          count={1}
          className="absolute inset-4 -z-20 border-white/40 bg-neutral-800 text-white"
        />
      )}
      {/* Two shades: one under the words (contrast ≥ 4.5:1 for white text), one at the top for the menu. */}
      <div
        aria-hidden
        className="absolute inset-0 -z-10 bg-gradient-to-t from-black/75 via-black/15 to-black/35"
      />
      <div
        aria-hidden
        className="absolute inset-0 -z-10 bg-gradient-to-r from-black/55 via-black/10 to-transparent"
      />
      <div className="px-5 pt-44 pb-12 sm:px-8 sm:pb-16">
        <div className="mx-auto max-w-6xl">
          <Kicker className="text-white/85">{p.kicker}</Kicker>
          <h1 className="s-display s-display-xl mt-6 max-w-5xl text-balance">{p.heading}</h1>
          <p className="mt-7 max-w-xl text-lg leading-relaxed text-pretty text-white/85 sm:text-xl">
            {p.text}
          </p>
          <SignatureActions p={p} site={site} onPhoto />
        </div>
      </div>
      {p.facts.length > 0 && (
        <div className="border-t border-white/20 px-5 sm:px-8">
          <ul
            className="mx-auto grid max-w-6xl gap-x-10 gap-y-3 py-6 text-[15px] text-white/90 sm:grid-cols-3 sm:text-base"
            aria-label="Quick facts"
          >
            {p.facts.map((f, i) => (
              <li key={i} className="flex items-baseline gap-3">
                <span aria-hidden className="s-numeral text-white/60">
                  {String(i + 1).padStart(2, '0')}
                </span>
                {f.text}
              </li>
            ))}
          </ul>
        </div>
      )}
    </section>
  );
}

/**
 * Signature — arched photo (Sprint 43): words on the left on a quiet ground; on the right a tall photo with an arched
 * top and a second, round photo overlapping it — the shape of a salon mirror.
 */
function Arch({ p, site, photos }: { p: HeroProps; site: SiteContext; photos: Photo[] }) {
  const [a, b] = photos;
  return (
    <section className="s-hero-arch relative overflow-hidden bg-[var(--s-surface)] px-5 pt-14 pb-20 sm:px-8 sm:pt-20 sm:pb-28">
      <div className="mx-auto grid max-w-6xl items-center gap-14 lg:grid-cols-[1.05fr_1fr] lg:gap-20">
        <div>
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-lg mt-6 text-balance">{p.heading}</h1>
          <p className="mt-7 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
            {p.text}
          </p>
          <SignatureActions p={p} site={site} onPhoto={false} />
          {p.facts.length > 0 && (
            <ul
              className="mt-12 grid gap-4 border-t border-[var(--s-border)] pt-8 text-sm text-[var(--s-fg-muted)] sm:grid-cols-3"
              aria-label="Quick facts"
            >
              {p.facts.map((f, i) => (
                <li key={i} className="grid gap-1">
                  <span aria-hidden className="s-numeral text-[var(--s-brand-text)]">
                    {String(i + 1).padStart(2, '0')}
                  </span>
                  {f.text}
                </li>
              ))}
            </ul>
          )}
        </div>
        <div className="relative mx-auto w-full max-w-[520px] pb-10 lg:pb-0">
          {a ? (
            <img
              src={a.src}
              srcSet={photoSrcSet(a.src)}
              sizes="(min-width: 1024px) 40vw, 90vw"
              alt={a.alt}
              fetchPriority="high"
              className="aspect-[4/5.4] w-full rounded-t-[999px] rounded-b-[var(--s-radius)] object-cover shadow-2xl shadow-black/15"
            />
          ) : (
            <AddPhotos count={2} className="aspect-[4/5.4] w-full rounded-t-[999px]" />
          )}
          {b && (
            <img
              src={b.src}
              srcSet={photoSrcSet(b.src)}
              sizes="(min-width: 1024px) 16vw, 40vw"
              alt={b.alt}
              loading="lazy"
              className="absolute bottom-0 -left-4 aspect-square w-[42%] rounded-full border-[6px] border-[var(--s-surface)] object-cover shadow-xl sm:-left-12"
            />
          )}
          <span
            aria-hidden
            className="absolute -top-6 -right-6 -z-0 hidden size-40 rounded-full border border-[var(--s-brand)]/40 sm:block"
          />
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — poster (Sprint 43): a heritage shop sign — kicker, a very large centred heading and one line, the buttons,
 * then a wide framed photo, with the practical facts set in a row beneath it like the small print on a poster.
 */
function Poster({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-poster px-5 pt-14 pb-16 sm:px-8 sm:pt-20 sm:pb-24">
      <div className="mx-auto max-w-6xl text-center">
        <Kicker className="justify-center text-[var(--s-brand-text)]">{p.kicker}</Kicker>
        <h1 className="s-display s-display-xl mx-auto mt-6 max-w-5xl text-balance">{p.heading}</h1>
        <p className="mx-auto mt-7 max-w-2xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
          {p.text}
        </p>
        <div className="flex justify-center">
          <SignatureActions p={p} site={site} onPhoto={false} />
        </div>
        <div className="mt-14 border border-[var(--s-border)] p-2 sm:p-3">
          {photo ? (
            <img
              src={photo.src}
              srcSet={photoSrcSet(photo.src)}
              sizes="(min-width: 1152px) 1120px, 100vw"
              alt={photo.alt}
              fetchPriority="high"
              className="aspect-[4/3] w-full object-cover sm:aspect-[21/9]"
            />
          ) : (
            <AddPhotos count={1} className="aspect-[21/9] w-full" />
          )}
        </div>
        {p.facts.length > 0 && (
          <ul
            className="mt-8 grid gap-4 text-sm text-[var(--s-fg-muted)] sm:grid-cols-3 sm:divide-x sm:divide-[var(--s-border)]"
            aria-label="Quick facts"
          >
            {p.facts.map((f, i) => (
              <li key={i} className="s-kicker px-4">
                {f.text}
              </li>
            ))}
          </ul>
        )}
      </div>
    </section>
  );
}

/**
 * Signature — bleed (Sprint 44): calm and spacious — the words on the ground on the left, a tall photo running to the
 * very edge of the screen on the right, the way the quietest wellness brands open.
 */
function Bleed({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-bleed grid lg:min-h-[min(92svh,900px)] lg:grid-cols-2">
      <div className="flex items-center px-5 py-16 sm:px-8 sm:py-24 lg:py-20 lg:pr-16 lg:pl-[max(2rem,calc((100vw-72rem)/2))]">
        <div className="max-w-xl">
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-lg mt-6 text-balance">{p.heading}</h1>
          <p className="mt-7 text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
            {p.text}
          </p>
          <SignatureActions p={p} site={site} onPhoto={false} />
          {p.facts.length > 0 && (
            <ul className="mt-12 grid gap-3 text-[var(--s-fg-muted)]" aria-label="Quick facts">
              {p.facts.map((f, i) => (
                <li key={i} className="flex items-center gap-4">
                  <span aria-hidden className="h-px w-6 bg-[var(--s-brand)]" />
                  {f.text}
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>
      <div className="relative min-h-[60svh] overflow-hidden lg:min-h-0">
        {photo ? (
          <img
            src={photo.src}
            srcSet={photoSrcSet(photo.src)}
            sizes="(min-width: 1024px) 50vw, 100vw"
            alt={photo.alt}
            fetchPriority="high"
            className="s-kenburns absolute inset-0 size-full object-cover"
          />
        ) : (
          <AddPhotos count={1} className="absolute inset-4" />
        )}
      </div>
    </section>
  );
}

/**
 * Signature — diptych (Sprint 45): two photos side by side to the edges — a texture or a face, and the product — with
 * the words low on the first, the way skin care houses open a campaign. On phones the first photo carries it alone.
 */
function Diptych({ p, site, photos }: { p: HeroProps; site: SiteContext; photos: Photo[] }) {
  const [a, b] = photos;
  const img = (ph: Photo, sizes: string, className: string) => (
    <img
      src={ph.src}
      srcSet={photoSrcSet(ph.src)}
      sizes={sizes}
      alt={ph.alt}
      fetchPriority="high"
      className={className}
    />
  );
  return (
    <section className="s-hero-diptych relative isolate grid min-h-[600px] overflow-hidden text-white sm:min-h-[min(88svh,860px)] md:grid-cols-[1.15fr_1fr]">
      <div className="relative">
        {a ? (
          img(
            a,
            '(min-width: 768px) 55vw, 100vw',
            's-kenburns absolute inset-0 -z-20 size-full object-cover',
          )
        ) : (
          <AddPhotos count={2} className="absolute inset-4 -z-20 bg-neutral-800 text-white" />
        )}
      </div>
      <div className="relative hidden md:block">
        {b && img(b, '45vw', 'absolute inset-0 -z-20 size-full object-cover')}
      </div>
      <div
        aria-hidden
        className="absolute inset-0 -z-10 bg-gradient-to-t from-black/70 via-black/10 to-transparent md:bg-gradient-to-tr md:from-black/65 md:via-black/5"
      />
      <div className="absolute inset-x-0 bottom-0 px-5 pb-12 sm:px-8 sm:pb-16">
        <div className="mx-auto max-w-6xl">
          <div className="max-w-xl">
            <Kicker className="text-white/85">{p.kicker}</Kicker>
            <h1 className="s-display s-display-lg mt-5 text-balance">{p.heading}</h1>
            <p className="mt-6 text-lg leading-relaxed text-pretty text-white/85">{p.text}</p>
            <SignatureActions p={p} site={site} onPhoto />
            {p.facts.length > 0 && (
              <ul
                className="mt-10 flex flex-wrap gap-x-6 gap-y-2 text-sm text-white/85"
                aria-label="Quick facts"
              >
                {p.facts.map((f, i) => (
                  <li key={i} className="flex items-center gap-2">
                    <span aria-hidden className="size-1 rounded-full bg-white" />
                    {f.text}
                  </li>
                ))}
              </ul>
            )}
          </div>
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — panel (Sprint 45): the words on a solid block of the brand colour, a photo beside it to the edge — the
 * confident colour-block of the big beauty retailers. The facts sit as tags; on phones the photo leads.
 */
function Panel({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-panel grid lg:min-h-[min(86svh,820px)] lg:grid-cols-[1fr_1.1fr]">
      <div className="order-2 flex items-center bg-[var(--s-brand)] px-5 py-14 text-[var(--s-on-brand)] sm:px-8 sm:py-20 lg:order-1 lg:py-16 lg:pr-14 lg:pl-[max(2rem,calc((100vw-72rem)/2))]">
        <div className="max-w-xl">
          <Kicker>{p.kicker}</Kicker>
          <h1 className="s-display s-display-lg mt-5 text-balance">{p.heading}</h1>
          <p className="mt-6 text-lg leading-relaxed text-pretty sm:text-xl">{p.text}</p>
          <div className="mt-10 flex flex-wrap items-center gap-x-8 gap-y-4">
            {p.primaryLabel && (
              <a
                href={site.editing ? undefined : p.primaryHref}
                className="s-btn s-panel-btn inline-flex min-h-13 items-center rounded-[var(--s-radius)] px-8 font-semibold transition hover:brightness-95"
              >
                {p.primaryLabel}
              </a>
            )}
            {p.secondaryLabel && (
              <a
                href={site.editing ? undefined : p.secondaryHref}
                className="s-link-arrow s-btn inline-flex min-h-12 items-center gap-3 font-semibold"
              >
                {p.secondaryLabel}
                <span aria-hidden className="s-arrow">
                  →
                </span>
              </a>
            )}
          </div>
          {p.facts.length > 0 && (
            <ul className="mt-10 flex flex-wrap gap-2" aria-label="Quick facts">
              {p.facts.map((f, i) => (
                <li
                  key={i}
                  className="rounded-full border border-current/35 px-4 py-1.5 text-sm font-medium"
                >
                  {f.text}
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>
      <div className="relative order-1 min-h-[46svh] lg:order-2 lg:min-h-0">
        {photo ? (
          <img
            src={photo.src}
            srcSet={photoSrcSet(photo.src)}
            sizes="(min-width: 1024px) 52vw, 100vw"
            alt={photo.alt}
            fetchPriority="high"
            className="absolute inset-0 size-full object-cover object-[center_25%]"
          />
        ) : (
          <AddPhotos count={1} className="absolute inset-4" />
        )}
      </div>
    </section>
  );
}

/** "1,200+ salons supplied" → a figure and its words; anything else stays words. */
const figure = (text: string) => {
  const m = /^((?:R\s?)?[\d][\d,.\s]*[+%k]?)\s+(.+)$/i.exec(text.trim());
  return m ? { n: (m[1] ?? '').trim(), words: m[2] ?? text } : { n: '', words: text };
};

/**
 * Signature — ledger (Sprint 45): for the trade — the words and a framed photo, then the business's numbers set large
 * in a ruled row beneath, like the cover of a supplier's catalogue.
 */
function Ledger({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-ledger px-5 pt-12 pb-14 sm:px-8 sm:pt-16 sm:pb-20">
      <div className="mx-auto max-w-6xl">
        <div className="grid items-center gap-12 lg:grid-cols-[1.15fr_1fr] lg:gap-16">
          <div>
            <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
            <h1 className="s-display mt-6 text-balance">{p.heading}</h1>
            <p className="mt-7 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
              {p.text}
            </p>
            <SignatureActions p={p} site={site} onPhoto={false} />
          </div>
          <div className="relative">
            {photo ? (
              <img
                src={photo.src}
                srcSet={photoSrcSet(photo.src)}
                sizes="(min-width: 1024px) 50vw, 100vw"
                alt={photo.alt}
                fetchPriority="high"
                className="aspect-[4/3] w-full rounded-[var(--s-radius)] object-cover"
              />
            ) : (
              <AddPhotos count={1} className="aspect-[4/3] w-full" />
            )}
            <span
              aria-hidden
              className="absolute -bottom-3 -left-3 -z-10 hidden h-2/3 w-2/3 rounded-[var(--s-radius)] bg-[var(--s-brand-soft)] sm:block"
            />
          </div>
        </div>
        {p.facts.length > 0 && (
          <ul
            className="mt-14 grid border-y border-[var(--s-border)] sm:grid-cols-3 sm:divide-x sm:divide-[var(--s-border)]"
            aria-label="Quick facts"
          >
            {p.facts.map((f, i) => {
              const { n, words } = figure(f.text);
              return (
                <li
                  key={i}
                  className="flex items-baseline gap-4 border-[var(--s-border)] py-5 not-last:border-b sm:block sm:border-0 sm:px-8 sm:py-8 sm:first:pl-0"
                >
                  {n && (
                    <span className="s-display block text-4xl text-[var(--s-brand-text)] sm:text-5xl">
                      {n}
                    </span>
                  )}
                  <span
                    className={
                      n ? 'text-[var(--s-fg-muted)] sm:mt-2 sm:block' : 'text-lg font-semibold'
                    }
                  >
                    {words}
                  </span>
                </li>
              );
            })}
          </ul>
        )}
      </div>
    </section>
  );
}

const frame = (children: ReactNode) => (
  <section className="px-5 py-16 sm:px-8 sm:py-24">
    <div className="mx-auto max-w-6xl">{children}</div>
  </section>
);

export const Hero: BlockDefinition<HeroProps> = {
  type: 'Hero',
  version: 2,
  label: 'Hero',
  description:
    'The first thing visitors see: what you do, where, and how to book — with your best photos.',
  fields: {
    layout: {
      kind: 'select',
      label: 'Layout',
      options: [
        { value: 'photo', label: 'Full photo' },
        { value: 'video', label: 'Full video' },
        { value: 'split', label: 'Text and photo' },
        { value: 'collage', label: 'Photo collage' },
        { value: 'slideshow', label: 'Slideshow' },
        { value: 'centered', label: 'Text only' },
        { value: 'editorial', label: 'Signature — full-screen photo' },
        { value: 'arch', label: 'Signature — arched photo' },
        { value: 'poster', label: 'Signature — poster: words above a wide photo' },
        { value: 'bleed', label: 'Signature — words beside a photo to the edge' },
        { value: 'diptych', label: 'Signature — two photos side by side, words over them' },
        { value: 'panel', label: 'Signature — words on a block of your colour beside a photo' },
        { value: 'ledger', label: 'Signature — words and a photo, your numbers beneath' },
      ],
    },
    kicker: { kind: 'text', inline: true, label: 'Small line above the heading', max: 48 },
    heading: { kind: 'text', inline: true, label: 'Heading', max: 90 },
    text: { kind: 'text', inline: true, label: 'Text', multiline: true, max: 280 },
    primaryLabel: { kind: 'text', inline: true, label: 'Main button', max: 30 },
    primaryHref: { kind: 'link', label: 'Main button link' },
    secondaryLabel: { kind: 'text', inline: true, label: 'Second link', max: 30 },
    secondaryHref: { kind: 'link', label: 'Second link goes to' },
    facts: {
      kind: 'list',
      label: 'Quick facts',
      item: { text: { kind: 'text', inline: true, label: 'Fact', max: 50 } },
      max: 3,
    },
    images: {
      kind: 'list',
      label: 'Photos',
      max: 5,
      item: {
        src: { kind: 'image', label: 'Photo' },
        alt: { kind: 'text', label: 'Describe the photo (for screen readers)', max: 140 },
      },
    },
    video: { kind: 'video', label: 'Video (Full video layout)' },
    autoplay: {
      kind: 'select',
      label: 'Slideshow moves on its own',
      options: [
        { value: false, label: 'No — visitors swipe (recommended)' },
        { value: true, label: 'Yes, slowly, with a pause button' },
      ],
    },
  },
  defaults: {
    layout: 'split',
    kicker: '',
    heading: 'Your business, at its best',
    text: 'Say in one or two sentences what you do and who it’s for.',
    primaryLabel: 'Book now',
    primaryHref: '#book',
    secondaryLabel: 'See prices',
    secondaryHref: '#prices',
    facts: [],
    images: [],
    autoplay: false,
    video: { src: '', poster: '' },
  },
  // v1 stored a single photo as image / imageAlt.
  upgrade: (props, from) => {
    if (from === 1) {
      const src = typeof props.image === 'string' ? props.image : '';
      const alt = typeof props.imageAlt === 'string' ? props.imageAlt : '';
      const rest = { ...props };
      delete rest.image;
      delete rest.imageAlt;
      return { ...rest, images: src ? [{ src, alt }] : [], autoplay: false };
    }
    return props;
  },
  render: (p, site) => {
    const photos = p.images.filter((i) => i.src).slice(0, PHOTOS_USED[p.layout]);
    const wanted = PHOTOS_USED[p.layout];

    const video = p.layout === 'video' && p.video?.src ? p.video : null;

    // Without photos (or a video) on a live site every layout falls back to a strong text-only hero.
    if (wanted === 0 || (photos.length === 0 && !video && !site.editing)) {
      return frame(
        p.layout === 'centered' ? (
          <Copy p={p} site={site} align="center" />
        ) : (
          <Copy p={p} site={site} />
        ),
      );
    }

    if (p.layout === 'editorial') return <Editorial p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'arch') return <Arch p={p} site={site} photos={photos} />;
    if (p.layout === 'poster') return <Poster p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'bleed') return <Bleed p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'diptych') return <Diptych p={p} site={site} photos={photos} />;
    if (p.layout === 'panel') return <Panel p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'ledger') return <Ledger p={p} site={site} photo={photos[0]} />;

    if (p.layout === 'video' && video) {
      return (
        <section className="relative isolate flex min-h-[560px] items-end overflow-hidden px-5 pt-40 pb-14 text-white sm:min-h-[680px] sm:px-8 sm:pb-20">
          {/* The poster is the page: the island adds the moving video only when the visitor's settings and connection allow it. */}
          <div
            data-island="hero-video"
            data-src={site.editing ? undefined : video.src}
            className="absolute inset-0 -z-20"
          >
            <img
              src={video.poster}
              srcSet={photoSrcSet(video.poster)}
              sizes="100vw"
              alt=""
              fetchPriority="high"
              className="size-full object-cover"
            />
            <button
              type="button"
              data-video-toggle
              hidden
              className="absolute right-4 bottom-4 z-10 inline-flex min-h-11 items-center gap-2 rounded-full bg-black/65 px-4 text-sm font-semibold text-white backdrop-blur hover:bg-black/80 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
            >
              Pause the video
            </button>
          </div>
          <div
            aria-hidden
            className="absolute inset-0 -z-10 bg-gradient-to-t from-black/80 via-black/45 to-black/10"
          />
          <div className="mx-auto w-full max-w-6xl">
            <Copy p={p} site={site} onPhoto />
          </div>
        </section>
      );
    }

    if (p.layout === 'photo' || p.layout === 'video') {
      const photo = photos[0];
      return (
        <section className="relative isolate flex min-h-[560px] items-end overflow-hidden px-5 pt-40 pb-14 text-white sm:min-h-[680px] sm:px-8 sm:pb-20">
          {photo ? (
            <img
              src={photo.src}
              srcSet={photoSrcSet(photo.src)}
              sizes="100vw"
              alt={photo.alt}
              fetchPriority="high"
              className="s-kenburns absolute inset-0 -z-20 size-full object-cover"
            />
          ) : (
            <AddPhotos
              count={1}
              video={p.layout === 'video'}
              className="absolute inset-4 -z-20 border-white/40 bg-[var(--s-brand-text)] text-white"
            />
          )}
          {/* Shading strong enough for white text on any photo (contrast ≥ 4.5:1 where the text sits). */}
          <div
            aria-hidden
            className="absolute inset-0 -z-10 bg-gradient-to-t from-black/80 via-black/45 to-black/10"
          />
          <div className="mx-auto w-full max-w-6xl">
            <Copy p={p} site={site} onPhoto />
          </div>
        </section>
      );
    }

    if (p.layout === 'collage') {
      const [a, b, c] = photos;
      const tile = (ph: Photo | undefined, cls: string) =>
        ph ? (
          <img
            src={ph.src}
            srcSet={photoSrcSet(ph.src)}
            sizes="(min-width: 768px) 30vw, 60vw"
            alt={ph.alt}
            loading="lazy"
            className={`size-full rounded-[var(--s-radius)] object-cover ${cls}`}
          />
        ) : (
          <AddPhotos count={3} className={cls} />
        );
      return frame(
        <div className="grid items-center gap-12 md:grid-cols-[1fr_1.1fr]">
          <Copy p={p} site={site} />
          <div className="grid aspect-[5/4] grid-cols-[1.4fr_1fr] grid-rows-2 gap-3 sm:gap-4">
            <div className="row-span-2">
              {a ? (
                <img
                  src={a.src}
                  srcSet={photoSrcSet(a.src)}
                  sizes="(min-width: 768px) 30vw, 60vw"
                  alt={a.alt}
                  fetchPriority="high"
                  className="size-full rounded-[var(--s-radius)] object-cover"
                />
              ) : (
                <AddPhotos count={3} className="size-full" />
              )}
            </div>
            <div>{tile(b, 'size-full')}</div>
            <div>{tile(c, 'size-full')}</div>
          </div>
        </div>,
      );
    }

    if (p.layout === 'slideshow') {
      return frame(
        <div className="grid items-center gap-12 md:grid-cols-[1.05fr_1fr]">
          <Copy p={p} site={site} />
          {photos.length > 0 ? (
            <HeroSlideshow
              photos={photos}
              autoplay={p.autoplay}
              label={`Photos of ${site.businessName}`}
            />
          ) : (
            <AddPhotos count={5} className="aspect-[4/5] sm:aspect-[5/6]" />
          )}
        </div>,
      );
    }

    // split
    const photo = photos[0];
    return frame(
      <div className="grid items-center gap-12 md:grid-cols-[1.1fr_1fr]">
        <Copy p={p} site={site} />
        {photo ? (
          <img
            src={photo.src}
            srcSet={photoSrcSet(photo.src)}
            sizes="(min-width: 768px) 45vw, 100vw"
            alt={photo.alt}
            fetchPriority="high"
            className="aspect-[4/5] w-full rounded-[var(--s-radius)] object-cover sm:aspect-[5/6]"
          />
        ) : (
          <AddPhotos count={1} className="aspect-[4/5] sm:aspect-[5/6]" />
        )}
      </div>,
    );
  },
};
