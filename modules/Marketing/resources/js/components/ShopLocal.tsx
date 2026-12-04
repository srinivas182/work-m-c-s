import { BadgeCheck, ShieldCheck, Star } from 'lucide-react';

/** Shop Local (Sprint 70): the pieces a listing card and a business's page share. */

export interface ShopCard {
  handle: string;
  name: string;
  summary: string | null;
  trade: string | null;
  area: string;
  photo: string | null;
  logo: string | null;
  gallery: string[];
  website: string;
  book: string | null;
  whatsapp: string | null;
  phone?: string | null;
  rating: number | null;
  reviews: number;
  from: number | null;
  next: string | null;
  verified: boolean;
  registered: boolean;
  google: { rating: number | null; count: number; url: string | null; verified: boolean } | null;
  trust: number;
  open: { open: boolean; text: string } | null;
  /** Sprint 71: the website's own main button, where it has no booking page ("Book a free assessment"). */
  cta?: { label: string; url: string } | null;
  /** Sprint 74: its place on the map (the owner's pin), and how far it is when searching near the visitor. */
  pin?: { lat: number; lng: number } | null;
  km?: number | null;
  /** A sample business on a new server (Sprint 67), shown as one. */
  sample?: boolean;
}

export function trustTier(score: number): { label: string; bg: string; fg: string } {
  if (score >= 80) return { label: 'Highly trusted', bg: '#E3F5EA', fg: '#14532D' };
  if (score >= 60) return { label: 'Trusted', bg: '#EFEAFF', fg: '#3B1F9E' };
  if (score >= 35) return { label: 'Building trust', bg: '#FFF4DB', fg: '#6B4200' };
  return { label: 'New on WURK', bg: '#F1EFF6', fg: '#4D4766' };
}

/** "Trust 86 · Highly trusted" — the WURK Trust Score, out of 100. */
export function TrustBadge({ score, size = 'sm' }: { score: number; size?: 'sm' | 'lg' }) {
  const t = trustTier(score);
  return (
    <span
      className={`inline-flex items-center gap-1.5 rounded-full font-bold ${size === 'lg' ? 'px-4 py-2 text-base' : 'px-2.5 py-1 text-xs'}`}
      style={{ background: t.bg, color: t.fg }}
    >
      <ShieldCheck aria-hidden className={size === 'lg' ? 'size-5' : 'size-3.5'} />
      <span>
        Trust {score}
        <span className="sr-only"> out of 100</span>
      </span>
      <span className="font-semibold opacity-80">· {t.label}</span>
    </span>
  );
}

export function Stars({ rating, label }: { rating: number; label?: string }) {
  return (
    <span className="inline-flex items-center gap-1 font-semibold">
      <Star aria-hidden className="size-4 fill-[#F5A623] text-[#F5A623]" />
      <span>{rating.toFixed(1)}</span>
      {label && <span className="font-normal text-[#4D4766]">{label}</span>}
    </span>
  );
}

export function Verified({ registered }: { registered: boolean }) {
  return (
    <span
      className="inline-flex items-center gap-1 rounded-full bg-[#E3F5EA] px-2 py-0.5 text-xs font-bold text-[#14532D]"
      title={registered ? 'ID checked by WURK and a registered company' : 'ID checked by WURK'}
    >
      <BadgeCheck aria-hidden className="size-3.5" />
      {registered ? 'Verified · Registered' : 'Verified'}
    </span>
  );
}

const PALETTE = ['#5A39D8', '#0F766E', '#B45309', '#BE185D', '#1D4ED8', '#7C2D12'];

/** A colour of the business's own, picked from its name (its initials, and a cover while it has no photo). */
export function nameColour(name: string): string {
  return PALETTE[[...name].reduce((n, c) => n + c.charCodeAt(0), 0) % PALETTE.length] ?? '#5A39D8';
}

/** Sprint 71: a cover for a business with no photo yet — its own colour, never a blank box. */
export function CoverFallback({ name }: { name: string }) {
  const c = nameColour(name);
  return (
    <div
      aria-hidden
      className="absolute inset-0"
      style={{
        background: `radial-gradient(60% 90% at 85% 10%, ${c}cc 0%, transparent 70%), radial-gradient(50% 80% at 0% 100%, ${c}99 0%, transparent 70%), linear-gradient(135deg, #1A1433 0%, ${c} 140%)`,
      }}
    />
  );
}

/** The business's logo, or its initials on a colour picked from its name. */
export function LogoMark({
  name,
  logo,
  size,
}: {
  name: string;
  logo: string | null;
  size: number;
}) {
  const initials = name
    .split(/\s+/)
    .filter((w) => /[A-Za-z0-9]/.test(w))
    .slice(0, 2)
    .map((w) => w[0]?.toUpperCase())
    .join('');
  const colour = nameColour(name);
  return logo ? (
    <img
      src={logo}
      alt=""
      width={size}
      height={size}
      className="shrink-0 rounded-2xl bg-white object-contain p-1.5 shadow-md ring-4 ring-white"
      style={{ width: size, height: size }}
    />
  ) : (
    <span
      aria-hidden
      className="font-display grid shrink-0 place-items-center rounded-2xl font-extrabold text-white shadow-md ring-4 ring-white"
      style={{ width: size, height: size, background: colour, fontSize: size / 2.6 }}
    >
      {initials}
    </span>
  );
}

export function nextFree(iso: string): string {
  return new Date(iso).toLocaleString('en-ZA', {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
    timeZone: 'Africa/Johannesburg',
  });
}

/**
 * Sprint 76: count a tap on a way to reach a business (book, WhatsApp, call, website, directions, share, save) for its
 * owner's results — sent as the page goes, counts only.
 */
export function tap(
  handle: string,
  kind: 'book' | 'whatsapp' | 'call' | 'website' | 'directions' | 'share' | 'save',
): void {
  try {
    const body = new FormData();
    body.append('kind', kind);
    if (!navigator.sendBeacon?.(`/b/${handle}/tap`, body)) {
      void fetch(`/b/${handle}/tap`, { method: 'POST', body, keepalive: true }).catch(() => null);
    }
  } catch {
    /* counting never gets in the way */
  }
}
