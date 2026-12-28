import { Kicker, photoSrcSet } from './shared';
import { Check, ImagePlus } from 'lucide-react';
import { useId, type CSSProperties, type ReactNode } from 'react';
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
  | 'ledger'
  | 'impact'
  | 'portrait'
  | 'halo'
  | 'care'
  | 'practice'
  | 'chooser'
  | 'table'
  | 'bakery'
  | 'stay'
  | 'feast'
  | 'ticket'
  | 'polaroid'
  | 'runway'
  | 'measure'
  | 'blueprint'
  | 'manifesto'
  | 'checklist'
  | 'reveal'
  | 'search'
  | 'lodge'
  | 'host'
  | 'coast'
  | 'picker'
  | 'reserve'
  | 'session'
  | 'trust'
  | 'showreel'
  | 'counsel'
  | 'plans'
  | 'express'
  | 'finder'
  | 'paths'
  | 'launch';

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
  /**
   * Sprint 49: the line above the chooser's links (default “Where does it hurt?”), e.g. “Shop by aisle”; Sprint 55: the
   * title of the checklist card (default “Every clean includes”); Sprint 59: the feast's line above its chips (default
   * “Planning a…”), e.g. “Join us for…”.
   */
  factsLabel?: string;
  /**
   * Sprint 134a, chooser layout: 'yes' puts a “Delivery or collect?” box with the customer's street or suburb where
   * the main button was — it opens the main link with both chosen, and checkout starts with them.
   */
  orderBox?: 'yes' | 'no';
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
  impact: 1,
  portrait: 2,
  halo: 3,
  care: 1,
  practice: 1,
  chooser: 1,
  table: 1,
  bakery: 2,
  stay: 1,
  feast: 3,
  ticket: 1,
  polaroid: 3,
  runway: 3,
  measure: 1,
  blueprint: 1,
  manifesto: 1,
  checklist: 1,
  reveal: 2,
  search: 1,
  lodge: 1,
  host: 1,
  coast: 2,
  picker: 1,
  reserve: 1,
  session: 1,
  trust: 1,
  showreel: 3,
  counsel: 1,
  plans: 1,
  express: 1,
  finder: 1,
  paths: 2,
  launch: 1,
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
/** Poster on a short laptop screen (Sprint 54): tighter spacing, so the wide photo starts on the first screen. */
const SHORT_POSTER = {
  section: '[@media(min-width:1024px)_and_(max-height:920px)]:pt-9!',
  heading: '[@media(min-width:1024px)_and_(max-height:920px)]:mt-4!',
  text: '[@media(min-width:1024px)_and_(max-height:920px)]:mt-5!',
  photo: '[@media(min-width:1024px)_and_(max-height:920px)]:mt-8!',
};

