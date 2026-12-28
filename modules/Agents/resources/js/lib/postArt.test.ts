import { describe, expect, it } from 'vitest';
import { drawPost, parseHeadline, plain, shortLink, wrap } from './postArt';

describe('post pictures (Sprint 134b)', () => {
  it('marks the [bracketed] words of a headline to be highlighted', () => {
    expect(parseHeadline('Help the salon [while she sleeps.]')).toEqual([
      { text: 'Help', hl: false },
      { text: 'the', hl: false },
      { text: 'salon', hl: false },
      { text: 'while', hl: true },
      { text: 'she', hl: true },
      { text: 'sleeps.', hl: true },
    ]);
    expect(plain('Just launched: [Glow Salon]')).toBe('Just launched: Glow Salon');
  });

  it('wraps words into lines that fit', () => {
    const lines = wrap(parseHeadline('one two three four five'), 9, (s) => s.length);
    expect(lines.map((l) => l.map((t) => t.text).join(' '))).toEqual([
      'one two',
      'three',
      'four five',
    ]);
  });

  it('prints the agent’s link without https or tracking', () => {
    expect(shortLink('https://wurk.co.za/a/ABC1234?p=01J')).toBe('wurk.co.za/a/ABC1234');
    expect(shortLink('https://wurk.co.za/a/ABC1234/join?p=01J')).toBe('wurk.co.za/a/ABC1234/join');
  });

  it('says so when the browser can’t draw, so the card shows the words instead', async () => {
    const canvas = { getContext: () => null, width: 0, height: 0 } as unknown as HTMLCanvasElement;
    await expect(
      drawPost(
        canvas,
        { layout: 'poll', theme: 'orange', headline: 'Hi' },
        'https://wurk.co.za/a/X',
        'tall',
      ),
    ).resolves.toBe(false);
    expect(canvas.height).toBe(1920);
  });
});
