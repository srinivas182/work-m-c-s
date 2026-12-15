// @vitest-environment jsdom
import { describe, expect, it } from 'vitest';
import { productFilter } from './site-islands';

describe('shop page filters (117.1)', () => {
  it('shows only the chosen category, its sub-categories included, and everything again with All', () => {
    document.body.innerHTML = `<div data-island="product-filter">
      <button data-filter="" aria-pressed="true">All</button><button data-filter="Women" aria-pressed="false">Women</button>
      <button data-filter="Dresses" aria-pressed="false">Dresses</button>
      <ul><li data-cats="Dresses|Women">Summer dress</li><li data-cats="Shirts|Men">Golf shirt</li><li data-cats="">Gift card</li></ul></div>`;
    const root = document.querySelector<HTMLElement>('[data-island]')!;
    productFilter(root);
    const shown = () =>
      [...root.querySelectorAll('li')].filter((li) => !li.hidden).map((li) => li.textContent);
    root.querySelector<HTMLButtonElement>('[data-filter="Women"]')!.click();
    expect(shown()).toEqual(['Summer dress']);
    expect(root.querySelector('[data-filter="Women"]')!.getAttribute('aria-pressed')).toBe('true');
    root.querySelector<HTMLButtonElement>('[data-filter=""]')!.click();
    expect(shown()).toHaveLength(3);
  });
});

describe('open now (121.3)', () => {
  const week = [
    ...Array(5).fill({ opens: '08:00', closes: '17:00' }),
    { opens: '08:00', closes: '13:00' },
    { opens: '', closes: '' },
  ];
  // 2027-05-05 is a Wednesday; Johannesburg is UTC+2.
  it('says open, closed-until-today, or the next day it opens — in the business’s time', async () => {
    const { openNowLine } = await import('./site-islands');
    expect(openNowLine(week, 'Africa/Johannesburg', new Date('2027-05-05T08:00:00Z'))).toBe(
      'Open now · closes 17:00',
    );
    expect(openNowLine(week, 'Africa/Johannesburg', new Date('2027-05-05T04:30:00Z'))).toBe(
      'Closed now · opens today at 08:00',
    );
    expect(openNowLine(week, 'Africa/Johannesburg', new Date('2027-05-05T16:00:00Z'))).toBe(
      'Closed now · opens tomorrow at 08:00',
    );
    expect(openNowLine(week, 'Africa/Johannesburg', new Date('2027-05-08T12:00:00Z'))).toBe(
      'Closed now · opens Monday at 08:00',
    ); // Saturday 14:00
    expect(openNowLine([], 'Africa/Johannesburg')).toBe('');
  });
});