function Poster({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section
      className={`s-hero-poster px-5 pt-14 pb-16 sm:px-8 sm:pt-20 sm:pb-24 ${SHORT_POSTER.section}`}
    >
      <div className="mx-auto max-w-6xl text-center">
        <Kicker className="justify-center text-[var(--s-brand-text)]">{p.kicker}</Kicker>
        <h1
          className={`s-display s-display-xl mx-auto mt-6 max-w-5xl text-balance ${SHORT_POSTER.heading}`}
        >
          {p.heading}
        </h1>
        <p
          className={`mx-auto mt-7 max-w-2xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl ${SHORT_POSTER.text}`}
        >
          {p.text}
        </p>
        <div className="flex justify-center">
          <SignatureActions p={p} site={site} onPhoto={false} />
        </div>
        <div className={`mt-14 border border-[var(--s-border)] p-2 sm:p-3 ${SHORT_POSTER.photo}`}>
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
 * Signature — diptych (Sprint 44): two photos side by side to the edges — a texture or a face, and the product — with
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
 * Signature — panel (Sprint 44): the words on a solid block of the brand colour, a photo beside it to the edge — the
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
 * Signature — ledger (Sprint 44): for the trade — the words and a framed photo, then the business's numbers set large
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

/**
 * Signature — impact (Sprint 44): the gym's opening — a full-screen photo, the heading in huge condensed capitals
 * across the screen, and a card with the offer and the facts, like the leading boutique gyms.
 */
function Impact({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-impact relative isolate flex min-h-[640px] flex-col justify-end overflow-hidden text-white sm:min-h-[min(calc(100svh-9rem),900px)]">
      {photo ? (
        <img
          src={photo.src}
          srcSet={photoSrcSet(photo.src)}
          sizes="100vw"
          alt={photo.alt}
          fetchPriority="high"
          className="s-kenburns absolute inset-0 -z-20 size-full object-cover object-[center_30%]"
        />
      ) : (
        <AddPhotos count={1} className="absolute inset-4 -z-20 bg-neutral-800 text-white" />
      )}
      <div
        aria-hidden
        className="absolute inset-0 -z-10 bg-gradient-to-t from-black/85 via-black/35 to-black/45"
      />
      <div className="px-5 pt-40 pb-10 sm:px-8 sm:pb-14">
        <div className="mx-auto max-w-6xl">
          <Kicker className="text-white/85">{p.kicker}</Kicker>
          <h1 className="s-impact mt-5 text-balance">{p.heading}</h1>
          <div className="mt-8 grid items-end gap-8 lg:grid-cols-[1fr_auto]">
            <div className="max-w-xl">
              <p className="text-lg leading-relaxed text-pretty text-white/85 sm:text-xl">
                {p.text}
              </p>
              <SignatureActions p={p} site={site} onPhoto />
            </div>
            {p.facts.length > 0 && (
              <ul
                className="grid gap-px overflow-hidden rounded-[var(--s-radius)] border border-white/25 bg-white/20 text-sm backdrop-blur-md sm:grid-cols-3 lg:grid-cols-1"
                aria-label="Quick facts"
              >
                {p.facts.map((f, i) => (
                  <li
                    key={i}
                    className="flex items-center gap-3 bg-black/45 px-5 py-3.5 font-semibold"
                  >
                    <span aria-hidden className="size-2 bg-[var(--s-brand)]" />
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
 * Signature — portrait (Sprint 44): the coach's opening — a tall portrait with a second, smaller photo tucked against
 * it, the words beside them, and the facts as large result cards.
 */
function Portrait({ p, site, photos }: { p: HeroProps; site: SiteContext; photos: Photo[] }) {
  const [a, b] = photos;
  return (
    <section className="s-hero-portrait overflow-hidden px-5 pt-10 pb-16 sm:px-8 sm:pt-16 sm:pb-24">
      <div className="mx-auto grid max-w-6xl items-center gap-12 lg:grid-cols-[0.95fr_1.05fr] lg:gap-16">
        <div className="relative isolate order-2 mx-auto w-full max-w-[480px] lg:order-1">
          {a ? (
            <img
              src={a.src}
              srcSet={photoSrcSet(a.src)}
              sizes="(min-width: 1024px) 40vw, 90vw"
              alt={a.alt}
              fetchPriority="high"
              className="aspect-[4/5] w-full rounded-[var(--s-radius)] object-cover"
            />
          ) : (
            <AddPhotos count={2} className="aspect-[4/5] w-full" />
          )}
          {b && (
            <img
              src={b.src}
              srcSet={photoSrcSet(b.src)}
              sizes="(min-width: 1024px) 16vw, 36vw"
              alt={b.alt}
              loading="lazy"
              className="absolute -right-3 -bottom-8 aspect-square w-[38%] rounded-[var(--s-radius)] border-[6px] border-[var(--s-bg)] object-cover shadow-xl sm:-right-10"
            />
          )}
          <span
            aria-hidden
            className="absolute -top-4 -left-4 -z-10 h-1/2 w-1/2 rounded-[var(--s-radius)] bg-[var(--s-brand)]"
          />
        </div>
        <div className="order-1 lg:order-2">
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-lg mt-6 text-balance">{p.heading}</h1>
          <p className="mt-7 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
            {p.text}
          </p>
          <SignatureActions p={p} site={site} onPhoto={false} />
          {p.facts.length > 0 && (
            <ul className="mt-12 grid grid-cols-3 gap-2 sm:gap-3" aria-label="Quick facts">
              {p.facts.map((f, i) => {
                const { n, words } = figure(f.text);
                return (
                  <li
                    key={i}
                    className="rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-surface)] px-3 py-3 sm:px-5 sm:py-4"
                  >
                    {n && (
                      <span className="s-display block text-2xl text-[var(--s-brand-text)] sm:text-[1.75rem]">
                        {n}
                      </span>
                    )}
                    <span
                      className={
                        n
                          ? 'mt-1 block text-xs text-[var(--s-fg-muted)] sm:text-sm'
                          : 'font-semibold'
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
      </div>
    </section>
  );
}

/**
 * Signature — halo (Sprint 44): a studio's quiet opening — the words centred on the ground, then three photos in a
 * row, the middle one tall and rounded like a window; on phones the middle photo carries it alone.
 */
function Halo({ p, site, photos }: { p: HeroProps; site: SiteContext; photos: Photo[] }) {
  const [a, b, c] = photos;
  const img = (ph: Photo | undefined, className: string, sizes: string, first = false) =>
    ph ? (
      <img
        src={ph.src}
        srcSet={photoSrcSet(ph.src)}
        sizes={sizes}
        alt={ph.alt}
        {...(first ? { fetchPriority: 'high' as const } : { loading: 'lazy' as const })}
        className={className}
      />
    ) : null;
  return (
    <section className="s-hero-halo overflow-hidden px-5 pt-12 pb-16 sm:px-8 sm:pt-14 sm:pb-24">
      <div className="mx-auto max-w-6xl text-center">
        <Kicker className="justify-center text-[var(--s-brand-text)]">{p.kicker}</Kicker>
        <h1 className="s-display s-display-lg mx-auto mt-5 max-w-4xl text-balance">{p.heading}</h1>
        <p className="mx-auto mt-5 max-w-2xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
          {p.text}
        </p>
        <div className="flex justify-center">
          <SignatureActions p={p} site={site} onPhoto={false} />
        </div>
        <div className="mt-10 grid grid-cols-[1fr] items-end gap-4 sm:grid-cols-[1fr_1.15fr_1fr] sm:gap-6">
          <div className="hidden sm:block sm:-translate-y-14">
            {img(a, 'aspect-[4/5] w-full rounded-[var(--s-radius)] object-cover', '30vw')}
          </div>
          <div>
            {b ? (
              img(
                b,
                'aspect-[4/5] w-full rounded-t-[999px] rounded-b-[var(--s-radius)] object-cover sm:aspect-[3/4.4]',
                '(min-width: 640px) 36vw, 90vw',
                true,
              )
            ) : (
              <AddPhotos count={3} className="aspect-[4/5] w-full rounded-t-[999px]" />
            )}
          </div>
          <div className="hidden sm:block sm:translate-y-10">
            {img(c, 'aspect-[4/5] w-full rounded-[var(--s-radius)] object-cover', '30vw')}
          </div>
        </div>
        {p.facts.length > 0 && (
          <ul
            className="mt-10 flex flex-wrap justify-center gap-x-8 gap-y-3 text-[var(--s-fg-muted)]"
            aria-label="Quick facts"
          >
            {p.facts.map((f, i) => (
              <li key={i} className="flex items-center gap-3">
                <span aria-hidden className="size-1.5 rounded-full bg-[var(--s-brand)]" />
                {f.text}
              </li>
            ))}
          </ul>
        )}
      </div>
    </section>
  );
}

const heroImg = (photo: Photo | undefined, className: string, sizes: string, count = 1) =>
  photo ? (
    <img
      src={photo.src}
      srcSet={photoSrcSet(photo.src)}
      sizes={sizes}
      alt={photo.alt}
      fetchPriority="high"
      className={className}
    />
  ) : (
    <AddPhotos count={count} className={className} />
  );

/**
 * Signature — care (Sprint 44): the friendly practice's opening — words on the left; on the right a large rounded
 * photo with small reassurance cards resting on it (the rating, the next free time, medical aid), the way the best
 * modern dental and health brands open.
 */
function Care({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  const [rating, next, aid] = p.facts.map((f) => f.text);
  return (
    <section className="s-hero-care overflow-hidden px-5 pt-10 pb-16 sm:px-8 sm:pt-16 sm:pb-24">
      <div className="mx-auto grid max-w-6xl items-center gap-12 lg:grid-cols-[1fr_1.05fr] lg:gap-16">
        <div>
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-lg mt-6 text-balance">{p.heading}</h1>
          <p className="mt-6 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
            {p.text}
          </p>
          <SignatureActions p={p} site={site} onPhoto={false} />
        </div>
        <div className="relative isolate mx-auto w-full max-w-[560px] pb-6 lg:pb-0">
          {heroImg(
            photo,
            'aspect-[5/4.6] w-full rounded-[2rem] object-cover',
            '(min-width: 1024px) 46vw, 92vw',
          )}
          <span
            aria-hidden
            className="absolute -right-4 -bottom-4 -z-10 h-2/3 w-2/3 rounded-[2rem] bg-[var(--s-brand-soft)]"
          />
          {rating && (
            <p className="s-care-card absolute top-5 -left-2 flex items-center gap-2 sm:-left-8">
              <span aria-hidden className="text-[var(--s-brand-text)]">
                ★
              </span>
              {rating}
            </p>
          )}
          {next && (
            <p className="s-care-card absolute -bottom-2 left-6 grid sm:left-10">
              <span className="text-xs font-semibold tracking-wide text-[var(--s-fg-muted)] uppercase">
                Good to know
              </span>
              <span className="font-semibold">{next}</span>
            </p>
          )}
          {aid && (
            <p className="s-care-card absolute top-1/2 -right-2 hidden sm:block lg:-right-6">
              {aid}
            </p>
          )}
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — practice (Sprint 44): the family doctor's opening — a calm heading on the left, and on the right a
 * practice card: a photo, the practical facts in ruled rows, and the booking button, like a well-kept notice board.
 */
function Practice({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-practice px-5 pt-10 pb-16 sm:px-8 sm:pt-16 sm:pb-24">
      <div className="mx-auto grid max-w-6xl items-center gap-12 lg:grid-cols-[1.1fr_0.9fr] lg:gap-20">
        <div>
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-lg mt-6 text-balance">{p.heading}</h1>
          <p className="mt-6 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
            {p.text}
          </p>
          {p.secondaryLabel && (
            <a
              href={site.editing ? undefined : p.secondaryHref}
              className="s-link-arrow s-btn mt-8 inline-flex min-h-12 items-center gap-3 font-semibold text-[var(--s-fg)]"
            >
              {p.secondaryLabel}
              <span aria-hidden className="s-arrow">
                →
              </span>
            </a>
          )}
        </div>
        <div className="overflow-hidden rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-bg)] shadow-xl shadow-black/5">
          {heroImg(photo, 'aspect-[16/10] w-full object-cover', '(min-width: 1024px) 40vw, 92vw')}
          <div className="p-6 sm:p-8">
            {p.facts.length > 0 && (
              <ul className="divide-y divide-[var(--s-border)]" aria-label="Quick facts">
                {p.facts.map((f, i) => (
                  <li key={i} className="flex items-center gap-3 py-3 first:pt-0">
                    <span aria-hidden className="size-2 rounded-full bg-[var(--s-brand)]" />
                    {f.text}
                  </li>
                ))}
              </ul>
            )}
            {p.primaryLabel && (
              <a
                href={site.editing ? undefined : p.primaryHref}
                className="s-btn mt-6 flex min-h-13 items-center justify-center rounded-[var(--s-radius)] bg-[var(--s-brand)] px-8 font-semibold text-[var(--s-on-brand)] transition hover:brightness-110"
              >
                {p.primaryLabel}
              </a>
            )}
          </div>
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — chooser (Sprint 44): the physio's opening — a photo to the left edge; on the right the words and a short
 * “where does it hurt?” list (the facts), each a large link, so a visitor in pain finds their way in one tap.
 */
function Chooser({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-chooser grid lg:min-h-[min(calc(100svh-8rem),860px)] lg:grid-cols-[1fr_1fr]">
      <div className="relative min-h-[48svh] overflow-hidden lg:min-h-0">
        {heroImg(
          photo,
          'absolute inset-0 size-full object-cover',
          '(min-width: 1024px) 50vw, 100vw',
        )}
      </div>
      <div className="flex items-center px-5 py-14 sm:px-8 sm:py-20 lg:py-12 lg:pr-[max(2rem,calc((100vw-72rem)/2))] lg:pl-16">
        <div className="w-full max-w-xl">
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-lg mt-5 text-balance">{p.heading}</h1>
          <p className="mt-5 text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)]">
            {p.text}
          </p>
          {p.facts.length > 0 && (
            <nav className="mt-8" aria-label={p.factsLabel || 'Where does it hurt?'}>
              <p className="s-kicker text-[var(--s-fg-muted)]">
                {p.factsLabel || 'Where does it hurt?'}
              </p>
              <ul className="mt-3 border-t border-[var(--s-border)]">
                {p.facts.map((f, i) => (
                  <li key={i} className="border-b border-[var(--s-border)]">
                    <a
                      href={site.editing ? undefined : p.secondaryHref || '#'}
                      className="s-link-row group flex min-h-14 items-center justify-between gap-4 py-3 text-lg font-semibold"
                    >
                      {f.text}
                      <span aria-hidden className="s-arrow text-[var(--s-brand-text)]">
                        →
                      </span>
                    </a>
                  </li>
                ))}
              </ul>
            </nav>
          )}
          {p.primaryLabel && (
            <a
              href={site.editing ? undefined : p.primaryHref}
              className="s-btn mt-8 inline-flex min-h-13 items-center rounded-[var(--s-radius)] bg-[var(--s-brand)] px-8 font-semibold text-[var(--s-on-brand)] transition hover:brightness-110"
            >
              {p.primaryLabel}
            </a>
          )}
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — table (Sprint 46): the restaurant's opening — the room by night across the whole screen, the name of the
 * evening set large and centred in a fine serif, and a reservation strip beneath it: tonight's facts and the button in
 * one line, the way the best fine-dining themes open (and simpler to read on a phone, where it stacks).
 */
function Table({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-table relative isolate flex min-h-[620px] flex-col justify-end overflow-hidden text-white sm:min-h-[min(calc(100svh-5rem),920px)]">
      {heroImg(photo, 's-kenburns absolute inset-0 -z-20 size-full object-cover', '100vw')}
      <div
        aria-hidden
        className="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_center,rgb(0_0_0/0.35),rgb(0_0_0/0.75))]"
      />
      <div className="px-5 pt-40 pb-8 text-center sm:px-8 sm:pb-12">
        <Kicker className="justify-center text-white/85">{p.kicker}</Kicker>
        <h1 className="s-display s-display-xl mx-auto mt-6 max-w-5xl text-balance">{p.heading}</h1>
        <p className="mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-pretty text-white/85">
          {p.text}
        </p>
        {p.secondaryLabel && (
          <a
            href={site.editing ? undefined : p.secondaryHref}
            className="s-link-arrow s-btn mt-8 inline-flex items-center gap-3 font-semibold text-white"
          >
            {p.secondaryLabel}
            <span aria-hidden className="s-arrow">
              →
            </span>
          </a>
        )}
        <div className="mx-auto mt-12 flex max-w-5xl flex-col overflow-hidden rounded-[var(--s-radius)] border border-white/25 bg-black/40 text-left backdrop-blur-md sm:flex-row sm:items-stretch">
          {p.facts.length > 0 && (
            <ul
              className="grid flex-1 divide-y divide-white/20 sm:auto-cols-fr sm:grid-flow-col sm:divide-x sm:divide-y-0"
              aria-label="Quick facts"
            >
              {p.facts.map((f, i) => (
                <li key={i} className="px-6 py-4 font-semibold sm:py-5">
                  {f.text}
                </li>
              ))}
            </ul>
          )}
          {p.primaryLabel && (
            <a
              href={site.editing ? undefined : p.primaryHref}
              className="s-btn flex min-h-14 items-center justify-center bg-[var(--s-brand)] px-10 font-semibold text-[var(--s-on-brand)] transition hover:brightness-110"
            >
              {p.primaryLabel}
            </a>
          )}
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — bakery (Sprint 46): the café's opening — a large round photo (the cake on its plate) running off the
 * edge, a smaller one tucked beside it, a turning stamp (the first fact), and the words on the warm ground, like the
 * leading pastry-shop themes but with the practical facts a morning customer wants.
 */
function Bakery({ p, site, photos }: { p: HeroProps; site: SiteContext; photos: Photo[] }) {
  const [a, b] = photos;
  const [stamp, ...rest] = p.facts.map((f) => f.text);
  const ring = `s-ring-${useId().replace(/:/g, '')}`;
  return (
    <section className="s-hero-bakery overflow-hidden px-5 pt-8 pb-16 sm:px-8 sm:pt-12 sm:pb-24">
      <div className="mx-auto grid max-w-6xl items-center gap-10 lg:grid-cols-[1.05fr_1fr] lg:gap-14">
        <div className="relative isolate mx-auto w-full max-w-[560px] lg:order-2">
          {heroImg(
            a,
            'aspect-square w-full rounded-full object-cover shadow-2xl shadow-black/15',
            '(min-width: 1024px) 44vw, 90vw',
            2,
          )}
          {b && (
            <img
              src={b.src}
              srcSet={photoSrcSet(b.src)}
              sizes="200px"
              alt={b.alt}
              className="absolute -bottom-2 -left-2 aspect-square w-[34%] rounded-full border-[6px] border-[var(--s-bg)] object-cover sm:-left-6"
            />
          )}
          {stamp && (
            <svg
              viewBox="0 0 200 200"
              role="img"
              aria-label={stamp}
              className="s-stamp absolute -top-2 right-0 size-28 sm:right-2 sm:size-36"
            >
              <circle cx="100" cy="100" r="96" className="fill-[var(--s-brand)]" />
              <path
                id={ring}
                d="M100,100 m-68,0 a68,68 0 1,1 136,0 a68,68 0 1,1 -136,0"
                fill="none"
              />
              <text className="fill-[var(--s-on-brand)] text-[16px] font-semibold uppercase">
                <textPath href={`#${ring}`} textLength={420} lengthAdjust="spacing">
                  {`${stamp} · ${stamp} · `}
                </textPath>
              </text>
              <text
                x="100"
                y="112"
                textAnchor="middle"
                aria-hidden
                className="fill-[var(--s-on-brand)] text-[34px]"
              >
                ✦
              </text>
            </svg>
          )}
        </div>
        <div className="lg:order-1">
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-xl mt-6 text-balance">{p.heading}</h1>
          <p className="mt-6 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
            {p.text}
          </p>
          <SignatureActions p={p} site={site} onPhoto={false} />
          {rest.length > 0 && (
            <ul className="mt-10 flex flex-wrap gap-2" aria-label="Quick facts">
              {rest.map((f, i) => (
                <li
                  key={i}
                  className="rounded-full border border-[var(--s-border)] bg-[var(--s-surface)] px-4 py-2 text-sm font-semibold"
                >
                  {f}
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — stay (Sprint 46): the guesthouse's opening — a wide, calm photo with the words in its lower corner and,
 * resting on its edge, a booking bar (arrival, departure, guests, “Check availability”). The bar is a plain form that
 * opens the enquiry page with the dates filled in — no third-party booking widget, nothing loaded from elsewhere.
 */
function Stay({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-stay px-3 pt-3 pb-12 sm:px-5 sm:pt-5 sm:pb-20">
      <div className="relative isolate flex min-h-[540px] flex-col justify-end overflow-hidden rounded-[var(--s-radius)] text-white sm:min-h-[min(calc(100svh-12rem),760px)]">
        {heroImg(photo, 's-kenburns absolute inset-0 -z-20 size-full object-cover', '100vw')}
        <div
          aria-hidden
          className="absolute inset-0 -z-10 bg-gradient-to-t from-black/80 via-black/30 to-black/10"
        />
        <div className="mx-auto w-full max-w-6xl px-5 pt-32 pb-24 sm:px-8 sm:pb-28">
          <Kicker className="text-white/85">{p.kicker}</Kicker>
          <h1 className="s-display s-display-xl mt-5 max-w-4xl text-balance">{p.heading}</h1>
          <p className="mt-5 max-w-xl text-lg leading-relaxed text-pretty text-white/85">
            {p.text}
          </p>
          {p.facts.length > 0 && (
            <ul
              className="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm font-semibold"
              aria-label="Quick facts"
            >
              {p.facts.map((f, i) => (
                <li key={i} className="flex items-center gap-2">
                  <span aria-hidden className="size-1.5 rounded-full bg-white" />
                  {f.text}
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>
      <DatesForm
        p={p}
        site={site}
        className="relative z-10 mx-auto -mt-16 max-w-5xl rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-bg)] p-4 shadow-2xl shadow-black/15 sm:mx-6 sm:p-5 lg:mx-auto"
      />
    </section>
  );
}

/**
 * The dates form every stay layout shares (Sprint 133a): arrival, departure, guests and the main button. A plain GET form
 * to the enquiry page, which reads the dates — no third-party booking widget, nothing loaded from elsewhere.
 * `compact` lays it out as one rounded row (the host layout); otherwise it is a bar that stacks on phones.
 */
function DatesForm({
  p,
  site,
  className,
  compact = false,
}: {
  p: HeroProps;
  site: SiteContext;
  className: string;
  compact?: boolean;
}) {
  const field =
    'min-h-12 w-full rounded-[calc(var(--s-radius)*0.6)] border border-[var(--s-border)] bg-[var(--s-bg)] px-3 text-[var(--s-fg)]';
  const label =
    'grid gap-1.5 text-xs font-semibold tracking-wide text-[var(--s-fg-muted)] uppercase';
  return (
    <form
      method="get"
      action={site.editing ? undefined : p.primaryHref}
      aria-label="Check availability"
      className={`grid grid-cols-2 gap-3 text-[var(--s-fg)] ${compact ? '' : 'lg:grid-cols-[1fr_1fr_0.8fr_auto] lg:items-end'} ${className}`}
    >
      <label className={label}>
        Arrive
        <input type="date" name="arrive" className={field} disabled={site.editing} />
      </label>
      <label className={label}>
        Leave
        <input type="date" name="leave" className={field} disabled={site.editing} />
      </label>
      <label className={`${label} col-span-2 sm:col-span-1`}>
        Guests
        <select name="guests" className={field} defaultValue="2" disabled={site.editing}>
          {['1', '2', '3', '4', '5', '6+'].map((g) => (
            <option key={g} value={g}>
              {g}
            </option>
          ))}
        </select>
      </label>
      <button
        type="submit"
        disabled={site.editing}
        className={`s-btn col-span-2 min-h-12 self-end rounded-[calc(var(--s-radius)*0.6)] bg-[var(--s-brand)] px-7 font-semibold text-[var(--s-on-brand)] transition hover:brightness-110 sm:col-span-1`}
      >
        {p.primaryLabel || 'Check availability'}
      </button>
      {p.secondaryLabel && (
        <a
          href={site.editing ? undefined : p.secondaryHref}
          className={`col-span-2 text-sm font-semibold text-[var(--s-brand-text)] underline-offset-4 hover:underline ${compact ? '' : 'lg:col-span-4'}`}
        >
          {p.secondaryLabel} →
        </a>
      )}
    </form>
  );
}

/**
 * “Find a table” (Sprint 133c): the restaurant's date and party size, opening the booking page with both chosen
 * (?date=&guests=). A plain GET form — the table booking itself shows the free times.
 */
function TableForm({ p, site, className }: { p: HeroProps; site: SiteContext; className: string }) {
  const field =
    'min-h-12 w-full rounded-[calc(var(--s-radius)*0.6)] border border-[var(--s-border)] bg-[var(--s-bg)] px-3 text-[var(--s-fg)]';
  const label =
    'grid gap-1.5 text-xs font-semibold tracking-wide text-[var(--s-fg-muted)] uppercase';
  return (
    <form
      method="get"
      action={site.editing ? undefined : p.primaryHref}
      aria-label="Find a table"
      className={`grid grid-cols-2 gap-3 text-[var(--s-fg)] sm:grid-cols-[1fr_0.8fr_auto] sm:items-end ${className}`}
    >
      <label className={label}>
        Date
        <input type="date" name="date" className={field} disabled={site.editing} />
      </label>
      <label className={label}>
        Guests
        <select name="guests" className={field} defaultValue="2" disabled={site.editing}>
          {['1', '2', '3', '4', '5', '6', '7', '8'].map((g) => (
            <option key={g} value={g}>
              {g}
            </option>
          ))}
        </select>
      </label>
      <button
        type="submit"
        disabled={site.editing}
        className="s-btn col-span-2 min-h-12 rounded-[calc(var(--s-radius)*0.6)] bg-[var(--s-brand)] px-7 font-semibold text-[var(--s-on-brand)] transition hover:brightness-110 sm:col-span-1"
      >
        {p.primaryLabel || 'Find a table'}
      </button>
    </form>
  );
}

/** Reassurance under a stay's opening (Sprint 133a): free cancellation, the reserve, the airport — each with a tick. */
function Reassurance({ facts, onPhoto = false }: { facts: { text: string }[]; onPhoto?: boolean }) {
  if (facts.length === 0) return null;
  return (
    <ul
      aria-label="Good to know"
      className={`mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm font-medium ${onPhoto ? 'text-white/90' : 'text-[var(--s-fg-muted)]'}`}
    >
      {facts.map((f, i) => (
        <li key={i} className="flex items-center gap-2">
          <Check
            aria-hidden
            className={`size-4 shrink-0 ${onPhoto ? 'text-white' : 'text-[var(--s-brand-text)]'}`}
          />
          {f.text}
        </li>
      ))}
    </ul>
  );
}

/**
 * Signature — lodge (Sprint 133a): the game lodge's opening — the reserve across the whole screen, the promise in large
 * type at its foot, and the dates bar straight under the words (not floating below the photo), so a guest sees the view
 * and the way to book in the same glance. Reassurance — cancellation, the reserve, the airstrip — sits beneath.
 */
function Lodge({
  p,
  site,
  photo,
  table = false,
}: {
  p: HeroProps;
  site: SiteContext;
  photo?: Photo;
  table?: boolean;
}) {
  return (
    <section className="s-hero-lodge relative isolate flex min-h-[720px] flex-col justify-end overflow-hidden text-white sm:min-h-[min(100svh,920px)]">
      {heroImg(photo, 's-kenburns absolute inset-0 -z-20 size-full object-cover', '100vw')}
      <div
        aria-hidden
        className="absolute inset-0 -z-10 bg-gradient-to-b from-black/55 via-black/10 to-black/85"
      />
      {/* A shade from the left, so the words stay readable whatever is in the middle of the photo. */}
      <div
        aria-hidden
        className="absolute inset-0 -z-10 bg-gradient-to-r from-black/60 via-black/25 to-transparent"
      />
      <div className="mx-auto w-full max-w-6xl px-5 pt-36 pb-12 sm:px-8 sm:pb-16">
        <Kicker className="text-white/85">{p.kicker}</Kicker>
        <h1 className="s-display s-display-xl mt-5 max-w-4xl text-balance">{p.heading}</h1>
        <p className="mt-5 max-w-xl text-lg leading-relaxed text-pretty text-white/85">{p.text}</p>
        {table ? (
          <TableForm
            p={p}
            site={site}
            className="mt-9 max-w-2xl rounded-[var(--s-radius)] bg-[var(--s-bg)]/95 p-3 shadow-2xl shadow-black/40 backdrop-blur sm:p-4"
          />
        ) : (
          <DatesForm
            p={p}
            site={site}
            className="mt-9 max-w-4xl rounded-[var(--s-radius)] bg-[var(--s-bg)]/95 p-3 shadow-2xl shadow-black/40 backdrop-blur sm:p-4 [&_a]:hidden"
          />
        )}
        <Reassurance facts={p.facts} onPhoto />
      </div>
    </section>
  );
}

/**
 * Signature — host (Sprint 133a): the small guest house's opening — the words, a short dates form and reassurance on the
 * left; a tall, softly rounded photo of the house on the right. Calm and personal, the way the best independent
 * guest houses open: it reads as a home, not a hotel chain.
 */
function Host({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-host overflow-hidden px-5 pt-10 pb-16 sm:px-8 sm:pt-16 sm:pb-24">
      <div className="mx-auto grid max-w-6xl items-center gap-10 lg:grid-cols-[1fr_1fr] lg:gap-16">
        <div>
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-xl mt-5 text-balance">{p.heading}</h1>
          <p className="mt-5 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)]">
            {p.text}
          </p>
          <DatesForm
            p={p}
            site={site}
            compact
            className="mt-8 max-w-xl rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-surface)] p-4 shadow-xl shadow-black/5"
          />
          <Reassurance facts={p.facts} />
        </div>
        <div className="relative order-first lg:order-none">
          {heroImg(
            photo,
            'aspect-[4/3] w-full rounded-[calc(var(--s-radius)*2)] object-cover shadow-2xl shadow-black/15 lg:aspect-[4/5]',
            '(min-width: 1024px) 50vw, 100vw',
          )}
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — coast (Sprint 133a): the self-catering stay's opening — words and a booking card on a calm ground, two
 * photos beside them (the view and the unit), so guests see the sea and the room before they choose dates.
 */
function Coast({ p, site, photos }: { p: HeroProps; site: SiteContext; photos: Photo[] }) {
  const [view, unit] = photos;
  return (
    <section className="s-hero-coast overflow-hidden bg-[var(--s-surface)] px-5 pt-10 pb-16 sm:px-8 sm:pt-16 sm:pb-24">
      <div className="mx-auto grid max-w-6xl items-center gap-10 lg:grid-cols-[1.05fr_1fr] lg:gap-14">
        <div>
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-xl mt-5 text-balance">{p.heading}</h1>
          <p className="mt-5 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)]">
            {p.text}
          </p>
          <DatesForm
            p={p}
            site={site}
            compact
            className="mt-8 max-w-xl rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-bg)] p-4 shadow-xl shadow-black/5 sm:p-5"
          />
          <Reassurance facts={p.facts} />
        </div>
        <div className="grid grid-cols-[1.4fr_1fr] gap-3 sm:gap-4">
          {heroImg(
            view,
            'aspect-[3/4] w-full rounded-[calc(var(--s-radius)*1.5)] object-cover',
            '(min-width: 1024px) 30vw, 60vw',
            2,
          )}
          {unit ? (
            <img
              src={unit.src}
              srcSet={photoSrcSet(unit.src)}
              sizes="(min-width: 1024px) 20vw, 40vw"
              alt={unit.alt}
              className="mt-12 aspect-[3/4] w-full rounded-[calc(var(--s-radius)*1.5)] object-cover"
            />
          ) : (
            <span />
          )}
        </div>
      </div>
    </section>
  );
}

/** A link to the enquiry form with the occasion chosen, e.g. /quote?service=Wedding (the form's prefill reads it). */
const withService = (href: string, service: string) =>
  `${href}${href.includes('?') ? '&' : '?'}service=${encodeURIComponent(service)}`;

/**
 * Signature — picker (Sprint 133b): the salon's opening — the promise on the left with a card asking “What are you
 * booking?”: each choice (the facts) opens the booking with that service chosen; a tall portrait on the right. The
 * client starts booking from the first screen instead of hunting for the price list.
 */
/**
 * Signature — session (Sprint 135a): the coach's opening — an editorial heading and “What would you like help with?”
 * goals (the facts) that open booking with that session chosen; beside it a portrait in an offset frame with a note
 * card for the second link (“Start with a free 20-minute call →”).
 */
function Session({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-session overflow-hidden px-5 pt-10 pb-20 sm:px-8 sm:pt-16 sm:pb-28">
      <div className="mx-auto grid max-w-6xl items-center gap-14 lg:grid-cols-[1.15fr_0.85fr] lg:gap-16">
        <div>
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-xl mt-6 text-balance">{p.heading}</h1>
          <p className="mt-6 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
            {p.text}
          </p>
          {p.facts.length > 0 && (
            <nav className="mt-9" aria-label={p.factsLabel || 'What would you like help with?'}>
              <p className="text-sm font-semibold">
                {p.factsLabel || 'What would you like help with?'}
              </p>
              <ul className="mt-3 grid gap-2 sm:grid-cols-2">
                {p.facts.map((f, i) => (
                  <li key={i}>
                    <a
                      href={site.editing ? undefined : withService(p.primaryHref, f.text)}
                      className="group flex min-h-13 items-center justify-between gap-3 rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-bg)] px-5 font-semibold transition hover:border-[var(--s-brand)] hover:bg-[var(--s-brand-softer)]"
                    >
                      {f.text}
                      <span
                        aria-hidden
                        className="text-[var(--s-brand-text)] transition group-hover:translate-x-1"
                      >
                        →
                      </span>
                    </a>
                  </li>
                ))}
              </ul>
            </nav>
          )}
          {p.primaryLabel && (
            <a
              href={site.editing ? undefined : p.primaryHref}
              className="s-btn mt-8 inline-flex min-h-13 items-center rounded-[var(--s-radius)] bg-[var(--s-brand)] px-8 font-semibold text-[var(--s-on-brand)] hover:brightness-110"
            >
              {p.primaryLabel}
            </a>
          )}
        </div>
        <div className="relative isolate mx-auto w-full max-w-[440px]">
          <span
            aria-hidden
            className="absolute inset-0 -z-10 translate-x-4 translate-y-4 rounded-[calc(var(--s-radius)*1.6)] border-2 border-[var(--s-brand)] sm:translate-x-6 sm:translate-y-6"
          />
          {heroImg(
            photo,
            'aspect-[4/5] w-full rounded-[calc(var(--s-radius)*1.6)] object-cover',
            '(min-width: 1024px) 36vw, 90vw',
          )}
          {p.secondaryLabel && (
            <a
              href={site.editing ? undefined : p.secondaryHref}
              className="s-care-card absolute -bottom-8 left-4 flex max-w-[85%] items-center gap-3 font-semibold sm:-left-10"
            >
              <span aria-hidden className="size-2.5 shrink-0 rounded-full bg-[var(--s-brand)]" />
              {p.secondaryLabel}
              <span aria-hidden>→</span>
            </a>
          )}
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — trust (Sprint 135a): the advisory practice's opening — a calm band in the brand colour with the promise
 * on the left, a photo rising from its foot on the right, and the credentials (the facts) in a ruled row beneath —
 * the quiet confidence of a private bank rather than a sales page.
 */
const TRUST_COLS: Record<number, string> = {
  2: 'sm:grid-cols-2',
  3: 'sm:grid-cols-3',
  4: 'sm:grid-cols-2 lg:grid-cols-4',
};

function Trust({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  const rule = 'border-[color-mix(in_srgb,var(--s-on-brand)_28%,transparent)]';
  return (
    <section className="s-hero-trust bg-[var(--s-brand)] px-5 pt-12 text-[var(--s-on-brand)] sm:px-8 sm:pt-20">
      <div className="mx-auto grid max-w-6xl items-end gap-12 lg:grid-cols-[1.1fr_0.9fr] lg:gap-16">
        <div className="pb-4 lg:pb-20">
          <Kicker>{p.kicker}</Kicker>
          <h1 className="s-display s-display-lg mt-6 text-balance">{p.heading}</h1>
          <p className="mt-6 max-w-xl text-lg leading-relaxed text-pretty sm:text-xl">{p.text}</p>
          <div className="mt-10 flex flex-wrap items-center gap-x-8 gap-y-4">
            {p.primaryLabel && (
              <a
                href={site.editing ? undefined : p.primaryHref}
                className="s-btn inline-flex min-h-13 items-center rounded-[var(--s-radius)] bg-[var(--s-on-brand)] px-8 font-semibold text-[var(--s-brand)] hover:brightness-95"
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
        </div>
        <div className="mx-auto w-full max-w-[480px]">
          {heroImg(
            photo,
            'aspect-[4/4.6] w-full rounded-t-[calc(var(--s-radius)*1.4)] object-cover object-top',
            '(min-width: 1024px) 40vw, 92vw',
          )}
        </div>
      </div>
      {p.facts.length > 0 && (
        <ul
          aria-label="Why clients trust us"
          className={`mx-auto grid max-w-6xl border-t ${rule} ${TRUST_COLS[Math.min(p.facts.length, 4)] ?? ''}`}
        >
          {p.facts.map((f, i) => (
            <li
              key={i}
              className={`flex items-center gap-3 py-5 text-sm font-semibold sm:px-5 sm:first:pl-0 ${i > 0 ? `border-t sm:border-t-0 sm:border-l ${rule}` : ''}`}
            >
              <span
                aria-hidden
                className="grid size-6 shrink-0 place-items-center rounded-full border border-current text-xs"
              >
                ✓
              </span>
              {f.text}
            </li>
          ))}
        </ul>
      )}
    </section>
  );
}

/**
 * Signature — showreel (Sprint 135a): the agency's opening — a huge, tight heading across the page, the promise and
 * the buttons beneath it, then three work photos in a staggered row, each captioned (the facts: “Brand · Mzansi Eats”).
 */
function Showreel({ p, site, photos }: { p: HeroProps; site: SiteContext; photos: Photo[] }) {
  const tiles = [0, 1, 2];
  const shape = [
    'aspect-[4/3] col-span-2 lg:col-span-1',
    'aspect-[4/5] lg:mt-16',
    'aspect-[4/5] lg:-mt-8',
  ];
  return (
    <section className="s-hero-showreel overflow-hidden px-5 pt-10 pb-16 sm:px-8 sm:pt-16 sm:pb-24">
      <div className="mx-auto max-w-7xl">
        <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
        <h1
          className="s-display mt-6 max-w-6xl leading-[0.94] tracking-[-0.04em] text-balance"
          style={{ fontSize: 'clamp(2.75rem, 8.5vw, 8rem)' }}
        >
          {p.heading}
        </h1>
        <div className="mt-8 grid items-end gap-6 lg:grid-cols-[1fr_auto] lg:gap-12">
          <p className="max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
            {p.text}
          </p>
          <div className="-mt-10 lg:mt-0">
            <SignatureActions p={p} site={site} onPhoto={false} />
          </div>
        </div>
        <ul
          className="mt-12 grid grid-cols-2 gap-3 sm:gap-5 lg:mt-16 lg:grid-cols-[1.35fr_1fr_1fr]"
          aria-label="Recent work"
        >
          {tiles.map((i) => (
            <li
              key={i}
              className={`relative overflow-hidden rounded-[var(--s-radius)] ${shape[i]}`}
            >
              {heroImg(
                photos[i],
                'absolute inset-0 size-full object-cover',
                '(min-width: 1024px) 33vw, 50vw',
                3,
              )}
              {p.facts[i]?.text && (
                <span className="absolute bottom-3 left-3 max-w-[90%] rounded-full bg-[var(--s-bg)] px-3 py-1.5 text-xs font-semibold text-[var(--s-fg)] sm:text-sm">
                  {p.facts[i]?.text}
                </span>
              )}
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}

/**
 * Signature — counsel (Sprint 135b): the law firm's opening — a panel in the brand colour holding the promise and a
 * numbered index of matters (the facts: “Family & divorce”, “Property & transfers”…), each opening the consultation
 * booking with that matter chosen; beside it a full-height photo. Formal without scales or columns.
 */
function Counsel({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  const rule = 'border-[color-mix(in_srgb,var(--s-on-brand)_25%,transparent)]';
  return (
    <section className="s-hero-counsel grid bg-[var(--s-brand)] text-[var(--s-on-brand)] lg:grid-cols-2">
      <div className="relative min-h-[300px] lg:order-2 lg:min-h-[680px]">
        {heroImg(
          photo,
          'absolute inset-0 size-full object-cover object-top',
          '(min-width: 1024px) 50vw, 100vw',
        )}
      </div>
      <div className="px-5 py-12 sm:px-10 sm:py-16 lg:px-16 lg:py-20">
        <Kicker>{p.kicker}</Kicker>
        <h1 className="s-display s-display-lg mt-6 text-balance">{p.heading}</h1>
        <p className="mt-6 max-w-xl text-lg leading-relaxed text-pretty">{p.text}</p>
        {p.facts.length > 0 && (
          <nav className="mt-10" aria-label={p.factsLabel || 'What do you need help with?'}>
            <p className="s-kicker">{p.factsLabel || 'What do you need help with?'}</p>
            <ol className={`mt-3 border-t ${rule}`}>
              {p.facts.map((f, i) => (
                <li key={i} className={`border-b ${rule}`}>
                  <a
                    href={site.editing ? undefined : withService(p.primaryHref, f.text)}
                    className="group flex min-h-13 items-center gap-5 py-3 font-semibold"
                  >
                    <span
                      aria-hidden
                      className="w-7 font-[family-name:var(--s-font-display)] text-sm tabular-nums"
                    >
                      {String(i + 1).padStart(2, '0')}
                    </span>
                    <span className="flex-1">{f.text}</span>
                    <span aria-hidden className="transition group-hover:translate-x-1">
                      →
                    </span>
                  </a>
                </li>
              ))}
            </ol>
          </nav>
        )}
        <div className="mt-10 flex flex-wrap items-center gap-x-8 gap-y-4">
          {p.primaryLabel && (
            <a
              href={site.editing ? undefined : p.primaryHref}
              className="s-btn inline-flex min-h-13 items-center rounded-[var(--s-radius)] bg-[var(--s-on-brand)] px-8 font-semibold text-[var(--s-brand)] hover:brightness-95"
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
      </div>
    </section>
  );
}

/**
 * Signature — plans (Sprint 135b): the accounting practice's opening — a centred heading, then three large “I need…”
 * choices (the facts: “Personal tax”, “Sole trader”, “Small company”) that open the packages or booking with that
 * choice, and a wide photo beneath. Feels like choosing a plan, not reading a brochure.
 */
function Plans({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-plans px-5 pt-12 pb-16 sm:px-8 sm:pt-20 sm:pb-24">
      <div className="mx-auto max-w-6xl text-center">
        <Kicker className="justify-center text-[var(--s-brand-text)]">{p.kicker}</Kicker>
        <h1 className="s-display s-display-lg mx-auto mt-6 max-w-4xl text-balance">{p.heading}</h1>
        <p className="mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
          {p.text}
        </p>
        {p.facts.length > 0 && (
          <nav className="mt-10" aria-label={p.factsLabel || 'What do you need?'}>
            <p className="text-sm font-semibold">{p.factsLabel || 'What do you need?'}</p>
            <ul className="mt-4 grid gap-3 text-left sm:grid-cols-3">
              {p.facts.slice(0, 3).map((f, i) => (
                <li key={i}>
                  <a
                    href={site.editing ? undefined : withService(p.primaryHref, f.text)}
                    className="group flex h-full min-h-24 flex-col justify-between gap-4 rounded-[var(--s-radius)] border-2 border-[var(--s-border)] bg-[var(--s-bg)] p-5 transition hover:border-[var(--s-brand)] sm:p-6"
                  >
                    <span className="text-xs font-semibold tracking-wide text-[var(--s-brand-text)] uppercase">
                      I need
                    </span>
                    <span className="flex items-end justify-between gap-3 text-xl font-semibold">
                      {f.text}
                      <span
                        aria-hidden
                        className="grid size-9 shrink-0 place-items-center rounded-full bg-[var(--s-brand)] text-base text-[var(--s-on-brand)] transition group-hover:translate-x-1"
                      >
                        →
                      </span>
                    </span>
                  </a>
                </li>
              ))}
            </ul>
          </nav>
        )}
        {p.secondaryLabel && (
          <a
            href={site.editing ? undefined : p.secondaryHref}
            className="s-link-arrow s-btn mt-8 inline-flex min-h-12 items-center gap-3 font-semibold text-[var(--s-fg)]"
          >
            {p.secondaryLabel}
            <span aria-hidden className="s-arrow">
              →
            </span>
          </a>
        )}
        <div className="mt-12">
          {heroImg(
            photo,
            'aspect-[16/9] w-full rounded-[calc(var(--s-radius)*1.5)] object-cover sm:aspect-[21/8]',
            '(min-width: 1152px) 1152px, 100vw',
          )}
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — express (Sprint 135b): the registration service's opening — the promise and buttons beside a photo, and
 * three numbered steps across the foot (the facts: “Choose your service”, “Send your documents”, “Done in 3 days”),
 * joined by a line — so the visitor sees how quick it is before reading anything else.
 */
function Express({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-express overflow-hidden px-5 pt-10 pb-14 sm:px-8 sm:pt-16 sm:pb-20">
      <div className="mx-auto max-w-6xl">
        <div className="grid items-center gap-10 lg:grid-cols-[1.1fr_0.9fr] lg:gap-16">
          <div>
            <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
            <h1 className="s-display s-display-lg mt-6 text-balance">{p.heading}</h1>
            <p className="mt-6 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
              {p.text}
            </p>
            <SignatureActions p={p} site={site} onPhoto={false} />
          </div>
          <div className="relative">
            <span
              aria-hidden
              className="absolute -top-4 -right-4 -z-10 h-3/4 w-3/4 rounded-[calc(var(--s-radius)*1.5)] bg-[var(--s-brand-soft)]"
            />
            {heroImg(
              photo,
              'aspect-[5/4] w-full rounded-[calc(var(--s-radius)*1.5)] object-cover',
              '(min-width: 1024px) 42vw, 92vw',
            )}
          </div>
        </div>
        {p.facts.length > 0 && (
          <ol
            aria-label={p.factsLabel || 'How it works'}
            className="relative mt-12 grid gap-6 rounded-[calc(var(--s-radius)*1.5)] border border-[var(--s-border)] bg-[var(--s-surface)] p-6 sm:grid-cols-3 sm:p-8"
          >
            {p.facts.slice(0, 3).map((f, i) => (
              <li key={i} className="relative flex items-center gap-4 sm:flex-col sm:items-start">
                <span className="grid size-11 shrink-0 place-items-center rounded-full bg-[var(--s-brand)] font-bold text-[var(--s-on-brand)]">
                  {i + 1}
                </span>
                {i < Math.min(p.facts.length, 3) - 1 && (
                  <span
                    aria-hidden
                    className="absolute top-[22px] left-14 hidden h-0.5 w-[calc(100%-3rem)] bg-[var(--s-border)] sm:block"
                  />
                )}
                <span className="font-semibold sm:text-lg">{f.text}</span>
              </li>
            ))}
          </ol>
        )}
      </div>
    </section>
  );
}

/**
 * Signature — finder (Sprint 135c): the estate agency's opening — the promise and a search card (buy or rent, area,
 * bedrooms, budget) on the left that opens the listings with them chosen, a “Selling?” link to the valuation, and a
 * tall photo on the right with the facts as chips (“Just sold in Lonehill”, “Agents who live here”).
 */
function Finder({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  const field =
    'min-h-12 w-full rounded-[calc(var(--s-radius)*0.6)] border border-[var(--s-border)] bg-[var(--s-bg)] px-3 text-[var(--s-fg)]';
  const label =
    'grid gap-1.5 text-xs font-semibold tracking-wide text-[var(--s-fg-muted)] uppercase';
  const id = useId();
  return (
    <section className="s-hero-finder overflow-hidden px-5 pt-10 pb-16 sm:px-8 sm:pt-14 sm:pb-24">
      <div className="mx-auto grid max-w-6xl items-center gap-12 lg:grid-cols-[1.05fr_0.95fr] lg:gap-14">
        <div>
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-lg mt-6 text-balance">{p.heading}</h1>
          <p className="mt-5 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)]">
            {p.text}
          </p>
          <form
            method="get"
            action={site.editing ? undefined : p.primaryHref}
            aria-label="Search properties"
            className="mt-8 grid gap-3 rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-surface)] p-4 shadow-xl shadow-black/5 sm:grid-cols-3 sm:p-5"
          >
            <fieldset className="sm:col-span-3">
              <legend className="sr-only">I want to</legend>
              <div className="grid grid-cols-2 gap-2">
                {['Buy', 'Rent'].map((d, i) => (
                  <label key={d} className="relative">
                    <input
                      type="radio"
                      name="deal"
                      value={d}
                      defaultChecked={i === 0}
                      disabled={site.editing}
                      className="peer sr-only"
                      id={`${id}-${d}`}
                    />
                    <span className="grid min-h-11 place-items-center rounded-[calc(var(--s-radius)*0.6)] border border-[var(--s-border)] font-semibold peer-checked:border-[var(--s-brand)] peer-checked:bg-[var(--s-brand)] peer-checked:text-[var(--s-on-brand)] peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[var(--s-brand)]">
                      {d}
                    </span>
                  </label>
                ))}
              </div>
            </fieldset>
            <label className={label}>
              Area
              <input
                type="text"
                name="area"
                placeholder="e.g. Lonehill"
                className={field}
                disabled={site.editing}
              />
            </label>
            <label className={label}>
              Bedrooms
              <select name="beds" className={field} defaultValue="" disabled={site.editing}>
                <option value="">Any</option>
                {['1+', '2+', '3+', '4+'].map((b) => (
                  <option key={b} value={b}>
                    {b}
                  </option>
                ))}
              </select>
            </label>
            <label className={label}>
              Budget
              <select name="budget" className={field} defaultValue="" disabled={site.editing}>
                <option value="">Any</option>
                {['R1.5m', 'R2.5m', 'R4m', 'R6m+'].map((b) => (
                  <option key={b} value={b}>
                    Up to {b}
                  </option>
                ))}
              </select>
            </label>
            <button
              type="submit"
              disabled={site.editing}
              className="s-btn min-h-12 rounded-[calc(var(--s-radius)*0.6)] bg-[var(--s-brand)] px-6 font-semibold text-[var(--s-on-brand)] sm:col-span-3"
            >
              {p.primaryLabel || 'Search homes'}
            </button>
          </form>
          {p.secondaryLabel && (
            <a
              href={site.editing ? undefined : p.secondaryHref}
              className="s-link-arrow s-btn mt-5 inline-flex min-h-12 items-center gap-3 font-semibold text-[var(--s-fg)]"
            >
              {p.secondaryLabel}
              <span aria-hidden className="s-arrow">
                →
              </span>
            </a>
          )}
        </div>
        <div className="relative mx-auto w-full max-w-[520px]">
          {heroImg(
            photo,
            'aspect-[4/5] w-full rounded-[calc(var(--s-radius)*1.6)] object-cover',
            '(min-width: 1024px) 42vw, 92vw',
          )}
          {p.facts[0]?.text && (
            <p className="s-care-card absolute top-5 -left-3 sm:-left-8">{p.facts[0]?.text}</p>
          )}
          {p.facts[1]?.text && (
            <p className="s-care-card absolute -right-3 bottom-6 sm:-right-6">{p.facts[1]?.text}</p>
          )}
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — paths (Sprint 135c): the rental agency's opening — the promise, then two big photo cards side by side:
 * the main button (“I'm a landlord”) and the second link (“I'm looking to rent”), each a door into its own journey;
 * the facts sit beneath as reassurance.
 */
function Paths({ p, site, photos }: { p: HeroProps; site: SiteContext; photos: Photo[] }) {
  const doors = [
    { label: p.primaryLabel, href: p.primaryHref, photo: photos[0] },
    { label: p.secondaryLabel, href: p.secondaryHref, photo: photos[1] },
  ].filter((d) => d.label);
  return (
    <section className="s-hero-paths px-5 pt-10 pb-16 sm:px-8 sm:pt-16 sm:pb-24">
      <div className="mx-auto max-w-6xl">
        <div className="max-w-3xl">
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-lg mt-6 text-balance">{p.heading}</h1>
          <p className="mt-5 max-w-2xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
            {p.text}
          </p>
        </div>
        <ul className="mt-10 grid gap-4 sm:grid-cols-2 sm:gap-6">
          {doors.map((d, i) => (
            <li key={i}>
              <a
                href={site.editing ? undefined : d.href}
                className="group relative block overflow-hidden rounded-[calc(var(--s-radius)*1.5)]"
              >
                {heroImg(
                  d.photo,
                  'aspect-[4/3] w-full object-cover transition duration-500 group-hover:scale-[1.03]',
                  '(min-width: 640px) 46vw, 92vw',
                  2,
                )}
                <span
                  aria-hidden
                  className="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"
                />
                <span className="absolute inset-x-0 bottom-0 flex items-end justify-between gap-4 p-6 text-white sm:p-8">
                  <span className="font-[family-name:var(--s-font-display)] text-2xl font-semibold sm:text-3xl">
                    {d.label}
                  </span>
                  <span
                    aria-hidden
                    className="grid size-12 shrink-0 place-items-center rounded-full bg-white text-xl text-neutral-950 transition group-hover:translate-x-1"
                  >
                    →
                  </span>
                </span>
              </a>
            </li>
          ))}
        </ul>
        {p.facts.length > 0 && (
          <ul
            aria-label="Quick facts"
            className="mt-8 flex flex-wrap gap-x-8 gap-y-3 text-sm font-semibold"
          >
            {p.facts.map((f, i) => (
              <li key={i} className="flex items-center gap-2">
                <span aria-hidden className="text-[var(--s-brand-text)]">
                  ✓
                </span>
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
 * Signature — launch (Sprint 135c): the new development's opening — the name and promise over a wide photo, the
 * buttons, and beneath it a row of tiles for each unit type (the facts: “Studios”, “1-bedroom”…) that open the units
 * page with that type chosen — like a launch brochure's cover.
 */
function Launch({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-launch px-3 pt-3 pb-14 sm:px-5 sm:pt-5 sm:pb-20">
      <div className="relative isolate overflow-hidden rounded-[calc(var(--s-radius)*1.5)] text-white">
        {heroImg(photo, 'absolute inset-0 -z-20 size-full object-cover', '100vw')}
        <div
          aria-hidden
          className="absolute inset-0 -z-10 bg-gradient-to-t from-black/80 via-black/35 to-black/10"
        />
        <div className="mx-auto flex min-h-[520px] max-w-6xl flex-col justify-end px-5 pt-24 pb-12 sm:min-h-[min(calc(100svh-12rem),680px)] sm:px-8 sm:pb-16">
          <Kicker className="text-white">{p.kicker}</Kicker>
          <h1 className="s-display s-display-xl mt-5 max-w-4xl text-balance">{p.heading}</h1>
          <p className="mt-5 max-w-2xl text-lg leading-relaxed text-pretty sm:text-xl">{p.text}</p>
          <SignatureActions p={p} site={site} onPhoto />
        </div>
      </div>
      {p.facts.length > 0 && (
        <nav
          aria-label={p.factsLabel || 'Choose a unit'}
          className="relative z-10 mx-auto -mt-8 max-w-5xl px-2 sm:px-6"
        >
          <ul
            className={`grid gap-2 rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-bg)] p-2 shadow-2xl shadow-black/10 sm:gap-3 sm:p-3 ${LAUNCH_COLS[Math.min(p.facts.length, 4)] ?? ''}`}
          >
            {p.facts.map((f, i) => (
              <li key={i}>
                <a
                  href={site.editing ? undefined : withService(p.primaryHref, f.text)}
                  className="group flex min-h-16 items-center justify-between gap-3 rounded-[calc(var(--s-radius)*0.7)] px-4 py-3 transition hover:bg-[var(--s-brand-softer)]"
                >
                  <span className="grid">
                    <span className="font-semibold">{f.text}</span>
                    <span className="text-xs text-[var(--s-fg-muted)]">
                      {p.factsLabel || 'See plans & prices'}
                    </span>
                  </span>
                  <span
                    aria-hidden
                    className="text-[var(--s-brand-text)] transition group-hover:translate-x-1"
                  >
                    →
                  </span>
                </a>
              </li>
            ))}
          </ul>
        </nav>
      )}
    </section>
  );
}

const LAUNCH_COLS: Record<number, string> = {
  2: 'grid-cols-2',
  3: 'grid-cols-2 sm:grid-cols-3',
  4: 'grid-cols-2 lg:grid-cols-4',
};

/**
 * “Delivery or collect?” (Sprint 134a): the takeaway's first question, with the street or suburb, opening the menu
 * (?mode=&address=) — a plain GET form; checkout starts with both chosen.
 */
function OrderBox({ p, site }: { p: HeroProps; site: SiteContext }) {
  const pill =
    'flex min-h-11 cursor-pointer items-center justify-center rounded-full border border-[var(--s-border)] bg-[var(--s-bg)] px-4 text-sm font-semibold has-[:checked]:border-[var(--s-fg)] has-[:checked]:bg-[var(--s-fg)] has-[:checked]:text-[var(--s-bg)] has-[:focus-visible]:outline-2';
  return (
    <form
      method="get"
      action={site.editing ? undefined : p.primaryHref}
      aria-label="Start your order"
      className="mt-5 grid gap-3"
    >
      <fieldset className="grid grid-cols-2 gap-2">
        <legend className="sr-only">Delivery or collect?</legend>
        <label className={pill}>
          <input
            type="radio"
            name="mode"
            value="delivery"
            defaultChecked
            className="sr-only"
            disabled={site.editing}
          />
          Delivery
        </label>
        <label className={pill}>
          <input
            type="radio"
            name="mode"
            value="collection"
            className="sr-only"
            disabled={site.editing}
          />
          Collect
        </label>
      </fieldset>
      <label className="grid gap-1.5 text-sm font-semibold">
        Your street or suburb
        <input
          type="text"
          name="address"
          autoComplete="street-address"
          placeholder="e.g. 12 Broadway, Durban North"
          className="min-h-12 w-full rounded-[calc(var(--s-radius)*0.6)] border border-[var(--s-border)] bg-[var(--s-bg)] px-3 font-normal"
          disabled={site.editing}
        />
      </label>
      <div className="flex flex-wrap items-center gap-x-5 gap-y-3">
        <button
          type="submit"
          disabled={site.editing}
          className="s-btn inline-flex min-h-12 items-center rounded-[var(--s-radius)] bg-[var(--s-brand)] px-6 font-semibold text-[var(--s-on-brand)]"
        >
          {p.primaryLabel || 'Start my order'}
        </button>
        {p.secondaryLabel && (
          <a
            href={site.editing ? undefined : p.secondaryHref}
            className="text-sm font-semibold text-[var(--s-brand-text)] underline-offset-4 hover:underline"
          >
            {p.secondaryLabel} →
          </a>
        )}
      </div>
    </form>
  );
}

function Picker({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-picker overflow-hidden px-5 pt-10 pb-16 sm:px-8 sm:pt-16 sm:pb-24">
      <div className="mx-auto grid max-w-6xl items-center gap-10 lg:grid-cols-[1.1fr_1fr] lg:gap-16">
        <div>
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-xl mt-5 text-balance">{p.heading}</h1>
          <p className="mt-5 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)]">
            {p.text}
          </p>
          <div className="mt-8 max-w-xl rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-surface)] p-5 shadow-xl shadow-black/5 sm:p-6">
            {p.facts.length > 0 && (
              <nav aria-label={p.factsLabel || 'What are you booking?'}>
                <p className="text-sm font-semibold">{p.factsLabel || 'What are you booking?'}</p>
                <ul className="mt-3 flex flex-wrap gap-2">
                  {p.facts.map((f, i) => (
                    <li key={i}>
                      <a
                        href={site.editing ? undefined : withService(p.primaryHref, f.text)}
                        className="inline-flex min-h-11 items-center rounded-full border border-[var(--s-border)] bg-[var(--s-bg)] px-4 text-sm font-semibold transition hover:border-[var(--s-fg)]"
                      >
                        {f.text}
                      </a>
                    </li>
                  ))}
                </ul>
              </nav>
            )}
            {p.orderBox === 'yes' ? (
              <OrderBox p={p} site={site} />
            ) : (
              <div className="mt-5 flex flex-wrap items-center gap-x-5 gap-y-3">
                <a
                  href={site.editing ? undefined : p.primaryHref}
                  className="s-btn inline-flex min-h-12 items-center rounded-[var(--s-radius)] bg-[var(--s-brand)] px-6 font-semibold text-[var(--s-on-brand)]"
                >
                  {p.primaryLabel || 'Book now'}
                </a>
                {p.secondaryLabel && (
                  <a
                    href={site.editing ? undefined : p.secondaryHref}
                    className="text-sm font-semibold text-[var(--s-brand-text)] underline-offset-4 hover:underline"
                  >
                    {p.secondaryLabel} →
                  </a>
                )}
              </div>
            )}
          </div>
        </div>
        <div className="relative">
          {heroImg(
            photo,
            'aspect-[4/5] w-full rounded-[calc(var(--s-radius)*2)] object-cover shadow-2xl shadow-black/15',
            '(min-width: 1024px) 45vw, 100vw',
          )}
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — feast (Sprint 47): the event caterer's opening — a table spread across the whole screen, two smaller
 * photos floating at its edges, the heading in large capitals, and “Planning a …” occasions (the facts) that open the
 * quote form with the occasion already chosen.
 */
function Feast({ p, site, photos }: { p: HeroProps; site: SiteContext; photos: Photo[] }) {
  const [a, b, c] = photos;
  const float = (ph: Photo | undefined, cls: string) =>
    ph && (
      <img
        src={ph.src}
        srcSet={photoSrcSet(ph.src)}
        sizes="280px"
        alt={ph.alt}
        className={`absolute hidden rounded-[var(--s-radius)] object-cover shadow-2xl shadow-black/40 lg:block ${cls}`}
      />
    );
  return (
    <section className="s-hero-feast relative isolate overflow-hidden text-white">
      {heroImg(a, 'absolute inset-0 -z-20 size-full object-cover', '100vw', 3)}
      <div aria-hidden className="absolute inset-0 -z-10 bg-black/60" />
      {float(b, 'bottom-24 left-[4%] aspect-[4/5] w-[17%] -rotate-3')}
      {float(c, 'top-24 right-[4%] aspect-[4/5] w-[16%] rotate-2')}
      <div className="mx-auto flex min-h-[600px] max-w-5xl flex-col items-center justify-center px-5 py-24 text-center sm:min-h-[min(calc(100svh-9rem),860px)] sm:px-8">
        <Kicker className="justify-center text-white/85">{p.kicker}</Kicker>
        <h1 className="s-display s-display-xl mt-6 text-balance uppercase">{p.heading}</h1>
        <p className="mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-pretty text-white/85">
          {p.text}
        </p>
        <div className="flex justify-center">
          <SignatureActions p={p} site={site} onPhoto />
        </div>
        {p.facts.length > 0 && (
          <nav className="mt-12" aria-label={p.factsLabel || 'Planning an occasion?'}>
            <p className="s-kicker text-white/75">{p.factsLabel || 'Planning a…'}</p>
            <ul className="mt-4 flex flex-wrap justify-center gap-2">
              {p.facts.map((f, i) => (
                <li key={i}>
                  <a
                    href={site.editing ? undefined : withService(p.primaryHref, f.text)}
                    className="inline-flex min-h-11 items-center rounded-full border border-white/40 bg-white/10 px-5 font-semibold backdrop-blur transition hover:bg-white hover:text-neutral-950"
                  >
                    {f.text}
                  </a>
                </li>
              ))}
            </ul>
          </nav>
        )}
      </div>
    </section>
  );
}

/**
 * Signature — ticket (Sprint 47): the office caterer's opening — the words on the left; on the right a photo with an
 * order ticket resting on it (the facts as its lines, the button at its foot), as clear as an office manager needs.
 */
function Ticket({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-ticket overflow-hidden px-5 pt-10 pb-16 sm:px-8 sm:pt-16 sm:pb-24">
      <div className="mx-auto grid max-w-6xl items-center gap-12 lg:grid-cols-[1fr_1.1fr] lg:gap-16">
        <div>
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-lg mt-6 text-balance">{p.heading}</h1>
          <p className="mt-6 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
            {p.text}
          </p>
          {p.secondaryLabel && (
            <a
              href={site.editing ? undefined : p.secondaryHref}
              className="s-link-arrow s-btn mt-8 inline-flex min-h-12 items-center gap-3 font-semibold text-[var(--s-fg)]"
            >
              {p.secondaryLabel}
              <span aria-hidden className="s-arrow">
                →
              </span>
            </a>
          )}
        </div>
        <div className="relative pb-10 sm:pr-10 lg:pb-0">
          {heroImg(
            photo,
            'aspect-[5/4] w-full rounded-[var(--s-radius)] object-cover',
            '(min-width: 1024px) 50vw, 92vw',
          )}
          <div className="s-ticket relative mx-4 -mt-24 bg-[var(--s-bg)] p-6 shadow-2xl shadow-black/20 sm:absolute sm:right-0 sm:-bottom-6 sm:mx-0 sm:mt-0 sm:w-80">
            <p aria-hidden className="s-kicker flex justify-between text-[var(--s-fg-muted)]">
              <span>Order</span>
              <span>No. 0001</span>
            </p>
            {p.facts.length > 0 && (
              <ul
                className="mt-4 divide-y divide-dashed divide-[var(--s-border)]"
                aria-label="Quick facts"
              >
                {p.facts.map((f, i) => (
                  <li key={i} className="flex items-start gap-3 py-3 font-semibold">
                    <span aria-hidden className="mt-0.5 text-[var(--s-brand-text)]">
                      ✓
                    </span>
                    {f.text}
                  </li>
                ))}
              </ul>
            )}
            {p.primaryLabel && (
              <a
                href={site.editing ? undefined : p.primaryHref}
                className="s-btn mt-4 flex min-h-12 items-center justify-center rounded-[var(--s-radius)] bg-[var(--s-brand)] px-6 font-semibold text-[var(--s-on-brand)] transition hover:brightness-110"
              >
                {p.primaryLabel}
              </a>
            )}
          </div>
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — polaroid (Sprint 47): the home cook's opening — this week's dishes as three photos pinned at angles, a
 * note with the week's facts (when to order, delivery days), and the words beside them. Warm, personal, unpolished
 * on purpose.
 */
function Polaroid({ p, site, photos }: { p: HeroProps; site: SiteContext; photos: Photo[] }) {
  const [a, b, c] = photos;
  const card = (ph: Photo | undefined, cls: string) => (
    <figure className={`s-polaroid absolute bg-white p-2.5 pb-3 shadow-xl shadow-black/20 ${cls}`}>
      {ph ? (
        <img
          src={ph.src}
          srcSet={photoSrcSet(ph.src)}
          sizes="(min-width: 1024px) 22vw, 45vw"
          alt={ph.alt}
          className="aspect-square w-full object-cover"
        />
      ) : (
        <AddPhotos count={3} className="aspect-square w-full rounded-none" />
      )}
    </figure>
  );
  return (
    <section className="s-hero-polaroid overflow-hidden px-5 pt-10 pb-16 sm:px-8 sm:pt-14 sm:pb-24">
      <div className="mx-auto grid max-w-6xl items-center gap-10 lg:grid-cols-[1fr_1.1fr] lg:gap-12">
        <div>
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-xl mt-6 text-balance">{p.heading}</h1>
          <p className="mt-6 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
            {p.text}
          </p>
          <SignatureActions p={p} site={site} onPhoto={false} />
        </div>
        <div className="relative mx-auto aspect-[1/0.95] w-full max-w-[560px]">
          {card(a, 'top-[4%] left-[2%] w-[52%] -rotate-6')}
          {card(b, 'top-0 right-[2%] w-[46%] rotate-3')}
          {card(c, 'bottom-[2%] left-[24%] w-[48%] rotate-[-1deg]')}
          {p.facts.length > 0 && (
            <ul
              className="s-note absolute right-0 bottom-[6%] w-44 rotate-3 p-4 text-sm font-semibold sm:w-52"
              aria-label="Quick facts"
            >
              {p.facts.map((f, i) => (
                <li key={i} className="py-1">
                  {f.text}
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — runway (Sprint 48): the fashion label's opening — the collection's name set huge across the page, then
 * three portraits staggered like a showroom wall, the words and buttons sitting in the middle column, the way the
 * leading fashion houses open (Zara's editorial canvas), with the shop one tap away.
 */
function Runway({ p, site, photos }: { p: HeroProps; site: SiteContext; photos: Photo[] }) {
  const [a, b, c] = photos;
  const tall = (ph: Photo | undefined, cls: string) =>
    heroImg(ph, `aspect-[3/4] w-full object-cover ${cls}`, '(min-width: 1024px) 30vw, 90vw', 3);
  return (
    <section className="s-hero-runway overflow-hidden px-5 pt-8 pb-16 sm:px-8 sm:pt-12 sm:pb-24">
      <div className="mx-auto max-w-6xl">
        <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
        <h1 className="s-display s-display-xl s-runway mt-5 text-balance uppercase">{p.heading}</h1>
        <div className="mt-10 grid gap-6 sm:grid-cols-2 lg:mt-14 lg:grid-cols-3 lg:gap-8">
          <div className="lg:-mt-6">{tall(a, '')}</div>
          <div className="flex flex-col justify-between gap-8 sm:order-3 lg:order-none">
            <div>
              <p className="text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
                {p.text}
              </p>
              <SignatureActions p={p} site={site} onPhoto={false} />
              {p.facts.length > 0 && (
                <ul
                  className="mt-8 grid gap-2 border-t border-[var(--s-border)] pt-5 text-sm font-semibold"
                  aria-label="Quick facts"
                >
                  {p.facts.map((f, i) => (
                    <li key={i}>{f.text}</li>
                  ))}
                </ul>
              )}
            </div>
            {b && <div className="hidden lg:block">{tall(b, '')}</div>}
          </div>
          <div className="lg:mt-24">{tall(c ?? b, '')}</div>
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — measure (Sprint 48): the tailor's opening — a tall photo of the fitting room, the words beside it, and
 * beneath them a tape measure with the steps (the facts) marked along it, so the promise reads as a process.
 */
function Measure({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-measure overflow-hidden px-5 pt-10 pb-16 sm:px-8 sm:pt-14 sm:pb-24">
      <div className="mx-auto grid max-w-6xl items-center gap-12 lg:grid-cols-[0.9fr_1.1fr] lg:gap-16">
        {heroImg(
          photo,
          'aspect-[4/5] w-full rounded-[var(--s-radius)] object-cover',
          '(min-width: 1024px) 42vw, 92vw',
        )}
        <div>
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-lg mt-6 text-balance">{p.heading}</h1>
          <p className="mt-6 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
            {p.text}
          </p>
          <SignatureActions p={p} site={site} onPhoto={false} />
          {p.facts.length > 0 && (
            <div className="mt-12">
              <div aria-hidden className="s-tape h-9 rounded-sm" />
              <ol className="mt-4 grid grid-cols-3 gap-4" aria-label="How it works">
                {p.facts.map((f, i) => (
                  <li key={i} className="border-l-2 border-[var(--s-brand)] pl-3">
                    <span className="s-numeral text-[var(--s-brand-text)]">
                      {String(i + 1).padStart(2, '0')}
                    </span>
                    <span className="mt-1 block text-sm font-semibold sm:text-base">{f.text}</span>
                  </li>
                ))}
              </ol>
            </div>
          )}
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — blueprint (Sprint 51): the builder's and installer's opening — the words on a drafting grid, the facts set
 * as a spec sheet (ruled rows, a reference number in the margin), and the photo of the finished job beside them.
 */
function Blueprint({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-blueprint s-grid-paper overflow-hidden px-5 pt-10 pb-16 sm:px-8 sm:pt-14 sm:pb-24">
      <div className="mx-auto grid max-w-6xl items-center gap-12 lg:grid-cols-[1fr_1fr] lg:gap-16">
        <div>
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-lg mt-6 text-balance">{p.heading}</h1>
          <p className="mt-6 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
            {p.text}
          </p>
          <SignatureActions p={p} site={site} onPhoto={false} />
          {p.facts.length > 0 && (
            <dl className="mt-10 border-t-2 border-[var(--s-fg)] bg-[var(--s-bg)]">
              {p.facts.map((f, i) => (
                <div
                  key={i}
                  className="grid grid-cols-[3.5rem_1fr] items-baseline border-b border-[var(--s-border)] py-3"
                >
                  <dt className="font-mono text-xs text-[var(--s-fg-muted)]">
                    {String(i + 1).padStart(2, '0')}
                  </dt>
                  <dd className="font-semibold">{f.text}</dd>
                </div>
              ))}
            </dl>
          )}
        </div>
        <div className="relative">
          {heroImg(
            photo,
            'aspect-[4/5] w-full rounded-[var(--s-radius)] object-cover lg:aspect-[5/6]',
            '(min-width: 1024px) 46vw, 92vw',
          )}
          <span
            aria-hidden
            className="absolute -top-3 -left-3 hidden size-16 border-t-2 border-l-2 border-[var(--s-brand)] sm:block"
          />
          <span
            aria-hidden
            className="absolute -right-3 -bottom-3 hidden size-16 border-r-2 border-b-2 border-[var(--s-brand)] sm:block"
          />
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — checklist (Sprint 55): the home cleaner's opening — words on the left; on the right a tall photo with a
 * card of what every visit includes, each line ticked off in turn, the way the best cleaning brands sell certainty.
 */
function Checklist({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  return (
    <section className="s-hero-checklist overflow-hidden px-5 pt-10 pb-16 sm:px-8 sm:pt-14 sm:pb-24">
      <div className="mx-auto grid max-w-6xl items-center gap-12 lg:grid-cols-[1.05fr_1fr] lg:gap-20">
        <div>
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-lg mt-6 text-balance">{p.heading}</h1>
          <p className="mt-6 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
            {p.text}
          </p>
          <SignatureActions p={p} site={site} onPhoto={false} />
        </div>
        <div className="relative isolate mx-auto w-full max-w-[520px] pb-40 sm:pb-0">
          {heroImg(
            photo,
            'aspect-[4/5] w-full rounded-[calc(var(--s-radius)*2+0.5rem)] object-cover lg:aspect-[5/6]',
            '(min-width: 1024px) 42vw, 92vw',
          )}
          <span
            aria-hidden
            className="absolute -top-4 -right-4 -z-10 size-2/3 rounded-[calc(var(--s-radius)*2+0.5rem)] bg-[var(--s-brand-soft)]"
          />
          {p.facts.length > 0 && (
            <div className="s-checklist absolute right-4 bottom-0 left-4 sm:right-auto sm:bottom-8 sm:-left-12 sm:w-80">
              <p className="s-kicker text-[var(--s-brand-text)]">
                {p.factsLabel || 'Every clean includes'}
              </p>
              <ul className="mt-3 space-y-2.5">
                {p.facts.map((f, i) => (
                  <li
                    key={i}
                    className="flex items-start gap-3"
                    style={{ '--i': i } as CSSProperties}
                  >
                    <span
                      aria-hidden
                      className="s-tick mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-[var(--s-brand)] text-[var(--s-on-brand)]"
                    >
                      <Check className="size-3.5" strokeWidth={3} />
                    </span>
                    <span className="font-medium">{f.text}</span>
                  </li>
                ))}
              </ul>
            </div>
          )}
        </div>
      </div>
    </section>
  );
}

/**
 * Signature — reveal (Sprint 55): the specialist cleaner's opening — results first. A wide photo where a squeegee line
 * sweeps slowly across, the “before” on one side and the “after” on the other (with one photo, the before is the same
 * photo, dulled); the words sit beside it. Still at the half-way mark when motion is reduced.
 */
function Reveal({ p, site, photos }: { p: HeroProps; site: SiteContext; photos: Photo[] }) {
  const [after, before] = photos;
  const labelled = Boolean(before);
  return (
    <section className="s-hero-reveal overflow-hidden px-5 pt-10 pb-16 sm:px-8 sm:pt-14 sm:pb-24">
      <div className="mx-auto grid max-w-6xl items-center gap-10 lg:grid-cols-[0.85fr_1.15fr] lg:gap-14">
        <div>
          <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
          <h1 className="s-display s-display-lg mt-6 text-balance">{p.heading}</h1>
          <p className="mt-6 max-w-xl text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
            {p.text}
          </p>
          <SignatureActions p={p} site={site} onPhoto={false} />
          {p.facts.length > 0 && (
            <ul
              className="mt-8 grid gap-2 text-sm font-semibold sm:grid-cols-3"
              aria-label="Quick facts"
            >
              {p.facts.map((f, i) => (
                <li key={i} className="border-l-2 border-[var(--s-brand)] pl-3">
                  {f.text}
                </li>
              ))}
            </ul>
          )}
        </div>
        {after ? (
          <figure className="s-reveal relative overflow-hidden rounded-[var(--s-radius)]">
            <img
              src={after.src}
              srcSet={photoSrcSet(after.src)}
              sizes="(min-width: 1024px) 56vw, 92vw"
              alt={after.alt}
              fetchPriority="high"
              className="aspect-[4/3] w-full object-cover lg:aspect-[5/4]"
            />
            <img
              src={(before ?? after).src}
              srcSet={photoSrcSet((before ?? after).src)}
              sizes="(min-width: 1024px) 56vw, 92vw"
              alt={before ? before.alt : ''}
              aria-hidden={before ? undefined : true}
              className={`s-reveal-before absolute inset-0 size-full object-cover ${before ? '' : 's-reveal-dull'}`}
            />
            <span aria-hidden className="s-reveal-line absolute inset-y-0" />
            {labelled && (
              <>
                <span className="s-reveal-tag absolute top-4 left-4">Before</span>
                <span className="s-reveal-tag absolute top-4 right-4">After</span>
              </>
            )}
          </figure>
        ) : (
          <AddPhotos
            count={2}
            className="aspect-[4/3] w-full rounded-[var(--s-radius)] lg:aspect-[5/4]"
          />
        )}
      </div>
    </section>
  );
}

/**
 * Signature — search (Sprint 56): the estate agent's opening — the words over a wide photo of a home and, resting on its
 * edge, a property search (buy or rent, area, bedrooms, price). Like the stay bar it is a plain form: it opens the
 * properties page, whose “what are you looking for” form is filled in from the search.
 */
function Search({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  const field =
    'min-h-12 w-full rounded-[calc(var(--s-radius)*0.6)] border border-[var(--s-border)] bg-[var(--s-bg)] px-3 text-[var(--s-fg)]';
  const label =
    'grid gap-1.5 text-xs font-semibold tracking-wide text-[var(--s-fg-muted)] uppercase';
  const id = useId();
  return (
    <section className="s-hero-search px-3 pt-3 pb-12 sm:px-5 sm:pt-5 sm:pb-20">
      <div className="relative isolate overflow-hidden rounded-[var(--s-radius)] text-white">
        {heroImg(photo, 'absolute inset-0 -z-20 size-full object-cover', '100vw')}
        <div
          aria-hidden
          className="absolute inset-0 -z-10 bg-gradient-to-r from-black/75 via-black/40 to-black/5"
        />
        <div className="mx-auto flex min-h-[520px] w-full max-w-6xl flex-col justify-center px-5 pt-20 pb-32 sm:min-h-[min(calc(100svh-14rem),640px)] sm:px-8">
          <Kicker className="text-white/85">{p.kicker}</Kicker>
          <h1 className="s-display s-display-xl mt-5 max-w-3xl text-balance">{p.heading}</h1>
          <p className="mt-5 max-w-xl text-lg leading-relaxed text-pretty text-white/85">
            {p.text}
          </p>
          {p.facts.length > 0 && (
            <ul
              className="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm font-semibold"
              aria-label="Quick facts"
            >
              {p.facts.map((f, i) => (
                <li key={i} className="flex items-center gap-2">
                  <span aria-hidden className="size-1.5 rounded-full bg-[var(--s-brand-soft)]" />
                  {f.text}
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>
      <form
        method="get"
        action={site.editing ? undefined : p.primaryHref}
        aria-label="Search properties"
        className="relative z-10 mx-auto -mt-20 grid max-w-5xl gap-3 rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-bg)] p-4 shadow-2xl shadow-black/15 sm:mx-6 sm:grid-cols-2 sm:p-5 lg:mx-auto lg:grid-cols-[auto_1.3fr_0.8fr_1fr_auto] lg:items-end"
      >
        <fieldset className="grid gap-1.5">
          <legend className="mb-1.5 text-xs font-semibold tracking-wide text-[var(--s-fg-muted)] uppercase">
            I want to
          </legend>
          <div className="grid min-h-12 grid-cols-2 rounded-[calc(var(--s-radius)*0.6)] border border-[var(--s-border)] p-1">
            {['Buy', 'Rent'].map((d, i) => (
              <label key={d} className="s-deal relative">
                <input
                  type="radio"
                  name="deal"
                  value={d}
                  defaultChecked={i === 0}
                  disabled={site.editing}
                  className="peer sr-only"
                  id={`${id}-${d}`}
                />
                <span className="grid h-full place-items-center rounded-[calc(var(--s-radius)*0.45)] px-4 font-semibold text-[var(--s-fg-muted)] peer-checked:bg-[var(--s-brand)] peer-checked:text-[var(--s-on-brand)] peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[var(--s-brand)]">
                  {d}
                </span>
              </label>
            ))}
          </div>
        </fieldset>
        <label className={label}>
          Area or suburb
          <input
            type="text"
            name="area"
            placeholder="e.g. Fourways"
            className={field}
            disabled={site.editing}
          />
        </label>
        <label className={label}>
          Bedrooms
          <select name="beds" className={field} defaultValue="" disabled={site.editing}>
            {['', '1+', '2+', '3+', '4+'].map((b) => (
              <option key={b} value={b}>
                {b || 'Any'}
              </option>
            ))}
          </select>
        </label>
        <label className={label}>
          Up to
          <select name="budget" className={field} defaultValue="" disabled={site.editing}>
            {['', 'R10,000 a month', 'R20,000 a month', 'R1.5m', 'R2.5m', 'R4m', 'R6m+'].map(
              (b) => (
                <option key={b} value={b}>
                  {b || 'Any price'}
                </option>
              ),
            )}
          </select>
        </label>
        <button
          type="submit"
          disabled={site.editing}
          className="s-btn min-h-12 rounded-[calc(var(--s-radius)*0.6)] bg-[var(--s-brand)] px-7 font-semibold text-[var(--s-on-brand)] transition hover:brightness-110"
        >
          {p.primaryLabel || 'Search homes'}
        </button>
        {p.secondaryLabel && (
          <a
            href={site.editing ? undefined : p.secondaryHref}
            className="text-sm font-semibold text-[var(--s-brand-text)] underline-offset-4 hover:underline sm:col-span-2 lg:col-span-5"
          >
            {p.secondaryLabel} →
          </a>
        )}
      </form>
    </section>
  );
}

/**
 * Signature — manifesto (Sprint 52): the agency's opening — one statement set as large as the screen allows, its last
 * words in the brand colour, a round photo of the team tucked into the corner and the facts as a line of tags beneath,
 * the way the studios on Awwwards open.
 */
function Manifesto({ p, site, photo }: { p: HeroProps; site: SiteContext; photo?: Photo }) {
  const words = p.heading.trim().split(/\s+/);
  const cut = Math.max(1, words.length - 2);
  return (
    <section className="s-hero-manifesto overflow-hidden px-5 pt-12 pb-16 sm:px-8 sm:pt-16 sm:pb-24">
      <div className="mx-auto max-w-6xl">
        <Kicker className="text-[var(--s-brand-text)]">{p.kicker}</Kicker>
        <h1 className="s-display s-manifesto mt-6 text-balance">
          {words.slice(0, cut).join(' ')}{' '}
          <span className="text-[var(--s-brand-text)]">{words.slice(cut).join(' ')}</span>
        </h1>
        <div className="mt-10 grid items-end gap-10 lg:grid-cols-[1fr_auto]">
          <div className="max-w-2xl">
            <p className="text-lg leading-relaxed text-pretty text-[var(--s-fg-muted)] sm:text-xl">
              {p.text}
            </p>
            <SignatureActions p={p} site={site} onPhoto={false} />
            {p.facts.length > 0 && (
              <ul className="mt-8 flex flex-wrap gap-2" aria-label="Quick facts">
                {p.facts.map((f, i) => (
                  <li
                    key={i}
                    className="rounded-full border border-[var(--s-fg)] px-4 py-1.5 text-sm font-semibold"
                  >
                    {f.text}
                  </li>
                ))}
              </ul>
            )}
          </div>
          {heroImg(
            photo,
            'aspect-square w-48 rounded-full object-cover sm:w-64 lg:w-72',
            '(min-width: 1024px) 288px, 256px',
          )}
        </div>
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
        { value: 'impact', label: 'Signature — huge words across a full-screen photo' },
        { value: 'portrait', label: 'Signature — a tall portrait with your results beside it' },
        { value: 'halo', label: 'Signature — calm words above three photos' },
        { value: 'care', label: 'Signature — words beside a photo with small reassurance cards' },
        {
          value: 'practice',
          label: 'Signature — words beside a practice card (photo, facts, button)',
        },
        {
          value: 'chooser',
          label: 'Signature — a photo to the edge, with “where does it hurt?” links',
        },
        { value: 'table', label: 'Signature — the room by night, with a reservation strip' },
        { value: 'bakery', label: 'Signature — round photos and a turning stamp' },
        { value: 'stay', label: 'Signature — a wide photo with a booking bar (dates and guests)' },
        { value: 'feast', label: 'Signature — a table spread, with “Planning a …” occasions' },
        { value: 'ticket', label: 'Signature — words beside a photo with an order ticket' },
        {
          value: 'polaroid',
          label: 'Signature — this week’s dishes as pinned photos, with a note',
        },
        { value: 'runway', label: 'Signature — a huge title over three staggered portraits' },
        {
          value: 'measure',
          label: 'Signature — a tall photo, with your steps along a tape measure',
        },
        { value: 'blueprint', label: 'Signature — words on a drafting grid with a spec sheet' },
        {
          value: 'manifesto',
          label: 'Signature — one statement as large as the screen, a round photo',
        },
        { value: 'checklist', label: 'Signature — words beside a photo with a ticked checklist' },
        { value: 'reveal', label: 'Signature — before and after, swept by a squeegee line' },
        { value: 'search', label: 'Signature — a wide photo with a property search (buy or rent)' },
        {
          value: 'lodge',
          label:
            'Signature — a full-screen photo, the dates bar under the words, reassurance beneath',
        },
        {
          value: 'host',
          label: 'Signature — words and a round dates bar beside a tall photo of the house',
        },
        {
          value: 'reserve',
          label:
            'Signature — a full-screen photo with “Find a table” (date and guests) under the words',
        },
        {
          value: 'picker',
          label: 'Signature — words with “What are you booking?” choices, beside a tall photo',
        },
        {
          value: 'session',
          label:
            'Signature — “What would you like help with?” goals beside a framed portrait (coaches)',
        },
        {
          value: 'trust',
          label:
            'Signature — a calm brand-colour band, a photo rising from it and credentials beneath',
        },
        {
          value: 'showreel',
          label: 'Signature — a huge heading over three captioned work photos (agencies, studios)',
        },
        {
          value: 'counsel',
          label:
            'Signature — a brand-colour panel with a numbered “What do you need help with?” index beside a full-height photo',
        },
        {
          value: 'plans',
          label:
            'Signature — a centred heading, three large “I need…” choices and a wide photo beneath',
        },
        {
          value: 'express',
          label: 'Signature — words beside a photo, with three numbered steps across the foot',
        },
        {
          value: 'finder',
          label:
            'Signature — a property search card (buy or rent, area, beds, budget) beside a tall photo',
        },
        {
          value: 'paths',
          label:
            'Signature — two big photo cards: the main button and the second link (landlords / tenants)',
        },
        {
          value: 'launch',
          label:
            'Signature — a launch: the name over a wide photo, with tiles for each choice beneath (developments)',
        },
        {
          value: 'coast',
          label: 'Signature — words with a booking card beside two photos (self-catering units)',
        },
      ],
    },
    kicker: { kind: 'text', inline: true, label: 'Small line above the heading', max: 48 },
    heading: { kind: 'text', inline: true, label: 'Heading', max: 90 },
    text: { kind: 'text', inline: true, label: 'Text', multiline: true, max: 280 },
    primaryLabel: { kind: 'text', inline: true, label: 'Main button', max: 30 },
    primaryHref: { kind: 'link', label: 'Main button link' },
    secondaryLabel: { kind: 'text', inline: true, label: 'Second link', max: 30 },
    secondaryHref: { kind: 'link', label: 'Second link goes to' },
    factsLabel: {
      kind: 'text',
      label: 'Line above the links (chooser) or the checklist title',
      max: 40,
    },
    orderBox: {
      kind: 'select',
      label: 'Delivery or collect box (chooser layout)',
      options: [
        { value: 'no', label: 'No — just the button' },
        { value: 'yes', label: 'Yes — ask delivery or collect, and the address' },
      ],
    },
    facts: {
      kind: 'list',
      label: 'Quick facts',
      item: { text: { kind: 'text', inline: true, label: 'Fact', max: 50 } },
      max: 6,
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
    if (p.layout === 'impact') return <Impact p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'portrait') return <Portrait p={p} site={site} photos={photos} />;
    if (p.layout === 'halo') return <Halo p={p} site={site} photos={photos} />;
    if (p.layout === 'care') return <Care p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'practice') return <Practice p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'chooser') return <Chooser p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'table') return <Table p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'bakery') return <Bakery p={p} site={site} photos={photos} />;
    if (p.layout === 'stay') return <Stay p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'feast') return <Feast p={p} site={site} photos={photos} />;
    if (p.layout === 'ticket') return <Ticket p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'polaroid') return <Polaroid p={p} site={site} photos={photos} />;
    if (p.layout === 'runway') return <Runway p={p} site={site} photos={photos} />;
    if (p.layout === 'measure') return <Measure p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'blueprint') return <Blueprint p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'manifesto') return <Manifesto p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'checklist') return <Checklist p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'reveal') return <Reveal p={p} site={site} photos={photos} />;
    if (p.layout === 'search') return <Search p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'lodge') return <Lodge p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'reserve') return <Lodge p={p} site={site} photo={photos[0]} table />;
    if (p.layout === 'host') return <Host p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'coast') return <Coast p={p} site={site} photos={photos} />;
    if (p.layout === 'picker') return <Picker p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'session') return <Session p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'trust') return <Trust p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'showreel') return <Showreel p={p} site={site} photos={photos} />;
    if (p.layout === 'counsel') return <Counsel p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'plans') return <Plans p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'express') return <Express p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'finder') return <Finder p={p} site={site} photo={photos[0]} />;
    if (p.layout === 'paths') return <Paths p={p} site={site} photos={photos} />;
    if (p.layout === 'launch') return <Launch p={p} site={site} photo={photos[0]} />;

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
