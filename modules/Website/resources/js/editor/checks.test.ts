import { describe, expect, it } from 'vitest';
import type { StoredBlock } from '../site/types';
import { pageChecks } from './checks';

const block = (type: string, props: Record<string, unknown>): StoredBlock => ({
  id: type,
  type,
  version: 1,
  props,
});

describe('Before you publish (30b)', () => {
  it('finds writing tips, missing contact details, unset prices, photos without descriptions and sample photos', () => {
    const checks = pageChecks([
      block('ImageText', {
        heading: 'A barbershop, the way it should be',
        text: 'Tell people when you opened, who taught you, and why your regulars keep coming back.',
        image: '/images/templates/barbershop-classic/chair-1600.webp',
        imageAlt: '',
      }),
      block('ServicesPrices', {
        items: [
          { name: 'Fade', price: 0 },
          { name: 'Shave', price: 12000 },
          { name: 'Beard', price: 0 },
        ],
      }),
      block('Gallery', { images: [{ src: '/uploads/a.webp', alt: 'A fresh fade' }] }),
      block('Contact', { phone: '', whatsapp: '', email: '' }),
    ]);

    expect(checks.map((c) => [c.kind, c.level])).toEqual([
      ['tip', 'fix'],
      ['contact', 'fix'],
      ['price', 'idea'],
      ['alt', 'idea'],
      ['photos', 'idea'],
    ]);
    expect(checks.find((c) => c.kind === 'price')?.message).toContain('2 items have no price');
  });

  it('leaves a finished page alone, and form labels that speak to "us"', () => {
    expect(
      pageChecks([
        block('Form', { intro: 'Tell us what you need; we’ll call you back.' }),
        block('Contact', { phone: '021 555 0101', whatsapp: '', email: '' }),
        block('Gallery', { images: [{ src: '/uploads/a.webp', alt: 'Our team' }] }),
      ]),
    ).toEqual([]);
  });
});
