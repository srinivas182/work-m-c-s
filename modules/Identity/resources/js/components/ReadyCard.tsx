import { Link, router } from '@inertiajs/react';
import { Circle, CircleCheck } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { __ } from '@/i18n';

export interface ReadyStep {
  key: string;
  group: string;
  title: string;
  why: string;
  url: string | null;
  ask: string | null;
  optional: boolean;
  done: boolean;
  skipped: boolean;
}

/**
 * "Get your business ready" (Sprint 115.1): how far along the business is, the next step large with why it matters to
 * customers, the rest below. Hidden once everything is done.
 */
export default function ReadyCard({ steps, base }: { steps: ReadyStep[]; base: string }) {
  const [busy, setBusy] = useState(false);
  const [showDone, setShowDone] = useState(false);
  const done = steps.filter((s) => s.done).length;
  const open = steps.filter((s) => !s.done);
  const next = open[0];
  if (!next) return null; // nothing to show, or all done
  const rest = open.slice(1);
  const pct = Math.round((done / steps.length) * 100);
  const skip = (key: string) => {
    setBusy(true);
    router.post(
      `${base}/today/ready/${key}/skip`,
      {},
      { preserveScroll: true, onFinish: () => setBusy(false) },
    );
  };

  return (
    <Card aria-labelledby="ready-title" className="border-brand-7">
      <CardHeader className="gap-3">
        <div className="flex flex-wrap items-baseline justify-between gap-2">
          <CardTitle id="ready-title">{__('Get your business ready')}</CardTitle>
          <span className="text-fg-muted text-sm">
            {__(':done of :total done', { done, total: steps.length })}
          </span>
        </div>
        <div
          role="progressbar"
          aria-label={__('Getting ready')}
          aria-valuemin={0}
          aria-valuemax={100}
          aria-valuenow={pct}
          className="bg-surface-sunken h-2 overflow-hidden rounded-full"
        >
          <div className="bg-brand-9 h-full rounded-full" style={{ width: `${pct}%` }} />
        </div>
      </CardHeader>
      <CardContent className="grid gap-4">
        <div className="bg-brand-3 grid gap-2 rounded-lg p-4">
          <p className="text-brand-11 text-xs font-medium tracking-wide uppercase">
            {__('Next')} · {next.group}
          </p>
          <p className="text-lg font-semibold">{next.title}</p>
          <p className="text-fg-muted text-sm">{next.why}</p>
          <div className="flex flex-wrap gap-2 pt-1">
            {next.url && (
              <Button asChild>
                <Link href={next.url}>{__('Do it now')}</Link>
              </Button>
            )}
            {next.optional && (
              <Button variant="secondary" disabled={busy} onClick={() => skip(next.key)}>
                {__('Not for me')}
              </Button>
            )}
          </div>
        </div>
        {rest.length > 0 && (
          <ul aria-label={__('Still to do')} className="divide-border grid divide-y">
            {rest.map((s) => (
              <li
                key={s.key}
                className="flex flex-wrap items-center gap-3 py-3 first:pt-0 last:pb-0"
              >
                <Circle aria-hidden className="text-fg-muted size-4 shrink-0" />
                <div className="min-w-0 flex-1">
                  <p className="font-medium">{s.title}</p>
                  <p className="text-fg-muted text-sm">{s.why}</p>
                </div>
                <div className="flex flex-wrap gap-2">
                  {s.url && (
                    <Button size="sm" variant="secondary" asChild>
                      <Link href={s.url} aria-label={`${__('Open')}: ${s.title}`}>
                        {__('Open')}
                      </Link>
                    </Button>
                  )}
                  {s.optional && (
                    <Button
                      size="sm"
                      variant="secondary"
                      disabled={busy}
                      aria-label={`${__('Not for me')}: ${s.title}`}
                      onClick={() => skip(s.key)}
                    >
                      {__('Not for me')}
                    </Button>
                  )}
                </div>
              </li>
            ))}
          </ul>
        )}
        {done > 0 && (
          <div>
            <button
              type="button"
              className="text-fg-muted text-sm underline"
              aria-expanded={showDone}
              onClick={() => setShowDone((v) => !v)}
            >
              {showDone ? __('Hide what’s done') : __('Show what’s done (:n)', { n: done })}
            </button>
            {showDone && (
              <ul aria-label={__('Done')} className="mt-2 grid gap-1">
                {steps
                  .filter((s) => s.done)
                  .map((s) => (
                    <li key={s.key} className="text-fg-muted flex items-center gap-2 text-sm">
                      <CircleCheck aria-hidden className="text-success-11 size-4" />
                      {s.title}
                      {s.skipped && <span className="text-xs">({__('not for me')})</span>}
                    </li>
                  ))}
              </ul>
            )}
          </div>
        )}
      </CardContent>
    </Card>
  );
}
