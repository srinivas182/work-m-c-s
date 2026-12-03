import { useState } from 'react';
import {
  CalendarCheck,
  Clock,
  ExternalLink,
  Globe,
  MapPin,
  MessageCircle,
  Phone,
} from 'lucide-react';
import { Site, rand, type SiteProps } from '../components/Site';
import {
  LogoMark,
  Stars,
  TrustBadge,
  Verified,
  nextFree,
  trustTier,
  type ShopCard,
} from '../components/ShopLocal';
import { industryPage } from '../industries';

interface Props extends SiteProps {
  listing: ShopCard & {
    tradeName: string | null;
    tradeSlug: string | null;
    phone: string | null;
    services: { name: string; price: number; from: boolean }[];
    hours: { opens: string; closes: string }[] | null;
    trustParts: { label: string; points: number; max: number }[];
    map: string | null;
  };
}

const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

/**
 * wurkafrica.com/b/{handle}: one business in Shop Local (Sprint 34; grand, Sprint 70) — its cover and logo, why to
 * trust it (Trust Score, verification, ratings), what it costs, when it's open, and one tap to book or message it.
 */
export default function Listing(props: Props) {
  const l = props.listing;
  const cover = l.photo ?? l.gallery[0] ?? null;
  const photos = l.gallery.filter((g) => g !== cover).slice(0, 6);
  const tier = trustTier(l.trust);
  const today = (new Date().getDay() + 6) % 7;
  const [allServices, setAllServices] = useState(false);
  return (
    <Site
      {...props}
      title={`${l.name}${l.area ? ` · ${l.area}` : ''}`}
      description={l.summary ?? `${l.name} on WURK Shop Local.`}
    >
      <article className="pb-28 sm:pb-20">
        <header className="relative">
          <div className="relative h-[42vh] max-h-[460px] min-h-[260px] overflow-hidden bg-[#1A1433]">
            {cover ? (
              <img src={cover} alt="" className="absolute inset-0 h-full w-full object-cover" />
            ) : (
              <div
                aria-hidden
                className="absolute inset-0"
                style={{
                  background:
                    'radial-gradient(50rem 24rem at 80% 0%, #5A39D8 0%, transparent 60%), radial-gradient(40rem 20rem at 0% 100%, #0F766E 0%, transparent 60%), #1A1433',
                }}
              />
            )}
            <div
              aria-hidden
              className="absolute inset-0 bg-gradient-to-t from-[#1A1433]/90 via-[#1A1433]/30 to-transparent"
            />
            <nav aria-label="Breadcrumb" className="absolute top-4 left-0 w-full">
              <p className="mx-auto max-w-6xl px-5 text-sm text-white/85 sm:px-8">
                <a href="/find" className="underline">
                  Shop Local
                </a>
                {l.tradeSlug && (
                  <>
                    {' · '}
                    <a href={industryPage(l.tradeSlug)} className="underline">
                      {l.tradeName}
                    </a>
                  </>
                )}
              </p>
            </nav>
          </div>
          <div className="mx-auto -mt-24 max-w-6xl px-5 sm:-mt-28 sm:px-8">
            <div className="relative flex flex-col gap-4 sm:flex-row sm:items-end">
              <LogoMark name={l.name} logo={l.logo} size={112} />
              <div className="min-w-0 text-[#1A1433] sm:pb-2 sm:text-white">
                <h1 className="font-display text-4xl font-extrabold tracking-[-0.03em] [overflow-wrap:anywhere] sm:text-5xl sm:drop-shadow">
                  {l.name}
                </h1>
                <p className="mt-1 text-[#4D4766] sm:text-white/85">
                  {[l.tradeName, l.area].filter(Boolean).join(' · ')}
                </p>
              </div>
            </div>
            <div className="mt-5 flex flex-wrap items-center gap-2">
              {!l.sample && <TrustBadge score={l.trust} size="lg" />}
              {l.verified && <Verified registered={l.registered} />}
              {l.google?.verified && (
                <span className="rounded-full bg-[#E8F0FE] px-2 py-0.5 text-xs font-bold text-[#1A4FB8]">
                  Google verified
                </span>
              )}
              {l.open && (
                <span
                  className={`inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold ${l.open.open ? 'bg-[#E3F5EA] text-[#14532D]' : 'bg-[#F1EFF6] text-[#4D4766]'}`}
                >
                  <Clock aria-hidden className="size-3.5" />
                  {l.open.text}
                </span>
              )}
              {l.sample && (
                <span className="rounded-full bg-[#FFF1D6] px-3 py-1 text-xs font-bold text-[#7A4A00]">
                  Sample business — shown to give you an idea of Shop Local
                </span>
              )}
            </div>
          </div>
        </header>

        <div className="mx-auto mt-8 grid max-w-6xl gap-8 px-5 sm:px-8 lg:grid-cols-[1fr_22rem]">
          <div className="grid min-w-0 content-start gap-10">
            {l.summary && <p className="text-xl leading-relaxed text-[#2E2950]">{l.summary}</p>}
            <Actions l={l} className="hidden sm:flex" />

            {l.services.length > 0 && (
              <section aria-labelledby="services">
                <h2 id="services" className="font-display text-2xl font-extrabold">
                  Services and prices
                </h2>
                <ul className="mt-4 overflow-hidden rounded-2xl bg-white ring-1 ring-[#E7E3F5]">
                  {(allServices ? l.services : l.services.slice(0, 8)).map((s) => (
                    <li
                      key={s.name}
                      className="flex justify-between gap-4 border-b border-[#F1EEFB] px-5 py-3.5 last:border-0"
                    >
                      <span>{s.name}</span>
                      <span className="shrink-0 font-semibold">
                        {s.price > 0 ? `${s.from ? 'from ' : ''}${rand(s.price)}` : 'Ask'}
                      </span>
                    </li>
                  ))}
                </ul>
                {l.services.length > 8 && !allServices && (
                  <button
                    type="button"
                    onClick={() => setAllServices(true)}
                    className="mt-3 font-semibold text-[#5A39D8] underline"
                  >
                    Show all {l.services.length} services
                  </button>
                )}
                <p className="mt-2 text-sm text-[#4D4766]">
                  Prices as published on the business’s own website.
                </p>
              </section>
            )}

            {photos.length > 0 && (
              <section aria-labelledby="photos">
                <h2 id="photos" className="font-display text-2xl font-extrabold">
                  Photos
                </h2>
                <ul className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                  {photos.map((g) => (
                    <li key={g}>
                      <img
                        src={g}
                        alt=""
                        loading="lazy"
                        className="aspect-square w-full rounded-2xl object-cover"
                      />
                    </li>
                  ))}
                </ul>
              </section>
            )}

            {l.hours && l.hours.length === 7 && (
              <section aria-labelledby="hours">
                <h2 id="hours" className="font-display text-2xl font-extrabold">
                  Opening hours
                </h2>
                <dl className="mt-4 grid max-w-md gap-1 rounded-2xl bg-white p-5 ring-1 ring-[#E7E3F5]">
                  {DAYS.map((d, i) => (
                    <div
                      key={d}
                      className={`flex justify-between gap-4 py-1 ${i === today ? 'font-bold' : ''}`}
                    >
                      <dt>{d}</dt>
                      <dd>
                        {l.hours?.[i]?.opens
                          ? `${l.hours[i]?.opens} – ${l.hours[i]?.closes}`
                          : 'Closed'}
                      </dd>
                    </div>
                  ))}
                </dl>
              </section>
            )}
          </div>

          <aside className="grid content-start gap-5 lg:sticky lg:top-24">
            {!l.sample && (
              <section
                aria-labelledby="trust"
                className="rounded-3xl bg-white p-6 ring-1 ring-[#E7E3F5]"
              >
                <h2 id="trust" className="font-semibold text-[#4D4766]">
                  WURK Trust Score
                </h2>
                <p className="mt-1 flex items-baseline gap-2">
                  <span className="font-display text-5xl font-extrabold" style={{ color: tier.fg }}>
                    {l.trust}
                  </span>
                  <span className="text-[#4D4766]">/ 100 · {tier.label}</span>
                </p>
                <ul className="mt-4 grid gap-3">
                  {l.trustParts.map((p) => (
                    <li key={p.label} className="text-sm">
                      <span className="flex justify-between">
                        <span>{p.label}</span>
                        <span className="font-semibold tabular-nums">
                          {p.points}/{p.max}
                        </span>
                      </span>
                      <span className="mt-1 block h-1.5 overflow-hidden rounded-full bg-[#F1EEFB]">
                        <span
                          className="block h-full rounded-full bg-[#5A39D8]"
                          style={{ width: `${p.max ? (100 * p.points) / p.max : 0}%` }}
                        />
                      </span>
                    </li>
                  ))}
                </ul>
                <p className="mt-4 text-xs text-[#4D4766]">
                  Earned, never bought.{' '}
                  <a href="/find#trust" className="underline">
                    How it works
                  </a>
                </p>
              </section>
            )}

            {(l.reviews > 0 || l.google) && (
              <section
                aria-labelledby="ratings"
                className="rounded-3xl bg-white p-6 ring-1 ring-[#E7E3F5]"
              >
                <h2 id="ratings" className="font-semibold text-[#4D4766]">
                  Ratings
                </h2>
                <div className="mt-3 grid gap-3">
                  {l.rating !== null && l.reviews > 0 && (
                    <p className="flex items-center justify-between">
                      <Stars rating={l.rating} />
                      <span className="text-sm text-[#4D4766]">
                        {l.reviews} {l.reviews === 1 ? 'review' : 'reviews'} on WURK
                      </span>
                    </p>
                  )}
                  {l.google && (
                    <p className="flex items-center justify-between gap-2">
                      {l.google.rating !== null ? (
                        <Stars rating={l.google.rating} />
                      ) : (
                        <span>Google</span>
                      )}
                      {l.google.url ? (
                        <a
                          href={l.google.url}
                          target="_blank"
                          rel="noopener nofollow"
                          className="inline-flex items-center gap-1 text-sm text-[#1A4FB8] underline"
                        >
                          {l.google.count} on Google
                          <ExternalLink aria-hidden className="size-3.5" />
                        </a>
                      ) : (
                        <span className="text-sm text-[#4D4766]">{l.google.count} on Google</span>
                      )}
                    </p>
                  )}
                </div>
              </section>
            )}

            <section
              aria-labelledby="where"
              className="rounded-3xl bg-white p-6 ring-1 ring-[#E7E3F5]"
            >
              <h2 id="where" className="font-semibold text-[#4D4766]">
                Find them
              </h2>
              <ul className="mt-3 grid gap-2 text-[15px]">
                {l.area && (
                  <li className="flex items-center gap-2">
                    <MapPin aria-hidden className="size-4 text-[#5A39D8]" />
                    {l.map ? (
                      <a href={l.map} target="_blank" rel="noopener nofollow" className="underline">
                        {l.area} — directions
                      </a>
                    ) : (
                      l.area
                    )}
                  </li>
                )}
                <li className="flex items-center gap-2">
                  <Globe aria-hidden className="size-4 text-[#5A39D8]" />
                  <a href={l.website} className="[overflow-wrap:anywhere] underline">
                    {l.website.replace(/^https?:\/\/|\/$/g, '')}
                  </a>
                </li>
                {l.next && (
                  <li className="flex items-center gap-2 font-semibold text-[#17803F]">
                    <CalendarCheck aria-hidden className="size-4" />
                    Next free {nextFree(l.next)}
                  </li>
                )}
              </ul>
            </section>
          </aside>
        </div>

        {/* Phones: the ways to reach them stay at hand. */}
        <div className="fixed inset-x-0 bottom-0 z-40 border-t border-[#E7E3F5] bg-white/95 py-3 pr-20 pl-4 backdrop-blur sm:hidden">
          <Actions l={l} className="flex" compact />
        </div>
      </article>
    </Site>
  );
}

