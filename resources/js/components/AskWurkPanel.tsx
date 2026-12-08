import { usePage } from '@inertiajs/react';
import { Camera, Mic, Receipt, Sparkles, Square } from 'lucide-react';
import { type Finish, WebsiteChoices } from './AskWurkChoices';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/design-system/components/button';
import { Sheet, SheetContent } from '@/design-system/components/dialog';
import { Textarea } from '@/design-system/components/input';
import { __ } from '@/i18n';

interface Source {
  title: string;
  url: string;
}

interface Action {
  id: string;
  summary: string;
  changes: string[];
  status: 'proposed' | 'applied' | 'undone' | 'cancelled';
  link: string | null;
  /** Sprint 79: see the change before it's made (the website, now and after). */
  preview?: string | null;
  /** Sprint 83: ideas to tick (the first N changes); publish later or keep a draft. */
  offer?: { choosable?: number; modes?: boolean } | null;
}

interface Turn {
  id: string;
  question: string;
  answer: string | null;
  sources: Source[];
  action: Action | null;
  note?: string;
  /** Sprint 84: answers to tap when WURK asks a question. */
  choices?: string[];
}

interface Usage {
  used: number;
  free: number;
  free_left: number;
  cap: number;
  credits_each: number | null;
  balance: number;
}

function csrf(): string {
  const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
  return decodeURIComponent(m?.[1] ?? '');
}

async function call<T>(
  url: string,
  body?: unknown,
  method?: 'POST' | 'DELETE',
): Promise<{ ok: boolean; data: T }> {
  const r = await fetch(url, {
    method: method ?? (body === undefined ? 'GET' : 'POST'),
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-XSRF-TOKEN': csrf(),
    },
    body: body === undefined ? undefined : JSON.stringify(body),
  });
  const data = (await r
    .json()
    .catch(() => ({ message: 'Something went wrong. Please try again.' }))) as T;
  return { ok: r.ok, data };
}

function usageLine(u: Usage): string {
  if (u.free_left > 0) return `${u.free_left} of ${u.free} free questions left this month`;
  if (u.credits_each === null) return 'This month’s free questions are used up';
  return `Each question now uses ${u.credits_each} credit · you have ${u.balance}`;
}

/**
 * "Ask WURK" (Sprint 16.2): ask how to do something, ask about the business's own figures, or ask for a change —
 * which is shown exactly and only made when confirmed (with undo). Sprint 84: loaded the first time it's opened (the
 * button is in AskWurk.tsx), so it costs nothing on screens where nobody asks.
 */
