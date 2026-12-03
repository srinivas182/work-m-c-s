import { ArrowRight, ChevronDown, Pause, Play } from 'lucide-react';
import { type ReactNode, useEffect, useState } from 'react';
import { PriceCards, type SalePackage } from '../components/PriceCards';
import { Site, type SiteProps } from '../components/Site';
import { GROUPS, INDUSTRIES, industryPage, rememberIndustry, signupFor } from '../industries';

interface Slide {
  key: string;
  /** The sign-up category (Website → SeedCategoriesCommand). */
  industry: string;
  word: string;
  tab: string;
  where: string;
  cta: string;
  /** What the owner gets — the outcome line under the headline. */
  outcome: string;
  ticks: string[];
  photo: string;
  alt: string;
  card: ReactNode;
  message: { from: string; text: string };
  paid: [string, string];
}

const line = (label: string, amount: string) => (
  <span className="flex justify-between gap-4">
    <span>{label}</span>
    <b>{amount}</b>
  </span>
);

const SLIDES: Slide[] = [
  {
    key: 'salon',
    industry: 'salon-beauty',
    word: 'salon',
    tab: 'Salons',
    where: 'Hair salon · Soweto',
    cta: 'Start free for salons',
    outcome: 'Fill every chair without answering the phone all day.',
    ticks: [
      'Clients book and pay a deposit, even at midnight',
      'WhatsApp reminders cut no-shows',
      'Every stylist gets their own diary',
    ],
    photo: 'hero-salon',
    alt: 'A stylist braiding a client’s hair in a salon',
    card: (
      <>
        <p className="text-xs text-[#4D4766]">glow-salon.wurk.co.za</p>
        <p className="font-display text-[19px] font-extrabold">Knotless braids · R650</p>
        <p className="mt-1 text-[13px] text-[#4D4766]">Saturday with Lerato</p>
        <div className="mt-2.5 grid grid-cols-3 gap-1.5 text-center text-[13px]">
          <span className="rounded-lg bg-[#F5F1EA] py-2">08:00</span>
          <span className="rounded-lg bg-[#6D4AFF] py-2 font-semibold text-white">09:30</span>
          <span className="rounded-lg bg-[#F5F1EA] py-2">13:00</span>
        </div>
        <p className="mt-3 rounded-xl bg-[#1A1433] py-2.5 text-center text-sm font-semibold text-white">
          Book · pay R100 deposit
        </p>
      </>
    ),
    message: {
      from: 'Glow Salon',
      text: 'You’re booked with Lerato on Saturday at 09:30. Reply 1 to change.',
    },
    paid: ['R100 deposit received', 'Card · just now'],
  },
  {
    key: 'spaza',
    industry: 'spaza-grocery',
    word: 'spaza shop',
    tab: 'Spaza & grocery',
    where: 'Spaza shop · Tembisa',
    cta: 'Start free for shops',
    outcome: 'Sell more to the regulars you already have, without the notebook.',
    ticks: [
      'Customers order on WhatsApp, you get a clean list',
      'Know your stock and who owes you',
      'Specials go out to regulars in one tap',
    ],
    photo: 'hero-spaza',
    alt: 'A shopkeeper behind the counter of a well-stocked spaza shop',
    card: (
      <>
        <p className="text-xs text-[#4D4766]">New WhatsApp order · #214</p>
        <p className="font-display text-[19px] font-extrabold">Sipho’s Spaza</p>
        <div className="mt-2.5 grid gap-1.5 text-sm">
          {line('2 × Albany bread', 'R38')}
          {line('1 × Milk 2L', 'R34')}
          {line('Airtime', 'R29')}
        </div>
        <p className="mt-3 rounded-xl bg-[#1A1433] py-2.5 text-center text-sm font-semibold text-white">
          Ready for collection · R101
        </p>
      </>
    ),
    message: {
      from: 'Sipho’s Spaza',
      text: 'Your order is packed and ready. Pay at collection or tap to pay by card.',
    },
    paid: ['R101 paid by card', 'Order #214 · just now'],
  },
  {
    key: 'mechanic',
    industry: 'car-mechanics',
    word: 'workshop',
    tab: 'Mechanics',
    where: 'Workshop · Germiston',
    cta: 'Start free for workshops',
    outcome: 'Keep every bay busy and get paid before the keys go back.',
    ticks: [
      'Customers book a bay online',
      'Send the quote, get approval on WhatsApp',
      '“Car ready” message with a pay link',
    ],
    photo: 'hero-mechanic',
    alt: 'A mechanic working on a car engine in a workshop',
    card: (
      <>
        <p className="text-xs text-[#4D4766]">Job card · Bay 2</p>
        <p className="font-display text-[19px] font-extrabold">Toyota Corolla · Service</p>
        <div className="mt-2.5 grid gap-1.5 text-sm">
          {line('Major service', 'R1,650')}
          {line('Front brake pads', 'R800')}
        </div>
        <p className="mt-3 rounded-xl bg-[#17803F] py-2.5 text-center text-sm font-semibold text-white">
          Quote approved on WhatsApp ✓
        </p>
      </>
    ),
    message: {
      from: 'Sizwe Auto',
      text: 'Your Corolla is ready for collection. Total R2,450. Tap to pay by card.',
    },
    paid: ['R2,450 received', 'Card · just now'],
  },
  {
    key: 'clinic',
    industry: 'health',
    word: 'practice',
    tab: 'Health',
    where: 'Dental practice · Durban',
    cta: 'Start free for practices',
    outcome: 'Fewer empty chairs and fewer calls to the front desk.',
    ticks: [
      'Patients book online, any time',
      'WhatsApp reminders cut empty chairs',
      'Each branch and doctor has a diary',
    ],
    photo: 'hero-clinic',
    alt: 'A dentist treating a patient in a practice',
    card: (
      <>
        <p className="text-xs text-[#4D4766]">Tomorrow · Dr Ndlovu</p>
        <p className="font-display text-[19px] font-extrabold">Check-up &amp; clean</p>
        <div className="mt-2.5 grid gap-1.5 text-sm">
          <span>08:30 · Sipho M.</span>
          <span>
            09:15 · Ayesha K. <b className="text-[#17803F]">confirmed</b>
          </span>
          <span>10:00 · Open slot</span>
        </div>
      </>
    ),
    message: {
      from: 'Bright Smiles',
      text: 'Reminder: check-up tomorrow at 09:15 with Dr Ndlovu. Reply 1 to confirm.',
    },
    paid: ['Ayesha confirmed', 'Reply on WhatsApp · just now'],
  },
  {
    key: 'food',
    industry: 'hospitality',
    word: 'restaurant',
    tab: 'Restaurants',
    where: 'Restaurant · Johannesburg',
    cta: 'Start free for restaurants',
    outcome: 'More orders and full tables, without ten WhatsApp chats open.',
    ticks: [
      'Take orders and table bookings online',
      'Orders arrive in one list, not ten chats',
      'Specials sent to regulars on WhatsApp',
    ],
    photo: 'hero-food',
    alt: 'A chef plating food in a restaurant kitchen',
    card: (
      <>
        <p className="text-xs text-[#4D4766]">Online order · Collect 18:30</p>
        <p className="font-display text-[19px] font-extrabold">2 × Kota, 1 × Chips</p>
        <p className="mt-3 rounded-xl bg-[#1A1433] py-2.5 text-center text-sm font-semibold text-white">
          Paid · R138
        </p>
      </>
    ),
    message: { from: 'Kasi Kitchen', text: 'Your order will be ready at 18:30. See you soon!' },
    paid: ['R138 paid online', 'Order #88 · just now'],
  },
  {
    key: 'cleaning',
    industry: 'cleaning',
    word: 'cleaning business',
    tab: 'Cleaning',
    where: 'Home cleaning · Pretoria',
    cta: 'Start free for cleaners',
    outcome: 'More regular clients, and a team that always knows where to go.',
    ticks: [
      'Clients book and pay for a clean online',
      'Your team sees today’s jobs on their phones',
      'Repeat clients rebook in one tap',
    ],
    photo: 'hero-cleaning',
    alt: 'A cleaner at work in a bright home',
    card: (
      <>
        <p className="text-xs text-[#4D4766]">Friday · 08:00</p>
        <p className="font-display text-[19px] font-extrabold">Home clean · 3 bedrooms</p>
        <p className="mt-1.5 text-sm text-[#4D4766]">Thandi’s team · Waterkloof</p>
        <p className="mt-3 rounded-xl bg-[#1A1433] py-2.5 text-center text-sm font-semibold text-white">
          Booked · R650
        </p>
      </>
    ),
    message: {
      from: 'Sparkle Clean',
      text: 'Thandi’s team will arrive on Friday at 08:00. Reply 1 to change.',
    },
    paid: ['R650 paid', 'Card · just now'],
  },
];

