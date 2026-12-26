import '../site/fonts';
// Puck's default stylesheet imports Inter from rsms.me (a third-party request from
// every owner's browser). This variant has no external imports; Inter is self-hosted.
import '@puckeditor/core/no-external.css';
import '../site/site.css';
import { Head } from '@inertiajs/react';
import { Puck, type Data } from '@puckeditor/core';
import { ArrowLeft, Check, CloudOff, History, Loader2, Rocket, TriangleAlert } from 'lucide-react';
import { useCallback, useEffect, useMemo, useRef, useState, type ReactNode } from 'react';
import { Button } from '@/design-system/components/button';
import { Dialog, DialogContent, DialogFooter } from '@/design-system/components/dialog';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { buildConfig, fromPuck, toPuck } from '../editor/adapter';
import { AddSection, noDragOverrides } from '../editor/no-drag';
import { pageChecks } from '../editor/checks';
import { firstError, request } from '../editor/http';
import { siteTheme } from '../site/theme';
import type { Branding, ContentDocument, MenuItem } from '../site/types';
import { __ } from '@/i18n';

interface Props {
  page: { id: string; title: string; slug: string; is_home: boolean };
  revision: number;
  content: ContentDocument;
  published: boolean;
  canPublish: boolean;
  businessName: string;
  branding: Branding;
  menus: { header: MenuItem[]; footer: MenuItem[] };
  urls: {
    pages: string;
    dashboard?: string;
    draft: string;
    publish: string;
    versions: string;
    photos: string;
    /** Owners only (the staff template editor has none). */
    videos?: string;
    aiImage?: string;
    aiQuote?: string;
  };
}

type Status = 'saved' | 'unsaved' | 'saving' | 'conflict' | 'error';
type Version = {
  id: string;
  number: number;
  note: string | null;
  published_at: string;
  live: boolean;
};

const AUTOSAVE_MS = 1200;

const STATUS: Record<Status, { icon: ReactNode; text: string; tone: string }> = {
  saved: {
    icon: <Check className="size-4" aria-hidden />,
    text: 'All changes saved',
    tone: 'text-[#2f6b3a]',
  },
  unsaved: { icon: null, text: 'Unsaved changes', tone: 'text-[#5b5776]' },
  saving: {
    icon: <Loader2 className="size-4 animate-spin" aria-hidden />,
    text: 'Saving…',
    tone: 'text-[#5b5776]',
  },
  conflict: {
    icon: <TriangleAlert className="size-4" aria-hidden />,
    text: 'Changed by someone else',
    tone: 'text-[#8a1c1c]',
  },
  error: {
    icon: <CloudOff className="size-4" aria-hidden />,
    text: 'Couldn’t save',
    tone: 'text-[#8a1c1c]',
  },
};

/**
 * Puck's editor chrome misses some accessible names (an icon-only list "add" button, the preview
 * frame, the zoom control, the loading indicator) and doesn't let us set them, so name them as
 * they appear. Remove each fix if Puck adds it upstream.
 */
function useNameListAddButtons() {
  useEffect(() => {
    const name = () => {
      document
        .querySelectorAll<HTMLButtonElement>(
          'button[class*="ArrayField-addButton"]:not([aria-label])',
        )
        .forEach((b) => {
          if (!b.textContent?.trim()) {
            b.setAttribute('aria-label', 'Add an item');
            b.title = 'Add an item';
          }
        });
      // Puck's preview frame, zoom control and loading indicator: give each a valid accessible name.
      document
        .querySelectorAll<HTMLIFrameElement>('iframe#preview-frame:not([title])')
        .forEach((f) => {
          f.title = 'Page preview';
        });
      document
        .querySelectorAll<HTMLSelectElement>(
          'select[class*="ViewportControls-zoomSelect"]:not([aria-label])',
        )
        .forEach((z) => z.setAttribute('aria-label', 'Zoom'));
      document
        .querySelectorAll<HTMLElement>('[class*="_Loader_"][aria-label]:not([role])')
        .forEach((l) => l.setAttribute('role', 'img'));
    };
    name();
    const observer = new MutationObserver(name);
    observer.observe(document.body, { childList: true, subtree: true });
    return () => observer.disconnect();
  }, []);
}

