import { Site, type SiteProps } from '../components/Site';
import { InfluencerAvatar } from '../components/InfluencerAvatar';
import { NICHE_NAMES, PLATFORM_NAMES, followers, type PublicInfluencer } from '../influencers';

/** One influencer's public profile (Sprint 69). No phone, email or bank details: businesses ask through WURK. */
export default function Influencer(
  props: SiteProps & { influencer: PublicInfluencer; appUrl: string },
) {
  const i = props.influencer;
  return (
    <Site
      {...props}
      title={`${i.name} — influencer${i.city ? ` in ${i.city}` : ''}`}
      description={i.bio ?? `${i.name}, a local creator on WURK.`}
    >
      <article className="mx-auto max-w-3xl px-5 pt-10 pb-20 sm:px-8">
        <a href="/influencers" className="text-sm font-semibold text-[#5A39D8] underline">
          All influencers
        </a>
        <header className="mt-4 flex flex-wrap items-center gap-5">
          <InfluencerAvatar name={i.name} photo={i.photo} size="lg" />
          <div>
            <h1 className="font-display text-4xl font-extrabold tracking-[-0.03em]">{i.name}</h1>
            <p className="mt-1 text-[#4D4766]">{[i.suburb, i.city].filter(Boolean).join(', ')}</p>
            <p className="mt-2 flex flex-wrap gap-1.5">
              {i.sample && (
                <span className="rounded-full bg-[#FFF1D6] px-2 py-0.5 text-xs font-bold text-[#7A4A00]">
                  Sample profile — not a real person
                </span>
              )}
              {i.verified && (
                <span className="rounded-full bg-[#E6F4EC] px-2 py-0.5 text-xs font-bold text-[#17603A]">
                  Verified by WURK
                </span>
              )}
              {i.niches.map((n) => (
                <span
                  key={n}
                  className="rounded-full bg-[#F1EEFB] px-2 py-0.5 text-xs font-semibold"
                >
                  {NICHE_NAMES[n] ?? n}
                </span>
              ))}
            </p>
          </div>
        </header>
        {i.bio && <p className="mt-6 text-lg">{i.bio}</p>}
        <h2 className="mt-8 text-xl font-bold">{followers(i.followers)} followers</h2>
        <ul className="mt-3 grid gap-2 sm:grid-cols-2">
          {i.platforms.map((p) => (
            <li
              key={`${p.platform}-${p.handle}`}
              className="flex items-center justify-between rounded-xl bg-white px-4 py-3 ring-1 ring-[#E7E3F5]"
            >
              <span className="font-semibold">
                {p.url && !i.sample ? (
                  <a
                    href={p.url}
                    rel="nofollow noopener"
                    target="_blank"
                    className="hover:underline"
                  >
                    {PLATFORM_NAMES[p.platform] ?? p.platform}
                  </a>
                ) : (
                  (PLATFORM_NAMES[p.platform] ?? p.platform)
                )}
              </span>
              <span className="tabular-nums">{followers(p.followers)}</span>
            </li>
          ))}
        </ul>
        {i.languages.length > 0 && (
          <p className="mt-4 text-[#4D4766]">Speaks {i.languages.join(', ')}</p>
        )}
        {i.rates && <p className="mt-2 text-[#4D4766]">{i.rates}</p>}
        {i.samples.length > 0 && (
          <>
            <h2 className="mt-8 text-xl font-bold">Recent work</h2>
            <ul className="mt-3 grid gap-2">
              {i.samples.map((s) => (
                <li key={s.url}>
                  <a
                    href={s.url}
                    rel="nofollow noopener"
                    target="_blank"
                    className="text-[#5A39D8] underline"
                  >
                    {s.caption || s.url}
                  </a>
                </li>
              ))}
            </ul>
          </>
        )}
        <aside className="mt-10 rounded-2xl bg-[#1A1433] p-6 text-white">
          <h2 className="text-xl font-bold">
            Want {i.name.split(' ')[0]} to promote your business?
          </h2>
          <p className="mt-2 text-white/80">
            Businesses on WURK Grow and Pro send a request from Marketing → Influencers, with what
            they’ll earn per sale. WURK tracks every customer they bring.
          </p>
          <p className="mt-4 flex flex-wrap gap-3">
            <a
              href={props.signInUrl}
              className="rounded-full bg-white px-5 py-2 font-semibold text-[#1A1433]"
            >
              Sign in to ask
            </a>
            <a
              href={props.signupUrl}
              className="rounded-full px-5 py-2 font-semibold ring-1 ring-white/40"
            >
              Start free
            </a>
          </p>
        </aside>
      </article>
    </Site>
  );
}
