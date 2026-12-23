import { __ } from '@/i18n';

/*
 * 125.3 — the grid owners expect in a diary: columns (team members, days, tables, people on a roster), hours down the
 * side, and each booking, class, reservation or shift as a block where it falls. Tapping a block goes to its details
 * further down the page, where the buttons are. Wide grids scroll sideways on a phone; the blocks are a list for
 * screen readers.
 */

export interface GridItem {
  id: string;
  column: string;
  /** "HH:MM" in the business's time */
  start: string;
  end: string;
  title: string;
  sub?: string;
  tone?: 'primary' | 'success' | 'warning' | 'danger' | 'neutral';
  href?: string;
}

const minutes = (hm: string) => {
  const [h, m] = hm.split(':').map(Number);
  return (h ?? 0) * 60 + (m ?? 0);
};

const TONES: Record<NonNullable<GridItem['tone']>, string> = {
  primary: 'bg-accent text-accent-fg border-primary',
  success: 'bg-success-3 text-success-12 border-success-9',
  warning: 'bg-warning-3 text-warning-12 border-warning-9',
  danger: 'bg-danger-3 text-danger-12 border-danger-9',
  neutral: 'bg-sunken text-fg-muted border-border-strong',
};

export function TimeGrid({
  label,
  columns,
  items,
  from = 8,
  to = 18,
  now,
}: {
  label: string;
  columns: { key: string; title: string }[];
  items: GridItem[];
  from?: number;
  to?: number;
  /** "HH:MM" — a line across the grid, when today is shown */
  now?: string | null;
}) {
  // The hours stretch to fit anything earlier or later than the usual day.
  const first = Math.min(from, ...items.map((i) => Math.floor(minutes(i.start) / 60)));
  const last = Math.max(to, ...items.map((i) => Math.ceil(minutes(i.end) / 60)));
  const hours = Array.from({ length: Math.max(1, last - first) }, (_, i) => first + i);
  const span = (last - first) * 60;
  const HOUR = 44; // px per hour
  const pos = (hm: string) => ((minutes(hm) - first * 60) / span) * 100;
  return (
    <section
      aria-label={label}
      className="border-border bg-surface overflow-hidden rounded-xl border"
    >
      <div className="overflow-x-auto" tabIndex={0} role="region" aria-label={label}>
        <div
          className="grid min-w-max"
          style={{ gridTemplateColumns: `3.5rem repeat(${columns.length}, minmax(9rem, 1fr))` }}
        >
          <div className="border-border bg-surface sticky left-0 z-10 border-b" />
          {columns.map((c) => (
            <div
              key={c.key}
              className="border-border truncate border-b border-l px-2 py-2 text-sm font-semibold"
            >
              {c.title}
            </div>
          ))}
          <div
            className="border-border bg-surface relative sticky left-0 z-10"
            style={{ height: hours.length * HOUR }}
          >
            {hours.map((h, i) => (
              <span
                key={h}
                className="text-fg-muted absolute right-2 text-xs tabular-nums"
                style={{ top: i * HOUR - 6 }}
              >
                {i === 0 ? '' : `${String(h).padStart(2, '0')}:00`}
              </span>
            ))}
          </div>
          {columns.map((c) => (
            <div
              key={c.key}
              className="border-border relative border-l"
              style={{ height: hours.length * HOUR }}
            >
              {hours.map((h, i) => (
                <div
                  key={h}
                  aria-hidden="true"
                  className="border-border absolute inset-x-0 border-t border-dashed"
                  style={{ top: i * HOUR }}
                />
              ))}
              {now && minutes(now) >= first * 60 && minutes(now) <= last * 60 && (
                <div
                  aria-hidden="true"
                  className="bg-danger-9 absolute inset-x-0 z-[1] h-0.5"
                  style={{ top: `${pos(now)}%` }}
                />
              )}
              {items
                .filter((it) => it.column === c.key)
                .map((it) => {
                  const top = pos(it.start);
                  const height = Math.max(3.5, pos(it.end) - top);
                  const body = (
                    <>
                      <span className="block truncate font-medium">{it.title}</span>
                      <span className="block truncate opacity-80">
                        {it.start}–{it.end}
                        {it.sub ? ` · ${it.sub}` : ''}
                      </span>
                    </>
                  );
                  const cls = `absolute inset-x-1 z-[2] overflow-hidden rounded-md border-l-4 px-2 py-1 text-xs leading-tight ${TONES[it.tone ?? 'primary']}`;
                  return it.href ? (
                    <a
                      key={it.id}
                      href={it.href}
                      className={cls}
                      style={{ top: `${top}%`, height: `${height}%` }}
                    >
                      {body}
                    </a>
                  ) : (
                    <div
                      key={it.id}
                      className={cls}
                      style={{ top: `${top}%`, height: `${height}%` }}
                    >
                      {body}
                    </div>
                  );
                })}
            </div>
          ))}
        </div>
      </div>
      {items.length === 0 && (
        <p className="text-fg-muted border-border border-t px-3 py-2 text-sm">
          {__('Nothing in this view yet.')}
        </p>
      )}
    </section>
  );
}
