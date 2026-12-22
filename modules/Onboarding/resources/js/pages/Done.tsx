import { Head } from '@inertiajs/react';
import {
  ArrowRight,
  Check,
  Copy,
  ExternalLink,
  ImageIcon,
  Palette,
  PenLine,
  Sparkles,
  Tags,
} from 'lucide-react';
import { useEffect, useState, type CSSProperties } from 'react';
import { Button } from '@/design-system/components/button';
import { __ } from '@/i18n';

interface Props {
  business: string;
  site: string;
  /** {site}/admin: the one address owners need to remember. */
  shortcut: string;
  backOffice: string;
  /** A design was chosen, so the website is live now (not a claimed demo). */
  designed: boolean;
  /** 122.5: the chosen design with their name, for the browser frame. */
  preview: string | null;
  trialEnds: string | null;
  /** No free trial: the first period is paid before anything else. */
  payFirst: string | null;
  steps: { title: string; text: string; href: string }[];
}

const day = (iso: string) =>
  new Date(iso).toLocaleDateString('en-ZA', { day: 'numeric', month: 'long', year: 'numeric' });

const STEP_ICONS = [Tags, Palette, PenLine, ImageIcon];

/** Scales a page laid out at a laptop's width down to fit its box. */
function useFit(width: number) {
  const [el, ref] = useState<HTMLDivElement | null>(null);
  const [scale, setScale] = useState(0.4);
  useEffect(() => {
    if (!el) return;
    const ro = new ResizeObserver(([entry]) => entry && setScale(entry.contentRect.width / width));
    ro.observe(el);
    return () => ro.disconnect();
  }, [el, width]);
  return { ref, scale };
}

/** A few pieces of confetti, once; nothing moves for people who ask for less motion. */
function Confetti() {
  const colours = ['#7C5CFF', '#FF8A3D', '#FFC24B', '#2BB673', '#FF5E8A'];
  return (
    <div aria-hidden className="pointer-events-none absolute inset-x-0 top-0 h-72 overflow-hidden">
      {Array.from({ length: 22 }, (_, i) => (
        <span
          key={i}
          className="wurk-confetti absolute top-[-12px] block h-2.5 w-1.5 rounded-[2px] motion-reduce:hidden"
          style={
            {
              left: `${(i * 37) % 100}%`,
              background: colours[i % colours.length],
              animationDelay: `${(i % 7) * 0.12}s`,
              '--x': `${((i % 5) - 2) * 18}px`,
              '--r': `${(i % 2 ? 1 : -1) * (200 + i * 15)}deg`,
            } as CSSProperties
          }
        />
      ))}
      <style>{`@keyframes wurk-confetti{0%{transform:translate(0,0) rotate(0);opacity:1}100%{transform:translate(var(--x),280px) rotate(var(--r));opacity:0}}.wurk-confetti{animation:wurk-confetti 1.8s cubic-bezier(.2,.6,.4,1) forwards}`}</style>
    </div>
  );
}

/** The owner's website in a browser frame: the design they chose, with their name. */
function SitePreview({
  src,
  host,
  business,
}: {
  src: string | null;
  host: string;
  business: string;
}) {
  const { ref, scale } = useFit(1280);
  return (
    <div className="overflow-hidden rounded-[22px] bg-white shadow-[0_50px_100px_-40px_rgba(26,20,51,0.55)] ring-1 ring-[#1A1433]/10">
      <div className="flex items-center gap-1.5 bg-[#F4EFE7] px-4 py-3 text-xs text-[#1A1433]/65">
        <span aria-hidden className="size-2.5 rounded-full bg-[#FF6159]" />
        <span aria-hidden className="size-2.5 rounded-full bg-[#FFBD2E]" />
        <span aria-hidden className="size-2.5 rounded-full bg-[#28C941]" />
        <span className="ml-3 flex min-w-0 items-center gap-1.5 truncate rounded-md bg-white px-3 py-1 font-medium">
          <span aria-hidden className="size-1.5 rounded-full bg-[#2BB673]" />
          {host}
        </span>
      </div>
      {src ? (
        <div ref={ref} inert className="relative aspect-[4/3] overflow-hidden">
          <iframe
            src={src}
            title={__('Preview of your website')}
            scrolling="no"
            loading="lazy"
            className="pointer-events-none absolute top-0 left-0 origin-top-left border-0"
            style={{ width: 1280, height: 960, transform: `scale(${scale})` }}
          />
        </div>
      ) : (
        <div className="grid aspect-[4/3] content-center gap-3 bg-gradient-to-br from-[#1A1433] to-[#4B2FD1] px-8 text-white">
          <p className="font-display text-3xl font-extrabold">{business}</p>
          <p className="text-white/80">
            {__('Your back office is ready — your website is one step away.')}
          </p>
        </div>
      )}
    </div>
  );
}

