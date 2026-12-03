import { Check } from 'lucide-react';
import { useState } from 'react';
import { rand, vatInclusive } from './Site';

export interface SalePackage {
  id: string;
  key: string;
  name: string;
  description: string;
  type: string;
  monthly_cents: number;
  yearly_cents: number;
  trial_days: number;
  staff_limit: number;
  multi_branch: boolean;
  max_branches: number;
  custom_domain: boolean;
  monthly_credits: number;
  storage_mb?: number;
  referral_max_levels?: number;
  modules: string[];
}

/** The package shown as "Most popular" (Sprint 28.2): Grow, or the middle one when keys differ. */
function popularKey(packages: SalePackage[]): string | null {
  if (packages.some((p) => p.key === 'grow')) return 'grow';
  return packages.length === 3 ? (packages[1]?.key ?? null) : null;
}

/**
 * Live packages with a monthly / yearly switch (Sprint 28.2). Prices are shown including VAT, as South African
 * VAT law requires of advertised prices, with the price per day for owners who think in daily takings.
 */
export function PriceCards({
  packages,
  moduleNames,
  signupUrl,
  headingLevel = 'h3',
  foundingLeft = null,
}: {
  packages: SalePackage[];
  moduleNames: Record<string, string>;
  signupUrl: string;
  /** h2 when the cards sit directly under the page title, h3 under a section heading. */
  headingLevel?: 'h2' | 'h3';
  /** Places left in the founding offer, or null when it's off. */
  foundingLeft?: number | null;
}) {
  const Heading = headingLevel;
  const [period, setPeriod] = useState<'monthly' | 'yearly'>('monthly');
  const popular = popularKey(packages);

  if (packages.length === 0) {
    return (
      <p className="text-[#4D4766]">
        Packages are being finalised. Leave your details on the contact page and we’ll let you know
        when sign-up opens.
      </p>
    );
  }

  return (
    <div className="grid gap-8">
      <div className="flex flex-wrap items-center gap-4">
        <div
          role="radiogroup"
          aria-label="Billing period"
          className="inline-flex w-fit rounded-full bg-white p-1 ring-1 ring-[#ECE5D8]"
        >
          {(['monthly', 'yearly'] as const).map((p) => (
            <button
              key={p}
              type="button"
              role="radio"
              aria-checked={period === p}
              onClick={() => setPeriod(p)}
              className={`min-h-11 rounded-full px-5 text-sm font-semibold ${period === p ? 'bg-[#1A1433] text-white' : 'text-[#4D4766] hover:text-[#1A1433]'}`}
            >
              {p === 'monthly' ? 'Monthly' : 'Yearly · 2 months free'}
            </button>
          ))}
        </div>
        {foundingLeft !== null && foundingLeft > 0 && (
          <p className="rounded-full bg-[#FFF1D6] px-4 py-2 text-sm font-semibold text-[#7A4A00]">
            Founding offer: keep your price while you stay on your package ·{' '}
            {foundingLeft.toLocaleString('en-ZA')} places left
          </p>
        )}
      </div>
      <div className="grid gap-5 lg:grid-cols-3">
        {packages.map((p, i) => {
          const cents = vatInclusive(period === 'monthly' ? p.monthly_cents : p.yearly_cents);
          const perDay = Math.round(cents / (period === 'monthly' ? 30 : 365) / 100) * 100;
          const isPopular = p.key === popular;
          return (
            <section
              key={p.id}
              aria-labelledby={`pkg-${p.key}`}
              className={`relative flex flex-col rounded-[22px] bg-white p-7 ${isPopular ? 'ring-2 ring-[#6D4AFF]' : 'ring-1 ring-[#ECE5D8]'}`}
            >
              <div className="flex items-center gap-3">
                <Heading id={`pkg-${p.key}`} className="font-display text-xl font-bold">
                  {p.name}
                </Heading>
                {isPopular && (
                  <span className="rounded-full bg-[#FFB020] px-2.5 py-1 text-xs font-bold text-[#1A1433]">
                    Most popular
                  </span>
                )}
              </div>
              {p.description && (
                <p className="mt-1.5 text-[15px] text-[#4D4766]">{p.description}</p>
              )}
              <p className="mt-6">
                <span className="font-display text-4xl font-extrabold tracking-tight">
                  {rand(cents)}
                </span>
                <span className="text-[#4D4766]"> / {period === 'monthly' ? 'month' : 'year'}</span>
              </p>
              <p className="text-sm text-[#4D4766]">About {rand(perDay)} a day · incl. VAT</p>
              <ul className="mt-6 grid gap-2.5 text-[15px]">
                <li className="flex gap-2.5">
                  <Check className="mt-0.5 size-4 shrink-0 text-[#1F9D55]" aria-hidden />
                  {p.staff_limit > 0
                    ? `${p.staff_limit} team ${p.staff_limit === 1 ? 'member' : 'members'}`
                    : 'Your whole team, no per-staff fees'}
                </li>
                {p.custom_domain && (
                  <li className="flex gap-2.5">
                    <Check className="mt-0.5 size-4 shrink-0 text-[#1F9D55]" aria-hidden />
                    Your own web address and domain
                  </li>
                )}
                {p.multi_branch && p.max_branches > 1 && (
                  <li className="flex gap-2.5">
                    <Check className="mt-0.5 size-4 shrink-0 text-[#1F9D55]" aria-hidden />
                    Up to {p.max_branches} branches
                  </li>
                )}
                {i > 0 && (
                  <li className="font-semibold text-[#1A1433]">
                    Everything in {packages[i - 1]?.name}, plus:
                  </li>
                )}
                {/* Catalogue order (website first), not the stored order; after the first package, only what's new. */}
                {Object.keys(moduleNames)
                  .filter(
                    (m) =>
                      p.modules.includes(m) &&
                      m !== 'multi-branch' &&
                      !(packages[i - 1]?.modules ?? []).includes(m),
                  )
                  .map((m) => (
                    <li key={m} className="flex gap-2.5">
                      <Check className="mt-0.5 size-4 shrink-0 text-[#1F9D55]" aria-hidden />
                      {moduleNames[m] ?? m}
                    </li>
                  ))}
                <li className="flex gap-2.5">
                  <Check className="mt-0.5 size-4 shrink-0 text-[#1F9D55]" aria-hidden />
                  {p.monthly_credits} WURK Credits a month for AI, SMS and WhatsApp
                </li>
              </ul>
              <a
                href={`${signupUrl}?package=${p.key}&period=${period}`}
                className={`mt-8 inline-flex min-h-12 items-center justify-center rounded-full px-6 text-[16px] font-semibold ${isPopular ? 'bg-[#6D4AFF] text-white hover:bg-[#5A39D8]' : 'bg-[#1A1433] text-white hover:bg-black'}`}
              >
                {p.trial_days > 0
                  ? `Try ${p.name} free for ${p.trial_days} days`
                  : `Choose ${p.name}`}
              </a>
            </section>
          );
        })}
      </div>
    </div>
  );
}
