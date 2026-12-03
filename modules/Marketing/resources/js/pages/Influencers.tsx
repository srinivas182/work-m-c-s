import { Site, type SiteProps } from '../components/Site';
import { InfluencerAvatar } from '../components/InfluencerAvatar';
import { NICHE_NAMES, PLATFORM_NAMES, followers, type PublicInfluencer } from '../influencers';

interface Props extends SiteProps {
  city: string;
  niche: string | null;
  platform: string | null;
  total: number;
  page: number;
  perPage: number;
  influencers: PublicInfluencer[];
  niches: string[];
  platforms: string[];
  cities: string[];
  appUrl: string;
}

/** wurkafrica.com/influencers (Sprint 69): local creators approved by WURK, by town, topic and platform. */
export default function Influencers(props: Props) {
  const { influencers, total, page, perPage } = props;
  const more = (p: number) => {
    const u = new URLSearchParams();
    if (props.city) u.set('city', props.city);
    if (props.niche) u.set('niche', props.niche);
    if (props.platform) u.set('platform', props.platform);
    u.set('page', String(p));
    return `/influencers?${u.toString()}`;
  };
  return (
    <Site
      {...props}
      title="Local influencers"
      description="Find local South African creators to promote your business — on Instagram, TikTok, Facebook and YouTube. They earn a share of every sale they bring."
    >
      <section className="mx-auto max-w-5xl px-5 pt-10 pb-20 sm:px-8">
        <h1 className="font-display text-4xl font-extrabold tracking-[-0.03em] sm:text-5xl">
          Local influencers
        </h1>
        <p className="mt-3 max-w-2xl text-lg text-[#4D4766]">
          Creators near you who promote local businesses — and earn a share of every sale they
          bring. Businesses on WURK Grow and Pro ask them from their back office.
        </p>
        <form
          action="/influencers"
          method="get"
          className="mt-6 grid gap-3 rounded-2xl bg-white p-4 ring-1 ring-[#E7E3F5] sm:grid-cols-[1fr_1fr_1fr_auto]"
        >
          <label className="grid gap-1 text-sm font-semibold">
            Town
            <input
              name="city"
              list="influencer-towns"
              defaultValue={props.city}
              placeholder="e.g. Soweto, Durban"
              className="h-11 rounded-lg border border-[#D8D3EA] px-3 font-normal"
            />
            <datalist id="influencer-towns">
              {props.cities.map((c) => (
                <option key={c} value={c} />
              ))}
            </datalist>
          </label>
          <label className="grid gap-1 text-sm font-semibold">
            Posts about
            <select
              name="niche"
              defaultValue={props.niche ?? ''}
              className="h-11 rounded-lg border border-[#D8D3EA] bg-white px-3 font-normal"
            >
              <option value="">Anything</option>
              {props.niches.map((n) => (
                <option key={n} value={n}>
                  {NICHE_NAMES[n] ?? n}
                </option>
              ))}
            </select>
          </label>
          <label className="grid gap-1 text-sm font-semibold">
            Platform
            <select
              name="platform"
              defaultValue={props.platform ?? ''}
              className="h-11 rounded-lg border border-[#D8D3EA] bg-white px-3 font-normal"
            >
              <option value="">Any</option>
              {props.platforms.map((p) => (
                <option key={p} value={p}>
                  {PLATFORM_NAMES[p] ?? p}
                </option>
              ))}
            </select>
          </label>
          <button
            type="submit"
            className="h-11 self-end rounded-full bg-[#5A39D8] px-6 font-semibold text-white"
          >
            Search
          </button>
        </form>
        <p className="mt-6 text-[#4D4766]" role="status">
          {total === 0
            ? 'No influencers here yet — try a nearby town or another topic.'
            : `${total} ${total === 1 ? 'influencer' : 'influencers'}`}
        </p>
        <ul className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {influencers.map((i) => (
            <li key={i.slug} className="grid gap-3 rounded-2xl bg-white p-5 ring-1 ring-[#E7E3F5]">
              <div className="flex items-center gap-3">
                <InfluencerAvatar name={i.name} photo={i.photo} size="md" />
                <div className="min-w-0">
                  <h2 className="text-lg font-bold">
                    <a href={`/influencers/${i.slug}`} className="hover:underline">
                      {i.name}
                    </a>
                  </h2>
                  <p className="text-sm text-[#4D4766]">
                    {[i.suburb, i.city].filter(Boolean).join(', ')}
                  </p>
                </div>
              </div>
              <p className="flex flex-wrap gap-1.5">
                {i.sample && (
                  <span className="rounded-full bg-[#FFF1D6] px-2 py-0.5 text-xs font-bold text-[#7A4A00]">
                    Sample
                  </span>
                )}
                {i.verified && (
                  <span className="rounded-full bg-[#E6F4EC] px-2 py-0.5 text-xs font-bold text-[#17603A]">
                    Verified by WURK
                  </span>
                )}
                {i.niches.slice(0, 3).map((n) => (
                  <span
                    key={n}
                    className="rounded-full bg-[#F1EEFB] px-2 py-0.5 text-xs font-semibold"
                  >
                    {NICHE_NAMES[n] ?? n}
                  </span>
                ))}
              </p>
              {i.bio && <p className="line-clamp-3 text-sm">{i.bio}</p>}
              <p className="text-sm font-semibold">
                {followers(i.followers)} followers ·{' '}
                {i.platforms.map((p) => PLATFORM_NAMES[p.platform] ?? p.platform).join(', ')}
              </p>
            </li>
          ))}
        </ul>
        {total > page * perPage && (
          <a
            href={more(page + 1)}
            className="mt-6 inline-block font-semibold text-[#5A39D8] underline"
          >
            More influencers
          </a>
        )}
        <aside className="mt-14 grid gap-4 sm:grid-cols-2">
          <div className="rounded-2xl bg-[#1A1433] p-6 text-white">
            <h2 className="text-xl font-bold">Own a business?</h2>
            <p className="mt-2 text-white/80">
              Ask any influencer here to promote you. You choose what they earn; WURK tracks every
              customer they bring and pays them from your sales.
            </p>
            <a
              href={props.signupUrl}
              className="mt-4 inline-block rounded-full bg-white px-5 py-2 font-semibold text-[#1A1433]"
            >
              Start free
            </a>
          </div>
          <div className="rounded-2xl bg-white p-6 ring-1 ring-[#E7E3F5]">
            <h2 className="text-xl font-bold">Are you a creator?</h2>
            <p className="mt-2 text-[#4D4766]">
              Get listed free, work with local businesses and see what you earn from each in one
              place. Tell us about yourself and we’ll set up your profile.
            </p>
            <a
              href="/contact?topic=influencer"
              className="mt-4 inline-block rounded-full px-5 py-2 font-semibold ring-1 ring-[#D8D3EA]"
            >
              Join the directory
            </a>
          </div>
        </aside>
      </section>
    </Site>
  );
}