const FEATURES = [
  {
    mark: 'B',
    title: 'Bookings & deposits',
    text: 'Clients choose a time and pay upfront. No-shows drop.',
  },
  {
    mark: 'S',
    title: 'Online shop & orders',
    text: 'Card, EFT or cash on collection. Orders in one list.',
  },
  {
    mark: 'C',
    title: 'Customers',
    text: 'Every client, visit and rand spent — and who to win back.',
  },
  {
    mark: 'W',
    title: 'WhatsApp & campaigns',
    text: 'Reminders, receipts and offers that bring people back.',
  },
  {
    mark: 'R',
    title: 'Invoices & reviews',
    text: 'Get paid on time, and ask every happy client for a Google review.',
  },
  {
    mark: 'L',
    title: 'Loyalty & referrals',
    text: 'Stamp cards and rewards for customers who bring friends.',
  },
];

const LOCAL = [
  ['WhatsApp first', 'Orders, reminders and receipts where your customers already are.'],
  ['Priced in rand', 'Card, EFT or cash. No dollar surprises, VAT included.'],
  ['Hosted in South Africa', 'Your data stays local, under POPIA.'],
  ['Light on data', 'Fast on any Android phone, and lite mode for when data is low.'],
];

const img = (name: string) => ({
  src: `/images/marketing/${name}-1280.webp`,
  srcSet: `/images/marketing/${name}-720.webp 720w, /images/marketing/${name}-1280.webp 1280w`,
});

