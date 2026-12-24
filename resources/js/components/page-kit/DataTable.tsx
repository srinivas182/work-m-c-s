/**
 * Page kit (126.1) — the shared parts every back-office page is built from, so the
 * same things work the same way everywhere:
 *
 *  - KeyNumbers: 2–4 headline figures at the top, each with an optional change.
 *  - DataTable:  search, sort (click a column, or the "Sort by" menu on phones),
 *                quick filters, paging, and cards instead of a squashed table on phones.
 *  - JumpNav:    a sticky "On this page" list for long settings pages.
 *  - Timeline:   what happened, newest first (customer card, lead, business page).
 */
import { ArrowDown, ArrowUp, ArrowUpDown, ChevronLeft, ChevronRight, Search } from 'lucide-react';
import { useMemo, useState, type ReactNode } from 'react';
import { Button } from '@/design-system/components/button';
import { Input } from '@/design-system/components/input';
import { cn } from '@/design-system/lib/cn';
import { __ } from '@/i18n';

export interface Column<T> {
  key: string;
  header: string;
  cell: (row: T) => ReactNode;
  /** Give a value to make the column sortable. */
  sort?: (row: T) => string | number | null;
  align?: 'left' | 'right';
  /** On phones, the first `primary` column is the card's title. */
  primary?: boolean;
  /** Leave the column out of phone cards (e.g. an action already shown elsewhere). */
  hideOnPhone?: boolean;
  className?: string;
}

export interface QuickFilter<T> {
  key: string;
  label: string;
  test: (row: T) => boolean;
}

interface DataTableProps<T> {
  /** Accessible name; also used as the region label. */
  label: string;
  rows: T[];
  rowKey: (row: T) => string | number;
  columns: Column<T>[];
  /** Text the search box looks in. Leave out to hide the search box. */
  search?: (row: T) => string;
  searchPlaceholder?: string;
  filters?: QuickFilter<T>[];
  /** 128.1: the quick filter to start on, e.g. from a tapped key number (?only=overdue). */
  initialFilter?: string | null;
  initialSort?: { key: string; dir: 'asc' | 'desc' };
  pageSize?: number;
  /** Shown when there are no rows at all. */
  empty?: ReactNode;
  /** Extra controls on the toolbar's right (e.g. an export link). */
  toolbar?: ReactNode;
  /** Optional per-row action shown at the end of the row and at the foot of each phone card. */
  actions?: (row: T) => ReactNode;
}

const norm = (s: string) =>
  s
    .toLocaleLowerCase()
    .normalize('NFD')
    .replace(/\p{Diacritic}/gu, '');