function Actions({
  l,
  className,
  compact = false,
}: {
  l: Props['listing'];
  className: string;
  compact?: boolean;
}) {
  const pill = compact
    ? 'inline-flex flex-1 items-center justify-center gap-1.5 rounded-full py-3 text-sm font-semibold'
    : 'inline-flex items-center gap-2 rounded-full px-6 py-3 font-semibold';
  return (
    <p className={`${className} flex-wrap gap-3`}>
      {l.book && (
        <a href={l.book} className={`${pill} bg-[#5A39D8] text-white`}>
          <CalendarCheck aria-hidden className="size-4" />
          Book now
        </a>
      )}
      {l.whatsapp && (
        <a href={l.whatsapp} className={`${pill} bg-[#17803F] text-white`}>
          <MessageCircle aria-hidden className="size-4" />
          WhatsApp
        </a>
      )}
      {l.phone && (
        <a href={`tel:${l.phone.replace(/\s/g, '')}`} className={`${pill} ring-1 ring-[#D8D3EA]`}>
          <Phone aria-hidden className="size-4" />
          Call
        </a>
      )}
      {!compact && (
        <a href={l.website} className={`${pill} ring-1 ring-[#D8D3EA]`}>
          <Globe aria-hidden className="size-4" />
          Website
        </a>
      )}
      {compact && !l.book && !l.whatsapp && !l.phone && (
        <a href={l.website} className={`${pill} bg-[#5A39D8] text-white`}>
          <Globe aria-hidden className="size-4" />
          Visit website
        </a>
      )}
    </p>
  );
}
