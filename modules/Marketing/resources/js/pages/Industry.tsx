import { Link } from '@inertiajs/react';
import { Site, rand, type SiteProps } from '../components/Site';
import { rememberIndustry, signupFor } from '../industries';

interface Design {
  key: string;
  name: string;
  description: string | null;
  colour: string | null;
  image: string | null;
}

interface IndustryProps extends SiteProps {
  industry: {
    key: string;
    slug: string;
    name: string;
    for: string;
    title: string;
    lead: string;
    groupName: string;
    pains: [string, string][];
    features: [string, string][];
    faq: { q: string; a: string }[];
  };
  designs: Design[];
  related: { slug: string; name: string }[];
  fromCents: number | null;
  previewBase: string;
}

/** wurk.co.za/{industry} (Sprint 29.1): what WURK does for one trade, outcome first. */
export default function Industry(props: IndustryProps) {
  const { industry: i, designs } = props;
  const start = signupFor(props.signupUrl, i.key);
  const hero = designs.find((d) => d.image)?.image ?? null;
  return (
    <Site {...props} title={`WURK for ${i.name}`} description={`${i.title} ${i.lead}`}>
      <section
        aria-labelledby="industry-title"
        className="mx-auto grid max-w-[1240px] items-center gap-10 px-5 pt-6 sm:px-8 lg:grid-cols-[1.05fr_1fr] lg:gap-14"
      >
        <div>
          <nav aria-label="Breadcrumb" className="text-sm text-[#4D4766]">
            <Link href="/" className="underline-offset-2 hover:underline">
              WURK
            </Link>{' '}
            / {i.groupName} / <span aria-current="page">{i.name}</span>
          </nav>
          <p className="mt-6 text-[13px] font-bold tracking-[.1em] text-[#5A39D8] uppercase">
            WURK for {i.name}
          </p>
          <h1
            id="industry-title"
            className="font-display mt-3 text-[38px] leading-[1.05] font-extrabold tracking-[-0.035em] sm:text-[56px]"
          >
            {i.title}
          </h1>
          <p className="mt-5 max-w-[36rem] text-lg leading-relaxed text-[#4D4766]">{i.lead}</p>
          <div className="mt-8 flex flex-col gap-3 sm:flex-row">
            <a
              href={start}
              onClick={() => rememberIndustry(i.key)}
              className="inline-flex min-h-14 items-center justify-center rounded-full bg-[#6D4AFF] px-7 text-[17px] font-semibold text-white hover:bg-[#5A39D8]"
            >
              Start free for {i.for} →
            </a>
            {designs.length > 0 && (
              <a
                href="#designs"
                className="inline-flex min-h-14 items-center justify-center rounded-full border-[1.5px] border-[#D9D0C0] bg-white px-7 text-[17px] font-semibold"
              >
                See the designs
              </a>
            )}
          </div>
          <p className="mt-3.5 text-sm text-[#4D4766]">
            14 days free ·{' '}
            {props.fromCents ? `From ${rand(props.fromCents)} a month, VAT included · ` : ''}
            Unlimited staff
          </p>
        </div>
        {hero && (
          <img
            src={hero}
            alt=""
            className="h-[300px] w-full rounded-[28px] object-cover sm:h-[460px]"
            fetchPriority="high"
          />
        )}
      </section>

      <section aria-labelledby="pains" className="mx-auto max-w-[1240px] px-5 pt-24 sm:px-8">
        <h2
          id="pains"
          className="font-display max-w-3xl text-[30px] leading-[1.1] font-extrabold tracking-[-0.03em] sm:text-[42px]"
        >
          What {i.name.toLowerCase()} tell us — and what changes with WURK
        </h2>
        <ul className="mt-9 grid gap-4 md:grid-cols-3">
          {i.pains.map(([problem, fix]) => (
            <li key={problem} className="rounded-[22px] border border-[#ECE5D8] bg-white p-7">
              <p className="text-[15px] font-semibold text-[#9A3412]">“{problem}”</p>
              <p className="mt-3 text-[17px] leading-relaxed">{fix}</p>
            </li>
          ))}
        </ul>
      </section>

      <section aria-labelledby="get" className="mx-auto max-w-[1240px] px-5 pt-24 sm:px-8">
        <p className="text-[13px] font-bold tracking-[.1em] text-[#5A39D8] uppercase">
          Everything in one app
        </p>
        <h2
          id="get"
          className="font-display mt-2.5 max-w-3xl text-[30px] leading-[1.1] font-extrabold tracking-[-0.03em] sm:text-[42px]"
        >
          What you get as one of the {i.name.toLowerCase()} on WURK
        </h2>
        <ul className="mt-9 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {i.features.map(([title, text]) => (
            <li key={title} className="rounded-[22px] border border-[#ECE5D8] bg-white p-7">
              <h3 className="font-display text-[20px] font-bold">{title}</h3>
              <p className="mt-2 text-[#4D4766]">{text}</p>
            </li>
          ))}
        </ul>
      </section>

      {designs.length > 0 && (
        <section
          id="designs"
          aria-labelledby="designs-title"
          className="mx-auto max-w-[1240px] scroll-mt-6 px-5 pt-24 sm:px-8"
        >
          <h2
            id="designs-title"
            className="font-display max-w-3xl text-[30px] leading-[1.1] font-extrabold tracking-[-0.03em] sm:text-[42px]"
          >
            Your website, ready today
          </h2>
          <p className="mt-3 max-w-2xl text-[17px] text-[#4D4766]">
            {designs.length} designs made for {i.name.toLowerCase()}. Pick one, add your prices and
            photos, and publish — change anything yourself, any time.
          </p>
          <ul className="mt-9 grid gap-5 md:grid-cols-3">
            {designs.map((d) => (
              <li
                key={d.key}
                className="overflow-hidden rounded-[22px] border border-[#ECE5D8] bg-white"
              >
                {d.image ? (
                  <img
                    src={d.image}
                    alt=""
                    loading="lazy"
                    className="h-[200px] w-full object-cover"
                  />
                ) : (
                  <div
                    aria-hidden
                    className="h-[200px]"
                    style={{ background: d.colour ?? '#EFEAFF' }}
                  />
                )}
                <div className="grid gap-3 p-5">
                  <h3 className="font-display text-xl font-bold">{d.name}</h3>
                  {d.description && <p className="text-[15px] text-[#4D4766]">{d.description}</p>}
                  <div className="flex flex-wrap gap-2">
                    <a
                      href={`${props.previewBase}/${d.key}/preview`}
                      target="_blank"
                      rel="noopener"
                      className="inline-flex min-h-11 items-center rounded-full border-[1.5px] border-[#D9D0C0] px-4 text-[15px] font-semibold"
                    >
                      Preview <span className="sr-only">{d.name} (opens in a new tab)</span>
                    </a>
                    <a
                      href={signupFor(
                        props.signupUrl,
                        i.key,
                        `template=${encodeURIComponent(d.key)}`,
                      )}
                      onClick={() => rememberIndustry(i.key)}
                      className="inline-flex min-h-11 items-center rounded-full bg-[#1A1433] px-4 text-[15px] font-semibold text-white"
                    >
                      Use this design <span className="sr-only">: {d.name}</span>
                    </a>
                  </div>
                </div>
              </li>
            ))}
          </ul>
        </section>
      )}

      <section aria-labelledby="price" className="mx-auto max-w-[1240px] px-5 pt-24 sm:px-8">
        <div className="grid items-center gap-6 rounded-[32px] bg-[#1A1433] p-8 text-white sm:p-12 md:grid-cols-[1.4fr_1fr]">
          <div>
            <h2
              id="price"
              className="font-display text-[28px] leading-tight font-extrabold sm:text-[36px]"
            >
              {props.fromCents
                ? `From ${rand(props.fromCents)} a month, VAT included.`
                : 'Simple prices in rand.'}
            </h2>
            <p className="mt-3 text-lg text-white/85">
              Your whole team, your own web address and WURK AI on every package. Try it free for 14
              days.
            </p>
          </div>
          <div className="flex flex-col gap-3 md:items-end">
            <a
              href={start}
              onClick={() => rememberIndustry(i.key)}
              className="inline-flex min-h-14 items-center justify-center rounded-full bg-[#FFB020] px-7 text-[17px] font-semibold text-[#1A1433]"
            >
              Start free for {i.for}
            </a>
            <Link
              href="/pricing"
              className="text-[15px] font-semibold text-white underline underline-offset-4"
            >
              Compare packages
            </Link>
          </div>
        </div>
      </section>

      <section aria-labelledby="questions" className="mx-auto max-w-3xl px-5 pt-24 sm:px-8">
        <h2
          id="questions"
          className="font-display text-[30px] font-extrabold tracking-[-0.03em] sm:text-[38px]"
        >
          Questions {i.name.toLowerCase()} ask
        </h2>
        <div className="mt-6 grid gap-3">
          {i.faq.map((f) => (
            <details key={f.q} className="rounded-2xl border border-[#ECE5D8] bg-white px-5 py-4">
              <summary className="cursor-pointer text-[17px] font-semibold">{f.q}</summary>
              <p className="mt-2 text-[16px] leading-relaxed text-[#4D4766]">{f.a}</p>
            </details>
          ))}
        </div>
      </section>

      {props.related.length > 0 && (
        <nav aria-labelledby="related" className="mx-auto max-w-[1240px] px-5 pt-20 sm:px-8">
          <h2 id="related" className="font-display text-[22px] font-bold">
            Also in {i.groupName}
          </h2>
          <ul className="mt-4 flex flex-wrap gap-2">
            {props.related.map((r) => (
              <li key={r.slug}>
                <Link
                  href={`/${r.slug}`}
                  className="inline-flex min-h-11 items-center rounded-full border border-[#ECE5D8] bg-white px-4 text-[15px] hover:border-[#6D4AFF]"
                >
                  {r.name}
                </Link>
              </li>
            ))}
          </ul>
        </nav>
      )}
    </Site>
  );
}