export function DataTable<T>({
  label,
  rows,
  rowKey,
  columns,
  search,
  searchPlaceholder,
  filters = [],
  initialFilter = null,
  initialSort,
  pageSize = 25,
  empty,
  toolbar,
  actions,
}: DataTableProps<T>) {
  const [q, setQ] = useState('');
  const [filter, setFilter] = useState<string | null>(
    initialFilter && filters.some((f) => f.key === initialFilter) ? initialFilter : null,
  );
  const [sort, setSort] = useState(initialSort ?? null);
  const [page, setPage] = useState(0);

  const shown = useMemo(() => {
    let out = rows;
    const f = filters.find((x) => x.key === filter);
    if (f) out = out.filter(f.test);
    if (search && q.trim() !== '') {
      const needle = norm(q.trim());
      out = out.filter((r) => norm(search(r)).includes(needle));
    }
    const col = sort ? columns.find((c) => c.key === sort.key) : undefined;
    if (sort && col?.sort) {
      const get = col.sort;
      const dir = sort.dir === 'asc' ? 1 : -1;
      out = [...out].sort((a, b) => {
        const x = get(a);
        const y = get(b);
        if (x === y) return 0;
        if (x === null) return 1; // blanks always last
        if (y === null) return -1;
        return (
          (typeof x === 'number' && typeof y === 'number'
            ? x - y
            : String(x).localeCompare(String(y), undefined, { numeric: true })) * dir
        );
      });
    }
    return out;
  }, [rows, filters, filter, search, q, sort, columns]);

  if (rows.length === 0 && empty) return <>{empty}</>;

  const pages = Math.max(1, Math.ceil(shown.length / pageSize));
  const current = Math.min(page, pages - 1);
  const slice = shown.slice(current * pageSize, current * pageSize + pageSize);
  const sortable = columns.filter((c) => c.sort);
  const primary = columns.find((c) => c.primary) ?? columns[0];
  if (!primary) return null;
  const dir = sort?.dir ?? 'asc';

  const toggle = (key: string) => {
    setPage(0);
    setSort((s) =>
      s?.key === key ? { key, dir: s.dir === 'asc' ? 'desc' : 'asc' } : { key, dir: 'asc' },
    );
  };

  return (
    <div className="grid gap-3">
      {(search || filters.length > 0 || sortable.length > 0 || toolbar) && (
        <div className="flex flex-wrap items-center gap-2">
          {search && (
            <div className="relative min-w-0 flex-1 sm:max-w-xs">
              <Search
                className="text-fg-subtle pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2"
                aria-hidden
              />
              <Input
                type="search"
                value={q}
                onChange={(e) => {
                  setQ(e.target.value);
                  setPage(0);
                }}
                placeholder={searchPlaceholder ?? __('Search')}
                aria-label={searchPlaceholder ?? __('Search')}
                className="pl-9"
              />
            </div>
          )}
          {filters.length > 0 && (
            <div role="group" aria-label={__('Show')} className="flex flex-wrap gap-1.5">
              {[{ key: '', label: __('All') }, ...filters].map((f) => {
                const on = (filter ?? '') === f.key;
                const count =
                  f.key === ''
                    ? rows.length
                    : rows.filter((r) => (f as QuickFilter<T>).test(r)).length;
                return (
                  <button
                    key={f.key || 'all'}
                    type="button"
                    aria-pressed={on}
                    onClick={() => {
                      setFilter(f.key || null);
                      setPage(0);
                    }}
                    className={cn(
                      'rounded-full border px-3 py-1.5 text-sm font-medium transition-colors',
                      on
                        ? 'border-brand-9 bg-brand-9 text-white'
                        : 'border-border bg-surface hover:border-border-strong',
                    )}
                  >
                    {f.label} <span className={on ? undefined : 'text-fg-muted'}>{count}</span>
                  </button>
                );
              })}
            </div>
          )}
          {/* Phones have no column headers to click, so they get a menu. */}
          {sortable.length > 0 && (
            <label className="flex items-center gap-2 text-sm md:hidden">
              <span className="text-fg-muted">{__('Sort by')}</span>
              <select
                className="border-border bg-surface h-9 rounded-lg border px-2 text-sm"
                value={sort ? `${sort.key}:${sort.dir}` : ''}
                onChange={(e) => {
                  const [key, dir] = e.target.value.split(':');
                  setSort(key ? { key, dir: dir as 'asc' | 'desc' } : null);
                  setPage(0);
                }}
              >
                <option value="">{__('Default')}</option>
                {sortable.flatMap((c) => [
                  <option key={`${c.key}:desc`} value={`${c.key}:desc`}>
                    {c.header} ↓
                  </option>,
                  <option key={`${c.key}:asc`} value={`${c.key}:asc`}>
                    {c.header} ↑
                  </option>,
                ])}
              </select>
            </label>
          )}
          {toolbar && <div className="ml-auto flex flex-wrap gap-2">{toolbar}</div>}
        </div>
      )}

      {shown.length === 0 ? (
        <p className="border-border bg-surface text-fg-muted rounded-2xl border border-dashed p-6 text-center text-sm">
          {__('Nothing matches. Try a different search or filter.')}
        </p>
      ) : (
        <>
          {/* Laptops: a real table. */}
          <div
            role="region"
            aria-label={label}
            tabIndex={0}
            className="border-border bg-surface focus-visible:outline-ring hidden overflow-x-auto rounded-2xl border focus-visible:outline-2 focus-visible:outline-offset-2 md:block"
          >
            <table className="w-full text-sm">
              <caption className="sr-only">{label}</caption>
              <thead className="bg-neutral-2">
                <tr className="border-border border-b">
                  {columns.map((c) => {
                    const active = sort?.key === c.key;
                    return (
                      <th
                        key={c.key}
                        scope="col"
                        aria-sort={
                          active ? (dir === 'asc' ? 'ascending' : 'descending') : undefined
                        }
                        className={cn(
                          'text-fg-muted h-11 px-4 text-xs font-medium tracking-wide whitespace-nowrap uppercase',
                          c.align === 'right' ? 'text-right' : 'text-left',
                        )}
                      >
                        {c.sort ? (
                          <button
                            type="button"
                            onClick={() => toggle(c.key)}
                            className={cn(
                              'hover:text-fg inline-flex items-center gap-1 uppercase',
                              active && 'text-fg',
                            )}
                          >
                            {c.header}
                            {active ? (
                              dir === 'asc' ? (
                                <ArrowUp className="size-3.5" aria-hidden />
                              ) : (
                                <ArrowDown className="size-3.5" aria-hidden />
                              )
                            ) : (
                              <ArrowUpDown className="size-3.5 opacity-50" aria-hidden />
                            )}
                          </button>
                        ) : (
                          c.header
                        )}
                      </th>
                    );
                  })}
                  {actions && (
                    <th scope="col" className="px-4">
                      <span className="sr-only">{__('Actions')}</span>
                    </th>
                  )}
                </tr>
              </thead>
              <tbody>
                {slice.map((r) => (
                  <tr
                    key={rowKey(r)}
                    className="border-border hover:bg-neutral-2 border-b transition-colors last:border-0"
                  >
                    {columns.map((c) => (
                      <td
                        key={c.key}
                        className={cn(
                          'px-4 py-3 align-middle',
                          c.align === 'right' && 'text-right tabular-nums',
                          c.primary && 'font-medium',
                          c.className,
                        )}
                      >
                        {c.cell(r)}
                      </td>
                    ))}
                    {actions && <td className="px-4 py-3 text-right">{actions(r)}</td>}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {/* Phones: one card per row, title first, then label/value pairs. */}
          <ul aria-label={label} className="grid gap-2 md:hidden">
            {slice.map((r) => (
              <li key={rowKey(r)} className="border-border bg-surface rounded-2xl border p-4">
                <div className="font-medium [overflow-wrap:anywhere]">{primary.cell(r)}</div>
                <dl className="mt-2 grid grid-cols-2 gap-x-3 gap-y-1.5 text-sm">
                  {columns
                    .filter((c) => c !== primary && !c.hideOnPhone)
                    .map((c) => (
                      <div key={c.key} className="min-w-0">
                        <dt className="text-fg-muted text-xs">{c.header}</dt>
                        <dd className="[overflow-wrap:anywhere] tabular-nums">{c.cell(r)}</dd>
                      </div>
                    ))}
                </dl>
                {actions && <div className="mt-3 flex flex-wrap gap-2">{actions(r)}</div>}
              </li>
            ))}
          </ul>

          {pages > 1 && (
            <nav
              aria-label={__('Pages')}
              className="text-fg-muted flex items-center justify-between gap-2 text-sm"
            >
              <span>
                {__(':first–:last of :count', {
                  first: current * pageSize + 1,
                  last: Math.min(shown.length, (current + 1) * pageSize),
                  count: shown.length,
                })}
              </span>
              <span className="flex gap-2">
                <Button
                  variant="secondary"
                  size="sm"
                  disabled={current === 0}
                  onClick={() => setPage(current - 1)}
                >
                  <ChevronLeft className="size-4" aria-hidden />
                  {__('Previous')}
                </Button>
                <Button
                  variant="secondary"
                  size="sm"
                  disabled={current >= pages - 1}
                  onClick={() => setPage(current + 1)}
                >
                  {__('Next')}
                  <ChevronRight className="size-4" aria-hidden />
                </Button>
              </span>
            </nav>
          )}
        </>
      )}
    </div>
  );
}
