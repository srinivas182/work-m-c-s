import { Site, rand, type SiteProps } from '../components/Site';

interface Card {
  handle: string;
  name: string;
  summary: string | null;
  trade: string | null;
  area: string;
  photo: string | null;
  website: string;
  book: string | null;
  whatsapp: string | null;
  rating: number | null;
  reviews: number;
  from: number | null;
  next: string | null;
  /** A sample business on a new server (Sprint 67), shown as one. */
  sample?: boolean;
}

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
  return (
    <Site
      {...props}
      title={props.title}
      description={`${props.title}: real prices, honest reviews and online booking, from local South African businesses on WURK.`}
    >
      <section className="mx-auto max-w-5xl px-5 pt-10 pb-20 sm:px-8">
        <h1 className="font-display text-4xl font-extrabold tracking-[-0.03em] sm:text-5xl">
          {props.title}
        </h1>
        <form
          action="/find"
          method="get"
          className="mt-6 grid gap-3 rounded-2xl bg-white p-4 ring-1 ring-[#E7E3F5] sm:grid-cols-[1fr_1fr_auto]"
        >
          <label className="grid gap-1 text-sm font-semibold">
            What
            <input
              name="q"
              defaultValue={props.q}
              placeholder="e.g. braids, plumber, cake"
              className="h-11 rounded-lg border border-[#D8D3EA] px-3 font-normal"
            />
          </label>
          <label className="grid gap-1 text-sm font-semibold">
            Where
            <input
              name="area"
              defaultValue={props.area}
              placeholder="e.g. Soweto, Durban North"
              className="h-11 rounded-lg border border-[#D8D3EA] px-3 font-normal"
            />
          </label>
          {props.trade && <input type="hidden" name="trade" value={props.trade} />}
          <button
            type="submit"
            className="h-11 self-end rounded-full bg-[#5A39D8] px-6 font-semibold text-white"
          >
            Search
          </button>
        </form>
        <p className="mt-6 text-[#4D4766]" role="status">
          {total === 0
            ? 'No businesses found yet — try fewer words or a nearby town.'
            : `${total} ${total === 1 ? 'business' : 'businesses'}`}
        </p>
        <ul className="mt-4 grid gap-4">
          {results.map((c) => (
            <li
              key={c.handle}
              className="grid gap-4 rounded-2xl bg-white p-5 ring-1 ring-[#E7E3F5] sm:grid-cols-[7rem_1fr]"
            >
              {c.photo ? (
                <img
                  src={c.photo}
                  alt=""
                  className="h-28 w-28 rounded-xl object-cover"
                  loading="lazy"
                />
              ) : (
                <div aria-hidden className="h-28 w-28 rounded-xl bg-[#F1EEFB]" />
              )}
              <div className="grid content-start gap-1">
                <h2 className="text-xl font-bold">
                  <a href={`/b/${c.handle}`} className="hover:underline">
                    {c.name}
                  </a>
                  {c.sample && (
                    <span className="ml-2 inline-block rounded-full bg-[#FFF1D6] px-2 py-0.5 align-middle text-xs font-bold text-[#7A4A00]">
                      Sample
                    </span>
                  )}
                </h2>
                <p className="text-sm text-[#4D4766]">
                  {[c.trade, c.area].filter(Boolean).join(' · ')}
                  {c.rating !== null &&
                    c.reviews > 0 &&
                    ` · ★ ${c.rating.toFixed(1)} (${c.reviews})`}
                  {c.from !== null && ` · from ${rand(Math.round(c.from))}`}
                </p>
                {c.next && (
                  <p className="text-sm font-semibold text-[#1F7A4D]">
                    Next free:{' '}
                    {new Date(c.next).toLocaleString('en-ZA', {
                      weekday: 'short',
                      day: 'numeric',
                      month: 'short',
                      hour: '2-digit',
                      minute: '2-digit',
                      timeZone: 'Africa/Johannesburg',
                    })}
                  </p>
                )}
                {c.summary && <p className="line-clamp-2">{c.summary}</p>}
                <p className="mt-2 flex flex-wrap gap-2">
                  {c.book && (
                    <a
                      href={c.book}
                      className="rounded-full bg-[#5A39D8] px-4 py-1.5 text-sm font-semibold text-white"
                    >
                      Book online
                    </a>
                  )}
                  {c.whatsapp && (
                    <a
                      href={c.whatsapp}
                      className="rounded-full px-4 py-1.5 text-sm font-semibold ring-1 ring-[#D8D3EA]"
                    >
                      WhatsApp
                    </a>
                  )}
                  <a
                    href={c.website}
                    className="rounded-full px-4 py-1.5 text-sm font-semibold ring-1 ring-[#D8D3EA]"
                  >
                    Website
                  </a>
                </p>
              </div>
            </li>
          ))}
        </ul>
        {total > page * perPage && (
          <a
            href={more(page + 1)}
            className="mt-6 inline-block font-semibold text-[#5A39D8] underline"
          >
            More businesses
          </a>
        )}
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
        <aside className="mt-14 rounded-2xl bg-[#F1EEFB] p-6">
          <p className="font-semibold">Own a business?</p>
          <p className="mt-1 text-[#4D4766]">
            Every business on WURK is listed free. No commission, no paying to be first.{' '}
            <a href={props.signupUrl} className="font-semibold text-[#5A39D8] underline">
              Start free
            </a>
          </p>
        </aside>
      </section>
    </Site>
  );
}
