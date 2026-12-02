import type { BlockDefinition } from '../types';

export interface MarqueeProps extends Record<string, unknown> {
  items: { text: string }[];
}

/**
 * Signature (Sprint 43): a slow ribbon of words in the brand colour ("Knotless · Locs · Silk press"). It moves only on
 * live pages, never under "reduce motion" (then it simply wraps), and screen readers hear the list once.
 */
export const Marquee: BlockDefinition<MarqueeProps> = {
  type: 'Marquee',
  version: 1,
  label: 'Moving ribbon',
  description: 'A slow ribbon of words — your services or what you are known for.',
  fields: {
    items: {
      kind: 'list',
      label: 'Words',
      max: 10,
      item: { text: { kind: 'text', label: 'Word or short phrase', max: 32 } },
    },
  },
  isEmpty: (p) => p.items.filter((i) => i.text.trim()).length === 0,
  defaults: { items: [{ text: 'Your best-known service' }, { text: 'Another favourite' }] },
  render: (p) => {
    const words = p.items.map((i) => i.text.trim()).filter(Boolean);
    const run = (hidden: boolean) => (
      <ul aria-hidden={hidden || undefined} className="s-marquee-run flex shrink-0 items-center">
        {words.map((w, i) => (
          <li key={i} className="flex items-center">
            <span className="px-6 sm:px-9">{w}</span>
            <span aria-hidden className="text-[0.5em]">
              ✦
            </span>
          </li>
        ))}
      </ul>
    );
    return (
      <section
        aria-label="What we do"
        className="s-marquee overflow-hidden bg-[var(--s-brand)] py-6 text-[var(--s-on-brand)] sm:py-8"
      >
        <div className="s-marquee-track flex w-max">
          {run(false)}
          {run(true)}
        </div>
      </section>
    );
  },
};
