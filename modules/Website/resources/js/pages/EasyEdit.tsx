import '../site/fonts';
import { Head, Link } from '@inertiajs/react';
import {
  ArrowDown,
  ArrowLeft,
  CalendarClock,
  ArrowUp,
  CheckCircle2,
  ExternalLink,
  ListChecks,
  Pencil,
  Plus,
  Settings2,
  Trash2,
  X,
} from 'lucide-react';
import { type ReactNode, useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { HookPicker } from '../easy/HookPicker';
import { SectionForm } from '../easy/SectionForm';
import { SiteCheck } from '../easy/SiteCheck';
import {
  ADDABLE,
  addBlock,
  canMove,
  moveBlock,
  removeBlock,
  replaceProps,
  sectionName,
  setProp,
} from '../easy/doc';
import { tappable, type TapTarget } from '../easy/tappable';
import { firstError, request } from '../editor/http';
import { SiteRenderer, upgradeBlock } from '../site/SiteRenderer';
import { BLOCKS } from '../site/registry';
import type {
  Branding,
  ContentDocument,
  Field,
  MenuItem,
  ProductSummary,
  StoredBlock,
} from '../site/types';
import { Button } from '@/design-system/components/button';
import { Sheet, SheetContent } from '@/design-system/components/dialog';
import { Input, Textarea } from '@/design-system/components/input';
import { TooltipProvider } from '@/design-system/components/tooltip';
import { AskWurk } from '@/components/AskWurk';
import { __ } from '@/i18n';

interface Props {
  page: { id: string; title: string; slug: string; is_home: boolean };
  revision: number;
  content: ContentDocument;
  published: boolean;
  /** The draft differs from what visitors see. */
  unpublishedChanges: boolean;
  canPublish: boolean;
  /** Sprint 81: when it goes live by itself (publish later), if set. */
  scheduledAt?: string | null;
  kind?: 'page' | 'post';
  businessName: string;
  branding: Branding;
  menus: { header: MenuItem[]; footer: MenuItem[] };
  products: ProductSummary[];
  pages: { id: string; title: string; is_home: boolean }[];
  urls: {
    pages: string;
    easy: string;
    draft: string;
    publish: string;
    schedule: string;
    photos: string;
    advanced: string;
    check: string;
    live: string;
    headlines: string;
  };
}

type Status = 'saved' | 'saving' | 'waiting' | 'conflict' | 'error';

/**
 * Easy edit (Sprint 80): the page as visitors see it, on a phone. Tap any words to change them; tap ✏️ on a section
 * for its photos, prices and lists; move, remove or add sections; then Publish. Saved as you go (a draft — visitors see
 * nothing until Publish). The full editor is still there as "Advanced".
 */
export default function EasyEdit(props: Props) {
  const { page, urls, canPublish } = props;
  const [doc, setDoc] = useState<ContentDocument>(props.content);
  const revision = useRef(props.revision);
  const [status, setStatus] = useState<Status>('saved');
  const [message, setMessage] = useState<string | null>(null);
  const [live, setLive] = useState(props.published && !props.unpublishedChanges);
  const [publishing, setPublishing] = useState(false);
  const [text, setText] = useState<TapTarget | null>(null);
  const [section, setSection] = useState<string | null>(null);
  const [adding, setAdding] = useState<string | null | false>(false); // after which section (null: before the footer)
  const [checking, setChecking] = useState(false);
  const [hint, setHint] = useState(true);
  const [scheduledAt, setScheduledAt] = useState<string | null>(props.scheduledAt ?? null);
  const [later, setLater] = useState(false);
  const timer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const pending = useRef<ContentDocument | null>(null);

  const save = useCallback(async () => {
    const next = pending.current;
    if (!next) return;
    pending.current = null;
    setStatus('saving');
    const { status: code, data } = await request<{ revision?: number; message?: string }>(
      'PUT',
      urls.draft,
      { revision: revision.current, content: next },
    );
    if (code === 200 && typeof data.revision === 'number') {
      revision.current = data.revision;
      setStatus(pending.current ? 'waiting' : 'saved');
      setMessage(null);
    } else if (code === 409) {
      setStatus('conflict');
      setMessage(
        __(
          'This page was changed somewhere else. Reload to see the latest, then make your change again.',
        ),
      );
    } else {
      setStatus('error');
      setMessage(firstError(data) ?? __('Couldn’t save. Check your connection and try again.'));
      pending.current = next;
    }
  }, [urls.draft]);

  /** Every change: shown at once, saved a moment later (one save for quick changes in a row). */
  const change = (next: ContentDocument) => {
    if (status === 'conflict') return;
    setDoc(next);
    setLive(false);
    pending.current = next;
    setStatus('waiting');
    if (timer.current) clearTimeout(timer.current);
    timer.current = setTimeout(() => void save(), 700);
  };

  // From "Check my site": straight to the section that needs fixing.
  useEffect(() => {
    const id = window.location.hash.slice(1);
    if (!id) return;
    document
      .querySelector(`[data-easy-section="${CSS.escape(id)}"]`)
      ?.scrollIntoView({ block: 'start' });
  }, []);

  useEffect(() => {
    const leaving = (e: BeforeUnloadEvent) => {
      if (pending.current) e.preventDefault();
    };
    window.addEventListener('beforeunload', leaving);
    return () => window.removeEventListener('beforeunload', leaving);
  }, []);

  const publish = async () => {
    if (timer.current) clearTimeout(timer.current);
    await save();
    setPublishing(true);
    const { status: code, data } = await request<{ message?: string }>('POST', urls.publish, {
      note: 'Easy edit',
    });
    setPublishing(false);
    if (code === 200) {
      setLive(true);
      setMessage(null);
    } else {
      setMessage(firstError(data) ?? __('Couldn’t publish. Please try again.'));
    }
  };

  /** Sprint 81: publish later — the draft at that time is what goes live. */
  const schedule = async (at: string | null) => {
    if (at !== null) {
      if (timer.current) clearTimeout(timer.current);
      await save();
    }
    const { status: code, data } = await request<{ at?: string | null; message?: string }>(
      'POST',
      urls.schedule,
      { at },
    );
    if (code === 200) {
      setScheduledAt(data.at ?? null);
      setLater(false);
      setMessage(null);
    } else {
      setMessage(firstError(data) ?? __('Couldn’t set the time. Please try again.'));
    }
  };

  const shown = useMemo(() => tappable(doc, setText), [doc]);
  const editingBlock = doc.blocks.find((b) => b.id === section) ?? null;

  const wrap = (block: StoredBlock, node: ReactNode) => {
    const fixed = block.type === 'Header' || block.type === 'Footer';
    return (
      <div data-easy-section={block.id}>
        {/* The owner's bar for this section: above it, never over the site's own buttons. */}
        <div className="flex min-h-12 items-center gap-2 border-y border-[#d9d3f5] bg-[#F4F1FF] px-3 text-sm text-[#1B1640]">
          <span className="truncate font-semibold">{sectionName(block)}</span>
          <button
            type="button"
            onClick={() => setSection(block.id)}
            className="ml-auto inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full bg-[#1B1640] px-4 font-semibold text-white"
            aria-label={`${__('Edit')} ${sectionName(block)}`}
          >
            <Pencil className="size-4" aria-hidden /> {__('Edit')}
          </button>
        </div>
        {/* Tapping anywhere else in the section opens its form (the Edit button does the same from the keyboard). */}
        <div
          className="cursor-pointer"
          onClick={(e) => {
            if ((e.target as HTMLElement).closest('[data-easy-text]')) return;
            e.preventDefault();
            setSection(block.id);
          }}
        >
          {node}
        </div>
        {!fixed && block.type !== 'PromotionBanner' && (
          <div className="flex justify-center bg-[#F4F1FF] py-2">
            <button
              type="button"
              onClick={() => setAdding(block.id)}
              className="inline-flex min-h-11 items-center gap-1 rounded-full border border-dashed border-[#5A39D8] bg-white px-4 text-sm font-medium text-[#4B2FD1]"
            >
              <Plus className="size-4" aria-hidden /> {__('Add a section here')}
            </button>
          </div>
        )}
      </div>
    );
  };

  const statusLine: Record<Status, string> = {
    saved: __('Saved'),
    saving: __('Saving…'),
    waiting: __('Saving…'),
    conflict: __('Not saved'),
    error: __('Not saved'),
  };

  return (
    <>
      <Head title={`${__('Edit')} — ${page.title}`} />
      <div className="sticky top-0 z-50 grid gap-2 bg-[#1B1640] px-3 py-2.5 text-sm text-white">
        <div className="flex flex-wrap items-center gap-2">
          <Link
            href={urls.pages}
            className="inline-flex min-h-11 items-center gap-1 font-medium text-white/85 hover:text-white"
          >
            <ArrowLeft className="size-4" aria-hidden /> {__('Pages')}
          </Link>
          <label className="inline-flex items-center gap-2">
            <span className="sr-only">{__('Page')}</span>
            <select
              className="min-h-11 rounded-md bg-white/10 px-2 text-white"
              value={page.id}
              onChange={(e) => (window.location.href = `${urls.easy}/${e.target.value}`)}
            >
              {props.pages.map((p) => (
                <option key={p.id} value={p.id} className="text-black">
                  {p.title}
                </option>
              ))}
            </select>
          </label>
          <span role="status" className="text-white/75">
            {statusLine[status]}
          </span>
          <div className="ml-auto flex flex-wrap items-center gap-2">
            <TooltipProvider>
              <span className="text-white [&_button]:text-white [&_button:hover]:bg-white/10">
                <AskWurk />
              </span>
            </TooltipProvider>
            <Button
              size="sm"
              variant="ghost"
              className="text-white hover:bg-white/10"
              onClick={() => setChecking(true)}
            >
              <ListChecks /> {__('Check my site')}
            </Button>
            {canPublish && !live && (
              <Button
                size="sm"
                variant="ghost"
                className="min-h-11 text-white hover:bg-white/10"
                onClick={() => setLater(true)}
              >
                <CalendarClock /> {__('Later')}
              </Button>
            )}
            {canPublish &&
              (live ? (
                <a
                  href={urls.live}
                  target="_blank"
                  rel="noreferrer"
                  className="inline-flex min-h-11 items-center gap-1.5 rounded-md px-3 font-semibold text-white"
                >
                  <CheckCircle2 className="size-4 text-[#7CE3A1]" aria-hidden /> {__('Live')}
                  <ExternalLink className="size-3.5" aria-hidden />
                </a>
              ) : (
                <Button
                  size="sm"
                  className="min-h-11 bg-white px-5 text-[#1B1640] hover:bg-white/90"
                  loading={publishing}
                  disabled={status === 'conflict'}
                  onClick={() => void publish()}
                >
                  {__('Publish')}
                </Button>
              ))}
          </div>
        </div>
        {message && (
          <p role="alert" className="rounded-md bg-[#FDE8E8] px-3 py-2 text-[#8A1C1C]">
            {message}{' '}
            {status === 'conflict' && (
              <button
                type="button"
                className="font-semibold underline"
                onClick={() => window.location.reload()}
              >
                {__('Reload')}
              </button>
            )}
          </p>
        )}
        {scheduledAt && (
          <p role="status" className="flex flex-wrap items-center gap-2 text-white/90">
            <CalendarClock className="size-4" aria-hidden />
            {__('Goes live by itself on :when.', {
              when: new Date(scheduledAt).toLocaleString(undefined, {
                weekday: 'short',
                day: 'numeric',
                month: 'short',
                hour: '2-digit',
                minute: '2-digit',
              }),
            })}
            <button
              type="button"
              className="font-semibold underline"
              onClick={() => void schedule(null)}
            >
              {__('Don’t publish later')}
            </button>
          </p>
        )}
        {hint && (
          <p className="flex items-start gap-2 text-white/85">
            <span>
              {__(
                'Tap any words to change them. Tap “Edit” on a section for its photos, prices and more. Visitors see your changes when you publish.',
              )}{' '}
              <Link href={urls.advanced} className="font-semibold text-white underline">
                {__('Advanced editor')}
              </Link>
            </span>
            <button
              type="button"
              className="ml-auto shrink-0 rounded p-1 hover:bg-white/10"
              aria-label={__('Hide this tip')}
              onClick={() => setHint(false)}
            >
              <X className="size-4" aria-hidden />
            </button>
          </p>
        )}
      </div>

      <SiteRenderer
        fill
        document={shown}
        branding={props.branding}
        site={{
          businessName: props.businessName,
          editing: true,
          logo: props.branding.logo,
          menus: props.menus,
          products: props.products,
        }}
        wrap={wrap}
      />
      {doc.blocks.filter((b) => b.type !== 'Header' && b.type !== 'Footer').length === 0 && (
        <div className="flex justify-center p-6">
          <Button onClick={() => setAdding(null)}>
            <Plus /> {__('Add a section')}
          </Button>
        </div>
      )}

      {/* One piece of words. */}
      <Sheet open={text !== null} onOpenChange={(o) => !o && setText(null)}>
        <SheetContent title={text ? __(text.label) : ''} className="w-[min(32rem,100vw)]">
          {text && (
            <TextForm
              target={text}
              onSave={(value) => {
                change(setProp(doc, text.blockId, text.path, value));
                setText(null);
              }}
              onCancel={() => setText(null)}
            />
          )}
        </SheetContent>
      </Sheet>

      {/* A whole section. */}
      <Sheet open={editingBlock !== null} onOpenChange={(o) => !o && setSection(null)}>
        <SheetContent
          title={editingBlock ? sectionName(editingBlock) : ''}
          className="w-[min(32rem,100vw)]"
        >
          {editingBlock && (
            <div className="grid gap-5 p-6">
              {editingBlock.type === 'Hero' && page.is_home && (
                <HookPicker
                  url={urls.headlines}
                  blockId={editingBlock.id}
                  canTest={canPublish && live}
                  testHint={
                    canPublish
                      ? __('To test two headlines, publish this page first.')
                      : __('Ask someone who can publish to start a headline test.')
                  }
                  onUse={(words) =>
                    change(
                      replaceProps(doc, editingBlock.id, {
                        ...(upgradeBlock(editingBlock) ?? {}),
                        ...words,
                      }),
                    )
                  }
                />
              )}
              {BLOCKS[editingBlock.type] ? (
                <SectionForm
                  fields={BLOCKS[editingBlock.type]?.fields as Record<string, Field>}
                  value={upgradeBlock(editingBlock) ?? {}}
                  photosUrl={urls.photos}
                  onChange={(next) => change(replaceProps(doc, editingBlock.id, next))}
                />
              ) : (
                <p>{__('Change this section in the advanced editor.')}</p>
              )}
              {editingBlock.type !== 'Header' && editingBlock.type !== 'Footer' && (
                <div className="border-border flex flex-wrap gap-2 border-t pt-4">
                  <Button
                    variant="secondary"
                    disabled={!canMove(doc, editingBlock.id, -1)}
                    onClick={() => change(moveBlock(doc, editingBlock.id, -1))}
                  >
                    <ArrowUp /> {__('Move up')}
                  </Button>
                  <Button
                    variant="secondary"
                    disabled={!canMove(doc, editingBlock.id, 1)}
                    onClick={() => change(moveBlock(doc, editingBlock.id, 1))}
                  >
                    <ArrowDown /> {__('Move down')}
                  </Button>
                  <Button
                    variant="ghost"
                    className="text-danger-11 ml-auto"
                    onClick={() => {
                      change(removeBlock(doc, editingBlock.id));
                      setSection(null);
                    }}
                  >
                    <Trash2 /> {__('Remove this section')}
                  </Button>
                </div>
              )}
              {(editingBlock.type === 'Header' || editingBlock.type === 'Footer') && (
                <p className="text-fg-muted text-sm">
                  <Settings2 className="mr-1 inline size-4" aria-hidden />
                  {__(
                    'The menu and logo are the same on every page: change them in Website → Website menu and Branding.',
                  )}
                </p>
              )}
              <Button onClick={() => setSection(null)}>{__('Done')}</Button>
            </div>
          )}
        </SheetContent>
      </Sheet>

      {/* Add a section. */}
      <Sheet open={adding !== false} onOpenChange={(o) => !o && setAdding(false)}>
        <SheetContent title={__('Add a section')} className="w-[min(32rem,100vw)]">
          <ul className="grid gap-2 p-6">
            {ADDABLE.map((type) => (
              <li key={type}>
                <button
                  type="button"
                  className="border-border hover:bg-neutral-3 grid w-full gap-0.5 rounded-xl border p-3 text-left"
                  onClick={() => {
                    const { doc: next, id } = addBlock(doc, type, adding === false ? null : adding);
                    change(next);
                    setAdding(false);
                    setSection(id); // straight on to filling it in
                  }}
                >
                  <span className="font-semibold">{__(BLOCKS[type]?.label ?? type)}</span>
                  <span className="text-fg-muted text-sm">
                    {__(BLOCKS[type]?.description ?? '')}
                  </span>
                </button>
              </li>
            ))}
          </ul>
        </SheetContent>
      </Sheet>

      <Sheet open={later} onOpenChange={setLater}>
        <SheetContent title={__('Publish later')} className="w-[min(32rem,100vw)]">
          {later && <LaterForm onSave={(at) => void schedule(at)} />}
        </SheetContent>
      </Sheet>

      <Sheet open={checking} onOpenChange={setChecking}>
        <SheetContent title={__('Check my site')} className="w-[min(32rem,100vw)]">
          {checking && <SiteCheck url={urls.check} onAsk={() => setChecking(false)} />}
        </SheetContent>
      </Sheet>
    </>
  );
}

function LaterForm({ onSave }: { onSave: (at: string) => void }) {
  // Tomorrow at 08:00, worked out once when the form opens.
  const [at, setAt] = useState(() => {
    const t = new Date(Date.now() + 86400000);
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${t.getFullYear()}-${pad(t.getMonth() + 1)}-${pad(t.getDate())}T08:00`;
  });
  return (
    <form
      className="grid gap-4 p-6"
      onSubmit={(e) => {
        e.preventDefault();
        onSave(at);
      }}
    >
      <p className="text-sm">
        {__(
          'It goes live by itself at this time — with any changes you make before then. We’ll tell you when it’s live.',
        )}
      </p>
      <label className="grid gap-1.5">
        <span className="text-sm font-semibold">{__('Date and time')}</span>
        <Input
          type="datetime-local"
          className="h-12 text-base"
          value={at}
          onChange={(e) => setAt(e.target.value)}
        />
      </label>
      <Button type="submit" className="min-h-11 w-fit">
        {__('Publish then')}
      </Button>
    </form>
  );
}

function TextForm({
  target,
  onSave,
  onCancel,
}: {
  target: TapTarget;
  onSave: (value: string) => void;
  onCancel: () => void;
}) {
  const [value, setValue] = useState(target.value);
  return (
    <form
      className="grid gap-4 p-6"
      onSubmit={(e) => {
        e.preventDefault();
        onSave(value.trim());
      }}
    >
      {target.multiline || (target.max ?? 0) > 80 ? (
        <Textarea
          autoFocus
          aria-label={__(target.label)}
          rows={5}
          maxLength={target.max}
          className="text-base"
          value={value}
          onChange={(e) => setValue(e.target.value)}
        />
      ) : (
        <Input
          autoFocus
          aria-label={__(target.label)}
          maxLength={target.max}
          className="h-12 text-base"
          value={value}
          onChange={(e) => setValue(e.target.value)}
        />
      )}
      {target.max !== undefined && (
        <p className="text-fg-muted text-xs">
          {value.length} / {target.max}
        </p>
      )}
      <div className="flex gap-2">
        <Button type="submit" className="min-h-11">
          {__('Save')}
        </Button>
        <Button type="button" variant="ghost" className="min-h-11" onClick={onCancel}>
          {__('Cancel')}
        </Button>
      </div>
    </form>
  );
}
