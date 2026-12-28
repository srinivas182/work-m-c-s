import { describe, expect, it } from 'vitest';
import { estimateHref, estimateRange, estimateSummary } from './estimate';

const items = [
  { name: 'Standard clean', price: 45000 },
  { name: 'Deep clean', price: 80000 },
];
const extras = [
  { name: 'Oven', price: 25000 },
  { name: 'Windows', price: 30000 },
];

// Sprint 143: the instant estimate.
describe('instant estimate', () => {
  it('prices a service × how many + extras as a range around the business’s own total', () => {
    expect(estimateRange(items, extras, { service: 1, qty: 3, extras: [0] })).toEqual({
      total: 2650,
      low: 2390,
      high: 3050,
    });
    expect(estimateRange(items, extras, { service: 0, qty: 0, extras: [] }).total).toBe(450); // at least one
    expect(estimateRange(items, extras, { service: 9, qty: 1, extras: [7] }).total).toBe(450); // unknown picks fall back
  });

  it('says what was chosen, so the visitor doesn’t type it again', () => {
    expect(estimateSummary(items, extras, { service: 1, qty: 3, extras: [0, 1] }, 'rooms')).toBe(
      'Deep clean × 3 rooms + Oven, Windows. Estimate on your website: R2 660–R3 390.',
    );
    expect(estimateSummary(items, extras, { service: 0, qty: 1, extras: [] }, '')).toBe(
      'Standard clean. Estimate on your website: R410–R520.',
    );
  });

  it('puts it on the quote button’s link', () => {
    expect(estimateHref('#quote', 'Deep clean.')).toBe('?est=Deep%20clean.#quote');
    expect(estimateHref('/quote?x=1', 'A')).toBe('/quote?x=1&est=A');
  });
});
