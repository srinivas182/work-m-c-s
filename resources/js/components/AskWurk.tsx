import { usePage } from '@inertiajs/react';
import { Sparkles } from 'lucide-react';
import { lazy, Suspense, useCallback, useEffect, useState } from 'react';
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
      {wanted && (
        <Suspense fallback={null}>
          <AskWurkPanel open={open} setOpen={setOpen} queued={queued} onQueued={clear} />
        </Suspense>
      )}
    </>
  );
}