const reducedMotion = () =>
  typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

/** The hero (Sprint 28.1): "Run your [industry] from one app", turning through six industries. */
function Hero({ signupUrl, headline }: { signupUrl: string; headline: 'a' | 'b' }) {
  const [i, setI] = useState(0);
  // People who ask for less motion see one industry until they choose another (read once, on first render).
  const [playing, setPlaying] = useState(() => !reducedMotion());
  useEffect(() => {
    if (!playing) return;
    const t = window.setInterval(() => setI((n) => (n + 1) % SLIDES.length), 6000);
    return () => window.clearInterval(t);
  }, [playing]);
  const s = SLIDES[i] ?? (SLIDES[0] as Slide);

  return (
    <>
      <section
        aria-labelledby="hero-title"
        className="mx-auto grid max-w-[1240px] items-center gap-10 px-5 pt-4 pb-6 sm:px-8 lg:grid-cols-[1fr_1.05fr] lg:gap-14 lg:pt-2"
      >
        <div>
          <h1
            id="hero-title"
            className="font-display text-[42px] leading-[1.03] font-extrabold tracking-[-0.035em] sm:text-[64px] lg:text-[clamp(44px,7.4dvh,70px)]"
          >
            {headline === 'b' ? 'More customers for your ' : 'Run your '}
            <span className="inline-block border-b-[6px] border-[#FFB020] leading-[.95] text-[#5A39D8]">
              {s.word}
            </span>
            {headline === 'b' ? '.' : ' from one app.'}
          </h1>
          <p className="mt-5 max-w-[34rem] text-lg leading-relaxed text-[#4D4766] sm:text-xl lg:mt-[min(1.25rem,2dvh)] lg:text-[clamp(17px,2.4dvh,20px)]">
            {s.outcome}
          </p>
          <ul className="mt-5 grid gap-2 text-[16px] lg:mt-[min(1.25rem,2dvh)] lg:gap-1.5">
            {s.ticks.map((t) => (
              <li key={t} className="flex gap-2.5">
                <span aria-hidden className="font-extrabold text-[#17803F]">
                  ✓
                </span>
                {t}
              </li>
            ))}
          </ul>
          <div className="mt-8 flex flex-col gap-3 sm:flex-row lg:mt-[min(2rem,3dvh)]">
            <a
              href={signupFor(signupUrl, s.industry)}
              onClick={() => rememberIndustry(s.industry)}
              className="inline-flex min-h-14 items-center justify-center rounded-full bg-[#6D4AFF] px-7 text-[17px] font-semibold text-white shadow-[0_10px_24px_-10px_rgba(109,74,255,.7)] hover:bg-[#5A39D8] lg:min-h-[clamp(48px,7dvh,56px)]"
            >
              {s.cta} →
            </a>
            <a
              href="#features"
              className="inline-flex min-h-14 items-center justify-center rounded-full border-[1.5px] border-[#D9D0C0] bg-white px-7 text-[17px] font-semibold lg:min-h-[clamp(48px,7dvh,56px)]"
            >
              See how it works
            </a>
          </div>
          <p className="mt-3.5 text-sm text-[#4D4766]">
            14 days free · Cancel any time · Built in South Africa
          </p>
        </div>
        {/* Phones: the photo, then the booking card overlapping its foot (nothing covers the picture or the card).
            Wider: the photo with the cards floating around it. */}
        <div
          className="relative sm:h-[560px] lg:h-[clamp(400px,calc(100dvh-7.5rem),560px)]"
          aria-hidden
        >
          <img
            key={s.photo}
            {...img(s.photo)}
            sizes="(min-width: 1024px) 600px, 100vw"
            alt=""
            className="h-[250px] w-full rounded-[24px] object-cover motion-safe:animate-[fade_500ms_ease-out] sm:absolute sm:inset-[0_0_34px_70px] sm:h-[calc(100%-34px)] sm:w-[calc(100%-70px)] sm:rounded-[28px]"
            fetchPriority={i === 0 ? 'high' : 'auto'}
          />
          <span className="absolute top-3 right-3 rounded-full bg-[#1A1433]/75 px-3 py-1.5 text-[13px] font-semibold text-white sm:top-4 sm:right-4">
            {s.where}
          </span>
          <div className="relative mx-4 -mt-16 rounded-[20px] bg-white p-4 shadow-[0_30px_60px_-24px_rgba(26,20,51,.5)] sm:absolute sm:top-16 sm:left-0 sm:mx-0 sm:mt-0 sm:w-[300px]">
            {s.card}
          </div>
          <div className="absolute right-0 bottom-28 hidden w-[262px] rounded-[18px_18px_18px_6px] bg-[#DCF8C6] px-4 py-3 text-sm leading-snug text-[#133B16] shadow-[0_20px_40px_-18px_rgba(26,20,51,.45)] sm:-right-3 sm:block">
            <b>{s.message.from}</b>
            <br />
            {s.message.text}
          </div>
          <div className="absolute bottom-0 left-8 hidden items-center gap-3 rounded-2xl bg-white px-4 py-3 text-sm shadow-[0_20px_40px_-18px_rgba(26,20,51,.45)] sm:flex">
            <span className="grid size-9 place-items-center rounded-full bg-[#1F9D55] font-extrabold text-white">
              R
            </span>
            <span>
              <b className="block">{s.paid[0]}</b>
              <span className="text-[#4D4766]">{s.paid[1]}</span>
            </span>
          </div>
        </div>
      </section>
      <div className="mx-auto max-w-[1240px] px-5 sm:px-8">
        <div className="flex items-center gap-2 rounded-[20px] border border-[#ECE5D8] bg-white p-1.5 sm:p-2">
          <div
            role="group"
            aria-label="Show an industry"
            className="flex flex-1 snap-x [scrollbar-width:none] gap-1.5 overflow-x-auto [&::-webkit-scrollbar]:hidden"
          >
            {SLIDES.map((x, n) => (
              <button
                key={x.key}
                type="button"
                aria-pressed={n === i}
                onClick={() => {
                  setI(n);
                  setPlaying(false);
                }}
                className={`flex min-h-11 shrink-0 snap-start flex-col justify-center gap-1.5 rounded-[14px] px-3.5 text-left text-[15px] font-semibold whitespace-nowrap sm:min-h-12 sm:min-w-[120px] sm:flex-1 sm:shrink sm:gap-2 ${n === i ? 'bg-[#EFEAFF] text-[#3B23A6]' : 'text-[#4D4766] hover:bg-[#FBF8F3]'}`}
              >
                <i aria-hidden className="relative block h-1 overflow-hidden rounded bg-[#EFE9DE]">
                  {n === i && (
                    <i className="absolute inset-y-0 left-0 w-[55%] rounded bg-[#6D4AFF]" />
                  )}
                </i>
                {x.tab}
              </button>
            ))}
          </div>
          <button
            type="button"
            onClick={() => setPlaying((p) => !p)}
            aria-label={playing ? 'Pause the industries' : 'Play the industries'}
            className="grid size-11 shrink-0 place-items-center rounded-full text-[#4D4766] hover:bg-[#FBF8F3]"
          >
            {playing ? (
              <Pause aria-hidden className="size-5" />
            ) : (
              <Play aria-hidden className="size-5" />
            )}
          </button>
        </div>
      </div>
    </>
  );
}

