import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { HookPicker } from './HookPicker';

const hooks = [
  {
    angle: 'guarantee',
    heading: 'Love your hair — or we fix it free.',
    text: 'Come back within 7 days.',
    primaryLabel: 'Book now',
  },
  {
    angle: 'speed',
    heading: 'Book your chair in 30 seconds.',
    text: 'See open times.',
    primaryLabel: 'See open times',
  },
];
const running = {
  id: 't1',
  block: 'hero',
  status: 'running',
  a: { heading: 'Old', text: '', primaryLabel: '' },
  b: hooks[0],
  views: { a: 120, b: 118 },
  leads: { a: 3, b: 9 },
  rate: { a: 2.5, b: 7.6 },
  startedAt: '2026-12-01T00:00:00Z',
  endedAt: null,
  applied: false,
  decidesAfter: '2026-12-15T00:00:00Z',
  minViews: 150,
};

function respond(body: unknown) {
  return vi.fn().mockResolvedValue({ status: 200, json: () => Promise.resolve(body) });
}

afterEach(() => {
  cleanup();
  vi.unstubAllGlobals();
});

// Sprint 137: "Pick a hook" and "Test two headlines".
describe('Pick a hook', () => {
  it('lists the industry’s hooks with their angle, and fills the hero with one tap', async () => {
    vi.stubGlobal('fetch', respond({ hooks, test: null }));
    const onUse = vi.fn();
    render(<HookPicker url="/w/headlines" blockId="hero" canTest testHint={null} onUse={onUse} />);
    fireEvent.click(screen.getByRole('button', { name: /Pick a hook/ }));
    expect(await screen.findByText('Love your hair — or we fix it free.')).toBeTruthy();
    expect(screen.getByText('Guarantee')).toBeTruthy();
    fireEvent.click(screen.getAllByRole('button', { name: 'Use this' })[1]!);
    expect(onUse).toHaveBeenCalledWith(hooks[1]);
    expect(screen.getAllByRole('button', { name: /Test against my headline/ })).toHaveLength(2);
  });

  it('shows a running test’s numbers instead of offering another test', async () => {
    vi.stubGlobal('fetch', respond({ hooks, test: running }));
    render(
      <HookPicker url="/w/headlines" blockId="hero" canTest testHint={null} onUse={vi.fn()} />,
    );
    fireEvent.click(screen.getByRole('button', { name: /Pick a hook/ }));
    await waitFor(() => expect(screen.getByText('Testing now')).toBeTruthy());
    expect(screen.getByText('7.6%')).toBeTruthy();
    expect(screen.queryByRole('button', { name: /Test against my headline/ })).toBeNull();
    expect(screen.getByRole('button', { name: 'Stop the test' })).toBeTruthy();
  });

  it('explains why a test can’t start yet', async () => {
    vi.stubGlobal('fetch', respond({ hooks, test: null }));
    render(
      <HookPicker
        url="/w/headlines"
        blockId="hero"
        canTest={false}
        testHint="Publish this page first."
        onUse={vi.fn()}
      />,
    );
    fireEvent.click(screen.getByRole('button', { name: /Pick a hook/ }));
    expect(await screen.findByText('Publish this page first.')).toBeTruthy();
    expect(screen.queryByRole('button', { name: /Test against my headline/ })).toBeNull();
  });
});
