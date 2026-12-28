import { describe, expect, it } from 'vitest';
import { estimate, quoteHref } from './savings';

describe('solar savings calculator (Sprint 134a)', () => {
  it('sizes a system and a saving range from the monthly bill', () => {
    const e = estimate(2500, { rate: '3.40', sunHours: '5', costPerKw: '' });
    expect(e.kw).toBe(4.5);
    expect(e.panels).toBe(9);
    expect([e.low, e.high]).toEqual([1500, 2000]);
    expect(e.payback).toBeNull();
    expect(
      estimate(2500, { rate: '3.40', sunHours: '5', costPerKw: 'R16 000' }).payback,
    ).toBeCloseTo(3.43, 1);
    expect(estimate(300, { rate: 'x', sunHours: '', costPerKw: '' }).kw).toBe(1.5); // smallest system, defaults
  });

  it('puts the bill on the quote button’s link', () => {
    expect(quoteHref('/assessment', 2500)).toBe('/assessment?bill=2500');
    expect(quoteHref('#quote', 2500)).toBe('?bill=2500#quote');
    expect(quoteHref('/t/p?page=assessment', 6000)).toBe('/t/p?page=assessment&bill=6000');
  });
});
