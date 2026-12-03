import { FeatureTable } from '../components/FeatureTable';
import { PriceCards, type SalePackage } from '../components/PriceCards';
import { Site, type SiteProps } from '../components/Site';

interface Extras {
  pause_cents: number | null;
  addon_from_cents: number | null;
  yearly_bonus_credits: number;
  yearly_bonus_site?: boolean;
}

const rands = (cents: number) => `R${Math.round(cents / 100).toLocaleString('en-ZA')}`;

/** What makes the packages bend with the business (30b): no lock-in, pause, add one thing, pay yearly. */
function Flexible({ extras }: { extras: Extras }) {
  const tiles = [
    {
      title: 'No contract',
      text: 'Pay monthly and cancel any time on your Billing page. Cancel a trial before it ends and you pay nothing.',
    },
    extras.pause_cents !== null && {
      title: `Pause for ${rands(extras.pause_cents)} a month`,
      text: 'Quiet season, renovating or on leave? Pause for up to 3 months. Your website and chat stay on, and every customer and booking is kept.',
    },
    extras.addon_from_cents !== null && {
      title: `Add one feature from ${rands(extras.addon_from_cents)}`,
      text: 'Need just the shop or loyalty cards? Add one feature to your package instead of upgrading the whole thing.',
    },
    {
      title: 'Pay yearly: 2 months free',
      text: [
        'Twelve months for the price of ten.',
        extras.yearly_bonus_site && 'Plus a free .co.za domain and we build your website for you.',
        extras.yearly_bonus_credits > 0 &&
          `And ${extras.yearly_bonus_credits.toLocaleString('en-ZA')} bonus AI credits.`,
      ]
        .filter(Boolean)
        .join(' '),
    },
    {
      title: '0% of your sales',
      text: 'Card, SnapScan, Zapper, PayFast or Yoco: customers pay straight into your own account. WURK never takes a cut.',
    },
  ].filter((t): t is { title: string; text: string } => Boolean(t));
  return (
    <section aria-labelledby="flexible" className="mx-auto mt-20 max-w-6xl px-5 sm:px-8">
      <h2 id="flexible" className="font-display text-3xl font-extrabold tracking-[-0.02em]">
        Bends with your business
      </h2>
      <ul className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {tiles.map((t) => (
          <li key={t.title} className="rounded-2xl bg-white p-6 ring-1 ring-[#E7E3F5]">
            <h3 className="font-semibold">{t.title}</h3>
            <p className="mt-2 text-sm text-[#4D4766]">{t.text}</p>
          </li>
        ))}
      </ul>
    </section>
  );
}

export default function Pricing(
  props: SiteProps & { packages: SalePackage[]; foundingLeft?: number | null; extras?: Extras },
) {
  return (
    <Site
      {...props}
      title="Pricing"
      description="WURK packages in rand, VAT included: Start R299, Grow R699 and Pro R1,499 a month. Website, bookings, shop, WhatsApp and WURK AI, with a 14-day free trial."
    >
      <section className="mx-auto max-w-6xl px-5 pt-10 sm:px-8">
        <h1 className="font-display text-4xl font-extrabold tracking-[-0.03em] sm:text-5xl">
          Pricing
        </h1>
        <p className="mt-4 max-w-2xl text-lg text-[#4D4766]">
          Prices include VAT. Upgrade any time and pay only the difference for the rest of your
          billing period.
        </p>
        <ul aria-label="In every package" className="mt-6 flex flex-wrap gap-2">
          {[
            'Website and your own domain',
            'WURK AI',
            'Google business profile',
            'Directory listing',
            'Unlimited staff',
            '0% of your sales',
            '14 days free',
          ].map((t) => (
            <li
              key={t}
              className="rounded-full bg-white px-3.5 py-1.5 text-sm font-semibold text-[#1A1433] ring-1 ring-[#ECE5D8]"
            >
              ✓ {t}
            </li>
          ))}
        </ul>
        <div className="mt-12">
          <PriceCards
            headingLevel="h2"
            packages={props.packages}
            moduleNames={props.moduleNames}
            signupUrl={props.signupUrl}
            foundingLeft={props.foundingLeft ?? null}
          />
        </div>
      </section>
      <FeatureTable packages={props.packages} signupUrl={props.signupUrl} />
      {props.extras && <Flexible extras={props.extras} />}
    </Site>
  );
}
