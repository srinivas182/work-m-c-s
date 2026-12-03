import { CalendarCheck, Clock, MapPin, MessageCircle, Search } from 'lucide-react';
import { Site, rand, type SiteProps } from '../components/Site';
import {
  LogoMark,
  Stars,
  TrustBadge,
  Verified,
  nextFree,
  type ShopCard as Card,
} from '../components/ShopLocal';

interface Props extends SiteProps {
  title: string;
  q: string;
  trade: string | null;
  area: string;
  total: number;
  page: number;
  perPage: number;
  results: Card[];
  trades: { slug: string; name: string }[];
  popular: { city: string; trade: string | null; n: number }[];
}

const slug = (s: string) =>
  s
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '');

/** wurk.co.za/find (Sprint 34): find a local business by what it does and where. Free for every business; nobody pays to rank. */
export default function Find(props: Props) {
  const { results, total, page, perPage } = props;
  const tradeName = (s: string | null) => props.trades.find((t) => t.slug === s)?.name ?? '';
  const more = (p: number) => {
    const u = new URLSearchParams({
      q: props.q,
      area: props.area,
      trade: props.trade ?? '',
      page: String(p),
    });
    return `/find?${u.toString()}`;
  };
  const quick = props.trades.slice(0, 10);
  return (
    <Site
      {...props}
      title={props.title}
      description={`${props.title}: verified local businesses with real prices, ratings and online booking — Shop Local on WURK.`}
    >
      {/* Sprint 70: Shop Local — a grand front door, then the most trusted businesses first. */}
      <section className="relative overflow-hidden bg-[#1A1433] text-white">
        <div
          aria-hidden
          className="absolute inset-0 opacity-60"
          style={{
            background:
              'radial-gradient(60rem 30rem at 85% -10%, #5A39D8 0%, transparent 60%), radial-gradient(40rem 24rem at -10% 110%, #0F766E 0%, transparent 60%)',
          }}
        />
        <div className="relative mx-auto max-w-6xl px-5 pt-12 pb-24 sm:px-8 sm:pt-16">
          <p className="text-sm font-bold tracking-[0.18em] text-[#C9BCFF] uppercase">Shop Local</p>
          <h1 className="font-display mt-3 max-w-3xl text-4xl font-extrabold tracking-[-0.03em] sm:text-6xl">
            {props.title}
          </h1>
          <p className="mt-4 max-w-2xl text-lg text-white/80">
            Local businesses with real prices, verified owners and ratings you can trust. Book or
            WhatsApp them straight from here.
          </p>
        </div>
      </section>
      <div className="relative mx-auto -mt-14 max-w-6xl px-5 sm:px-8">
        <form
          action="/find"
          method="get"
          className="grid gap-3 rounded-3xl bg-white p-4 shadow-[0_30px_60px_-30px_rgba(26,20,51,.45)] ring-1 ring-[#E7E3F5] sm:grid-cols-[1fr_1fr_auto] sm:p-5"
        >
          <label className="grid gap-1 text-sm font-semibold">
            What
            <input
              name="q"
              defaultValue={props.q}
              placeholder="e.g. braids, plumber, cake"
              className="h-12 rounded-xl border border-[#D8D3EA] px-4 font-normal"
            />
          </label>
          <label className="grid gap-1 text-sm font-semibold">
            Where
            <input
              name="area"
              defaultValue={props.area}
              placeholder="e.g. Soweto, Durban North"
              className="h-12 rounded-xl border border-[#D8D3EA] px-4 font-normal"
            />
          </label>
          {props.trade && <input type="hidden" name="trade" value={props.trade} />}
          <button
            type="submit"
            className="inline-flex h-12 items-center justify-center gap-2 self-end rounded-full bg-[#5A39D8] px-7 font-semibold text-white hover:bg-[#4A2BC2]"
          >
            <Search aria-hidden className="size-4" />
            Search
          </button>
        </form>
        <nav aria-label="Popular categories" className="mt-4 flex gap-2 overflow-x-auto pb-1">
          {quick.map((t) => (
            <a
              key={t.slug}
              href={`/find?trade=${t.slug}${props.area ? `&area=${encodeURIComponent(props.area)}` : ''}`}
              className={`shrink-0 rounded-full px-3.5 py-1.5 text-sm font-medium ring-1 ${props.trade === t.slug ? 'bg-[#1A1433] text-white ring-[#1A1433]' : 'bg-white ring-[#D8D3EA] hover:bg-[#F1EEFB]'}`}
            >
              {t.name}
            </a>
          ))}
        </nav>
      </div>

      <section className="mx-auto max-w-6xl px-5 pt-8 pb-20 sm:px-8">
        <div className="flex flex-wrap items-baseline justify-between gap-2">
          <p className="text-[#4D4766]" role="status">
            {total === 0
              ? 'No businesses found yet — try fewer words or a nearby town.'
              : `${total} ${total === 1 ? 'business' : 'businesses'} · most trusted first`}
          </p>
          <a href="#trust" className="text-sm font-semibold text-[#5A39D8] underline">
            How the Trust Score works
          </a>
        </div>
        <ul className="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
          {results.map((c) => (
            <ListingCard key={c.handle} c={c} />
          ))}
        </ul>
        {total > page * perPage && (
          <div className="mt-8 text-center">
            <a
              href={more(page + 1)}
              className="inline-block rounded-full px-6 py-3 font-semibold ring-1 ring-[#D8D3EA] hover:bg-[#F1EEFB]"
            >
              More businesses
            </a>
          </div>
        )}

        <section
          id="trust"
          aria-labelledby="trust-h"
          className="mt-16 grid gap-6 rounded-3xl bg-white p-6 ring-1 ring-[#E7E3F5] sm:p-10 lg:grid-cols-[1fr_1.2fr]"
        >
          <div>
            <h2 id="trust-h" className="font-display text-3xl font-extrabold tracking-[-0.02em]">
              The WURK Trust Score
            </h2>
            <p className="mt-3 text-[#4D4766]">
              Out of 100. Nobody can pay for it — businesses earn it, and the most trusted are shown
              first.
            </p>
          </div>
          <ul className="grid gap-3 sm:grid-cols-2">
            {[
              ['30', 'Verified by WURK', 'The owner’s ID checked against a selfie'],
              ['25', 'Customer rating', 'Weighed by how many reviews it has'],
              ['15', 'Google Business Profile', 'Connected and verified by Google'],
              ['10', 'Registered company', 'Matched with the company registry'],
              ['10', 'Number of reviews', 'On WURK and on Google'],
              ['10', 'Complete listing', 'Logo, photos, hours and prices'],
            ].map(([n, t, d]) => (
              <li key={t} className="flex gap-3 rounded-2xl bg-[#FFFBF5] p-4">
                <span className="font-display text-2xl font-extrabold text-[#5A39D8]">{n}</span>
                <span>
                  <span className="block font-semibold">{t}</span>
                  <span className="text-sm text-[#4D4766]">{d}</span>
                </span>
              </li>
            ))}
          </ul>
        </section>

        {props.popular.length > 0 && (
          <nav aria-label="Browse by town" className="mt-14">
            <h2 className="text-xl font-bold">Browse</h2>
            <ul className="mt-3 flex flex-wrap gap-2">
              {props.popular.map((p) => (
                <li key={`${p.trade}-${p.city}`}>
                  <a
                    href={`/find/${p.trade}/${slug(p.city)}`}
                    className="inline-block rounded-full px-3 py-1 text-sm ring-1 ring-[#D8D3EA] hover:bg-[#F1EEFB]"
                  >
                    {tradeName(p.trade)} in {p.city}
                  </a>
                </li>
              ))}
            </ul>
          </nav>
        )}
        <aside className="mt-14 grid gap-6 overflow-hidden rounded-3xl bg-[#5A39D8] p-8 text-white sm:grid-cols-[1.4fr_1fr] sm:items-center sm:p-10">
          <div>
            <h2 className="font-display text-3xl font-extrabold tracking-[-0.02em]">
              Own a business? Get found by customers near you.
            </h2>
            <p className="mt-3 text-white/85">
              Every business on WURK is listed in Shop Local free — with your logo, prices, ratings
              and a Book button. No commission, and nobody pays to be first: raise your Trust Score
              to rise.
            </p>
          </div>
          <a
            href={props.signupUrl}
            className="justify-self-start rounded-full bg-white px-7 py-3.5 font-bold text-[#1A1433] sm:justify-self-end"
          >
            List my business free
          </a>
        </aside>
      </section>
    </Site>
  );
}