export default function AskWurkPanel({
  open,
  setOpen,
  queued,
  onQueued,
}: {
  open: boolean;
  setOpen: (open: boolean) => void;
  /** A question asked from elsewhere on the page ("Check my site" → "Write it for me"). */
  queued: string | null;
  onQueued: () => void;
}) {
  const { props, component } = usePage<{
    assistant?: { url: string } | null;
    support?: { url: string } | null;
  }>();
  const base = props.assistant?.url;
  const [turns, setTurns] = useState<Turn[]>([]);
  const [usage, setUsage] = useState<Usage | null>(null);
  const [suggestions, setSuggestions] = useState<string[]>([]);
  const [q, setQ] = useState('');
  const [busy, setBusy] = useState(false);
  const [quote, setQuote] = useState<{ question: string; message: string } | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [changing, setChanging] = useState(false);
  const [uploading, setUploading] = useState(false);
  const photoInput = useRef<HTMLInputElement>(null);
  const slipInput = useRef<HTMLInputElement>(null);
  const [recording, setRecording] = useState(false);
  const [hearing, setHearing] = useState(false);
  const recorder = useRef<MediaRecorder | null>(null);
  const input = useRef<HTMLTextAreaElement>(null);
  const end = useRef<HTMLDivElement>(null);
  // Sprint 79: speak instead of typing — where the browser can record.
  const [canSpeak] = useState(
    () =>
      typeof window !== 'undefined' &&
      typeof window.MediaRecorder !== 'undefined' &&
      !!navigator.mediaDevices?.getUserMedia,
  );
  const scroll = () => setTimeout(() => end.current?.scrollIntoView?.({ block: 'end' }), 0);

  const load = () => {
    if (!base) return;
    void call<{ usage: Usage; history: Turn[]; suggestions: string[] }>(base).then(
      ({ ok, data }) => {
        if (!ok) return;
        setUsage(data.usage);
        setTurns(data.history);
        setSuggestions(data.suggestions);
        scroll();
      },
    );
  };

  const ask = async (question: string, acceptCharge = false, language: string | null = null) => {
    const said = question.trim();
    if (!base || said.length < 2 || busy) return;
    // "Change something": the next words change the suggestion just made (WURK AI sees it in the conversation).
    const text = changing ? `Change the suggestion like this: ${said}` : said;
    setBusy(true);
    setError(null);
    setQuote(null);
    const { data } = await call<{
      status: string;
      message?: string;
      id?: string;
      answer?: string;
      sources?: Source[];
      action?: Action | null;
      choices?: string[];
      usage?: Usage;
    }>(`${base}/ask`, {
      question: text,
      screen: component,
      accept_charge: acceptCharge,
      ...(language ? { language } : {}),
    });
    setBusy(false);
    if (data.status === 'quote') {
      setQuote({ question: said, message: data.message ?? '' });
      return;
    }
    if (data.status !== 'answered') {
      setError(data.message ?? 'Something went wrong. Please try again.');
      return;
    }
    setQ('');
    setChanging(false);
    setTurns((t) => [
      ...t,
      {
        id: data.id ?? String(t.length),
        question: said,
        answer: data.answer ?? '',
        sources: data.sources ?? [],
        action: data.action ?? null,
        choices: data.choices ?? [],
      },
    ]);
    if (data.usage) setUsage(data.usage);
    scroll();
  };

  const act = async (turn: Turn, verb: 'confirm' | 'undo' | 'cancel', how: Finish = {}) => {
    if (!base || !turn.action) return;
    const { ok, data } = await call<{ status: string; message?: string; action?: Action }>(
      `${base}/actions/${turn.action.id}/${verb}`,
      verb === 'confirm' ? how : {},
    );
    setTurns((ts) =>
      ts.map((t) =>
        t.id !== turn.id || !t.action
          ? t
          : {
              ...t,
              action: ok
                ? (data.action ?? {
                    ...t.action,
                    status: verb === 'cancel' ? 'cancelled' : t.action.status,
                  })
                : t.action,
              note: data.message,
            },
      ),
    );
  };

  // Sprint 82: add a photo in the conversation — it goes in the website's photos, described, ready to place.
  const addPhoto = async (file: File) => {
    if (!base) return;
    setError(null);
    setUploading(true);
    const body = new FormData();
    body.append('photo', file);
    body.append('describe', '1');
    const res = await fetch(base.replace(/\/_assistant$/, '/website/photos'), {
      method: 'POST',
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-XSRF-TOKEN': csrf() },
      body,
    }).catch(() => null);
    const data = ((await res?.json().catch(() => ({}))) ?? {}) as {
      alt?: string;
      message?: string;
      errors?: Record<string, string[]>;
    };
    setUploading(false);
    if (!res?.ok) {
      setError(
        res?.status === 403
          ? __('Only people who may edit the website can add photos.')
          : (Object.values(data.errors ?? {})[0]?.[0] ??
              data.message ??
              __('Couldn’t add the photo. Please try again.')),
      );
      return;
    }
    const about = data.alt ? ` (${data.alt})` : '';
    setQ(
      (now) => `${now ? `${now} ` : ''}${__('I just added a photo')}${about}. ${__('Use it for')} `,
    );
    setTimeout(() => input.current?.focus(), 0);
  };

  // Sprint 86: a photo of a till slip — WURK reads it, then asks to add it as an expense (one tap to confirm).
  const addSlip = async (file: File) => {
    if (!base) return;
    setError(null);
    setUploading(true);
    const body = new FormData();
    body.append('slip', file);
    const res = await fetch(base.replace(/\/_assistant$/, '/money/expenses/slip'), {
      method: 'POST',
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-XSRF-TOKEN': csrf() },
      body,
    }).catch(() => null);
    const data = ((await res?.json().catch(() => ({}))) ?? {}) as {
      id?: string;
      amount?: string;
      vat?: string;
      spent_on?: string;
      category?: string;
      note?: string;
      message?: string;
      errors?: Record<string, string[]>;
    };
    setUploading(false);
    if (!res?.ok || !data.id) {
      setError(
        res?.status === 403 || res?.status === 404
          ? __('Only people who look after the money can add expenses.')
          : (Object.values(data.errors ?? {})[0]?.[0] ??
              data.message ??
              __('Couldn’t read the slip. Please try again.')),
      );
      return;
    }
    const what = [data.note, data.category, data.spent_on].filter(Boolean).join(', ');
    const vat = data.vat ? `, ${__('VAT')} R${data.vat}` : '';
    if (!data.amount) {
      setQ(`${__('Add this expense from my till slip')} (${what}; slip ${data.id}): R`);
      setTimeout(() => input.current?.focus(), 0);
      return;
    }
    void ask(
      `${__('Add this expense from my till slip')}: R${data.amount}${vat} (${what}; slip ${data.id})`,
    );
  };

  const stopRecording = () => recorder.current?.state === 'recording' && recorder.current.stop();

  const speak = async () => {
    if (recording) {
      stopRecording();
      return;
    }
    setError(null);
    let stream: MediaStream;
    try {
      stream = await navigator.mediaDevices.getUserMedia({ audio: true });
    } catch {
      setError(__('Allow the microphone in your browser to speak, or type your question.'));
      return;
    }
    const chunks: Blob[] = [];
    const r = new MediaRecorder(stream);
    recorder.current = r;
    r.ondataavailable = (e) => chunks.push(e.data);
    r.onstop = () => {
      stream.getTracks().forEach((t) => t.stop());
      setRecording(false);
      const type = r.mimeType || 'audio/webm';
      const body = new FormData();
      body.append(
        'audio',
        new Blob(chunks, { type }),
        type.includes('mp4') ? 'voice.mp4' : 'voice.webm',
      );
      body.append('type', type.split(';')[0] ?? type);
      setHearing(true);
      void fetch(`${base}/voice`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': csrf() },
        body,
      })
        .then(
          (res) =>
            res.json() as Promise<{
              text?: string;
              language?: string | null;
              message?: string | null;
            }>,
        )
        .catch(() => ({
          text: '',
          language: null,
          message: __('Sorry, I couldn’t hear that just now. Please try again or type it.'),
        }))
        .then((heard: { text?: string; language?: string | null; message?: string | null }) => {
          setHearing(false);
          if (!heard.text) {
            setError(heard.message ?? __('I didn’t catch that. Please try again.'));
            return;
          }
          void ask(heard.text, false, heard.language ?? null);
        });
    };
    r.start();
    setRecording(true);
    setTimeout(stopRecording, 60000); // a minute at most
  };

  // Fetched each time it's opened (never on every page); a question asked from elsewhere goes straight in.
  const latest = useRef({ ask, load });
  useEffect(() => {
    latest.current = { ask, load };
  });
  useEffect(() => {
    if (open) latest.current.load();
  }, [open]);
  useEffect(() => {
    if (queued) {
      onQueued();
      void latest.current.ask(queued);
    }
  }, [queued, onQueued]);

  if (!base) return null;

  return (
    <>
      <Sheet open={open} onOpenChange={setOpen}>
        <SheetContent side="right" title={__('Ask WURK')}>
          <div className="flex h-full flex-col gap-3 p-5 text-sm">
            <p className="text-fg-muted">
              {__(
                'Ask how to do something, ask about your figures, or ask me to make a change — you’ll see exactly what changes before anything happens.',
              )}
            </p>
            <div
              aria-live="polite"
              className="grid flex-1 content-start gap-4 overflow-x-hidden overflow-y-auto"
            >
              {turns.length === 0 && suggestions.length > 0 && (
                // Sprint 99: one suggestion per line, wrapping — never a sideways scroll.
                <div className="grid gap-2">
                  <p className="text-fg-muted text-xs font-semibold tracking-wide uppercase">
                    {__('Try asking')}
                  </p>
                  <ul aria-label={__('Things you can ask')} className="grid gap-1.5">
                    {suggestions.map((s) => (
                      <li key={s}>
                        <button
                          type="button"
                          onClick={() => void ask(s)}
                          className="border-border hover:border-brand-7 hover:bg-brand-2 focus-visible:ring-brand-8 flex w-full items-start gap-2 rounded-lg border px-3 py-2 text-left transition focus-visible:ring-2 focus-visible:outline-none"
                        >
                          <Sparkles className="text-brand-11 mt-0.5 size-4 shrink-0" aria-hidden />
                          <span>{s}</span>
                        </button>
                      </li>
                    ))}
                  </ul>
                </div>
              )}
              {turns.map((t) => (
                <div key={t.id} className="grid gap-2">
                  <p className="bg-neutral-3 justify-self-end rounded-lg px-3 py-2 font-medium">
                    {t.question}
                  </p>
                  {t.answer && <p className="whitespace-pre-line">{t.answer}</p>}
                  {/* Sprint 84: WURK asked a question — tap an answer (or say or type another). */}
                  {t.choices && t.choices.length > 0 && t === turns[turns.length - 1] && (
                    <div
                      role="group"
                      aria-label={__('Answers you can tap')}
                      className="flex flex-wrap gap-2"
                    >
                      {t.choices.map((c) => (
                        <Button
                          key={c}
                          size="sm"
                          variant="secondary"
                          disabled={busy}
                          onClick={() => void ask(c)}
                        >
                          {c}
                        </Button>
                      ))}
                    </div>
                  )}
                  {t.sources.length > 0 && (
                    <ul aria-label={__('From the help centre')} className="grid gap-1">
                      {t.sources.map((s) => (
                        <li key={s.url}>
                          <a className="underline" href={s.url} target="_blank" rel="noreferrer">
                            {s.title}
                          </a>
                        </li>
                      ))}
                    </ul>
                  )}
                  {t.action && (
                    <div
                      className="border-border grid gap-2 rounded-lg border p-3"
                      aria-label={__('Proposed change')}
                    >
                      <p className="font-semibold">{t.action.summary}</p>
                      {!(
                        t.action.status === 'proposed' &&
                        t.action.preview &&
                        (t.action.offer?.choosable ?? 0) > 0
                      ) && (
                        <ul className="list-disc pl-5">
                          {t.action.changes.map((c) => (
                            <li key={c}>{c}</li>
                          ))}
                        </ul>
                      )}
                      {t.action.status === 'proposed' && t.action.preview && (
                        // Sprints 79 and 83: see it first, then Publish / Later / Edit first / Change something / Discard.
                        <WebsiteChoices
                          changes={(t.action.offer?.choosable ?? 0) > 0 ? t.action.changes : []}
                          preview={t.action.preview}
                          choosable={t.action.offer?.choosable ?? 0}
                          modes={t.action.offer?.modes ?? false}
                          onFinish={(how) => void act(t, 'confirm', how)}
                          onChange={() => {
                            void act(t, 'cancel');
                            setChanging(true);
                            setTimeout(() => input.current?.focus(), 0);
                          }}
                          onDiscard={() => void act(t, 'cancel')}
                        />
                      )}
                      {t.action.status === 'proposed' && !t.action.preview && (
                        <div className="flex gap-2">
                          <Button size="sm" onClick={() => void act(t, 'confirm')}>
                            {__('Confirm')}
                          </Button>
                          <Button size="sm" variant="ghost" onClick={() => void act(t, 'cancel')}>
                            {__('Cancel')}
                          </Button>
                        </div>
                      )}
                      {t.action.status === 'applied' && (
                        <div className="flex flex-wrap items-center gap-2">
                          <span className="text-success-11">{__('Done.')}</span>
                          {t.action.link && (
                            <a className="underline" href={t.action.link}>
                              {__('Open')}
                            </a>
                          )}
                          <Button size="sm" variant="secondary" onClick={() => void act(t, 'undo')}>
                            {__('Undo')}
                          </Button>
                        </div>
                      )}
                      {t.action.status === 'undone' && (
                        <span className="text-fg-muted">{__('Undone.')}</span>
                      )}
                      {t.action.status === 'cancelled' && (
                        <span className="text-fg-muted">{__('Cancelled — nothing changed.')}</span>
                      )}
                      {t.note && t.action.status === 'proposed' && (
                        <p role="alert" className="text-danger-11">
                          {t.note}
                        </p>
                      )}
                      {t.note && t.action.status === 'applied' && (
                        <p className="text-fg-muted">{t.note}</p>
                      )}
                    </div>
                  )}
                </div>
              ))}
              {hearing && <p className="text-fg-muted">{__('Listening back…')}</p>}
              {busy && <p className="text-fg-muted">{__('Thinking…')}</p>}
              <div ref={end} />
            </div>
            {quote && (
              <div role="alert" className="border-border grid gap-2 rounded-lg border p-3">
                <p>{quote.message}</p>
                <div className="flex gap-2">
                  <Button size="sm" onClick={() => void ask(quote.question, true)}>
                    {__('Ask anyway')}
                  </Button>
                  <Button size="sm" variant="ghost" onClick={() => setQuote(null)}>
                    {__('Not now')}
                  </Button>
                </div>
              </div>
            )}
            {error && (
              <p role="alert" className="text-danger-11">
                {error}
              </p>
            )}
            <HouseRules base={base} />
            {props.support && turns.length > 0 && (
              <a
                className="text-sm underline"
                href={`${props.support.url}?from=${encodeURIComponent(window.location.pathname)}`}
              >
                {__('Not what you needed? Contact support')}
              </a>
            )}
            <form
              className="grid gap-2"
              onSubmit={(e) => {
                e.preventDefault();
                void ask(q);
              }}
            >
              {changing && (
                <p className="text-fg-muted">
                  {__('What should be different? Say it or type it.')}{' '}
                  <button type="button" className="underline" onClick={() => setChanging(false)}>
                    {__('Never mind')}
                  </button>
                </p>
              )}
              <Textarea
                ref={input}
                aria-label={__('Your question')}
                placeholder={
                  changing
                    ? __('e.g. Make it R380 instead')
                    : __('e.g. Change my braids price to R350 on my website')
                }
                rows={2}
                maxLength={500}
                value={q}
                onChange={(e) => setQ(e.target.value)}
                onKeyDown={(e) => {
                  if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    void ask(q);
                  }
                }}
              />
              {/* Sprint 99: the allowance on its own line, the buttons on theirs. */}
              {usage && <p className="text-fg-muted text-xs">{usageLine(usage)}</p>}
              <div className="flex items-center justify-end gap-2">
                <span className="flex flex-wrap justify-end gap-2">
                  <input
                    ref={photoInput}
                    type="file"
                    accept="image/*"
                    className="sr-only"
                    tabIndex={-1}
                    aria-hidden
                    onChange={(e) => {
                      const file = e.target.files?.[0];
                      e.target.value = '';
                      if (file) void addPhoto(file);
                    }}
                  />
                  <Button
                    type="button"
                    size="sm"
                    variant="secondary"
                    loading={uploading}
                    aria-label={__('Add a photo')}
                    onClick={() => photoInput.current?.click()}
                  >
                    <Camera />
                  </Button>
                  <input
                    ref={slipInput}
                    type="file"
                    accept="image/*"
                    capture="environment"
                    className="sr-only"
                    tabIndex={-1}
                    aria-hidden
                    onChange={(e) => {
                      const file = e.target.files?.[0];
                      e.target.value = '';
                      if (file) void addSlip(file);
                    }}
                  />
                  <Button
                    type="button"
                    size="sm"
                    variant="secondary"
                    loading={uploading}
                    aria-label={__('Add a till slip as an expense')}
                    onClick={() => slipInput.current?.click()}
                  >
                    <Receipt />
                  </Button>
                  {canSpeak && (
                    <Button
                      type="button"
                      size="sm"
                      variant={recording ? 'danger' : 'secondary'}
                      aria-pressed={recording}
                      disabled={busy || hearing}
                      onClick={() => void speak()}
                    >
                      {recording ? <Square /> : <Mic />} {recording ? __('Stop') : __('Speak')}
                    </Button>
                  )}
                  <Button type="submit" size="sm" loading={busy}>
                    {__('Ask')}
                  </Button>
                </span>
              </div>
            </form>
          </div>
        </SheetContent>
      </Sheet>
    </>
  );
}

