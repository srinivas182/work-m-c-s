import { Link } from '@inertiajs/react';
import { ArrowDown, ArrowUp, ChevronRight } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/design-system/lib/cn';
import { __ } from '@/i18n';

export interface KeyNumber {
  label: string;
  value: string;
  /** A short line under the figure ("3 due this week"). */
  hint?: string;
  /** Percentage change versus the previous period; positive is shown as good unless `lowerIsBetter`. */
  change?: number | null;
  lowerIsBetter?: boolean;
  tone?: 'warning' | 'danger' | 'success';
  /** 128.1: tap the number to see what's behind it — a page… */
  href?: string;
  /** …or a filter on this page (pressed while it's the one showing). */
  onSelect?: () => void;
  active?: boolean;
}

export function KeyNumbers({ items, className }: { items: KeyNumber[]; className?: string }) {
  const cols =
    items.length >= 4
      ? 'sm:grid-cols-2 lg:grid-cols-4'
      : items.length === 3
        ? 'sm:grid-cols-3'
        : 'sm:grid-cols-2';
  return (
    <dl className={cn('grid grid-cols-2 gap-3', cols, className)}>
      {items.map((n) => {
        const good =
          n.change === undefined || n.change === null
            ? null
            : n.lowerIsBetter
              ? n.change <= 0
              : n.change >= 0;
        return (
          <Tile key={n.label} n={n}>
            <dt className="text-fg-muted flex items-center justify-between gap-2 text-sm font-medium">
              <Label n={n} />
            </dt>
            <dd
              className={cn(
                'font-display mt-1.5 text-2xl font-semibold tracking-tight [overflow-wrap:anywhere] tabular-nums',
                n.tone === 'warning' && 'text-warning-11',
                n.tone === 'danger' && 'text-danger-11',
                n.tone === 'success' && 'text-success-11',
              )}
            >
              {n.value}
            </dd>
            {(n.hint || good !== null) && (
              <dd className="text-fg-muted mt-1 flex flex-wrap items-center gap-x-2 text-sm">
                {good !== null && (
                  <span
                    className={cn(
                      'inline-flex items-center gap-0.5 font-medium tabular-nums',
                      good ? 'text-success-11' : 'text-danger-11',
                    )}
                  >
                    {(n.change ?? 0) >= 0 ? (
                      <ArrowUp className="size-3.5" aria-hidden />
                    ) : (
                      <ArrowDown className="size-3.5" aria-hidden />
                    )}
                    {Math.abs(n.change ?? 0).toFixed(0)}%
                    <span className="sr-only">{(n.change ?? 0) >= 0 ? __('up') : __('down')}</span>
                  </span>
                )}
                {n.hint && <span>{n.hint}</span>}
              </dd>
            )}
          </Tile>
        );
      })}
    </dl>
  );
}

const box = 'border-border bg-surface flex min-w-0 flex-col rounded-2xl border p-4 shadow-xs';
const live =
  'hover:border-border-strong focus-visible:outline-ring relative text-left transition-colors focus-within:outline-2 focus-visible:outline-2';

const stretch =
  'after:absolute after:inset-0 after:rounded-2xl after:content-[""] focus-visible:outline-none text-left';

/** 128.1: the label is the link or button, stretched over the card, so the whole card is the tap target. */
function Label({ n }: { n: KeyNumber }) {
  if (n.href)
    return (
      <>
        <Link href={n.href} className={stretch}>
          {n.label}
        </Link>
        <ChevronRight aria-hidden className="text-fg-subtle size-4 shrink-0" />
      </>
    );
  if (n.onSelect)
    return (
      <>
        <button
          type="button"
          onClick={n.onSelect}
          aria-pressed={n.active ?? false}
          className={stretch}
        >
          {n.label}
        </button>
        <ChevronRight aria-hidden className="text-fg-subtle size-4 shrink-0" />
      </>
    );
  return <>{n.label}</>;
}

function Tile({ n, children }: { n: KeyNumber; children: ReactNode }) {
  const tappable = Boolean(n.href || n.onSelect);
  return (
    <div className={cn(box, tappable && live, n.active && 'border-primary ring-primary ring-1')}>
      {children}
    </div>
  );
}
