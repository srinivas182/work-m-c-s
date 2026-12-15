import { usePage } from '@inertiajs/react';
import { CircleHelp } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/design-system/components/button';
import { Input } from '@/design-system/components/input';
import { Sheet, SheetContent } from '@/design-system/components/dialog';
import { Tooltip } from '@/design-system/components/tooltip';
import { __, locale } from '@/i18n';

interface Article {
  slug: string;
  title: string;
  summary: string | null;
  html: string;
  video: string | null;
  poster: string | null;
  url: string;
  /** Subtitles: English and each reviewed language (25.6), served from this site. */
  tracks?: { locale: string; label: string; url: string }[];
}

/** "?" on every back-office screen (Sprint 16.1b): this screen's help (articles and 30-second videos), and search. */
export function HelpPanel() {
  const { component: screen, props } = usePage<{ support?: { url: string } | null }>();
  const support = props.support?.url;
  const [open, setOpen] = useState(false);
  const [q, setQ] = useState('');
  const [articles, setArticles] = useState<Article[] | null>(null);
  const [home, setHome] = useState('');
  const [tips, setTips] = useState<string[]>([]);
  const load = (query: string) => {
    setArticles(null);
    fetch(`/_help?${new URLSearchParams(query ? { q: query } : { screen })}`, {
      headers: { Accept: 'application/json' },
    })
      .then((r) => (r.ok ? r.json() : { articles: [], home: '', tips: [] }))
      .then((d: { articles: Article[]; home: string; tips?: string[] }) => {
        setArticles(d.articles);
        setHome(d.home);
        setTips(d.tips ?? []);
      })
      .catch(() => setArticles([]));
  };
  return (
    <>
      <Tooltip content="Help for this page">
        <Button
          variant="ghost"
          size="icon"
          aria-label={__('Help for this page')}
          onClick={() => {
            setQ('');
            setOpen(true);
            load(''); // this screen's help, fetched when asked for
          }}
        >
          <CircleHelp />
        </Button>
      </Tooltip>
      <Sheet open={open} onOpenChange={setOpen}>
        <SheetContent side="right" title={__('Help')}>
          <div className="grid gap-4 p-5 text-sm">
            <form
              role="search"
              onSubmit={(e) => {
                e.preventDefault();
                load(q.trim());
              }}
            >
              <Input
                aria-label={__('Search help')}
                placeholder={__('Search help')}
                value={q}
                onChange={(e) => setQ(e.target.value)}
              />
            </form>
            {tips.length > 0 && (
              // Sprint 122.1: how this page works, in a few lines.
              <section
                aria-labelledby="help-tips"
                className="bg-surface-sunken grid gap-2 rounded-lg p-3"
              >
                <h3 id="help-tips" className="font-semibold">
                  {__('On this page')}
                </h3>
                <ul className="grid list-disc gap-1 pl-5">
                  {tips.map((t) => (
                    <li key={t}>{t}</li>
                  ))}
                </ul>
              </section>
            )}
            {articles === null ? (
              <p className="text-fg-muted">{__('Loading…')}</p>
            ) : articles.length === 0 && tips.length > 0 && !q.trim() ? null : articles.length ===
              0 ? (
              <p className="text-fg-muted">
                {q.trim()
                  ? 'Nothing found. Try other words.'
                  : 'No help for this page yet — try a search.'}
              </p>
            ) : (
              <ul aria-label={__('Help articles')} className="grid gap-2">
                {articles.map((a) => (
                  <li key={a.slug} className="border-border rounded-lg border">
                    <details>
                      <summary className="cursor-pointer p-3 font-semibold">{a.title}</summary>
                      <div className="grid gap-2 px-3 pb-3">
                        {a.video && (
                          <video
                            controls
                            preload="none"
                            playsInline
                            poster={a.poster ?? undefined}
                            aria-label={`Video: ${a.title}`}
                            src={a.video}
                            className="w-full rounded-md"
                          >
                            {(a.tracks ?? []).map((t) => (
                              <track
                                key={t.locale}
                                kind="subtitles"
                                srcLang={t.locale}
                                label={t.label}
                                src={t.url}
                                default={t.locale === locale()}
                              />
                            ))}
                          </video>
                        )}
                        {/* Rendered on the server from Markdown with raw HTML stripped and unsafe links refused. */}
                        <div
                          className="prose prose-sm max-w-none"
                          dangerouslySetInnerHTML={{ __html: a.html }}
                        />
                        <a className="underline" href={a.url} target="_blank" rel="noreferrer">
                          {__('Open in the help centre')}
                        </a>
                      </div>
                    </details>
                  </li>
                ))}
              </ul>
            )}
            {home && (
              <a className="underline" href={home} target="_blank" rel="noreferrer">
                {__('Browse all help')}
              </a>
            )}
            {support && (
              <a
                className="underline"
                href={`${support}?from=${encodeURIComponent(window.location.pathname)}`}
              >
                {__('Still stuck? Contact support')}
              </a>
            )}
          </div>
        </SheetContent>
      </Sheet>
    </>
  );
}