const TIPS = [
  'Click any text on the page to change it.',
  'Select a section to change its photos and settings in the panel on the right.',
  'Your changes save automatically. Visitors see the published version — publish when you’re ready.',
];
const TIPS_KEY = 'wurk.editor.tips-dismissed';

/** Short tips for the moments owners get stuck; dismissed once, stays dismissed on this device. */
/** "Before you publish" (30b): advice from the page as it is now; only an unsafe form (130) stops publishing. */
function PublishChecks({ data }: { data: Data }) {
  const checks = pageChecks(fromPuck(data).blocks);
  if (checks.length === 0)
    return (
      <p role="status" className="bg-success-3 text-success-11 rounded-lg p-3 text-sm">
        {__('Looks ready: your own words, contact details and photo descriptions are all there.')}
      </p>
    );
  return (
    <section aria-labelledby="before-publish" className="grid gap-2">
      <h3 id="before-publish" className="text-sm font-semibold">
        {__('Before you publish')}
      </h3>
      <ul className="grid gap-2 text-sm">
        {checks.map((c) => (
          <li
            key={c.kind}
            className={`rounded-lg p-3 ${c.level === 'block' ? 'bg-danger-3 text-danger-11' : c.level === 'fix' ? 'bg-warning-3' : 'bg-sunken'}`}
          >
            <span className="font-medium">
              {c.level === 'block'
                ? __('Must change: ')
                : c.level === 'fix'
                  ? __('Worth fixing: ')
                  : __('Idea: ')}
            </span>
            {__(c.message)}
            <span className="text-fg-muted block text-xs">{`In: ${c.where.join(', ')}`}</span>
          </li>
        ))}
      </ul>
    </section>
  );
}

function EditorTips() {
  const [index, setIndex] = useState(() => {
    try {
      return window.localStorage.getItem(TIPS_KEY) === '1' ? -1 : 0;
    } catch {
      return 0;
    }
  });
  const card = useRef<HTMLElement>(null);
  const dismiss = () => {
    try {
      window.localStorage.setItem(TIPS_KEY, '1');
    } catch {
      // Private browsing: the tips simply return next time.
    }
    setIndex(-1);
  };
  // Once the owner taps or tabs anywhere else they're editing — the tip never stands in their way (or hides the
  // control they've moved to: WCAG 2.2 "focus not obscured"). Escape closes it too.
  useEffect(() => {
    if (index < 0) return;
    const away = (e: Event) => {
      if (card.current && !card.current.contains(e.target as Node)) dismiss();
    };
    const escape = (e: KeyboardEvent) => {
      if (e.key === 'Escape') dismiss();
    };
    document.addEventListener('pointerdown', away, true);
    document.addEventListener('focusin', away, true);
    document.addEventListener('keydown', escape, true);
    return () => {
      document.removeEventListener('pointerdown', away, true);
      document.removeEventListener('focusin', away, true);
      document.removeEventListener('keydown', escape, true);
    };
  });
  if (index < 0) return null;
  const last = index === TIPS.length - 1;
  return (
    <aside
      aria-label={__('Editing tip')}
      ref={card}
      className="fixed right-4 bottom-36 left-4 z-[70] rounded-xl bg-[#1B1640] p-4 text-sm text-white shadow-lg sm:right-auto sm:bottom-4 sm:max-w-sm"
    >
      <p className="mb-1 text-xs font-semibold tracking-wide text-white/70 uppercase">
        {__('Tip')} {index + 1} {__('of')} {TIPS.length}
      </p>
      <p>{TIPS[index]}</p>
      <div className="mt-3 flex gap-2">
        {!last && (
          <button
            type="button"
            onClick={() => setIndex(index + 1)}
            className="rounded-md bg-white px-3 py-1.5 font-semibold text-[#1B1640]"
          >
            {__('Next tip')}
          </button>
        )}
        <button
          type="button"
          onClick={dismiss}
          className="rounded-md px-3 py-1.5 font-semibold text-white underline-offset-4 hover:underline"
        >
          {__('Got it')}
        </button>
      </div>
    </aside>
  );
}

