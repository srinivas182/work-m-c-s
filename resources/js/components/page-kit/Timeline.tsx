import { cn } from '@/design-system/lib/cn';

export interface TimelineItem {
  id: string | number;
  at: string; // ISO date
  title: string;
  detail?: string | null;
  tone?: 'brand' | 'success' | 'warning' | 'danger' | 'neutral';
  href?: string | null;
}

const dot: Record<NonNullable<TimelineItem['tone']>, string> = {
  brand: 'bg-brand-9',
  success: 'bg-success-9',
  warning: 'bg-warning-9',
  danger: 'bg-danger-9',
  neutral: 'bg-neutral-8',
};

/** What happened, newest first. */
export function Timeline({
  items,
  emptyText,
  label,
}: {
  items: TimelineItem[];
  emptyText: string;
  label: string;
}) {
  if (items.length === 0) return <p className="text-fg-muted text-sm">{emptyText}</p>;
  return (
    <ol aria-label={label} className="border-border relative ml-1.5 grid gap-4 border-l pl-5">
      {items.map((i) => (
        <li key={i.id} className="relative">
          <span
            aria-hidden
            className={cn(
              'ring-surface absolute top-1.5 -left-[1.6rem] size-2.5 rounded-full ring-4',
              dot[i.tone ?? 'brand'],
            )}
          />
          <p className="text-sm font-medium">
            {i.href ? (
              <a href={i.href} className="underline-offset-4 hover:underline">
                {i.title}
              </a>
            ) : (
              i.title
            )}
          </p>
          {i.detail && <p className="text-fg-muted text-sm">{i.detail}</p>}
          <p className="text-fg-muted text-xs">
            <time dateTime={i.at}>
              {new Date(i.at).toLocaleString('en-ZA', { dateStyle: 'medium', timeStyle: 'short' })}
            </time>
          </p>
        </li>
      ))}
    </ol>
  );
}
