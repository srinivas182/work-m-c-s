import { Link, router, usePage } from '@inertiajs/react';
import { CheckCircle2, ChevronRight, Circle, X } from 'lucide-react';
import { useState } from 'react';
import { __ } from '@/i18n';

interface Started {
  module: string;
  title: string;
  done: number;
  steps: { title: string; url: string | null; done: boolean }[];
}

/**
 * Sprint 128.3: "Get started with …" — a short checklist at the top of a module's own pages until it's set up. The
 * next step to do is picked out; the owner can put it away (for them, in this business).
 */
export function GetStarted() {
  const { getStarted: started = null, search = null } = usePage<{
    getStarted?: Started | null;
    search?: string | null;
  }>().props;
  // Beside the business's search: /{handle}/_search → /{handle}/ux/started/dismiss.
  const dismissUrl =
    search && /^\/[^/]+\/_search$/.test(search)
      ? search.replace(/\/_search$/, '/ux/started/dismiss')
      : null;
  const [busy, setBusy] = useState(false);
  if (!started || !Array.isArray(started.steps)) return null;
  const total = started.steps.length;
  const next = started.steps.findIndex((s) => !s.done);
  return (
    <section
      data-app-chrome
      aria-labelledby="get-started-title"
      className="border-border bg-surface mb-6 rounded-2xl border p-4 shadow-xs sm:p-5"
    >
      <div className="flex items-start justify-between gap-3">
        <div className="grid gap-1">
          <h2 id="get-started-title" className="font-display text-base font-semibold">
            {started.title}
          </h2>
          <p className="text-fg-muted text-sm">
            {__(':done of :total done', { done: String(started.done), total: String(total) })}
          </p>
        </div>
        {dismissUrl && (
          <button
            type="button"
            disabled={busy}
            onClick={() => {
              setBusy(true);
              router.post(
                dismissUrl,
                { module: started.module },
                { preserveScroll: true, onFinish: () => setBusy(false) },
              );
            }}
            className="text-fg-muted hover:text-fg grid size-9 shrink-0 place-items-center rounded-lg"
            aria-label={__('Put this checklist away')}
          >
            <X aria-hidden className="size-4" />
          </button>
        )}
      </div>
      <div
        className="bg-neutral-3 mt-3 h-1.5 overflow-hidden rounded-full"
        role="progressbar"
        aria-label={started.title}
        aria-valuemin={0}
        aria-valuemax={total}
        aria-valuenow={started.done}
      >
        <div
          className="bg-brand-9 h-full rounded-full transition-[width]"
          style={{ width: `${Math.round((started.done / Math.max(total, 1)) * 100)}%` }}
        />
      </div>
      <ol className="mt-3 grid gap-1 sm:grid-cols-2 lg:grid-cols-3">
        {started.steps.map((s, i) => {
          const icon = s.done ? (
            <CheckCircle2 aria-hidden className="text-success-11 size-5 shrink-0" />
          ) : (
            <Circle
              aria-hidden
              className={`size-5 shrink-0 ${i === next ? 'text-brand-11' : 'text-fg-subtle'}`}
            />
          );
          const body = (
            <>
              {icon}
              <span className={s.done ? 'text-fg-muted line-through' : undefined}>{s.title}</span>
              <span className="sr-only">
                {s.done ? __('(done)') : i === next ? __('(next)') : ''}
              </span>
            </>
          );
          return (
            <li key={s.title}>
              {s.url && !s.done ? (
                <Link
                  href={s.url}
                  className={`hover:bg-neutral-3 flex min-h-11 items-center gap-2 rounded-lg px-2 py-1.5 text-sm ${i === next ? 'bg-accent font-medium' : ''}`}
                >
                  {body}
                  <ChevronRight aria-hidden className="text-fg-subtle ml-auto size-4 shrink-0" />
                </Link>
              ) : (
                <div
                  className={`flex min-h-11 items-center gap-2 px-2 py-1.5 text-sm ${i === next ? 'font-medium' : ''}`}
                >
                  {body}
                </div>
              )}
            </li>
          );
        })}
      </ol>
    </section>
  );
}
