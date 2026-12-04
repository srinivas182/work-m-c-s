import { Head, Link } from '@inertiajs/react';
import { ChevronDown, Menu, Search, X } from 'lucide-react';
import { type ReactNode, useEffect, useId, useMemo, useRef, useState } from 'react';
import { GROUPS, INDUSTRIES, industryPage, rememberIndustry } from '../industries';
import { SalesChat } from './SalesChat';
export { rand } from '@/lib/money';

export interface SiteProps {
  signupUrl: string;
  signInUrl: string;
  helpUrl?: string;
  /** WURK's WhatsApp number (Admin → Marketing site), digits with country code; null hides the WhatsApp links. */
  whatsapp?: string | null;
  moduleNames: Record<string, string>;
  /** Sprint 67: the business directory is open (HQ's switch), so "Find a business" is in the menu. */
  directoryOn?: boolean;
  /** Sprint 69: the influencer directory is open (HQ's switch, off until the first influencers are approved). */
  influencersOn?: boolean;
}

/** The warm palette approved on 1 Dec 2026 (Sprint 28.1). */
export const INK = '#1A1433';

function whatsappLink(number: string, text = 'Hi WURK, I’d like to know more.') {
  return `https://wa.me/${number.replace(/\D/g, '')}?text=${encodeURIComponent(text)}`;
}

/** The Industries menu: all 26, grouped, with a search box. Opens on click; Escape or a click outside closes it. */
function IndustriesMenu({ signupUrl }: { signupUrl: string }) {
  const [open, setOpen] = useState(false);
  const [q, setQ] = useState('');
  const panel = useRef<HTMLDivElement>(null);
  const button = useRef<HTMLButtonElement>(null);
  const id = useId();
  const found = useMemo(() => {
    const s = q.trim().toLowerCase();
    return s === ''
      ? null
      : INDUSTRIES.filter((i) => `${i.name} ${i.hint}`.toLowerCase().includes(s));
  }, [q]);

  useEffect(() => {
    if (!open) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') {
        setOpen(false);
        button.current?.focus();
      }
    };
    const onClick = (e: MouseEvent) => {
      if (
        !panel.current?.contains(e.target as Node) &&
        !button.current?.contains(e.target as Node)
      ) {
        setOpen(false);
      }
    };
    window.addEventListener('keydown', onKey);
    window.addEventListener('mousedown', onClick);
    return () => {
      window.removeEventListener('keydown', onKey);
      window.removeEventListener('mousedown', onClick);
    };
  }, [open]);

  const item = (key: string, slug: string, name: string, hint: string) => (
    <li key={key}>
      <a
        href={industryPage(slug)}
        onClick={() => rememberIndustry(key)}
        className="block rounded-xl px-3 py-1 hover:bg-[#F5F1EA] focus-visible:bg-[#F5F1EA]"
      >
        <span className="block text-[15px] font-semibold text-[#1A1433]">{name}</span>
        <span className="block text-[13px] text-[#4D4766]">{hint}</span>
      </a>
    </li>
  );

  return (
    <div className="relative">
      <button
        ref={button}
        type="button"
        aria-expanded={open}
        aria-controls={id}
        onClick={() => setOpen((o) => !o)}
        className="inline-flex min-h-11 items-center gap-1 text-[15px] font-medium text-[#4D4766] hover:text-[#1A1433]"
      >
        Industries{' '}
        <ChevronDown aria-hidden className={`size-4 transition ${open ? 'rotate-180' : ''}`} />
      </button>
      {open && (
        <div
          ref={panel}
          id={id}
          role="region"
          aria-label="Industries"
          className="absolute top-full left-0 z-40 mt-3 max-h-[calc(100dvh-7rem)] w-[min(64rem,calc(100vw-2.5rem))] [scrollbar-width:thin] [scrollbar-color:#D9D0C0_transparent] [scrollbar-gutter:stable] overflow-y-auto overscroll-contain rounded-3xl border border-[#ECE5D8] bg-white p-6 shadow-[0_30px_60px_-24px_rgba(26,20,51,.45)] [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-[#D9D0C0] [&::-webkit-scrollbar-track]:my-5 [&::-webkit-scrollbar-track]:bg-transparent"
        >
          <label className="flex items-center gap-2 rounded-full border border-[#ECE5D8] bg-[#FFFBF5] px-4">
            <Search aria-hidden className="size-4 text-[#4D4766]" />
            <span className="sr-only">Find your kind of business</span>
            <input
              autoFocus
              value={q}
              onChange={(e) => setQ(e.target.value)}
              placeholder="Find your kind of business, e.g. braids, plumber, crèche"
              className="min-h-11 w-full bg-transparent text-[15px] text-[#1A1433] outline-none placeholder:text-[#6B6584]"
            />
          </label>
          {found ? (
            <ul className="mt-4 grid gap-1 sm:grid-cols-2" aria-live="polite">
              {found.length === 0 ? (
                <li className="px-3 py-2 text-[15px] text-[#4D4766]">
                  Not listed? WURK works for any business that takes bookings or sells.{' '}
                  <a className="font-semibold text-[#5A39D8] underline" href={signupUrl}>
                    Start free
                  </a>
                </li>
              ) : (
                found.map((i) => item(i.key, i.slug, i.name, i.hint))
              )}
            </ul>
          ) : (
            // Six groups of four or five in two even rows of three (Dec 2026), so no column runs long.
            <div className="mt-5 grid gap-x-6 gap-y-5 sm:grid-cols-3">
              {GROUPS.map((g) => (
                <div key={g.key}>
                  <p className="px-3 text-xs font-bold tracking-[.1em] text-[#5A39D8] uppercase">
                    {g.name}
                  </p>
                  <ul className="mt-1 grid">
                    {g.industries.map((i) => item(i.key, i.slug, i.name, i.hint))}
                  </ul>
                </div>
              ))}
            </div>
          )}
        </div>
      )}
    </div>
  );
}

