import { ArticleBody, type ArticleBlock } from '@/components/ArticleBody';
import { Site, type SiteProps } from '../components/Site';
import { industryPage } from '../industries';

interface Props extends SiteProps {
  guide: {
    title: string;
    description: string;
    blocks: ArticleBlock[];
    faq: { q: string; a: string }[];
    date: string | null;
    trade: { slug: string; name: string } | null;
  };
  more: { slug: string; title: string }[];
}

/** wurk.co.za/guides/{slug} (Sprint 32): one guide, its questions, and where to go next. */
export default function Guide(props: Props) {
  const { guide: g } = props;
  return (
    <Site {...props} title={g.title} description={g.description}>
      <article className="mx-auto max-w-3xl px-5 pt-10 pb-16 text-[#1B1640] sm:px-8">
        <p className="text-sm text-[#4D4766]">
          <a href="/guides" className="underline">
            Guides
          </a>
          {g.trade && (
            <>
              {' · '}
              <a href={industryPage(g.trade.slug)} className="underline">
                {g.trade.name}
              </a>
            </>
          )}
        </p>
        <h1 className="font-display mt-3 text-4xl font-extrabold tracking-[-0.03em]">{g.title}</h1>
        <p className="mt-4 text-lg text-[#4D4766]">{g.description}</p>
        <ArticleBody blocks={g.blocks} />
        {g.faq.length > 0 && (
          <section aria-labelledby="guide-faq" className="mt-12">
            <h2 id="guide-faq" className="text-2xl font-bold">
              Questions
            </h2>
            <dl className="mt-4 grid gap-4">
              {g.faq.map((f) => (
                <div key={f.q}>
                  <dt className="font-semibold">{f.q}</dt>
                  <dd className="mt-1 text-[#4D4766]">{f.a}</dd>
                </div>
              ))}
            </dl>
          </section>
        )}
        <aside className="mt-12 rounded-2xl bg-[#5A39D8] p-6 text-white">
          <p className="text-xl font-bold">Run all of this from one app</p>
          <p className="mt-2">
            Website, bookings, WhatsApp and customers — 14 days free, then from R299 a month.
          </p>
          <a
            href={props.signupUrl}
            className="mt-4 inline-block rounded-full bg-white px-5 py-2 font-semibold text-[#1B1640]"
          >
            Start free
          </a>
        </aside>
        {props.more.length > 0 && (
          <nav aria-label="More guides" className="mt-10">
            <h2 className="font-semibold">More guides</h2>
            <ul className="mt-2 grid gap-1">
              {props.more.map((m) => (
                <li key={m.slug}>
                  <a href={`/guides/${m.slug}`} className="underline">
                    {m.title}
                  </a>
                </li>
              ))}
            </ul>
          </nav>
        )}
      </article>
    </Site>
  );
}
