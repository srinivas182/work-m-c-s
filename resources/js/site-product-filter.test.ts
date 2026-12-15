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