/** Shell for WURK's marketing site: warm, photo-led, one clear action (Sprint 28.1). */
export function Site({
  title,
  description,
  children,
  signupUrl,
  signInUrl,
  helpUrl,
  whatsapp,
  directoryOn = false,
  influencersOn = false,
}: SiteProps & { title?: string; description: string; children: ReactNode }) {
  const [menu, setMenu] = useState(false);
  // Sprint 70: the two directories by names that invite people in; help and questions live in the footer.
  const nav = [
    { href: '/#features', label: 'Features' },
    { href: '/pricing', label: 'Pricing' },
    ...(directoryOn ? [{ href: '/find', label: 'Shop Local' }] : []),
    ...(influencersOn ? [{ href: '/influencers', label: 'Creators' }] : []),
  ];
  return (
    // Always light (Sprint 18.5a): the marketing design is light-only.
    <div data-theme="light" className="min-h-dvh bg-[#FFFBF5] text-[#1A1433]">
      <Head title={title}>
        <meta name="description" content={description} />
        <meta
          property="og:title"
          content={title ? `${title} · WURK` : 'WURK — run your business from one app'}
        />
        <meta property="og:description" content={description} />
        <meta property="og:type" content="website" />
        <meta property="og:image" content="/images/marketing/hero-salon-1280.webp" />
      </Head>
      <a
        href="#main"
        className="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2"
      >
        Skip to content
      </a>
      <header className="relative z-30 mx-auto flex max-w-[1240px] items-center gap-8 px-5 py-5 sm:px-8">
        <Link
          href="/"
          className="font-display flex items-center gap-2.5 text-[23px] font-extrabold tracking-tight"
        >
          <span
            aria-hidden
            className="relative grid size-8 place-items-center rounded-[10px] bg-[#6D4AFF] text-base text-white"
          >
            W
            <span className="absolute -right-0.5 -bottom-0.5 size-2.5 rounded-full bg-[#FFB020]" />
          </span>
          WURK
        </Link>
        <nav aria-label="Main" className="hidden flex-1 items-center gap-6 lg:flex xl:gap-7">
          <IndustriesMenu signupUrl={signupUrl} />
          {nav.map((n) =>
            n.href.startsWith('http') ? (
              <a
                key={n.href}
                href={n.href}
                className="text-[15px] font-medium text-[#4D4766] hover:text-[#1A1433]"
              >
                {n.label}
              </a>
            ) : (
              <Link
                key={n.href}
                href={n.href}
                className="text-[15px] font-medium text-[#4D4766] hover:text-[#1A1433]"
              >
                {n.label}
              </Link>
            ),
          )}
        </nav>
        <div className="ml-auto flex items-center gap-5">
          {whatsapp && (
            <a
              href={whatsappLink(whatsapp)}
              target="_blank"
              rel="noopener"
              className="hidden text-[15px] font-semibold text-[#17803F] xl:inline"
            >
              WhatsApp us
            </a>
          )}
          <a href={signInUrl} className="hidden text-[15px] font-medium lg:inline">
            Sign in
          </a>
          <a
            href={signupUrl}
            className="inline-flex min-h-11 items-center rounded-full bg-[#6D4AFF] px-5 text-[15px] font-semibold text-white shadow-[0_10px_24px_-10px_rgba(109,74,255,.7)] hover:bg-[#5A39D8]"
          >
            Start free
          </a>
          <button
            type="button"
            className="grid size-11 place-items-center rounded-full lg:hidden"
            aria-expanded={menu}
            aria-controls="mobile-menu"
            aria-label={menu ? 'Close menu' : 'Open menu'}
            onClick={() => setMenu((m) => !m)}
          >
            {menu ? <X aria-hidden className="size-6" /> : <Menu aria-hidden className="size-6" />}
          </button>
        </div>
      </header>
      {menu && (
        <nav
          id="mobile-menu"
          aria-label="Menu"
          className="mx-5 mb-4 rounded-3xl border border-[#ECE5D8] bg-white p-5 lg:hidden"
        >
          {/* Dec 2026: the main pages first, so Shop Local and Creators aren't buried under 26 industries on a phone. */}
          <ul className="grid gap-1 text-[16px] font-medium">
            {nav.map((n) => (
              <li key={n.href}>
                <a href={n.href} className="block py-2">
                  {n.label}
                </a>
              </li>
            ))}
            <li>
              <a href={signInUrl} className="block py-2">
                Sign in
              </a>
            </li>
            {whatsapp && (
              <li>
                <a
                  href={whatsappLink(whatsapp)}
                  target="_blank"
                  rel="noopener"
                  className="block py-2 text-[#17803F]"
                >
                  WhatsApp us
                </a>
              </li>
            )}
          </ul>
          {/* The same six groups as the desktop menu; each opens to its industries. */}
          <p className="mt-4 border-t border-[#ECE5D8] pt-4 text-xs font-bold tracking-[.1em] text-[#5A39D8] uppercase">
            Industries
          </p>
          <div className="mt-1 grid divide-y divide-[#ECE5D8]">
            {GROUPS.map((g) => (
              <details key={g.key} className="group">
                <summary className="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 py-2 text-[15px] font-semibold [&::-webkit-details-marker]:hidden">
                  <span>
                    {g.name}{' '}
                    <span className="font-normal text-[#4D4766]">({g.industries.length})</span>
                  </span>
                  <ChevronDown
                    aria-hidden
                    className="size-5 shrink-0 text-[#4D4766] transition-transform group-open:rotate-180"
                  />
                </summary>
                <ul className="grid gap-0.5 pb-3">
                  {g.industries.map((i) => (
                    <li key={i.key}>
                      <a
                        href={industryPage(i.slug)}
                        onClick={() => rememberIndustry(i.key)}
                        className="block rounded-xl px-3 py-2 hover:bg-[#F6F1FF]"
                      >
                        <span className="block text-[15px] font-medium">{i.name}</span>
                        <span className="block text-[13px] text-[#4D4766]">{i.hint}</span>
                      </a>
                    </li>
                  ))}
                </ul>
              </details>
            ))}
          </div>
        </nav>
      )}
      <main id="main">{children}</main>
      <footer className="mt-24 border-t border-[#ECE5D8]">
        <div className="mx-auto grid max-w-[1240px] gap-10 px-5 py-14 text-[15px] text-[#4D4766] sm:px-8 md:grid-cols-[1.6fr_1fr_1fr_1fr]">
          <div>
            <p className="font-display text-lg font-extrabold text-[#1A1433]">WURK</p>
            <p className="mt-2 max-w-xs">
              One app to run your business: website, bookings, shop, customers and WhatsApp. Built
              and hosted in South Africa.
            </p>
            {whatsapp && (
              <a
                href={whatsappLink(whatsapp)}
                target="_blank"
                rel="noopener"
                className="mt-4 inline-block font-semibold text-[#17803F]"
              >
                Chat to us on WhatsApp
              </a>
            )}
          </div>
          <nav aria-label="Product" className="grid content-start gap-2">
            <p className="font-semibold text-[#1A1433]">Product</p>
            <Link href="/pricing" className="hover:text-[#1A1433]">
              Pricing
            </Link>
            <Link href="/faq" className="hover:text-[#1A1433]">
              Help &amp; questions
            </Link>
            {helpUrl && (
              <a href={helpUrl} className="hover:text-[#1A1433]">
                Step-by-step guides
              </a>
            )}
            {directoryOn && (
              <Link href="/find" className="hover:text-[#1A1433]">
                Shop Local
              </Link>
            )}
            {influencersOn && (
              <Link href="/influencers" className="hover:text-[#1A1433]">
                Creators
              </Link>
            )}
            <Link href="/contact" className="hover:text-[#1A1433]">
              Contact
            </Link>
          </nav>
          <nav aria-label="Popular industries" className="grid content-start gap-2">
            <p className="font-semibold text-[#1A1433]">Industries</p>
            {[
              'salon-beauty',
              'spaza-grocery',
              'car-mechanics',
              'health',
              'cleaning',
              'hospitality',
            ].map((k) => {
              const i = INDUSTRIES.find((x) => x.key === k);
              if (!i) return null;
              return (
                <a
                  key={k}
                  href={industryPage(i.slug)}
                  onClick={() => rememberIndustry(k)}
                  className="hover:text-[#1A1433]"
                >
                  {i.name}
                </a>
              );
            })}
          </nav>
          <nav aria-label="Legal" className="grid content-start gap-2">
            <p className="font-semibold text-[#1A1433]">Trust</p>
            <Link href="/legal/terms" className="hover:text-[#1A1433]">
              Terms of service
            </Link>
            <Link href="/legal/privacy" className="hover:text-[#1A1433]">
              Privacy (POPIA)
            </Link>
            <Link href="/trust" className="hover:text-[#1A1433]">
              Trust and security
            </Link>
            <Link href="/security" className="hover:text-[#1A1433]">
              Report a security problem
            </Link>
            <Link href="/accessibility" className="hover:text-[#1A1433]">
              Accessibility
            </Link>
          </nav>
        </div>
        <p className="mx-auto max-w-[1240px] px-5 pb-8 text-sm text-[#4D4766] sm:px-8">
          © WURK · South Africa
        </p>
      </footer>
      <SalesChat />
    </div>
  );
}

export function vatInclusive(cents: number, vatPercent = 15): number {
  return Math.round(cents * (1 + vatPercent / 100));
}
