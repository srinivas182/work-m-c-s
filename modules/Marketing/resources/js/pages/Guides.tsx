import { Site, type SiteProps } from '../components/Site';

interface Props extends SiteProps {
  guides: {
    slug: string;
    title: string;
    description: string;
    industry: string | null;
    date: string | null;
  }[];
}

/** wurk.co.za/guides (Sprint 32): practical guides for small business owners, newest first. */
export default function Guides(props: Props) {
  return (
    <Site
      {...props}
      title="Guides for small business owners"
      description="Practical guides for South African small businesses: more bookings, fewer no-shows, pricing, WhatsApp, POPIA, load-shedding and more."
    >
      <section className="mx-auto max-w-4xl px-5 pt-10 pb-20 sm:px-8">
        <h1 className="font-display text-4xl font-extrabold tracking-[-0.03em] sm:text-5xl">
          Guides
        </h1>
        <p className="mt-4 max-w-2xl text-lg text-[#4D4766]">
          Straight answers for running a small business in South Africa — in rand, with WhatsApp and
          load-shedding in mind.
        </p>
        {props.guides.length === 0 ? (
          <p className="mt-10 text-[#4D4766]">The first guides are on their way.</p>
        ) : (
          <ul className="mt-10 grid gap-4">
            {props.guides.map((g) => (
              <li key={g.slug} className="rounded-2xl bg-white p-6 ring-1 ring-[#E7E3F5]">
                {g.industry && <p className="text-sm font-semibold text-[#5A39D8]">{g.industry}</p>}
                <h2 className="mt-1 text-xl font-bold">
                  <a href={`/guides/${g.slug}`} className="hover:underline">
                    {g.title}
                  </a>
                </h2>
                <p className="mt-2 text-[#4D4766]">{g.description}</p>
              </li>
            ))}
          </ul>
        )}
      </section>
    </Site>
  );
}
