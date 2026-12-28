import { useId } from 'react';
import type { BlockDefinition } from '../types';
import { estimateHref, estimateRange, estimateSummary, type EstimateItem } from '../estimate';
import { rands } from '../savings';
import { Heading, Section } from './shared';

export interface EstimateProps extends Record<string, unknown> {
  heading: string;
  intro: string;
  items: EstimateItem[];
  /** What is counted, e.g. "rooms", "cars", "hours" — empty when it's always one. */
  unit: string;
  extras: EstimateItem[];
  note: string;
  ctaLabel: string;
  ctaHref: string;
}

/**
 * Sprint 143: "What will it cost?" — an instant price estimate from the business's own prices: a service, how many,
 * extras, and a range; the button sends it as a quote request so the visitor doesn't have to type it again.
 */
export const Estimate: BlockDefinition<EstimateProps> = {
  type: 'Estimate',
  version: 1,
  label: 'Instant estimate',
  description:
    'Visitors pick a service, how many and extras, see a price range, and send it to you as a quote request.',
  fields: {
    heading: { kind: 'text', inline: true, label: 'Heading', max: 80 },
    intro: { kind: 'text', inline: true, label: 'Intro', max: 200 },
    items: {
      kind: 'list',
      label: 'Services',
      max: 12,
      item: {
        name: { kind: 'text', label: 'Service', max: 60 },
        price: { kind: 'money', label: 'Price for one' },
      },
    },
    unit: {
      kind: 'text',
      label: 'What’s counted (e.g. rooms, cars — leave empty if always one)',
      max: 20,
    },
    extras: {
      kind: 'list',
      label: 'Extras',
      max: 8,
      item: {
        name: { kind: 'text', label: 'Extra', max: 60 },
        price: { kind: 'money', label: 'Price' },
      },
    },
    note: { kind: 'text', inline: true, label: 'Small print', max: 200 },
    ctaLabel: { kind: 'text', inline: true, label: 'Button', max: 40 },
    ctaHref: { kind: 'link', label: 'Button goes to (your quote form)' },
  },
  // Hidden on the live site until there is a price to estimate from.
  isEmpty: (p) => p.items.every((i) => !(i.price > 0)),
  defaults: {
    heading: 'What will it cost?',
    intro: 'Pick what you need and see a price straight away.',
    items: [
      { name: 'Standard', price: 50000 },
      { name: 'Premium', price: 85000 },
    ],
    unit: '',
    extras: [],
    note: 'An estimate from our usual prices. We confirm the exact price before we start.',
    ctaLabel: 'Send me this quote',
    ctaHref: '#quote',
  },
  render: (p) => <EstimateView {...p} />,
};

function EstimateView(p: EstimateProps) {
  const id = useId();
  const start = { service: 0, qty: 1, extras: [] as number[] };
  const r = estimateRange(p.items, p.extras, start);
  const tile = 'grid gap-1 rounded-[var(--s-radius)] p-5 sm:p-6';
  return (
    <Section>
      <div
        data-island="estimate"
        data-items={JSON.stringify(p.items.map((i) => [i.name, i.price]))}
        data-extras={JSON.stringify(p.extras.map((i) => [i.name, i.price]))}
        data-unit={p.unit}
        data-href={p.ctaHref || '#quote'}
        className="grid gap-8 rounded-[var(--s-radius)] bg-[var(--s-surface)] p-6 sm:p-10 lg:grid-cols-[1.1fr_1fr] lg:items-start"
      >
        <div className="grid gap-6">
          <Heading intro={p.intro}>{p.heading}</Heading>
          <fieldset className="grid gap-2">
            <legend className="mb-2 text-sm font-semibold">What do you need?</legend>
            {p.items.map((item, i) => (
              <label
                key={i}
                className="flex cursor-pointer items-center justify-between gap-3 rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-bg)] px-4 py-3 has-[:checked]:border-[var(--s-brand)] has-[:checked]:ring-1 has-[:checked]:ring-[var(--s-brand)]"
              >
                <span className="flex items-center gap-3">
                  <input
                    type="radio"
                    name={`${id}-service`}
                    value={i}
                    defaultChecked={i === 0}
                    data-es-service
                    className="accent-[var(--s-brand)]"
                  />
                  <span className="font-medium">{item.name}</span>
                </span>
                <span className="text-sm text-[var(--s-fg-muted)]">
                  {item.price > 0 ? rands(item.price / 100) : 'Ask us'}
                </span>
              </label>
            ))}
          </fieldset>
          {p.unit && (
            <label className="flex items-center justify-between gap-3">
              <span className="text-sm font-semibold">How many {p.unit}?</span>
              <input
                type="number"
                min={1}
                max={99}
                defaultValue={1}
                inputMode="numeric"
                data-es-qty
                className="h-12 w-24 rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-bg)] px-3 text-center text-lg"
              />
            </label>
          )}
          {p.extras.length > 0 && (
            <fieldset className="grid gap-2">
              <legend className="mb-2 text-sm font-semibold">Extras</legend>
              {p.extras.map((x, i) => (
                <label
                  key={i}
                  className="flex cursor-pointer items-center justify-between gap-3 text-sm"
                >
                  <span className="flex items-center gap-3">
                    <input
                      type="checkbox"
                      value={i}
                      data-es-extra
                      className="size-4 accent-[var(--s-brand)]"
                    />
                    {x.name}
                  </span>
                  <span className="text-[var(--s-fg-muted)]">+{rands(x.price / 100)}</span>
                </label>
              ))}
            </fieldset>
          )}
        </div>
        <div className="grid gap-3 lg:sticky lg:top-24">
          <div
            className={`${tile} bg-[var(--s-brand)] text-[var(--s-on-brand)]`}
            aria-live="polite"
          >
            <span className="text-sm">Your estimate</span>
            <span
              data-es-amount
              className="font-[family-name:var(--s-font-display)] text-4xl font-bold sm:text-5xl"
            >
              {`${rands(r.low)}–${rands(r.high)}`}
            </span>
          </div>
          <a
            data-es-cta
            href={estimateHref(p.ctaHref, estimateSummary(p.items, p.extras, start, p.unit))}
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