/**
 * Sprint 84: the house rules WURK AI keeps to ("we never discount on Saturdays") — seen by everyone who uses Ask WURK,
 * changed by people who may. Also added by saying "remember that…".
 */
function HouseRules({ base }: { base: string }) {
  const [rules, setRules] = useState<{ id: string; rule: string }[] | null>(null);
  const [canChange, setCanChange] = useState(false);
  const [rule, setRule] = useState('');
  const [problem, setProblem] = useState<string | null>(null);
  const load = () =>
    void call<{ rules: { id: string; rule: string }[]; can_change: boolean }>(`${base}/rules`).then(
      ({ ok, data }) => {
        if (!ok) return;
        setRules(data.rules);
        setCanChange(data.can_change);
      },
    );
  const send = async (method: 'POST' | 'DELETE', url: string, body?: unknown) => {
    const { ok, data } = await call<{ rules?: { id: string; rule: string }[]; message?: string }>(
      url,
      body,
      method,
    );
    if (ok && data.rules) {
      setRules(data.rules);
      setProblem(null);
      setRule('');
    } else setProblem(data.message ?? __('Couldn’t save that. Please try again.'));
  };
  return (
    <details
      className="border-border rounded-lg border p-3"
      onToggle={(e) => {
        if (e.currentTarget.open && rules === null) load();
      }}
    >
      <summary className="cursor-pointer font-semibold">{__('House rules WURK keeps to')}</summary>
      <div className="mt-2 grid gap-2">
        {rules !== null && rules.length === 0 && (
          <p className="text-fg-muted">
            {__('None yet. Say “remember that we never discount on Saturdays”, or add one here.')}
          </p>
        )}
        <ul className="grid gap-1">
          {rules?.map((r) => (
            <li key={r.id} className="flex items-start justify-between gap-2">
              <span>{r.rule}</span>
              {canChange && (
                <Button
                  size="sm"
                  variant="ghost"
                  aria-label={`${__('Remove')}: ${r.rule}`}
                  onClick={() => void send('DELETE', `${base}/rules/${r.id}`, {})}
                >
                  {__('Remove')}
                </Button>
              )}
            </li>
          ))}
        </ul>
        {canChange && (
          <form
            className="flex gap-2"
            onSubmit={(e) => {
              e.preventDefault();
              void send('POST', `${base}/rules`, { rule });
            }}
          >
            <Textarea
              aria-label={__('A new house rule')}
              rows={1}
              maxLength={200}
              placeholder={__('e.g. We never discount on Saturdays')}
              value={rule}
              onChange={(e) => setRule(e.target.value)}
            />
            <Button type="submit" size="sm" disabled={rule.trim().length < 4}>
              {__('Add')}
            </Button>
          </form>
        )}
        {problem && (
          <p role="alert" className="text-danger-11">
            {problem}
          </p>
        )}
      </div>
    </details>
  );
}
