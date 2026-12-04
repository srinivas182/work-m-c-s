import { useState } from 'react';
import {
  Award,
  CalendarCheck,
  Check,
  Clock,
  ExternalLink,
  Globe,
  Heart,
  Mail,
  MapPin,
  MessageCircle,
  Phone,
  QrCode,
  Quote,
  Share2,
  Star,
} from 'lucide-react';
import { ShopMap, toggleSaved, useSaved } from '../components/ShopMap';
import { Site, rand, type SiteProps } from '../components/Site';
import {
  CoverFallback,
  LogoMark,
  Stars,
  TrustBadge,
  Verified,
  nextFree,
  tap,
  trustTier,
  type ShopCard,
} from '../components/ShopLocal';
import { industryPage } from '../industries';

interface Profile {
  highlights: string[];
  about: { heading: string; text: string; image: string | null }[];
  features: { title: string; text: string; image: string | null }[];
  stats: { value: string; label: string }[];
  team: { name: string; role: string; photo: string | null }[];
  faqs: { question: string; answer: string }[];
  accreditations: { name: string; detail: string }[];
  reviews: {
    name: string;
    rating: number;
    comment: string | null;
    reply: string | null;
    date: string;
  }[];
  testimonials: { quote: string; name: string; detail: string; rating: number }[];
  address: string | null;
  email: string | null;
}

type L = ShopCard & {
  tradeName: string | null;
  tradeSlug: string | null;
  phone: string | null;
  services: { name: string; price: number; from: boolean }[];
  hours: { opens: string; closes: string }[] | null;
  trustParts: { label: string; points: number; max: number }[];
  map: string | null;
  profile: Profile;
  /** Sprint 74: its Shop Local address and QR code, to share */
  url: string;
  qr: string;
};

interface Props extends SiteProps {
  listing: L;
  mapStyle: string;
}

const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

const card = 'rounded-3xl bg-white p-6 ring-1 ring-[#E7E3F5]';
const h2 = 'font-display text-2xl font-extrabold tracking-[-0.02em] sm:text-3xl';

/**
 * wurkafrica.com/b/{handle}: a business's profile on Shop Local (Sprint 34; grand, 70; a full profile, 71). Everything
 * its own website says about it — its story, what it offers and costs, its team, photos, questions, accreditations —
 * with why to trust it (Trust Score, verification, ratings, latest reviews), when it's open, and one tap to book or
 * message it. A sample business shows its design's example business, marked as a sample.
 */