/** Sprint 97 (redesigned 122.5): the page after "Create my business" — you're live; here's where everything is. */
export default function Done({
  business,
  site,
  shortcut,
  backOffice,
  designed,
  preview,
  trialEnds,
  payFirst,
  steps,
}: Props) {
  const [copied, setCopied] = useState(false);
  const host = site.replace(/^https?:\/\//, '');
  const share = `https://wa.me/?text=${encodeURIComponent(`${business} is online! ${site}`)}`;
  return (
    // Light only, like the rest of sign-up (the marketing design is light-only).
    <div
      data-theme="light"
      className="relative min-h-dvh overflow-hidden bg-[#FFFBF5] text-[#1A1433]"
      style={{
        backgroundImage:
          'radial-gradient(55% 45% at 100% 0%, rgba(124,92,255,0.18) 0%, transparent 70%), radial-gradient(45% 40% at 0% 15%, rgba(255,138,61,0.16) 0%, transparent 70%)',
      }}
    >
      <Head title={`${business} is live`} />
      <Confetti />
      <header className="relative mx-auto flex max-w-6xl items-center justify-between px-5 py-5 sm:px-10">
        <span className="flex items-center gap-2.5">
          <span
            aria-hidden
            className="font-display grid size-9 place-items-center rounded-xl bg-gradient-to-br from-[#7C5CFF] to-[#4B2FD1] text-sm font-bold text-white shadow-md"
          >
            W
          </span>
          <span className="font-display text-xl font-bold tracking-tight">WURK</span>
        </span>
        {trialEnds && (
          <span className="rounded-full bg-[#2BB673]/12 px-3 py-1 text-sm font-semibold text-[#17804F]">
            {`Free trial until ${day(trialEnds)}`}
          </span>
        )}
      </header>

      <main className="relative mx-auto grid max-w-6xl gap-12 px-5 pt-4 pb-16 sm:px-10 lg:pt-10">
        <section className="grid items-center gap-10 lg:grid-cols-[1fr_1.15fr]">
          <div className="grid gap-6">
            <span className="flex w-fit items-center gap-2 rounded-full bg-white px-3.5 py-1.5 text-sm font-semibold shadow-sm ring-1 ring-[#1A1433]/8">
              <Sparkles className="size-4 text-[#FF8A3D]" aria-hidden />
              {designed ? __('You’re live') : __('You’re in')}
            </span>
            <h1 className="font-display text-4xl leading-[1.05] font-extrabold tracking-[-0.03em] text-balance sm:text-5xl lg:text-6xl">
              {designed ? (
                <>
                  {business}{' '}
                  <span className="bg-gradient-to-r from-[#7C5CFF] to-[#FF8A3D] bg-clip-text text-transparent">
                    {__('is live!')}
                  </span>
                </>
              ) : (
                `Welcome to WURK, ${business}!`
              )}
            </h1>
            <p className="max-w-xl text-lg text-[#1A1433]/75">
              {designed
                ? __(
                    'Your website is already on the internet. Share it today, then make it yours whenever you’re ready.',
                  )
                : __('Your business is set up. Your back office is ready for you.')}
            </p>

            <div className="grid gap-4 rounded-2xl bg-white/80 p-5 shadow-sm ring-1 ring-[#1A1433]/8 backdrop-blur">
              <div className="grid gap-1">
                <p className="text-xs font-semibold tracking-wide text-[#1A1433]/60 uppercase">
                  {__('Your website — for customers')}
                </p>
                <div className="flex flex-wrap items-center gap-2">
                  <a
                    href={site}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="font-display text-lg font-bold break-all text-[#5B3FE8] underline-offset-4 hover:underline"
                  >
                    {host}
                  </a>
                  <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    onClick={() =>
                      void navigator.clipboard?.writeText(site).then(() => setCopied(true))
                    }
                  >
                    {copied ? <Check aria-hidden /> : <Copy aria-hidden />}{' '}
                    {copied ? __('Copied') : __('Copy')}
                  </Button>
                </div>
              </div>
              <div className="grid gap-1 border-t border-[#E8DCCB] pt-3">
                <p className="text-xs font-semibold tracking-wide text-[#1A1433]/60 uppercase">
                  {__('Your back office — for you and your team')}
                </p>
                <p className="text-sm">
                  {__('Just add')} <strong>/admin</strong> {__('to your website:')}{' '}
                  <code className="rounded bg-[#FFF4E6] px-1.5 py-0.5 text-sm [overflow-wrap:anywhere]">
                    {shortcut.replace(/^https?:\/\//, '')}
                  </code>
                </p>
              </div>
            </div>

            <div className="flex flex-wrap gap-3">
              {!payFirst && (
                <Button asChild size="lg">
                  <a href={backOffice}>
                    {__('Go to my back office')} <ArrowRight aria-hidden />
                  </a>
                </Button>
              )}
              {designed && (
                <Button asChild size="lg" variant="secondary">
                  <a href={site} target="_blank" rel="noopener noreferrer">
                    <ExternalLink aria-hidden /> {__('See my website')}
                  </a>
                </Button>
              )}
              {designed && (
                <Button asChild size="lg" variant="ghost">
                  <a href={share} target="_blank" rel="noopener noreferrer">
                    {__('Share on WhatsApp')}
                  </a>
                </Button>
              )}
            </div>
          </div>
          <SitePreview src={preview} host={host} business={business} />
        </section>

        {payFirst && (
          <section
            role="status"
            className="grid gap-5 rounded-3xl bg-[#1A1433] p-6 text-white shadow-xl sm:p-8 md:grid-cols-[1.2fr_1fr] md:items-center"
          >
            <div className="grid gap-2">
              <p className="font-display text-2xl font-bold">
                {__('One step left: your first month')}
              </p>
              <p className="text-white/80">
                {__(
                  'A free trial was already used with this email or number, so the first month is paid now. Everything you set up stays exactly as it is.',
                )}
              </p>
            </div>
            <div className="grid gap-3">
              <ol className="grid gap-1.5 text-sm text-white/85">
                <li>{__('1. Pay on the next page — by bank transfer (EFT) for now')}</li>
                <li>
                  {__(
                    '2. Paid by transfer? Tap “I’ve paid” — your back office opens straight away',
                  )}
                </li>
                <li>{__('3. WURK confirms it within one working day')}</li>
              </ol>
              <Button asChild size="lg" className="w-fit bg-white text-[#1A1433] hover:bg-white/90">
                <a href={payFirst}>
                  {__('Pay and keep going')} <ArrowRight aria-hidden />
                </a>
              </Button>
            </div>
          </section>
        )}

        {!payFirst && (
          <section aria-labelledby="first-steps" className="grid gap-5">
            <div className="grid gap-1">
              <h2 id="first-steps" className="font-display text-2xl font-bold">
                {__('Make it yours — a few minutes each')}
              </h2>
              <p className="text-[#1A1433]/70">
                {__('Do them now or later; your website is already working.')}
              </p>
            </div>
            <ol className="grid gap-4 sm:grid-cols-2">
              {steps.map((s, i) => {
                const Icon = STEP_ICONS[i] ?? Sparkles;
                return (
                  <li key={s.title}>
                    <a
                      href={s.href}
                      className="group flex h-full gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-[#1A1433]/8 transition hover:-translate-y-0.5 hover:shadow-lg hover:ring-[#7C5CFF]/40"
                    >
                      <span className="grid size-11 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-[#7C5CFF]/15 to-[#FF8A3D]/15 text-[#5B3FE8]">
                        <Icon className="size-5" aria-hidden />
                      </span>
                      <span className="grid gap-1">
                        <span className="font-semibold">
                          <span className="sr-only">{`Step ${i + 1}: `}</span>
                          {s.title}
                        </span>
                        <span className="text-sm text-[#1A1433]/70">{s.text}</span>
                        <span className="mt-1 inline-flex items-center gap-1 text-sm font-semibold text-[#5B3FE8]">
                          {__('Do it now')}
                          <ArrowRight
                            className="size-4 transition group-hover:translate-x-0.5"
                            aria-hidden
                          />
                        </span>
                      </span>
                    </a>
                  </li>
                );
              })}
            </ol>
          </section>
        )}
      </main>
    </div>
  );
}