export default function Editor({
  page,
  revision,
  content,
  published,
  canPublish,
  businessName,
  branding,
  menus,
  urls,
}: Props) {
  useNameListAddButtons();
  const [status, setStatus] = useState<Status>('saved');
  const [message, setMessage] = useState<string | null>(null);
  const [isPublished, setPublished] = useState(published);
  const [publishing, setPublishing] = useState(false);
  // The page as it was when Publish was pressed, for "Before you publish" (30b).
  const [publishData, setPublishData] = useState<Data | null>(null);
  const [versions, setVersions] = useState<Version[] | null>(null);
  const [note, setNote] = useState('');

  const revisionRef = useRef(revision);
  const latest = useRef<Data | null>(null);
  const timer = useRef<number | undefined>(undefined);
  const inFlight = useRef<Promise<boolean> | null>(null);
  const dirty = useRef(false);
  const statusRef = useRef<Status>('saved');
  // Lets a save schedule the next one for edits made while it was in flight.
  const saveRef = useRef<(() => Promise<boolean>) | null>(null);
  const setBoth = (s: Status) => {
    statusRef.current = s;
    setStatus(s);
  };

  const config = useMemo(() => {
    const base = buildConfig({
      site: { businessName, editing: true, logo: branding.logo, menus },
      photosUrl: urls.photos,
      videosUrl: urls.videos,
      ai:
        urls.aiImage && urls.aiQuote
          ? {
              url: urls.aiImage,
              quoteUrl: urls.aiQuote,
              tenantBase: urls.pages.replace(/\/website\/pages$/, ''),
            }
          : undefined,
    });
    // The canvas wears the site's own theme, so editing looks exactly like the published site.
    return {
      ...base,
      root: {
        // Puck shows a "title" field by default; page titles are managed in Pages settings.
        fields: {},
        render: ({ children }: { children: ReactNode }) => (
          <div
            className="wurk-site min-h-full"
            style={{
              ...siteTheme(branding),
              background: 'var(--s-bg)',
              color: 'var(--s-fg)',
              fontFamily: 'var(--s-font-body)',
            }}
          >
            {children}
          </div>
        ),
      },
    };
  }, [
    businessName,
    branding,
    menus,
    urls.photos,
    urls.videos,
    urls.aiImage,
    urls.aiQuote,
    urls.pages,
  ]);

  const initialData = useMemo(() => toPuck(content), [content]);
  // Puck doesn't record the page as loaded in its history, so the first edit after
  // opening the editor could never be undone. Seed the history with it.
  const initialHistory = useMemo(
    () => ({
      histories: [{ state: { data: initialData } }] as [{ state: { data: Data } }],
      index: 0,
    }),
    [initialData],
  );

  /** Saves the latest data. Never overwrites someone else's save (the server answers 409). */
  const save = useCallback(async (): Promise<boolean> => {
    if (inFlight.current) await inFlight.current;
    if (!dirty.current || !latest.current) return statusRef.current === 'saved';
    if (statusRef.current === 'conflict') return false;

    dirty.current = false;
    setBoth('saving');
    const run = (async () => {
      try {
        const { status: code, data } = await request<{ revision?: number; message?: string }>(
          'PUT',
          urls.draft,
          {
            revision: revisionRef.current,
            content: fromPuck(latest.current as Data),
          },
        );
        if (code === 200 && data.revision) {
          revisionRef.current = data.revision;
          setMessage(null);
          setBoth(dirty.current ? 'unsaved' : 'saved');
          return true;
        }
        if (code === 409) {
          setBoth('conflict');
          setMessage(
            'Someone else saved this page while you were editing. Load their version to carry on — your recent changes can’t be saved over theirs.',
          );
          return false;
        }
        dirty.current = true;
        setBoth('error');
        setMessage(
          firstError(data) ??
            'Your changes couldn’t be saved. Check your connection and try again.',
        );
        return false;
      } catch {
        dirty.current = true;
        setBoth('error');
        setMessage(
          'You seem to be offline. Your changes are kept here — try saving again when you’re back online.',
        );
        return false;
      }
    })();
    inFlight.current = run;
    const ok = await run;
    inFlight.current = null;
    if (ok && dirty.current)
      timer.current = window.setTimeout(() => void saveRef.current?.(), AUTOSAVE_MS);
    return ok;
  }, [urls.draft]);

  useEffect(() => {
    saveRef.current = save;
  }, [save]);

  const onChange = useCallback(
    (data: Data) => {
      latest.current = data;
      dirty.current = true;
      if (statusRef.current === 'conflict') return;
      setBoth('unsaved');
      window.clearTimeout(timer.current);
      timer.current = window.setTimeout(() => void save(), AUTOSAVE_MS);
    },
    [save],
  );

  // Warn before leaving with changes that aren't saved yet.
  useEffect(() => {
    const warn = (e: BeforeUnloadEvent) => {
      if (['unsaved', 'saving', 'error'].includes(statusRef.current)) e.preventDefault();
    };
    window.addEventListener('beforeunload', warn);
    return () => {
      window.removeEventListener('beforeunload', warn);
      window.clearTimeout(timer.current);
    };
  }, []);

  const publish = async () => {
    window.clearTimeout(timer.current);
    if (!(await save()) && statusRef.current !== 'saved') return;
    const { status: code, data } = await request<{ version?: number }>('POST', urls.publish, {
      note: note || null,
    });
    if (code === 200 && data.version) {
      setPublished(true);
      setPublishing(false);
      setNote('');
      setMessage(`Published — version ${data.version} is live.`);
    } else {
      setMessage(firstError(data) ?? 'Publishing didn’t work. Try again.');
    }
  };

  const openPublish = () => {
    setPublishData(latest.current);
    setPublishing(true);
  };

  const openVersions = async () => {
    const { data } = await request<Version[]>('GET', urls.versions);
    setVersions(Array.isArray(data) ? data : []);
  };

  const restore = async (v: Version) => {
    const { status: code } = await request('POST', `${urls.versions}/${v.id}/restore`);
    if (code === 200) window.location.reload(); // load the restored draft
  };

  const s = STATUS[status];

  return (
    // The editor is light-only (Puck's own interface is), so WURK's buttons in its header are too (18.5a: in a
    // dark theme they were light text on Puck's white header). Dialogs are portals and follow the theme.
    <div
      data-theme="light"
      className="contents"
      // Sprint 111: the Outline's section names were pale grey on white (barely readable, the selected one invisible).
      style={
        {
          '--puck-outline-color-text': '#1f2937',
          '--puck-outline-color-text-hover': '#111827',
          '--puck-outline-color-icon': '#4b5563',
          '--puck-outline-color-bg-selected': '#ede9fe',
          '--puck-outline-color-border-selected': '#6d4aff',
        } as React.CSSProperties
      }
    >
      <Head title={`Edit ${page.title}`} />
      <EditorTips />
      <Puck
        config={config}
        data={initialData}
        initialHistory={initialHistory}
        onChange={onChange}
        // Puck's own labels, in our voice (its defaults are lowercase).
        dictionary={{ 'header-undo': 'Undo', 'header-redo': 'Redo' }}
        // Add and move sections without dragging (WCAG 2.2, 18.5b).
        overrides={noDragOverrides}
        headerTitle={page.title}
        headerPath={page.is_home ? '/' : `/${page.slug}`}
        viewports={[
          { width: 390, height: 'auto', label: 'Phone', icon: 'Smartphone' },
          { width: 820, height: 'auto', label: 'Tablet', icon: 'Tablet' },
          { width: 1280, height: 'auto', label: 'Desktop', icon: 'Monitor' },
        ]}
        renderHeaderActions={() => (
          <div className="flex items-center gap-2">
            <AddSection />
            <a
              href={urls.pages}
              className="inline-flex items-center gap-1 rounded-md px-2 py-1.5 text-sm font-medium text-[#5b5776] hover:bg-[#f2f0f9]"
            >
              <ArrowLeft className="size-4" aria-hidden /> {__('Pages')}
            </a>
            {urls.dashboard && (
              <a
                href={urls.dashboard}
                className="hidden items-center gap-1 rounded-md px-2 py-1.5 text-sm font-medium text-[#5b5776] hover:bg-[#f2f0f9] sm:inline-flex"
              >
                {__('Dashboard')}
              </a>
            )}
            <span
              role="status"
              aria-live="polite"
              className={`hidden items-center gap-1.5 px-2 text-sm font-medium md:inline-flex ${s.tone}`}
            >
              {s.icon}
              {s.text}
            </span>
            {status === 'error' && (
              <Button size="sm" variant="secondary" onClick={() => void save()}>
                {__('Try again')}
              </Button>
            )}
            {status === 'conflict' && (
              <Button size="sm" variant="secondary" onClick={() => window.location.reload()}>
                {__('Load their version')}
              </Button>
            )}
            <Button
              size="sm"
              variant="ghost"
              className="hidden md:inline-flex"
              onClick={() => void openVersions()}
            >
              <History /> {__('Versions')}
            </Button>
            {canPublish && (
              <Button
                size="sm"
                className="hidden md:inline-flex"
                disabled={status === 'conflict'}
                onClick={openPublish}
              >
                <Rocket /> {isPublished ? 'Publish changes' : 'Publish'}
              </Button>
            )}
          </div>
        )}
      />

      {/* Phones: Puck folds its header into a menu that its canvas then covers, so the
          save status, Versions and Publish live in this bar instead — within thumb reach. */}
      <div className="fixed bottom-[5.25rem] left-1/2 z-[60] flex -translate-x-1/2 items-center gap-1.5 rounded-full bg-white/95 p-1.5 pl-3 shadow-md ring-1 ring-black/5 md:hidden">
        <span
          role="status"
          aria-live="polite"
          className={`inline-flex items-center gap-1.5 text-xs font-medium whitespace-nowrap ${s.tone}`}
        >
          {s.icon}
          {s.text}
        </span>
        <Button
          size="sm"
          variant="ghost"
          aria-label={__('Versions')}
          onClick={() => void openVersions()}
        >
          <History />
        </Button>
        {canPublish && (
          <Button size="sm" disabled={status === 'conflict'} onClick={openPublish}>
            {isPublished ? 'Publish changes' : 'Publish'}
          </Button>
        )}
      </div>

      {message && (
        <div
          role="alert"
          className="fixed inset-x-0 bottom-4 z-[60] mx-auto w-fit max-w-[92vw] rounded-xl bg-[#1B1640] px-4 py-3 text-sm text-white shadow-lg"
        >
          {message}{' '}
          <button
            type="button"
            className="ml-2 font-semibold underline"
            onClick={() => setMessage(null)}
          >
            {__('Dismiss')}
          </button>
        </div>
      )}

      {publishing && (
        <Dialog open onOpenChange={(o) => !o && setPublishing(false)}>
          <DialogContent
            title={`Publish ${page.title}`}
            description={__(
              'Visitors see this version as soon as your website is live. You can go back to any earlier version.',
            )}
          >
            <form
              className="grid gap-4"
              onSubmit={(e) => {
                e.preventDefault();
                void publish();
              }}
            >
              <PublishChecks data={publishData ?? initialData} />
              <Field
                label={__('What changed? (optional)')}
                hint={__('Helps you find this version later')}
              >
                <Input
                  value={note}
                  maxLength={255}
                  onChange={(e) => setNote(e.target.value)}
                  placeholder={__('e.g. December prices')}
                />
              </Field>
              <DialogFooter>
                <Button type="submit">{__('Publish now')}</Button>
              </DialogFooter>
            </form>
          </DialogContent>
        </Dialog>
      )}

      {versions && (
        <Dialog open onOpenChange={(o) => !o && setVersions(null)}>
          <DialogContent
            title={__('Published versions')}
            description={__(
              'Restoring copies a version into your draft. Publish it when you’re happy.',
            )}
          >
            {versions.length === 0 ? (
              <p className="text-fg-muted text-sm">{__('Nothing published yet.')}</p>
            ) : (
              <ul className="grid max-h-[50vh] gap-2 overflow-y-auto">
                {versions.map((v) => (
                  <li
                    key={v.id}
                    className="border-border flex items-center justify-between gap-3 rounded-lg border p-3"
                  >
                    <span className="text-sm">
                      <span className="font-semibold">
                        {__('Version')} {v.number}
                      </span>
                      {v.live && (
                        <span className="bg-success-3 text-success-11 ml-2 rounded-full px-2 py-0.5 text-xs font-medium">
                          {__('Live')}
                        </span>
                      )}
                      <span className="text-fg-muted block">
                        {new Date(v.published_at).toLocaleString()}
                        {v.note ? ` · ${v.note}` : ''}
                      </span>
                    </span>
                    {canPublish && (
                      <Button size="sm" variant="secondary" onClick={() => void restore(v)}>
                        {__('Restore')}
                      </Button>
                    )}
                  </li>
                ))}
              </ul>
            )}
          </DialogContent>
        </Dialog>
      )}
    </div>
  );
}
