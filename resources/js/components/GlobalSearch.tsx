import { router } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Input } from '@/design-system/components/input';
import { cn } from '@/design-system/lib/cn';
import { __ } from '@/i18n';

interface Item {
  title: string;
  detail: string | null;
  href: string;
}
interface Group {
  group: string;
  items: Item[];
}

/**
 * Sprint 99: the top bar's search — screens ("leads" → Leads), customers, and whatever else each module finds (128.2:
 * bookings, orders, invoices, jobs, leads, products, the team; in HQ, tickets and agents). Loaded the
 * first time search opens. Arrow keys move through the results; Enter opens one.
 */
export default function GlobalSearch({ url, done }: { url: string; done: () => void }) {
  const [q, setQ] = useState('');
  const hq = url.replace(/^https?:\/\/[^/]+/, '') === '/_search'; // WURK HQ's search, not a business's
  const [groups, setGroups] = useState<Group[]>([]);
  const [busy, setBusy] = useState(false);
  const [active, setActive] = useState(0);
  const asked = useRef(0);
  const shown = q.trim().length >= 2 ? groups : [];
  const flat = shown.flatMap((g) => g.items);

  useEffect(() => {
    const query = q.trim();
    if (query.length < 2) return;
    const n = ++asked.current;
    const t = window.setTimeout(() => {
      setBusy(true);
      fetch(`${url}?q=${encodeURIComponent(query)}`, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
      })
        .then((r) => (r.ok ? (r.json() as Promise<{ results: Group[] }>) : { results: [] }))
        .then((data) => {
          if (n === asked.current) {
            setGroups(data.results);
            setActive(0);
          }
        })
        .catch(() => n === asked.current && setGroups([]))
        .finally(() => n === asked.current && setBusy(false));
    }, 200);
    return () => window.clearTimeout(t);
  }, [q, url]);

  const open = (item: Item | undefined) => {
    if (!item) return;
    done();
    router.visit(item.href);
  };

  let index = -1;
  return (
    <div className="grid gap-3">
      <div className="relative">
        <Input
          autoFocus
          role="combobox"
          aria-expanded={flat.length > 0}
          aria-controls="global-search-results"
          aria-activedescendant={flat.length > 0 ? `global-search-${active}` : undefined}
          placeholder={
            hq
              ? __('Search screens, businesses, tickets, agents…')
              : __('Search screens, people, orders, invoices, bookings…')
          }
          aria-label={__('Search')}
          value={q}
          onChange={(e) => setQ(e.target.value)}
          onKeyDown={(e) => {
            if (e.key === 'ArrowDown') {
              e.preventDefault();
              setActive((a) => Math.min(a + 1, flat.length - 1));
            } else if (e.key === 'ArrowUp') {
              e.preventDefault();
              setActive((a) => Math.max(a - 1, 0));
            } else if (e.key === 'Enter') {
              e.preventDefault();
              open(flat[active]);
            }
          }}
        />
        {busy && (
          <Loader2
            className="text-fg-muted absolute top-1/2 right-3 size-4 -translate-y-1/2 animate-spin"
            aria-hidden
          />
        )}
      </div>
      <div
        id="global-search-results"
        role="listbox"
        aria-label={__('Results')}
        className="grid max-h-[60vh] gap-3 overflow-y-auto"
      >
        {shown.map((g) => (
          <div key={g.group} role="group" aria-label={g.group} className="grid gap-1">
            <p className="text-fg-muted px-2 text-xs font-semibold tracking-wide uppercase">
              {g.group}
            </p>
            {g.items.map((item) => {
              index++;
              const i = index;
              return (
                <div
                  key={`${g.group}-${item.href}`}
                  id={`global-search-${i}`}
                  role="option"
                  aria-selected={i === active}
                  tabIndex={-1}
                  onMouseEnter={() => setActive(i)}
                  onClick={() => open(item)}
                  onKeyDown={(e) => e.key === 'Enter' && open(item)}
                  className={cn(
                    'flex cursor-pointer flex-col rounded-lg px-2 py-2 text-sm',
                    i === active ? 'bg-accent text-accent-fg' : 'hover:bg-neutral-3',
                  )}
                >
                  <span className="font-medium">{item.title}</span>
                  {item.detail && <span className="text-fg-muted text-xs">{item.detail}</span>}
                </div>
              );
            })}
          </div>
        ))}
        {!busy && q.trim().length >= 2 && shown.length === 0 && (
          <p role="status" className="text-fg-muted px-2 text-sm">
            {__(
              'Nothing found for that. Try a screen (like “Leads”), a name, or a number like INV-0012 or #1001.',
            )}
          </p>
        )}
        {q.trim().length < 2 && (
          <p className="text-fg-muted px-2 text-sm">
            {hq
              ? __(
                  'Find any screen — and businesses by name or address, support tickets by number or subject, and agents by code.',
                )
              : __(
                  'Find any screen — and customers, bookings, orders, invoices, jobs, leads, products and your team by name or number.',
                )}
          </p>
        )}
      </div>
    </div>
  );
}
