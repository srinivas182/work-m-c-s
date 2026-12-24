import { usePage } from '@inertiajs/react';
import { Sparkles } from 'lucide-react';
import { lazy, Suspense, useCallback, useEffect, useState } from 'react';
import { createPortal } from 'react-dom';
import { Button } from '@/design-system/components/button';
import { Tooltip } from '@/design-system/components/tooltip';
import { __ } from '@/i18n';

const AskWurkPanel = lazy(() => import('./AskWurkPanel'));

/** Sprint 80: open Ask WURK and ask this ("Check my site" → "Write it for me"). */
export function askWurk(question: string): void {
  window.dispatchEvent(new CustomEvent('wurk:ask', { detail: { question } }));
}

/**
 * The Ask WURK button, on every back-office screen. Sprint 84: the panel itself loads the first time it's opened.
 */
export function AskWurk() {
  const { props } = usePage<{ assistant?: { url: string } | null }>();
  const [open, setOpen] = useState(false);
  const [wanted, setWanted] = useState(false);
  const [queued, setQueued] = useState<string | null>(null);
  const clear = useCallback(() => setQueued(null), []);

  useEffect(() => {
    const onAsk = (e: Event) => {
      const question = (e as CustomEvent<{ question?: string }>).detail?.question ?? '';
      setWanted(true);
      setOpen(true);
      if (question) setQueued(question);
    };
    window.addEventListener('wurk:ask', onAsk);
    return () => window.removeEventListener('wurk:ask', onAsk);
  }, []);

  if (!props.assistant?.url) return null;

  return (
    <>
      <Tooltip content="Ask WURK">
        <Button
          variant="ghost"
          size="icon"
          aria-label={__('Ask WURK')}
          onClick={() => {
            setWanted(true);
            setOpen(true);
          }}
        >
          <Sparkles />
        </Button>
      </Tooltip>
      {/* Sprint 99: also a floating button, bottom right, on every screen (above the phone's bottom menu). Rendered on the
          page body: inside the header (which blurs what's behind it) "fixed" meant the header, and it covered the account menu. */}
      {!open &&
        typeof document !== 'undefined' &&
        createPortal(
          <button
            type="button"
            aria-label={__('Ask WURK assistant')}
            onClick={() => {
              setWanted(true);
              setOpen(true);
            }}
            data-app-chrome
            className="bg-brand-9 hover:bg-brand-10 focus-visible:ring-brand-8 fixed right-4 bottom-20 z-40 inline-flex h-12 items-center gap-2 rounded-full px-4 font-semibold text-white shadow-lg transition hover:-translate-y-0.5 focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none md:right-6 md:bottom-6"
          >
            <Sparkles className="size-5" aria-hidden />
            <span className="sr-only sm:not-sr-only">{__('Ask WURK')}</span>
          </button>,
          document.body,
        )}
      {wanted && (
        <Suspense fallback={null}>
          <AskWurkPanel open={open} setOpen={setOpen} queued={queued} onQueued={clear} />
        </Suspense>
      )}
    </>
  );
}
