import { fireEvent, render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { SiteRenderer } from '../site/SiteRenderer';
import type { ContentDocument } from '../site/types';
import { addBlock, canMove, moveBlock, rand, removeBlock, setAt, setProp } from './doc';
import { tappable } from './tappable';

const doc: ContentDocument = {
  schema: 1,
  blocks: [
    { id: 'h', type: 'Header', version: 1, props: {} },
    { id: 'hero', type: 'Hero', version: 1, props: { heading: 'Braids that last' } },
    {
      id: 'p',
      type: 'ServicesPrices',
      version: 1,
      props: { heading: 'Prices', items: [{ name: 'Braids', price: 30000 }] },
    },
    { id: 'f', type: 'Footer', version: 1, props: {} },
  ],
};

// Sprint 80: Easy edit's page helpers — always copies, header and footer stay put.
describe('Easy edit', () => {
  it('changes a setting by its path without touching the original', () => {
    const next = setAt({ items: [{ price: 1 }] }, ['items', 0, 'price'], 2);
    expect(next).toEqual({ items: [{ price: 2 }] });
    const changed = setProp(doc, 'p', ['items', 0, 'price'], 35000);
    expect((changed.blocks[2]?.props.items as { price: number }[])[0]?.price).toBe(35000);
    expect((doc.blocks[2]?.props.items as { price: number }[])[0]?.price).toBe(30000);
  });

  it('moves, removes and adds sections, never the header or footer', () => {
    expect(canMove(doc, 'hero', -1)).toBe(false);
    expect(moveBlock(doc, 'hero', 1).blocks.map((b) => b.id)).toEqual(['h', 'p', 'hero', 'f']);
    expect(removeBlock(doc, 'f').blocks).toHaveLength(4);
    expect(removeBlock(doc, 'hero').blocks.map((b) => b.id)).toEqual(['h', 'p', 'f']);
    const { doc: added, id } = addBlock(doc, 'Faq', null, 'faq-1');
    expect(id).toBe('faq-1');
    expect(added.blocks.map((b) => b.id)).toEqual(['h', 'hero', 'p', 'faq-1', 'f']);
    expect(addBlock(doc, 'Faq', 'hero', 'faq-2').doc.blocks.map((b) => b.id)).toEqual([
      'h',
      'hero',
      'faq-2',
      'p',
      'f',
    ]);
  });

  it('shows prices in rand', () => {
    expect(rand(35000)).toBe('350');
    expect(rand(35050)).toBe('350.50');
    expect(rand(0)).toBe('');
  });

  it('makes the words on the page tappable, and says which words they are', () => {
    const onTap = vi.fn();
    render(
      <SiteRenderer
        document={tappable(doc, onTap)}
        branding={{
          primary: '#9D174D',
          secondary: null,
          font_pairing: 'classic',
          corners: 'soft',
          logo: null,
          favicon: null,
        }}
        site={{ businessName: 'Glow', editing: true }}
      />,
    );
    fireEvent.click(screen.getByRole('button', { name: 'Change Heading: Braids that last' }));
    expect(onTap).toHaveBeenCalled();
    expect(onTap.mock.calls[0]?.[0]).toMatchObject({
      blockId: 'hero',
      path: ['heading'],
      value: 'Braids that last',
    });
    expect(screen.getByText('Braids that last')).toBeTruthy();
  });
});
