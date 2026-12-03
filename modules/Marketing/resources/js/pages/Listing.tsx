import { Site, rand, type SiteProps } from '../components/Site';
import { industryPage } from '../industries';

interface Props extends SiteProps {
  listing: {
    handle: string;
    name: string;
    summary: string | null;
    trade: string | null;
    tradeName: string | null;
    tradeSlug: string | null;
    area: string;
    photo: string | null;
    website: string;
    book: string | null;
    whatsapp: string | null;
    phone: string | null;
    rating: number | null;
    reviews: number;
    services: { name: string; price: number; from: boolean }[];
    /** Sprint 67: a sample business on a new server. */
    sample?: boolean;
  };
}

/** wurk.co.za/b/{handle} (Sprint 34): one business in the WURK Directory, with what it does, its prices and how to reach it. */
export default function Listing(props: Props) {
  const l = props.listing;
  return (
    <Site
      {...props}
      title={`${l.name}${l.area ? ` · ${l.area}` : ''}`}
      description={l.summary ?? `${l.name} on WURK.`}
    >
      <article className="mx-auto max-w-3xl px-5 pt-10 pb-20 sm:px-8">
        <p className="text-sm text-[#4D4766]">
          <a href="/find" className="underline">
            Directory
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
        {l.photo && (
          <img
            src={l.photo}
            alt=""
            className="mt-4 aspect-[16/7] w-full rounded-2xl object-cover"
          />
        )}
        <h1 className="font-display mt-6 text-4xl font-extrabold tracking-[-0.03em]">{l.name}</h1>
        {l.sample && (
          <p className="mt-2 w-fit rounded-full bg-[#FFF1D6] px-3 py-1 text-sm font-semibold text-[#7A4A00]">
            Sample business — shown to give you an idea of the directory
          </p>
        )}
        <p className="mt-2 text-[#4D4766]">
          {[l.tradeName, l.area].filter(Boolean).join(' · ')}
          {l.rating !== null &&
            l.reviews > 0 &&
            ` · ★ ${l.rating.toFixed(1)} from ${l.reviews} ${l.reviews === 1 ? 'review' : 'reviews'}`}
        </p>
        {l.summary && <p className="mt-4 text-lg">{l.summary}</p>}
        <p className="mt-6 flex flex-wrap gap-3">
          {l.book && (
            <a
              href={l.book}
              className="rounded-full bg-[#5A39D8] px-6 py-2.5 font-semibold text-white"
            >
              Book online
            </a>
          )}
          {l.whatsapp && (
            <a
              href={l.whatsapp}
              className="rounded-full px-6 py-2.5 font-semibold ring-1 ring-[#D8D3EA]"
            >
              WhatsApp
            </a>
          )}
          {l.phone && (
            <a
              href={`tel:${l.phone.replace(/\s/g, '')}`}
              className="rounded-full px-6 py-2.5 font-semibold ring-1 ring-[#D8D3EA]"
            >
              Call
            </a>
          )}
          <a
            href={l.website}
            className="rounded-full px-6 py-2.5 font-semibold ring-1 ring-[#D8D3EA]"
          >
            Website
          </a>
        </p>
        {l.services.length > 0 && (
          <section aria-labelledby="services" className="mt-10">
            <h2 id="services" className="text-2xl font-bold">
              Services and prices
            </h2>
            <ul className="mt-4 divide-y divide-[#E7E3F5]">
              {l.services.map((s) => (
                <li key={s.name} className="flex justify-between gap-4 py-3">
                  <span>{s.name}</span>
                  <span className="font-semibold">
                    {s.price > 0 ? `${s.from ? 'from ' : ''}${rand(s.price)}` : 'Ask'}
                  </span>
                </li>
              ))}
            </ul>
            <p className="mt-2 text-sm text-[#4D4766]">
              Prices as published on the business’s own website.
            </p>
          </section>
        )}
      </article>
    </Site>
  );
}
