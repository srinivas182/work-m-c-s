import { useId } from 'react';
import type { BlockDefinition } from '../types';
import { BILL_MAX, BILL_MIN, estimate, quoteHref, rands as rand } from '../savings';
import { Heading, Section } from './shared';

export interface SavingsProps extends Record<string, unknown> {
  heading: string;
  intro: string;
  /** What a unit of electricity costs the customer, in rand per kWh (e.g. "3.40"). */
  rate: string;
  /** Good sun hours a day where the business works (e.g. "5"). */
  sunHours: string;
  /** Optional: what the business charges per kW installed, for a payback estimate (e.g. "16000"). */
  costPerKw: string;
  note: string;
  ctaLabel: string;
  ctaHref: string;
}

const START = 2500;

/** Sprint 134a: "How much could solar save me?" — a slider for the monthly bill, the system it needs and the saving. */
export const Savings: BlockDefinition<SavingsProps> = {
  type: 'Savings',
  version: 1,
  label: 'Savings calculator',
  description:
    'Customers slide to their monthly electricity bill and see the system size and what they could save.',
  fields: {
    heading: { kind: 'text', inline: true, label: 'Heading', max: 80 },
    intro: { kind: 'text', inline: true, label: 'Intro', max: 200 },
    rate: { kind: 'text', label: 'Electricity price (rand per kWh)', max: 8 },
    sunHours: { kind: 'text', label: 'Good sun hours a day', max: 4 },
    costPerKw: {
      kind: 'text',
      label: 'Your price per kW installed (optional, for payback)',
      max: 10,
    },
    note: { kind: 'text', inline: true, label: 'Small print', max: 200 },
    ctaLabel: { kind: 'text', inline: true, label: 'Button', max: 40 },
    ctaHref: { kind: 'link', label: 'Button goes to' },
  },
  defaults: {
    heading: 'How much could solar save you?',
    intro: 'Slide to your monthly electricity bill.',
    rate: '3.40',
    sunHours: '5',
    costPerKw: '',
    note: 'An estimate only. We confirm sizes and prices after a free site visit.',
    ctaLabel: 'Get my exact quote',
    ctaHref: '#quote',
  },
  render: (p) => <SavingsView {...p} />,
};

function SavingsView(p: SavingsProps) {
  const id = useId();
  const e = estimate(START, p);
  const href = (bill: number) => quoteHref(p.ctaHref, bill);
  const tile = 'grid gap-1 rounded-[var(--s-radius)] bg-[var(--s-bg)] p-4 sm:p-5';
  return (
    <Section>
      <div
        data-island="savings"
        data-rate={p.rate}
        data-sun={p.sunHours}
        data-cost={p.costPerKw}
        data-href={p.ctaHref || '#quote'}
        className="grid gap-8 rounded-[var(--s-radius)] bg-[var(--s-surface)] p-6 sm:p-10 lg:grid-cols-[1fr_1.1fr] lg:items-center"
      >
        <div>
          <Heading intro={p.intro}>{p.heading}</Heading>
          <label htmlFor={id} className="mt-8 block text-sm font-semibold">
            Your monthly electricity bill
          </label>
          <output
            data-sv-bill
            htmlFor={id}
            className="mt-1 block font-[family-name:var(--s-font-display)] text-4xl font-bold"
          >
            {rand(START)}
          </output>
          <input
            id={id}
            data-sv-range
            type="range"
            min={BILL_MIN}
            max={BILL_MAX}
            step={100}
            defaultValue={START}
            className="mt-4 w-full accent-[var(--s-brand)]"
          />
          <div aria-hidden className="mt-1 flex justify-between text-xs text-[var(--s-fg-muted)]">
            <span>{rand(BILL_MIN)}</span>
            <span>{rand(BILL_MAX)}+</span>
          </div>
        </div>
        <div className="grid gap-3">
          <dl className="grid grid-cols-2 gap-3" aria-live="polite">
            <div className={tile}>
              <dt className="text-sm text-[var(--s-fg-muted)]">System size</dt>
              <dd data-sv-kw className="text-2xl font-bold sm:text-3xl">
                {e.kw} kW
              </dd>
            </div>
            <div className={tile}>
              <dt className="text-sm text-[var(--s-fg-muted)]">Panels</dt>
              <dd data-sv-panels className="text-2xl font-bold sm:text-3xl">
                {e.panels}
              </dd>
            </div>
            <div className={`${tile} col-span-2 bg-[var(--s-brand)] text-[var(--s-on-brand)]`}>
              <dt className="text-sm">You could save</dt>
              <dd data-sv-save className="text-3xl font-bold sm:text-4xl">
                <span data-sv-amount>{`${rand(e.low)}–${rand(e.high)}`}</span>{' '}
                <span className="text-base font-medium">a month</span>
              </dd>
              {e.payback !== null && (
                <dd data-sv-payback className="text-sm">
                  Pays for itself in about {e.payback.toFixed(1)} years
                </dd>
              )}
            </div>
          </dl>
          <a
            data-sv-cta
            href={href(START)}
            className="s-btn inline-flex min-h-13 items-center justify-center rounded-[var(--s-radius)] bg-[var(--s-fg)] px-8 font-semibold text-[var(--s-bg)]"
          >
            {p.ctaLabel}
          </a>
          {p.note && <p className="text-sm text-[var(--s-fg-muted)]">{p.note}</p>}
        </div>
      </div>
    </Section>
  );
}
