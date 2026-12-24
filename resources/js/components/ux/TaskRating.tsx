import { Link } from '@inertiajs/react';
import { ArrowRight, PartyPopper, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/design-system/components/button';
import { cn } from '@/design-system/lib/cn';
import { __ } from '@/i18n';
import { rateTask } from '@/lib/ux';

const SCALE = [
  [1, 'Very hard'],
  [2, 'Hard'],
  [3, 'OK'],
  [4, 'Easy'],
  [5, 'Very easy'],
] as const;

/**
 * Sprint 127: one quick question after a key task — "Was that easy?" — answered with one tap. A hard one asks, in a
 * line, what made it hard. Never asked twice in a week for the same task. Closing it counts as "not now".
 */
export default function TaskRating({
  task,
}: {
  task: { id: string; label: string; ask?: boolean; next?: { label: string; href: string } | null };
}) {
  const ask = task.ask ?? true;
  const [score, setScore] = useState<number | null>(null);
  const [comment, setComment] = useState('');
  const [done, setDone] = useState(false);
  const [open, setOpen] = useState(true);

  useEffect(() => {
    if (!done) return;
    const t = setTimeout(() => setOpen(false), 2500);
    return () => clearTimeout(t);
  }, [done]);

  if (!open) return null;

  const pick = (s: number) => {
    setScore(s);
    if (s >= 4) {
      rateTask(task.id, { score: s });
      setDone(true);
    }
  };

  return (
    <section
      data-app-chrome
      aria-label={__('Quick question')}
      className="border-border bg-surface-raised fixed inset-x-3 top-16 z-40 rounded-2xl border p-4 shadow-lg md:inset-x-auto md:top-auto md:bottom-6 md:left-1/2 md:w-[22rem] md:-translate-x-1/2"
    >
      <button
        type="button"
        onClick={() => {
          if (score === null && ask) rateTask(task.id, { score: 0 });
          setOpen(false);
        }}
        className="text-fg-muted hover:text-fg absolute top-2 right-2 grid size-8 place-items-center rounded-lg"
        aria-label={__('Not now')}
      >
        <X className="size-4" aria-hidden />
      </button>
      {/* 128.3: the first time — well done, and the natural next step. */}
      {task.next && (
        <div className={cn('grid gap-1 pr-8', ask && !done && 'border-border mb-3 border-b pb-3')}>
          <p className="flex items-center gap-2 text-sm font-semibold">
            <PartyPopper aria-hidden className="text-brand-11 size-4" />
            {__('First one done: :task', { task: __(task.label).toLowerCase() })}
          </p>
          <Link
            href={task.next.href}
            onClick={() => setOpen(false)}
            className="text-brand-11 inline-flex items-center gap-1 text-sm font-medium underline-offset-2 hover:underline"
          >
            {__('Next: :step', { step: task.next.label })}
            <ArrowRight aria-hidden className="size-3.5" />
          </Link>
        </div>
      )}
      {!ask ? null : done ? (
        <p role="status" className="pr-8 text-sm font-medium">
          {__('Thanks — that helps us make WURK easier.')}
        </p>
      ) : score !== null && score <= 3 ? (
        <form
          className="grid gap-3 pr-2"
          onSubmit={(e) => {
            e.preventDefault();
            rateTask(task.id, { score, comment: comment.trim() || undefined });
            setDone(true);
          }}
        >
          <label htmlFor="ux-hard" className="pr-6 text-sm font-medium">
            {__('What made it hard? (optional)')}
          </label>
          <textarea
            id="ux-hard"
            value={comment}
            maxLength={300}
            rows={3}
            onChange={(e) => setComment(e.target.value)}
            className="border-border bg-surface focus-visible:outline-ring rounded-lg border p-2 text-sm focus-visible:outline-2"
          />
          <Button type="submit" size="sm" className="justify-self-start">
            {__('Send')}
          </Button>
        </form>
      ) : (
        <div className="grid gap-3">
          <p id="ux-q" className="pr-8 text-sm font-medium">
            {__(':task — was that easy?', { task: __(task.label) })}
          </p>
          <div role="group" aria-labelledby="ux-q" className="grid grid-cols-5 gap-1.5">
            {SCALE.map(([s, label]) => (
              <button
                key={s}
                type="button"
                onClick={() => pick(s)}
                className={cn(
                  'border-border bg-surface hover:border-brand-9 grid min-h-11 place-items-center rounded-lg border px-1 py-1.5 text-center text-xs leading-tight font-medium',
                )}
              >
                <span className="text-base font-semibold tabular-nums">{s}</span>
                {__(label)}
              </button>
            ))}
          </div>
        </div>
      )}
    </section>
  );
}