export default function Listing(props: Props) {
  const l = props.listing;
  const p = l.profile;
  const cover = l.photo ?? l.gallery[0] ?? null;
  const used = new Set([cover, ...p.about.map((a) => a.image), ...p.features.map((f) => f.image)]);
  const photos = l.gallery.filter((g) => !used.has(g)).slice(0, 7);
  const allPhotos = photos.length >= 3 ? photos : l.gallery.filter((g) => g !== cover).slice(0, 7);
  const today = (new Date().getDay() + 6) % 7;
  const [allServices, setAllServices] = useState(false);
  const hasHours = l.hours !== null && l.hours.length === 7;
  const tabs = [
    ['about', 'About', p.about.length > 0 || p.features.length > 0],
    ['prices', 'Prices', l.services.length > 0],
    ['photos', 'Photos', allPhotos.length > 0],
    ['team', 'Team', p.team.length > 0],
    ['reviews', 'Reviews', p.reviews.length > 0 || p.testimonials.length > 0],
    ['questions', 'Questions', p.faqs.length > 0],
    ['visit', 'Hours & location', true],
  ] as const;

  return (
    <Site
      {...props}
      title={`${l.name}${l.area ? ` · ${l.area}` : ''}`}
      description={l.summary ?? `${l.name} on WURK Shop Local.`}
    >
      <article className="pb-28 sm:pb-20">
        {/* Cover */}
        <header className="relative bg-[#1A1433] text-white">
          <div className="absolute inset-0 overflow-hidden">
            {cover ? (
              <img src={cover} alt="" className="h-full w-full object-cover" />
            ) : (
              <CoverFallback name={l.name} />
            )}
            <div
              aria-hidden
              className="absolute inset-0 bg-gradient-to-t from-[#1A1433] via-[#1A1433]/70 to-[#1A1433]/20"
            />
          </div>
          <div className="relative mx-auto flex min-h-[460px] max-w-6xl flex-col justify-between gap-10 px-5 pt-5 pb-8 sm:min-h-[520px] sm:px-8 sm:pb-10">
            <nav aria-label="Breadcrumb">
              <p className="text-sm text-white/85">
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
            <div>
              {l.sample && (
                <p className="mb-4 inline-block rounded-full bg-[#FFF1D6] px-3 py-1 text-xs font-bold text-[#7A4A00]">
                  Sample business — an example of a Shop Local profile
                </p>
              )}
              <div className="flex flex-col gap-4 sm:flex-row sm:items-end">
                <LogoMark name={l.name} logo={l.logo} size={104} />
                <div className="min-w-0">
                  <h1 className="font-display text-4xl font-extrabold tracking-[-0.03em] [overflow-wrap:anywhere] drop-shadow sm:text-6xl">
                    {l.name}
                  </h1>
                  <p className="mt-2 text-lg text-white/85">
                    {[l.tradeName, l.area].filter(Boolean).join(' · ')}
                  </p>
                </div>
              </div>
              <div className="mt-5 flex flex-wrap items-center gap-2">
                {!l.sample && <TrustBadge score={l.trust} size="lg" />}
                {l.verified && <Verified registered={l.registered} />}
                {l.google?.verified && (
                  <span className="rounded-full bg-[#E8F0FE] px-2.5 py-1 text-xs font-bold text-[#1A4FB8]">
                    Google verified
                  </span>
                )}
                {l.rating !== null && l.reviews > 0 && (
                  <span className="rounded-full bg-white/15 px-3 py-1 text-sm backdrop-blur">
                    <Stars rating={l.rating} label={`· ${l.reviews} on WURK`} />
                  </span>
                )}
                {l.google?.rating != null && (
                  <span className="rounded-full bg-white/15 px-3 py-1 text-sm backdrop-blur">
                    <Stars rating={l.google.rating} label={`· ${l.google.count} on Google`} />
                  </span>
                )}
                {l.open && (
                  <span
                    className={`inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-bold ${l.open.open ? 'bg-[#E3F5EA] text-[#14532D]' : 'bg-white/15 text-white'}`}
                  >
                    <Clock aria-hidden className="size-3.5" />
                    {l.open.text}
                  </span>
                )}
              </div>
              <Actions l={l} className="mt-6 hidden sm:flex" onDark />
            </div>
          </div>
        </header>

        {/* In-page menu */}
        <nav
          aria-label="On this page"
          className="sticky top-0 z-30 border-b border-[#E7E3F5] bg-[#FFFBF5]/95 backdrop-blur"
        >
          <ul
            tabIndex={0}
            className="mx-auto flex max-w-6xl gap-1 overflow-x-auto px-3 py-2 whitespace-nowrap sm:px-6"
          >
            {tabs
              .filter(([, , show]) => show)
              .map(([id, label]) => (
                <li key={id}>
                  <a
                    href={`#${id}`}
                    className="inline-block rounded-full px-4 py-2 text-sm font-semibold text-[#2E2950] hover:bg-[#EFEAFF]"
                  >
                    {label}
                  </a>
                </li>
              ))}
          </ul>
        </nav>

        <div className="mx-auto mt-10 grid max-w-6xl gap-10 px-5 sm:px-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
          <div className="grid min-w-0 content-start gap-14">
            {/* Intro */}
            <section aria-label="Introduction" className="grid gap-5">
              {l.summary && (
                <p className="text-xl leading-relaxed text-[#2E2950] sm:text-2xl">{l.summary}</p>
              )}
              {p.highlights.length > 0 && (
                <ul className="flex flex-wrap gap-2">
                  {p.highlights.map((h) => (
                    <li
                      key={h}
                      className="inline-flex items-center gap-1.5 rounded-full bg-[#EFEAFF] px-3 py-1.5 text-sm font-semibold text-[#3B1F9E]"
                    >
                      <Check aria-hidden className="size-4" />
                      {h}
                    </li>
                  ))}
                </ul>
              )}
              {p.stats.length > 0 && (
                <dl className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                  {p.stats.map((s) => (
                    <div
                      key={s.label + s.value}
                      className="flex flex-col-reverse rounded-2xl bg-white p-4 ring-1 ring-[#E7E3F5]"
                    >
                      <dt className="mt-1 text-sm text-[#4D4766]">{s.label}</dt>
                      <dd className="font-display text-3xl font-extrabold text-[#5A39D8]">
                        {s.value}
                      </dd>
                    </div>
                  ))}
                </dl>
              )}
            </section>

            {/* About */}
            {(p.about.length > 0 || p.features.length > 0) && (
              <section id="about" aria-labelledby="about-h" className="grid scroll-mt-20 gap-8">
                <h2 id="about-h" className={h2}>
                  About {l.name}
                </h2>
                {p.about.map((a, i) => (
                  <div
                    key={a.heading + i}
                    className={`grid items-center gap-6 ${a.image ? 'sm:grid-cols-2' : ''}`}
                  >
                    {a.image && (
                      <img
                        src={a.image}
                        alt=""
                        loading="lazy"
                        className={`aspect-[4/3] w-full rounded-3xl object-cover ${i % 2 ? 'sm:order-2' : ''}`}
                      />
                    )}
                    <div>
                      {a.heading && <h3 className="text-xl font-bold">{a.heading}</h3>}
                      <p className="mt-2 text-lg leading-relaxed text-[#2E2950]">{a.text}</p>
                    </div>
                  </div>
                ))}
                {p.features.length > 0 && (
                  <div>
                    <h3 className="text-xl font-bold">What they offer</h3>
                    <ul className="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                      {p.features.map((f) => (
                        <li
                          key={f.title}
                          className="overflow-hidden rounded-2xl bg-white ring-1 ring-[#E7E3F5]"
                        >
                          {f.image && (
                            <img
                              src={f.image}
                              alt=""
                              loading="lazy"
                              className="aspect-[16/10] w-full object-cover"
                            />
                          )}
                          <div className="p-4">
                            <p className="font-bold">{f.title}</p>
                            {f.text && <p className="mt-1 text-[15px] text-[#4D4766]">{f.text}</p>}
                          </div>
                        </li>
                      ))}
                    </ul>
                  </div>
                )}
              </section>
            )}

            {/* Prices */}
            {l.services.length > 0 && (
              <section id="prices" aria-labelledby="prices-h" className="scroll-mt-20">
                <h2 id="prices-h" className={h2}>
                  Services and prices
                </h2>
                <ul className="mt-5 overflow-hidden rounded-3xl bg-white ring-1 ring-[#E7E3F5]">
                  {(allServices ? l.services : l.services.slice(0, 8)).map((s) => (
                    <li
                      key={s.name}
                      className="flex items-baseline justify-between gap-4 border-b border-[#F1EEFB] px-5 py-4 last:border-0"
                    >
                      <span className="font-medium">{s.name}</span>
                      <span className="shrink-0 font-bold text-[#1A1433]">
                        {s.price > 0 ? (
                          `${s.from ? 'from ' : ''}${rand(s.price)}`
                        ) : (
                          <span className="font-semibold text-[#4D4766]">Price on request</span>
                        )}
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
                  Prices as published on {l.sample ? 'its' : 'the business’s'} own website.
                </p>
              </section>
            )}

            {/* Photos */}
            {allPhotos.length > 0 && (
              <section id="photos" aria-labelledby="photos-h" className="scroll-mt-20">
                <h2 id="photos-h" className={h2}>
                  Photos
                </h2>
                <ul className="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                  {allPhotos.map((g, i) => (
                    <li key={g} className={i === 0 ? 'col-span-2 row-span-2' : ''}>
                      <img
                        src={g}
                        alt=""
                        loading="lazy"
                        className="aspect-square h-full w-full rounded-2xl object-cover"
                      />
                    </li>
                  ))}
                </ul>
              </section>
            )}

            {/* Team */}
            {p.team.length > 0 && (
              <section id="team" aria-labelledby="team-h" className="scroll-mt-20">
                <h2 id="team-h" className={h2}>
                  Meet the team
                </h2>
                <ul className="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3">
                  {p.team.map((t) => (
                    <li
                      key={t.name}
                      className="rounded-3xl bg-white p-4 text-center ring-1 ring-[#E7E3F5]"
                    >
                      {t.photo ? (
                        <img
                          src={t.photo}
                          alt=""
                          loading="lazy"
                          className="mx-auto size-24 rounded-full object-cover"
                        />
                      ) : (
                        <span className="mx-auto block w-fit">
                          <LogoMark name={t.name} logo={null} size={96} />
                        </span>
                      )}
                      <p className="mt-3 font-bold">{t.name}</p>
                      {t.role && <p className="text-sm text-[#4D4766]">{t.role}</p>}
                    </li>
                  ))}
                </ul>
              </section>
            )}

            {/* Reviews */}
            {(p.reviews.length > 0 || p.testimonials.length > 0) && (
              <section id="reviews" aria-labelledby="reviews-h" className="grid scroll-mt-20 gap-5">
                <h2 id="reviews-h" className={h2}>
                  What customers say
                </h2>
                {p.reviews.length > 0 && (
                  <ul className="grid gap-4 sm:grid-cols-2">
                    {p.reviews.map((r, i) => (
                      <li key={r.name + r.date + i} className={card}>
                        <p
                          className="flex items-center gap-0.5"
                          aria-label={`${r.rating} out of 5 stars`}
                        >
                          {[1, 2, 3, 4, 5].map((n) => (
                            <Star
                              key={n}
                              aria-hidden
                              className={`size-4 ${n <= r.rating ? 'fill-[#F5A623] text-[#F5A623]' : 'text-[#D8D3EA]'}`}
                            />
                          ))}
                        </p>
                        {r.comment && <p className="mt-3 text-[#2E2950]">{r.comment}</p>}
                        <p className="mt-3 text-sm font-semibold">
                          {r.name}
                          <span className="font-normal text-[#4D4766]"> · {r.date} · on WURK</span>
                        </p>
                        {r.reply && (
                          <p className="mt-3 rounded-2xl bg-[#F6F4FC] p-3 text-sm text-[#2E2950]">
                            <span className="font-semibold">Reply from {l.name}: </span>
                            {r.reply}
                          </p>
                        )}
                      </li>
                    ))}
                  </ul>
                )}
                {p.testimonials.length > 0 && (
                  <>
                    <ul className="grid gap-4 sm:grid-cols-3">
                      {p.testimonials.map((t, i) => (
                        <li key={t.name + i} className={card}>
                          <Quote aria-hidden className="size-6 text-[#5A39D8]" />
                          <p className="mt-2 text-[#2E2950]">{t.quote}</p>
                          <p className="mt-3 text-sm font-semibold">
                            {t.name}
                            {t.detail && (
                              <span className="font-normal text-[#4D4766]"> · {t.detail}</span>
                            )}
                          </p>
                        </li>
                      ))}
                    </ul>
                    <p className="text-sm text-[#4D4766]">
                      {l.sample
                        ? 'Example reviews from this sample business — a real business shows its customers’ reviews here.'
                        : 'As published on the business’s own website.'}
                    </p>
                  </>
                )}
              </section>
            )}

            {/* Questions */}
            {p.faqs.length > 0 && (
              <section id="questions" aria-labelledby="questions-h" className="scroll-mt-20">
                <h2 id="questions-h" className={h2}>
                  Good to know
                </h2>
                <div className="mt-5 divide-y divide-[#F1EEFB] overflow-hidden rounded-3xl bg-white ring-1 ring-[#E7E3F5]">
                  {p.faqs.map((f) => (
                    <details key={f.question} className="group px-5 py-4">
                      <summary className="cursor-pointer list-none font-semibold marker:hidden">
                        <span className="flex justify-between gap-4">
                          {f.question}
                          <span aria-hidden className="text-[#5A39D8] group-open:rotate-45">
                            +
                          </span>
                        </span>
                      </summary>
                      <p className="mt-2 text-[#2E2950]">{f.answer}</p>
                    </details>
                  ))}
                </div>
              </section>
            )}
          </div>

          {/* Side */}
          <aside className="grid content-start gap-5 lg:sticky lg:top-20">
            <section aria-labelledby="contact-h" className={`${card} hidden lg:block`}>
              <h2 id="contact-h" className="font-display text-xl font-extrabold">
                {l.book ? 'Book with ' : 'Contact '}
                {l.name}
              </h2>
              {l.next && (
                <p className="mt-2 flex items-center gap-2 font-semibold text-[#17803F]">
                  <CalendarCheck aria-hidden className="size-4" />
                  Next free {nextFree(l.next)}
                </p>
              )}
              {l.from !== null && (
                <p className="mt-1 text-[#4D4766]">Prices from {rand(Math.round(l.from))}</p>
              )}
              <Actions l={l} className="mt-4 flex flex-col [&>a]:justify-center" />
            </section>

            <ShareCard l={l} />

            {!l.sample && <TrustCard l={l} />}

            <section id="visit" aria-labelledby="visit-h" className={`${card} scroll-mt-20`}>
              <h2 id="visit-h" className="font-display text-xl font-extrabold">
                Hours & location
              </h2>
              {l.pin && (
                <ShopMap
                  style={props.mapStyle}
                  label={`Where ${l.name} is`}
                  className="mt-4 h-56"
                  markers={[{ lat: l.pin.lat, lng: l.pin.lng, label: l.name, sub: l.area }]}
                />
              )}
              {hasHours && (
                <dl className="mt-4 grid gap-1 text-[15px]">
                  {DAYS.map((d, i) => (
                    <div
                      key={d}
                      className={`flex justify-between gap-4 ${i === today ? 'font-bold' : ''}`}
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
              )}
              <ul className="mt-4 grid gap-2.5 text-[15px]">
                {(p.address || l.area) && (
                  <li className="flex gap-2">
                    <MapPin aria-hidden className="mt-0.5 size-4 shrink-0 text-[#5A39D8]" />
                    {l.map ? (
                      <a
                        href={l.map}
                        target="_blank"
                        rel="noopener nofollow"
                        onClick={() => tap(l.handle, 'directions')}
                        className="underline"
                      >
                        {p.address ?? l.area} — directions
                      </a>
                    ) : (
                      (p.address ?? l.area)
                    )}
                  </li>
                )}
                <li className="flex gap-2">
                  <Globe aria-hidden className="mt-0.5 size-4 shrink-0 text-[#5A39D8]" />
                  <a href={l.website} className="[overflow-wrap:anywhere] underline">
                    {l.website.replace(/^https?:\/\/|\/$/g, '')}
                  </a>
                </li>
                {p.email && (
                  <li className="flex gap-2">
                    <Mail aria-hidden className="mt-0.5 size-4 shrink-0 text-[#5A39D8]" />
                    <a href={`mailto:${p.email}`} className="[overflow-wrap:anywhere] underline">
                      {p.email}
                    </a>
                  </li>
                )}
              </ul>
            </section>

            {p.accreditations.length > 0 && (
              <section aria-labelledby="accred-h" className={card}>
                <h2 id="accred-h" className="font-display text-xl font-extrabold">
                  Registered with
                </h2>
                <ul className="mt-3 grid gap-2.5">
                  {p.accreditations.map((a) => (
                    <li key={a.name} className="flex gap-2 text-[15px]">
                      <Award aria-hidden className="mt-0.5 size-4 shrink-0 text-[#5A39D8]" />
                      <span>
                        <span className="font-semibold">{a.name}</span>
                        {a.detail && <span className="text-[#4D4766]"> · {a.detail}</span>}
                      </span>
                    </li>
                  ))}
                </ul>
              </section>
            )}

            {l.google?.url && (
              <a
                href={l.google.url}
                target="_blank"
                rel="noopener nofollow"
                className="inline-flex items-center gap-1 text-sm text-[#1A4FB8] underline"
              >
                Read their reviews on Google
                <ExternalLink aria-hidden className="size-3.5" />
              </a>
            )}
          </aside>
        </div>

        {/* Closing call */}
        <section className="mx-auto mt-16 max-w-6xl px-5 sm:px-8">
          <div className="rounded-3xl bg-[#1A1433] p-8 text-white sm:p-12">
            <h2 className="font-display text-3xl font-extrabold tracking-[-0.02em]">
              {l.book ? `Ready to book with ${l.name}?` : `Get in touch with ${l.name}`}
            </h2>
            <p className="mt-2 text-white/80">
              {l.book
                ? 'Pick a time that suits you — it goes straight into their calendar.'
                : l.whatsapp
                  ? 'They usually reply quickest on WhatsApp.'
                  : 'Everything you need is on their website.'}
            </p>
            <Actions l={l} className="mt-6 flex" onDark />
          </div>
        </section>

        {/* Phones: the ways to reach them stay at hand. */}
        <div className="fixed inset-x-0 bottom-0 z-40 border-t border-[#E7E3F5] bg-white/95 py-3 pr-20 pl-4 backdrop-blur sm:hidden">
          <Actions l={l} className="flex" compact />
        </div>
      </article>
    </Site>
  );
}

function TrustCard({ l }: { l: L }) {
  const tier = trustTier(l.trust);
  return (
    <section aria-labelledby="trust" className={card}>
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
        {l.trustParts.map((t) => (
          <li key={t.label} className="text-sm">
            <span className="flex justify-between">
              <span>{t.label}</span>
              <span className="font-semibold tabular-nums">
                {t.points}/{t.max}
              </span>
            </span>
            <span className="mt-1 block h-1.5 overflow-hidden rounded-full bg-[#F1EEFB]">
              <span
                className="block h-full rounded-full bg-[#5A39D8]"
                style={{ width: `${t.max ? (100 * t.points) / t.max : 0}%` }}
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
  );
}

function Actions({
  l,
  className,
  compact = false,
  onDark = false,
}: {
  l: L;
  className: string;
  compact?: boolean;
  onDark?: boolean;
}) {
  const pill = compact
    ? 'inline-flex min-w-0 flex-1 items-center justify-center gap-1.5 rounded-full py-3 text-sm font-semibold'
    : 'inline-flex items-center gap-2 rounded-full px-6 py-3 font-semibold';
  const quiet = onDark ? 'bg-white/10 text-white ring-1 ring-white/40' : 'ring-1 ring-[#D8D3EA]';
  const main = l.book
    ? { href: l.book, label: 'Book now' }
    : l.cta
      ? { href: l.cta.url, label: l.cta.label }
      : null;
  return (
    <p className={`${className} flex-wrap gap-3`}>
      {main && (
        <a
          href={main.href}
          onClick={() => tap(l.handle, l.book ? 'book' : 'website')}
          className={`${pill} bg-[#5A39D8] text-white`}
        >
          <CalendarCheck aria-hidden className="size-4 shrink-0" />
          <span className="truncate">{compact && l.book ? 'Book' : main.label}</span>
        </a>
      )}
      {l.whatsapp && (
        <a
          href={l.whatsapp}
          onClick={() => tap(l.handle, 'whatsapp')}
          className={`${pill} bg-[#17803F] text-white`}
        >
          <MessageCircle aria-hidden className="size-4" />
          WhatsApp
        </a>
      )}
      {l.phone && (
        <a
          href={`tel:${l.phone.replace(/\s/g, '')}`}
          onClick={() => tap(l.handle, 'call')}
          className={`${pill} ${quiet}`}
        >
          <Phone aria-hidden className="size-4" />
          Call
        </a>
      )}
      {(!compact || (!main && !l.whatsapp && !l.phone)) && (
        <a
          href={l.website}
          onClick={() => tap(l.handle, 'website')}
          className={`${pill} ${compact ? 'bg-[#5A39D8] text-white' : quiet}`}
        >
          <Globe aria-hidden className="size-4" />
          {compact ? 'Visit website' : 'Website'}
        </a>
      )}
    </p>
  );
}

/** Sprint 74: save it, share it, print its QR code. */
function ShareCard({ l }: { l: L }) {
  const saved = useSaved().includes(l.handle);
  const [copied, setCopied] = useState(false);
  const text = `${l.name}${l.area ? ` in ${l.area}` : ''} on WURK Shop Local`;
  const share = async () => {
    tap(l.handle, 'share');
    if (navigator.share) {
      try {
        await navigator.share({ title: l.name, text, url: l.url });
        return;
      } catch {
        /* closed, or not allowed: copy instead */
      }
    }
    try {
      await navigator.clipboard.writeText(l.url);
      setCopied(true);
      window.setTimeout(() => setCopied(false), 2500);
    } catch {
      window.prompt('Copy this link', l.url);
    }
  };
  const btn =
    'inline-flex items-center justify-center gap-2 rounded-full px-4 py-2.5 text-sm font-semibold ring-1 ring-[#D8D3EA] hover:bg-[#F1EEFB]';
  return (
    <section aria-labelledby="share-h" className={card}>
      <h2 id="share-h" className="font-display text-xl font-extrabold">
        Save or share
      </h2>
      <div className="mt-4 grid grid-cols-2 gap-2">
        <button
          type="button"
          aria-pressed={saved}
          onClick={() => {
            if (toggleSaved(l.handle)) tap(l.handle, 'save');
          }}
          className={btn}
        >
          <Heart aria-hidden className={`size-4 text-[#BE185D] ${saved ? 'fill-current' : ''}`} />
          {saved ? 'Saved' : 'Save'}
        </button>
        <button type="button" onClick={share} className={btn}>
          <Share2 aria-hidden className="size-4" />
          {copied ? 'Link copied' : 'Share'}
        </button>
        <a
          href={`https://wa.me/?text=${encodeURIComponent(`${text}: ${l.url}`)}`}
          onClick={() => tap(l.handle, 'share')}
          className={btn}
        >
          <MessageCircle aria-hidden className="size-4 text-[#17803F]" />
          WhatsApp
        </a>
        <a href={l.qr} download={`${l.handle}-qr.svg`} className={btn}>
          <QrCode aria-hidden className="size-4" />
          QR code
        </a>
      </div>
      <p className="sr-only" role="status">
        {copied ? 'Link copied' : ''}
      </p>
    </section>
  );
}
