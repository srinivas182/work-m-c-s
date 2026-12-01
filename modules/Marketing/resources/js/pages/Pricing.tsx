import { PriceCards, type SalePackage } from '../components/PriceCards';
import { Site, type SiteProps } from '../components/Site';

export default function Pricing(
  props: SiteProps & { packages: SalePackage[]; foundingLeft?: number | null },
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
          Prices include VAT. Every package has a 14-day free trial, unlimited staff, your own web
          address and WURK AI. Upgrade any time and pay only the difference for the rest of your
          billing period; each package includes WURK Credits for AI, SMS and WhatsApp every month.
        </p>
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
    </Site>
  );
}