interface HomeProps extends SiteProps {
  packages: SalePackage[];
  headline: 'a' | 'b';
  foundingLeft: number | null;
  faq: { q: string; a: string }[];
  /** Each industry's photo: the first photo of its first design (industry key => image address). */
  industryPhotos?: Record<string, string>;
}

/** How many industry cards show before "See all 26 industries" (two rows of three on a wide screen). */
const FIRST = 6;

/** A design's photo at card size: the 640px copy where the design keeps one. */
function cardImage(src: string): { src: string; srcSet?: string } {
  const m = src.match(/^(.*)-1600\.webp$/);
  return m ? { src: `${m[1]}-640.webp`, srcSet: `${m[1]}-640.webp 640w, ${src} 1600w` } : { src };
}

/**
 * Every industry as its own card, each opening that industry's page (Dec 2026 feedback): six first, the rest behind
 * "See all 26 industries", and the six groups as filters. All 26 are in the page's HTML for search engines.
 */
function Industries({ photos = {} }: { photos?: Record<string, string> }) {
  const [group, setGroup] = useState<string | null>(null);
  const [open, setOpen] = useState(false);
  const groupOf = (key: string) => GROUPS.find((g) => g.industries.some((i) => i.key === key));
  const shown =
    group === null ? INDUSTRIES : INDUSTRIES.filter((i) => groupOf(i.key)?.key === group);
  const collapsed = group === null && !open;
  const pill = (on: boolean) =>
    `min-h-10 shrink-0 rounded-full border px-4 whitespace-nowrap text-[14px] font-semibold transition ${on ? 'border-[#1A1433] bg-[#1A1433] text-white' : 'border-[#ECE5D8] bg-white text-[#4D4766] hover:border-[#C9BFF5] hover:text-[#3B23A6]'}`;

  return (
    <>
      <div
        role="group"
        aria-label="Show industries in"
        className="-mx-5 mt-8 flex [scrollbar-width:none] gap-2 overflow-x-auto px-5 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0"
      >
        <button
          type="button"
          aria-pressed={group === null}
          onClick={() => setGroup(null)}
          className={pill(group === null)}
        >
          All 26
        </button>
        {GROUPS.map((g) => (
          <button
            key={g.key}
            type="button"
            aria-pressed={group === g.key}
            onClick={() => setGroup(g.key)}
            className={pill(group === g.key)}
          >
            {g.name}
          </button>
        ))}
      </div>
      <ul id="industry-cards" className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {shown.map((x, n) => {
          const g = groupOf(x.key);
          const photo = photos[x.key];
          const image = photo ? cardImage(photo) : img(g?.photo ?? 'local-business');
          return (
            <li key={x.key} hidden={collapsed && n >= FIRST}>
              <a
                href={industryPage(x.slug)}
                onClick={() => rememberIndustry(x.key)}
                className="group flex h-full overflow-hidden rounded-[22px] border border-[#ECE5D8] bg-white transition hover:-translate-y-0.5 hover:border-[#C9BFF5] hover:shadow-[0_12px_30px_-18px_rgba(26,20,51,.35)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#5A39D8] sm:block"
              >
                <span className="relative block min-h-[104px] w-28 shrink-0 sm:w-full">
                  <img
                    {...image}
                    sizes="(min-width: 1024px) 400px, (min-width: 640px) 50vw, 112px"
                    alt=""
                    loading="lazy"
                    onError={(e) => {
                      // The design's photo can't load: the group's own photo instead of an empty box.
                      const el = e.currentTarget;
                      const fallback = img(g?.photo ?? 'local-business');
                      if (el.dataset.fallback) return;
                      el.dataset.fallback = '1';
                      el.srcset = fallback.srcSet;
                      el.src = fallback.src;
                    }}
                    className="absolute inset-0 size-full bg-[#F3EEE6] object-cover sm:static sm:h-[180px]"
                  />
                </span>
                <span className="flex flex-1 items-start justify-between gap-3 p-4 sm:p-5">
                  <span>
                    <span className="block text-xs font-bold tracking-[.08em] text-[#5A39D8] uppercase">
                      {g?.name}
                    </span>
                    <span className="font-display mt-1 block text-xl font-bold text-[#1A1433]">
                      {x.name}
                    </span>
                    <span className="mt-0.5 block text-[14px] text-[#4D4766]">{x.hint}</span>
                  </span>
                  <ArrowRight
                    aria-hidden
                    className="mt-6 size-5 shrink-0 text-[#5A39D8] transition group-hover:translate-x-0.5"
                  />
                </span>
              </a>
            </li>
          );
        })}
      </ul>
      {group === null && (
        <div className="mt-8 flex justify-center">
          <button
            type="button"
            aria-expanded={open}
            aria-controls="industry-cards"
            onClick={() => setOpen(!open)}
            className="inline-flex min-h-12 items-center gap-2 rounded-full border border-[#ECE5D8] bg-white px-6 text-[15px] font-semibold text-[#1A1433] hover:border-[#C9BFF5] hover:text-[#3B23A6]"
          >
            {open ? 'Show fewer industries' : `See all ${INDUSTRIES.length} industries`}
            <ChevronDown aria-hidden className={`size-5 transition ${open ? 'rotate-180' : ''}`} />
          </button>
        </div>
      )}
    </>
  );
}