function ListingCard({ c }: { c: Card }) {
  const cover = c.photo ?? c.gallery[0] ?? null;
  return (
    <li className="group relative flex flex-col overflow-hidden rounded-3xl bg-white ring-1 ring-[#E7E3F5] transition-shadow hover:shadow-[0_24px_48px_-28px_rgba(26,20,51,.45)]">
      <div className="relative aspect-[16/9] bg-[#EFEAFF]">
        {cover ? (
          <img
            src={cover}
            alt=""
            loading="lazy"
            className="absolute inset-0 h-full w-full object-cover"
          />
        ) : (
          <div
            aria-hidden
            className="absolute inset-0"
            style={{ background: 'linear-gradient(135deg, #EFEAFF 0%, #FFE9D6 100%)' }}
          />
        )}
        <div
          aria-hidden
          className="absolute inset-0 bg-gradient-to-t from-black/40 via-transparent to-transparent"
        />
        <span className="absolute top-3 left-3">
          {c.sample ? (
            <span className="rounded-full bg-[#FFF1D6] px-2.5 py-1 text-xs font-bold text-[#7A4A00]">
              Sample business
            </span>
          ) : (
            <TrustBadge score={c.trust} />
          )}
        </span>
      </div>
      <div className="relative flex flex-1 flex-col gap-2 px-5 pt-9 pb-5">
        <span className="absolute -top-8 left-5">
          <LogoMark name={c.name} logo={c.logo} size={64} />
        </span>
        <h2 className="text-lg leading-tight font-bold">
          <a href={`/b/${c.handle}`} className="after:absolute after:inset-0 hover:underline">
            {c.name}
          </a>
        </h2>
        <p className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-[#4D4766]">
          {c.verified && <Verified registered={c.registered} />}
          <span>{[c.trade, c.area].filter(Boolean).join(' · ')}</span>
        </p>
        <p className="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
          {c.rating !== null && c.reviews > 0 && (
            <Stars rating={c.rating} label={`(${c.reviews})`} />
          )}
          {c.google?.rating != null && (
            <Stars rating={c.google.rating} label={`on Google (${c.google.count})`} />
          )}
          {c.from !== null && (
            <span className="text-[#4D4766]">from {rand(Math.round(c.from))}</span>
          )}
        </p>
        {(c.open || c.next) && (
          <p className="flex flex-wrap gap-x-3 text-sm font-semibold">
            {c.open && (
              <span className={c.open.open ? 'text-[#17803F]' : 'text-[#4D4766]'}>
                <Clock aria-hidden className="mr-1 inline size-3.5 align-[-2px]" />
                {c.open.text}
              </span>
            )}
            {c.next && (
              <span className="text-[#17803F]">
                <CalendarCheck aria-hidden className="mr-1 inline size-3.5 align-[-2px]" />
                Next free {nextFree(c.next)}
              </span>
            )}
          </p>
        )}
        {c.summary && <p className="line-clamp-2 text-[15px] text-[#2E2950]">{c.summary}</p>}
        <p className="relative z-10 mt-auto flex flex-wrap gap-2 pt-2">
          {c.book && (
            <a
              href={c.book}
              className="rounded-full bg-[#5A39D8] px-4 py-2 text-sm font-semibold text-white"
            >
              Book
            </a>
          )}
          {c.whatsapp && (
            <a
              href={c.whatsapp}
              className="inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-sm font-semibold text-[#17803F] ring-1 ring-[#BFE3CC]"
            >
              <MessageCircle aria-hidden className="size-4" />
              WhatsApp
            </a>
          )}
          <a
            href={`/b/${c.handle}`}
            className="inline-flex items-center gap-1 rounded-full px-4 py-2 text-sm font-semibold ring-1 ring-[#D8D3EA]"
          >
            <MapPin aria-hidden className="size-4" />
            View
          </a>
        </p>
      </div>
    </li>
  );
}
