import { cleanup, fireEvent, render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { DataTable } from './DataTable';
import { KeyNumbers } from './KeyNumbers';
import { Timeline } from './Timeline';

afterEach(cleanup);

interface Row {
  id: number;
  name: string;
  sales: number;
}

const rows: Row[] = Array.from({ length: 30 }, (_, i) => ({
  id: i + 1,
  name: `Shop ${String(i + 1).padStart(2, '0')}`,
  sales: (i * 7) % 30,
}));

const table = (initialFilter?: string) =>
  render(
    <DataTable
      label="Shops"
      initialFilter={initialFilter}
      rows={rows}
      rowKey={(r) => r.id}
      search={(r) => r.name}
      searchPlaceholder="Find a shop"
      filters={[{ key: 'none', label: 'No sales', test: (r) => r.sales === 0 }]}
      pageSize={10}
      columns={[
        { key: 'name', header: 'Shop', primary: true, sort: (r) => r.name, cell: (r) => r.name },
        {
          key: 'sales',
          header: 'Sales',
          align: 'right',
          sort: (r) => r.sales,
          cell: (r) => r.sales,
        },
      ]}
    />,
  );

// 126.1: the same list behaviour on every page.
describe('DataTable', () => {
  it('pages long lists', () => {
    table();
    const region = screen.getByRole('region', { name: 'Shops' });
    expect(within(region).getAllByRole('row')).toHaveLength(11); // header + 10
    expect(screen.getByText('1–10 of 30')).toBeTruthy();
    fireEvent.click(screen.getByRole('button', { name: /Next/ }));
    expect(screen.getByText('11–20 of 30')).toBeTruthy();
  });

  it('searches, ignoring case', () => {
    table();
    fireEvent.change(screen.getByLabelText('Find a shop'), { target: { value: 'shop 2' } });
    const region = screen.getByRole('region', { name: 'Shops' });
    // Shop 20–29
    expect(within(region).getAllByRole('row')).toHaveLength(11);
    expect(screen.queryByRole('navigation', { name: 'Pages' })).toBeNull();
  });

  it('sorts by a column, both ways, and says so', () => {
    table();
    const header = screen.getByRole('button', { name: /Sales/ });
    fireEvent.click(header);
    const th = header.closest('th')!;
    expect(th.getAttribute('aria-sort')).toBe('ascending');
    const first = () =>
      within(screen.getByRole('region', { name: 'Shops' })).getAllByRole('row')[1]!.textContent;
    expect(first()).toMatch(/0$/);
    fireEvent.click(header);
    expect(th.getAttribute('aria-sort')).toBe('descending');
    expect(first()).toMatch(/29$/);
  });

  it('filters with counts on each chip', () => {
    table();
    const chip = screen.getByRole('button', { name: 'No sales 1' });
    fireEvent.click(chip);
    expect(chip.getAttribute('aria-pressed')).toBe('true');
    expect(within(screen.getByRole('region', { name: 'Shops' })).getAllByRole('row')).toHaveLength(
      2,
    );
  });

  it('can start on a quick filter, e.g. from a tapped number (128.1)', () => {
    table('none');
    expect(screen.getByRole('button', { name: 'No sales 1' }).getAttribute('aria-pressed')).toBe(
      'true',
    );
    cleanup();
    table('made-up');
    expect(screen.getByRole('button', { name: 'No sales 1' }).getAttribute('aria-pressed')).toBe(
      'false',
    );
  });

  it('says so when nothing matches, and shows the empty state when there are no rows', () => {
    table();
    fireEvent.change(screen.getByLabelText('Find a shop'), { target: { value: 'zzz' } });
    expect(screen.getByText(/Nothing matches/)).toBeTruthy();

    render(
      <DataTable
        label="Empty"
        rows={[] as Row[]}
        rowKey={(r) => r.id}
        columns={[{ key: 'name', header: 'Shop', cell: (r) => r.name }]}
        empty={<p>No shops yet</p>}
      />,
    );
    expect(screen.getByText('No shops yet')).toBeTruthy();
  });
});

describe('KeyNumbers and Timeline', () => {
  it('shows a change as good or bad depending on the figure', () => {
    render(
      <KeyNumbers
        items={[
          { label: 'Sales', value: 'R100', change: 12 },
          { label: 'Owed', value: 'R50', change: 12, lowerIsBetter: true },
        ]}
      />,
    );
    const up = screen.getAllByText('12%');
    expect(up[0]!.closest('span')!.className).toContain('text-success-11');
    expect(up[1]!.closest('span')!.className).toContain('text-danger-11');
  });

  it('lets a number be tapped to filter or to open what is behind it (128.1)', () => {
    let picked = '';
    render(
      <KeyNumbers
        items={[
          { label: 'Out of stock', value: '3', onSelect: () => (picked = 'out'), active: true },
          { label: 'Awaiting payment', value: '2', href: '/glow/shop/orders?show=awaiting' },
          { label: 'Products', value: '9' },
        ]}
      />,
    );
    const out = screen.getByRole('button', { name: 'Out of stock' });
    expect(out.getAttribute('aria-pressed')).toBe('true');
    fireEvent.click(out);
    expect(picked).toBe('out');
    expect(screen.getByRole('link', { name: 'Awaiting payment' }).getAttribute('href')).toBe(
      '/glow/shop/orders?show=awaiting',
    );
    expect(screen.queryByRole('button', { name: 'Products' })).toBeNull();
  });

  it('lists what happened, or says nothing has yet', () => {
    const { rerender } = render(<Timeline label="History" items={[]} emptyText="Nothing yet." />);
    expect(screen.getByText('Nothing yet.')).toBeTruthy();
    rerender(
      <Timeline
        label="History"
        emptyText="Nothing yet."
        items={[{ id: 1, at: '2026-12-01T10:00:00Z', title: 'Booked a haircut' }]}
      />,
    );
    expect(screen.getByRole('list', { name: 'History' }).textContent).toContain('Booked a haircut');
  });
});