export default function Home(props: HomeProps) {
  return (
    <Site
      {...props}
      title="Run your business from one app"
      description="WURK is one app for South African small businesses: a website that takes bookings and orders, an online shop, customers, invoices and WhatsApp reminders. From R299 a month, 14 days free."
    >
      <style>{'@keyframes fade { from { opacity: .3 } to { opacity: 1 } }'}</style>
      <Hero signupUrl={props.signupUrl} headline={props.headline} />

      <section
        aria-labelledby="trades"
        className="mx-auto max-w-[1240px] px-5 pt-16 sm:px-8 sm:pt-24"
      >
        <p className="text-[13px] font-bold tracking-[.1em] text-[#5A39D8] uppercase">
          Made for your trade
        </p>
        <h2
          id="trades"
          className="font-display mt-2.5 max-w-3xl text-[32px] leading-[1.08] font-extrabold tracking-[-0.03em] sm:text-5xl"
        >
          26 industries. Each one set up the way that business really works.
        </h2>
        <Industries photos={props.industryPhotos} />
        {props.directoryOn && (
          <form
            action="/find"
            role="search"
            aria-label="Find a local business"
            className="mt-10 flex flex-wrap items-center gap-3 rounded-[22px] bg-[#1A1433] p-5 text-white sm:p-6"
          >
            <p className="font-display w-full text-xl font-bold sm:w-auto sm:min-w-56 sm:flex-1">
              Looking for a local business?
              <span className="block text-[15px] font-normal text-white/75">
                Find salons, mechanics, tutors and more near you — free.
              </span>
            </p>
            <label className="sr-only" htmlFor="find-q">
              What are you looking for?
            </label>
            <input
              id="find-q"
              name="q"
              placeholder="e.g. braids, plumber, crèche"
              className="min-h-12 w-full min-w-0 rounded-full bg-white px-5 text-[15px] text-[#1A1433] placeholder:text-[#6B6584] sm:w-auto sm:flex-1"
            />
            <button
              type="submit"
              className="min-h-12 w-full rounded-full bg-[#FFB020] px-6 text-[15px] font-bold text-[#1A1433] hover:bg-[#FFC24D] sm:w-auto"
            >
              Find a business
            </button>
          </form>
        )}
      </section>

      <section
        id="features"
        aria-labelledby="features-title"
        className="mx-auto max-w-[1240px] scroll-mt-6 px-5 pt-16 sm:px-8 sm:pt-24"
      >
        <p className="text-[13px] font-bold tracking-[.1em] text-[#5A39D8] uppercase">
          Everything in one app
        </p>
        <h2
          id="features-title"
          className="font-display mt-2.5 max-w-3xl text-[32px] leading-[1.08] font-extrabold tracking-[-0.03em] sm:text-5xl"
        >
          Stop juggling WhatsApp groups, notebooks and five different apps.
        </h2>
        <p className="mt-3 max-w-2xl text-[17px] text-[#4D4766]">
          Get found, get booked, sell more, keep customers coming back, and run your money and your
          team — over 75 features, each set up for your trade.{' '}
          <a
            href="/pricing#compare"
            className="font-semibold text-[#5A39D8] underline underline-offset-4"
          >
            See everything in each package
          </a>
        </p>
        <div className="mt-10 grid gap-4 md:grid-cols-3">
          <div className="grid content-center gap-3 rounded-[22px] bg-[#5A39D8] p-7 text-white md:col-span-2">
            <p className="font-display max-w-xl text-[26px] leading-tight font-extrabold">
              Your own website that takes bookings, orders and payments, live tonight
            </p>
            <p className="max-w-xl text-white">
              Pick one of 3 designs made for your industry and change anything yourself. Publish on
              yourname.wurk.co.za or your own domain.
            </p>
          </div>
          {FEATURES.map((f) => (
            <div
              key={f.title}
              className="grid grid-cols-[auto_1fr] content-start gap-x-3.5 gap-y-1 rounded-[22px] border border-[#ECE5D8] bg-white p-5 sm:grid-cols-1 sm:gap-2.5 sm:p-7"
            >
              <span
                aria-hidden
                className="row-span-2 grid size-10 place-items-center rounded-[14px] bg-[#EFEAFF] font-extrabold text-[#5A39D8] sm:row-span-1 sm:size-11"
              >
                {f.mark}
              </span>
              <h3 className="font-display text-[19px] font-bold sm:text-[21px]">{f.title}</h3>
              <p className="text-[#4D4766]">{f.text}</p>
            </div>
          ))}
        </div>
      </section>

      <section aria-labelledby="ai" className="mx-auto max-w-[1240px] px-5 pt-16 sm:px-8 sm:pt-24">
        <div className="grid items-center gap-10 rounded-[32px] bg-[#1A1433] p-7 text-white sm:p-14 md:grid-cols-2">
          <div>
            <p className="text-[13px] font-bold tracking-[.1em] text-[#C9B8FF] uppercase">
              Your 24/7 receptionist
            </p>
            <h2
              id="ai"
              className="font-display mt-3 text-[30px] leading-[1.1] font-extrabold sm:text-[42px]"
            >
              Answers your website chat at 2am and books the client for you.
            </h2>
            <p className="mt-4 text-lg text-white/80">
              WURK AI answers questions about prices and times, takes the booking or order, and
              hands tricky chats to you. Every chat lands in your customer list.
            </p>
          </div>
          <div className="flex flex-col gap-2.5" aria-label="Example chat" role="img">
            <p className="max-w-[320px] self-end rounded-[18px_18px_6px_18px] bg-white px-4 py-3 text-sm text-[#1A1433]">
              Hi, how much for knotless braids and are you open Saturday?
            </p>
            <p className="max-w-[340px] rounded-[18px_18px_18px_6px] bg-[#DCF8C6] px-4 py-3 text-sm text-[#133B16]">
              Hi! Knotless braids are R650 (4 hrs). Lerato has 09:30 or 13:00 on Saturday. Shall I
              book one for you?
            </p>
            <p className="self-end rounded-[18px_18px_6px_18px] bg-white px-4 py-3 text-sm text-[#1A1433]">
              09:30 please, thanks!
            </p>
          </div>
        </div>
      </section>

      <section
        aria-labelledby="local"
        className="mx-auto max-w-[1240px] px-5 pt-16 sm:px-8 sm:pt-24"
      >
        <h2
          id="local"
          className="font-display max-w-3xl text-[32px] leading-[1.08] font-extrabold tracking-[-0.03em] sm:text-[46px]"
        >
          Built for how business works here.
        </h2>
        <div className="mt-9 grid gap-7 md:grid-cols-[1.1fr_1fr]">
          <img
            {...img('local-business')}
            sizes="(min-width: 768px) 640px, 100vw"
            alt="A café owner taking an order on her phone"
            loading="lazy"
            className="min-h-[300px] w-full rounded-[28px] object-cover object-[50%_18%] md:max-h-[460px]"
          />
          <ul className="grid gap-3.5 sm:grid-cols-2">
            {LOCAL.map(([t, d]) => (
              <li key={t} className="rounded-[22px] border border-[#ECE5D8] bg-white p-5 sm:p-6">
                <b className="text-[17px]">{t}</b>
                <p className="mt-1.5 text-[#4D4766]">{d}</p>
              </li>
            ))}
          </ul>
        </div>
      </section>

      <section
        aria-labelledby="prices"
        className="mx-auto max-w-[1240px] px-5 pt-16 sm:px-8 sm:pt-24"
      >
        <h2
          id="prices"
          className="font-display text-[32px] font-extrabold tracking-[-0.03em] sm:text-[44px]"
        >
          Simple prices in rand
        </h2>
        <p className="mt-3 max-w-2xl text-[17px] text-[#4D4766]">
          Every package includes your website, bookings, WURK AI and your whole team. VAT included.
          Change or cancel any time.
        </p>
        <div className="mt-9">
          <PriceCards
            packages={props.packages}
            moduleNames={props.moduleNames}
            signupUrl={props.signupUrl}
            foundingLeft={props.foundingLeft}
          />
        </div>
      </section>

      <section aria-labelledby="faq" className="mx-auto max-w-3xl px-5 pt-16 sm:px-8 sm:pt-24">
        <h2
          id="faq"
          className="font-display text-[32px] font-extrabold tracking-[-0.03em] sm:text-[40px]"
        >
          Questions owners ask
        </h2>
        <div className="mt-6 grid gap-3">
          {props.faq.map((f) => (
            <details
              key={f.q}
              className="group rounded-2xl border border-[#ECE5D8] bg-white px-5 py-4 open:pb-5"
            >
              <summary className="cursor-pointer list-none text-[17px] font-semibold marker:hidden">
                {f.q}
              </summary>
              <p className="mt-2 text-[16px] leading-relaxed text-[#4D4766]">{f.a}</p>
            </details>
          ))}
        </div>
      </section>

      <section
        aria-labelledby="go"
        className="mx-auto max-w-[1240px] px-5 pt-24 text-center sm:px-8"
      >
        <div className="rounded-[32px] bg-[#FFF1D6] px-6 py-16 sm:py-[72px]">
          <h2
            id="go"
            className="font-display mx-auto max-w-[820px] text-[34px] leading-[1.05] font-extrabold tracking-[-0.03em] sm:text-[54px]"
          >
            Your customers are on their phones. Be there tonight.
          </h2>
          <div className="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
            <a
              href={props.signupUrl}
              className="inline-flex min-h-14 items-center justify-center rounded-full bg-[#6D4AFF] px-7 text-[17px] font-semibold text-white hover:bg-[#5A39D8]"
            >
              Start free for 14 days
            </a>
            {props.whatsapp && (
              <a
                href={`https://wa.me/${props.whatsapp.replace(/\D/g, '')}?text=${encodeURIComponent('Hi WURK, I’d like to know more.')}`}
                target="_blank"
                rel="noopener"
                className="inline-flex min-h-14 items-center justify-center rounded-full bg-[#17803F] px-7 text-[17px] font-semibold text-white"
              >
                Chat on WhatsApp
              </a>
            )}
          </div>
        </div>
      </section>
    </Site>
  );
}
