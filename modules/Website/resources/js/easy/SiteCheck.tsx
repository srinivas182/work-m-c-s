/**
 * "Check my site" (Sprint 80): what stops the website working for the business, each with one way to fix it — open the
 * right place in Easy edit, or "do it for me", which hands the job to Ask WURK (it shows the change and a preview first).
 */
import { AlertCircle, CheckCircle2, Lightbulb, Sparkles } from 'lucide-react';
import { useEffect, useState } from 'react';
import { request } from '../editor/http';
import { Button } from '@/design-system/components/button';
import { askWurk } from '@/components/AskWurk';
import { __ } from '@/i18n';

interface Issue {
  key: string;
  level: 'fix' | 'idea';
  title: string;
  detail: string;
  page: string | null;
  fix: { label: string; url?: string; ask?: string };
}

export function SiteCheck({ url, onAsk }: { url: string; onAsk?: () => void }) {
  const [result, setResult] = useState<{ score: number; issues: Issue[] } | null>(null);
  const [failed, setFailed] = useState(false);
  useEffect(() => {
    let live = true;
    void request<{ score: number; issues: Issue[] }>('GET', url).then(({ status, data }) => {
      if (!live) return;
      if (status === 200) setResult(data);
      else setFailed(true);
    });
    return () => {
      live = false;
    };
  }, [url]);

  if (failed)
    return <p className="p-6">{__('Couldn’t check your site just now. Please try again.')}</p>;
  if (!result) return <p className="text-fg-muted p-6">{__('Checking your website…')}</p>;

  return (
    <div className="grid gap-4 p-6">
      <div className="grid gap-2">
        <p className="text-base font-semibold">
          {result.issues.length === 0
            ? __('Your website looks ready.')
            : __('Your website is :n% ready', { n: String(result.score) })}
        </p>
        <span
          role="progressbar"
          aria-label={__('How ready your website is')}
          aria-valuenow={result.score}
          aria-valuemin={0}
          aria-valuemax={100}
          className="bg-sunken block h-3 overflow-hidden rounded-full"
        >
          <span
            className="bg-brand-9 block h-full rounded-full"
            style={{ width: `${result.score}%` }}
          />
        </span>
      </div>
      {result.issues.length === 0 && (
        <p className="flex items-center gap-2">
          <CheckCircle2 className="text-success-11 size-5" aria-hidden />
          {__('Nothing to fix. Keep it fresh — new photos and prices bring people back.')}
        </p>
      )}
      <ul className="grid gap-3">
        {result.issues.map((i) => (
          <li key={i.key} className="border-border grid gap-2 rounded-xl border p-3">
            <p className="flex items-start gap-2 font-semibold">
              {i.level === 'fix' ? (
                <AlertCircle className="text-danger-11 mt-0.5 size-5 shrink-0" aria-hidden />
              ) : (
                <Lightbulb className="text-warning-11 mt-0.5 size-5 shrink-0" aria-hidden />
              )}
              <span>
                <span className="sr-only">{i.level === 'fix' ? __('Fix:') : __('Idea:')} </span>
                {__(i.title)}
              </span>
            </p>
            <p className="text-fg-muted text-sm">{__(i.detail)}</p>
            {i.fix.ask ? (
              <Button
                className="w-fit"
                onClick={() => {
                  onAsk?.();
                  askWurk(i.fix.ask ?? '');
                }}
              >
                <Sparkles /> {__(i.fix.label)}
              </Button>
            ) : (
              <Button asChild variant="secondary" className="w-fit">
                <a href={i.fix.url}>{__(i.fix.label)}</a>
              </Button>
            )}
          </li>
        ))}
      </ul>
    </div>
  );
}
