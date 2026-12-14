// The website chat: an accessible dialog with the business's answers, matched on the visitor's device. Nothing typed
// is sent anywhere until the visitor asks for a person — unless the business has switched on the AI receptionist
// (Sprint 19.3), when typed messages go to it and the visitor is told so. Whenever the receptionist isn't available
// (off, out of credits, over its cap, WURK AI down, offline), the on-device answers carry on.

type Link = { kind: string; href: string } | null;
type Config = {
  greeting: string;
  fallback: string;
  buttons: { label: string; answer: string; link: Link }[];
  keywords: { words: string[]; answer: string; link: Link }[];
  reply: string;
  ai?: {
    greeting: string;
    notice: string;
    /** Sprint 75: "Which language?" first; each in its own words. */
    languages?: { code: string; name: string }[];
    /** Sprint 75: tap the mic and speak. */
    voice?: boolean;
  } | null;
  /** "Talk to someone" opens this page instead of the hand-off form (WURK's own chat: the contact page, 19.5b). */
  handoff_url?: string;
};
/** Where the chat talks to: a business's website (the default), or WURK's sales assistant on wurk.co.za (19.5b). */
export type Endpoints = { config: string; message: string; voice?: string };
const BUSINESS: Endpoints = { config: '/chat', message: '/chat/message', voice: '/chat/voice' };
let endpoints: Endpoints = BUSINESS;
type Line = { from: 'visitor' | 'bot'; text: string };
/** A booking, class, table or cart the receptionist made: shown under its reply with one action (pay, check out, change). */
export type Card = {
  type?: string;
  service?: string;
  when?: string;
  price?: string | null;
  deposit?: string | null;
  action?: { label: string; url: string };
};
type Saved = {
  conversation: string | null;
  lines: (Line & { cards?: Card[] })[];
  /** Sprint 75: the language the visitor chose. */
  language?: string | null;
};
/** Free times, services, classes or products to tap (Sprint 75; WhatsApp shows the same as buttons). */
type Choice = { title: string; description: string };
type Reply = {
  conversation: string;
  mode: 'ai' | 'person' | 'rules';
  reply: string | null;
  cards: Card[];
  choices?: Choice[];
};
type Heard = { text: string; language?: string | null; unclear: boolean; message: string | null };

const SAVED = 'wurk-chat';
const VISITOR = 'wurk-chat-visitor';

/** This browser's random key for its AI conversations (never personal data); kept for the visit if storage is blocked. */
let memoryVisitor: string | null = null;
export function visitorKey(): string {
  try {
    const known = localStorage.getItem(VISITOR);
    if (known && /^[A-Za-z0-9_-]{16,64}$/.test(known)) return known;
  } catch {
    /* storage blocked */
  }
  if (!memoryVisitor) {
    const bytes = new Uint8Array(24);
    crypto.getRandomValues(bytes);
    memoryVisitor = Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
  }
  try {
    localStorage.setItem(VISITOR, memoryVisitor);
  } catch {
    /* storage blocked: this visit only */
  }
  return memoryVisitor;
}

/** The AI conversation survives moving between pages of the site (this tab only). */
function load(): Saved {
  try {
    const raw = JSON.parse(sessionStorage.getItem(SAVED) ?? 'null') as Saved | null;
    if (raw && Array.isArray(raw.lines))
      return {
        conversation: raw.conversation ?? null,
        lines: raw.lines.slice(-60),
        language: typeof raw.language === 'string' ? raw.language : null,
      };
  } catch {
    /* storage blocked or junk */
  }
  return { conversation: null, lines: [], language: null };
}
function save(saved: Saved): void {
  try {
    sessionStorage.setItem(SAVED, JSON.stringify({ ...saved, lines: saved.lines.slice(-60) }));
  } catch {
    /* storage blocked: the chat lasts this page only */
  }
}

/** Only links the receptionist's own tools make (https, or this site): never javascript: or the like. */
function safeUrl(url: string): string | null {
  try {
    const u = new URL(url, location.href);
    return u.protocol === 'https:' || u.origin === location.origin ? u.href : null;
  } catch {
    return null;
  }
}

/** The best keyword answer for what someone typed (most matching words; phrases count), or null. */
export function matchAnswer(
  typed: string,
  keywords: Config['keywords'],
): Config['keywords'][number] | null {
  const text = ` ${typed
    .toLowerCase()
    .replace(/[^\p{L}\p{N}\s]+/gu, ' ')
    .replace(/\s+/g, ' ')
    .trim()} `;
  let best: Config['keywords'][number] | null = null;
  let bestScore = 0;
  for (const k of keywords) {
    const score = k.words.filter((w) => w !== '' && text.includes(` ${w.toLowerCase()} `)).length;
    if (score > bestScore) {
      best = k;
      bestScore = score;
    }
  }
  return best;
}

const LINK_TEXT: Record<string, string> = {
  page: 'Open the page',
  call: 'Call now',
  whatsapp: 'Open WhatsApp',
  map: 'Open the map',
  email: 'Send an email',
};

let panel: HTMLElement | null = null;

/** A voice on this device for the chat's language (en-ZA, af-ZA, zu-ZA…), or none: then read-aloud isn't offered. */
function voiceFor(code: string): SpeechSynthesisVoice | null {
  if (typeof window.speechSynthesis === 'undefined') return null;
  const voices = window.speechSynthesis.getVoices();
  const mine = voices.filter((v) => v.lang.toLowerCase().split(/[-_]/)[0] === code);
  return mine.find((v) => /za$/i.test(v.lang)) ?? mine[0] ?? null;
}

export async function openChat(
  opener: HTMLButtonElement,
  where: Endpoints = BUSINESS,
): Promise<void> {
  if (panel) {
    show(opener);
    return;
  }
  if (loading) return loading; // a second click while it first loads
  loading = firstOpen(opener, where).finally(() => {
    loading = null;
  });
  return loading;
}

let loading: Promise<void> | null = null;

/** Sprint 107: put a question in the box, ready to send (e.g. from "Ask about this product"). */
export function prefill(text: string): void {
  const input = panel?.querySelector<HTMLInputElement>('input[data-first]');
  if (!input || text === '') return;
  input.value = text;
  input.focus();
}

async function firstOpen(opener: HTMLButtonElement, where: Endpoints): Promise<void> {
  endpoints = where;
  const r = await fetch(endpoints.config, { headers: { Accept: 'application/json' } }).catch(
    () => null,
  );
  if (!r || !r.ok) return;
  const config = (await r.json()) as Config;
  panel = build(config, opener);
  document.body.append(panel);
  show(opener);
}

function el<K extends keyof HTMLElementTagNameMap>(
  tag: K,
  attrs: Record<string, string> = {},
  ...children: (Node | string)[]
): HTMLElementTagNameMap[K] {
  const node = document.createElement(tag);
  for (const [k, v] of Object.entries(attrs)) node.setAttribute(k, v);
  node.append(...children);
  return node;
}

function show(opener: HTMLButtonElement): void {
  if (!panel) return;
  panel.hidden = false;
  opener.setAttribute('aria-expanded', 'true');
  panel.querySelector<HTMLElement>('[data-first]')?.focus();
}

function build(c: Config, opener: HTMLButtonElement): HTMLElement {
  const transcript: Line[] = [{ from: 'bot', text: c.greeting }];
  const phone =
    typeof window.matchMedia === 'function' && window.matchMedia('(max-width: 640px)').matches;
  const box = el('div', {
    role: 'dialog',
    'aria-modal': 'true',
    'aria-labelledby': 'wurk-chat-title',
    style: phone
      ? 'position:fixed;inset:0;z-index:60;background:#fff;color:#111;display:flex;flex-direction:column'
      : 'position:fixed;right:16px;bottom:16px;z-index:60;width:min(380px,calc(100vw - 32px));max-height:min(600px,calc(100vh - 32px));background:#fff;color:#111;border-radius:16px;box-shadow:0 12px 40px rgba(0,0,0,.3);display:flex;flex-direction:column;overflow:hidden',
  });
  const close = el(
    'button',
    {
      type: 'button',
      'aria-label': 'Close the chat',
      style:
        'border:0;background:none;font-size:1.5rem;line-height:1;cursor:pointer;padding:4px 8px;color:inherit',
    },
    '×',
  );
  const head = el(
    'div',
    {
      style:
        'display:flex;flex:none;align-items:center;justify-content:space-between;padding:12px 16px;background:#1f2937;color:#fff',
    },
    el('h2', { id: 'wurk-chat-title', style: 'margin:0;font-size:1rem' }, 'Chat with us'),
    close,
  );
  const headTools = el('div', { style: 'display:flex;align-items:center;margin-left:auto' });
  close.style.color = '#fff';
  // A live log (announced) holding a real list of messages — role="log" on the list itself would remove its list meaning.
  const messages = el('ol', { style: 'list-style:none;margin:0;padding:0;display:grid;gap:8px' });
  const log = el(
    'div',
    {
      role: 'log',
      'aria-live': 'polite',
      'aria-label': 'Conversation',
      tabindex: '0', // it scrolls, so keyboard users can reach and scroll it (WCAG 2.1.1)
      class: 'wurk-chat-log', // a slim scrollbar (Dec 2026), styled below
      style: 'padding:16px;overflow-y:auto;flex:1;min-height:0;overscroll-behavior:contain',
    },
    messages,
  );
  const saved = c.ai ? load() : null;
  const say = (line: Line, link: Link = null, cards: Card[] = []) => {
    transcript.push(line);
    if (saved) {
      saved.lines.push(cards.length ? { ...line, cards } : line);
      save(saved);
    }
    const bubble = el(
      'li',
      {
        style:
          line.from === 'bot'
            ? 'background:#f3f4f6;border-radius:12px;padding:8px 12px;white-space:pre-line;justify-self:start;max-width:90%'
            : 'background:#1f2937;color:#fff;border-radius:12px;padding:8px 12px;justify-self:end;max-width:90%',
      },
      line.text,
    );
    if (link) {
      const a = el(
        'a',
        { href: link.href, style: 'display:block;margin-top:6px;color:inherit;font-weight:600' },
        LINK_TEXT[link.kind] ?? 'Open',
      );
      if (link.kind === 'whatsapp' || link.kind === 'map') a.setAttribute('rel', 'noopener');
      bubble.append(a);
    }
    for (const card of cards) bubble.append(cardView(card));
    messages.append(bubble);
    log.scrollTop = log.scrollHeight;
  };
  const quick = el('div', {
    role: 'group',
    'aria-label': 'Quick questions',
    style: 'display:flex;flex-wrap:wrap;gap:8px;padding:0 16px 8px',
  });
  const pill =
    'border:1px solid #1f2937;background:#fff;color:#1f2937;border-radius:9999px;padding:6px 12px;cursor:pointer';
  const handoff = c.handoff_url
    ? el('a', { href: c.handoff_url, style: `${pill};text-decoration:none` }, 'Talk to someone')
    : el('button', { type: 'button', style: pill }, 'Talk to someone');
  for (const b of c.buttons) {
    const btn = el(
      'button',
      {
        type: 'button',
        style:
          'border:1px solid #d1d5db;background:#fff;color:#111;border-radius:9999px;padding:6px 12px;cursor:pointer',
      },
      b.label,
    );
    btn.addEventListener('click', () => {
      say({ from: 'visitor', text: b.label });
      say({ from: 'bot', text: b.answer }, b.link);
      void fetch('/chat/tap', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ label: b.label }),
      }).catch(() => null); // anonymous
    });
    quick.append(btn);
  }
  quick.append(handoff);
  const input = el('input', {
    type: 'text',
    maxlength: '300',
    'aria-label': 'Type your question',
    placeholder: 'Type your question…',
    autocomplete: 'off',
    // One rounded box with the mic and send inside it (Dec 2026); the box shows the focus ring.
    style:
      'flex:1;min-width:0;border:0;outline:none;background:transparent;padding:10px 4px 10px 14px;font:inherit;color:#111',
  });
  input.setAttribute('data-first', '');
  const send = el('button', {
    type: 'submit',
    'aria-label': 'Send',
    title: 'Send',
    style:
      'border:0;background:#1f2937;color:#fff;border-radius:9999px;width:36px;height:36px;flex:none;cursor:pointer;display:grid;place-items:center;margin:4px',
  });
  send.innerHTML =
    '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg>';
  const field = el(
    'div',
    {
      class: 'wurk-chat-field',
      style:
        'flex:1;display:flex;align-items:center;min-width:0;border:1px solid #d1d5db;border-radius:9999px;background:#fff',
    },
    input,
    send,
  );
  const ask = el(
    'form',
    {
      'aria-label': 'Ask a question',
      style: 'display:flex;flex:none;padding:8px 12px 14px;border-top:1px solid #f1f5f9',
    },
    field,
  );
  const onDevice = (typed: string) => {
    const hit = matchAnswer(typed, c.keywords); // on the visitor's device
    if (hit) say({ from: 'bot', text: hit.answer }, hit.link);
    else say({ from: 'bot', text: c.fallback });
  };
  // While the receptionist works (it may check the calendar): one polite announcement, not a ticking animation.
  const busy = el('p', {
    role: 'status',
    style: 'margin:0;padding:0 16px;font-size:.875rem;color:#4b5563;min-height:1.25em',
  });
  const choicesRow = el('div', {
    role: 'group',
    'aria-label': 'Choose one',
    tabindex: '0', // it scrolls when there are many times (Sprint 112), so keyboard users can reach it
    class: 'wurk-chat-log',
    // Sprint 112: twelve free times wrapped past the panel's bottom and couldn't be reached — the row now scrolls.
    style:
      'display:flex;flex-wrap:wrap;gap:8px;padding:0 16px 8px;flex-shrink:0;max-height:min(12rem,35vh);overflow-y:auto;overscroll-behavior:contain',
  });
  const showChoices = (choices: Choice[]) => {
    choicesRow.replaceChildren();
    for (const ch of choices.slice(0, 12)) {
      const label = ch.description ? `${ch.title} · ${ch.description}` : ch.title;
      const b = el(
        'button',
        {
          type: 'button',
          style:
            'border:1px solid #1f2937;background:#fff;color:#111;border-radius:12px;padding:8px 12px;cursor:pointer;text-align:left;min-height:44px',
        },
        label,
      );
      b.addEventListener('click', () =>
        sendText(ch.description ? `${ch.title} (${ch.description})` : ch.title),
      );
      choicesRow.append(b);
    }
  };
  const sendText = (typed: string) => {
    typed = typed.trim();
    if (!typed || send.disabled) return;
    input.value = '';
    choicesRow.replaceChildren();
    say({ from: 'visitor', text: typed });
    if (!saved) {
      onDevice(typed);
      return;
    }
    send.disabled = true;
    input.setAttribute('aria-busy', 'true');
    busy.textContent = 'The assistant is replying…';
    void fetch(endpoints.message, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({
        visitor: visitorKey(),
        message: typed.slice(0, 2000),
        conversation: saved.conversation,
        language: saved.language ?? null,
      }),
    })
      .then(async (r) => (r.ok ? ((await r.json()) as Reply) : null))
      .catch(() => null)
      .then((r) => {
        busy.textContent = '';
        send.disabled = false;
        input.removeAttribute('aria-busy');
        if (r) {
          saved.conversation = r.conversation;
          save(saved);
        }
        if (r && r.mode !== 'rules' && r.reply) {
          say({ from: 'bot', text: r.reply }, null, r.cards ?? []);
          showChoices(r.choices ?? []);
          speak(r.reply);
        } else onDevice(typed); // the receptionist isn't available: the business's own answers carry on
      });
  };
  ask.addEventListener('submit', (e) => {
    e.preventDefault();
    sendText(input.value);
  });

  // Sprint 75: read replies aloud, where this device has a voice for the chosen language.
  let aloud = false;
  const speak = (text: string) => {
    if (!aloud || typeof window.speechSynthesis === 'undefined') return;
    const u = new SpeechSynthesisUtterance(text);
    const v = voiceFor(saved?.language ?? 'en');
    if (v) {
      u.voice = v;
      u.lang = v.lang;
    }
    window.speechSynthesis.cancel();
    window.speechSynthesis.speak(u);
  };

  // Sprint 75: tap the mic, speak, and it's sent — or, if unclear, put in the box to check first.
  const canRecord =
    !!c.ai?.voice &&
    !!endpoints.voice &&
    typeof window.MediaRecorder !== 'undefined' &&
    !!navigator.mediaDevices?.getUserMedia;
  const mic = el('button', {
    type: 'button',
    'aria-label': 'Speak your question',
    'aria-pressed': 'false',
    title: 'Speak your question',
    style:
      'border:0;background:transparent;color:#4b5563;border-radius:9999px;width:36px;height:36px;flex:none;cursor:pointer;display:grid;place-items:center',
  });
  mic.innerHTML =
    '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10a7 7 0 0 0 14 0"/><path d="M12 17v4"/></svg>';
  let recorder: MediaRecorder | null = null;
  let stopTimer = 0;
  const stopRecording = () => {
    window.clearTimeout(stopTimer);
    if (recorder && recorder.state !== 'inactive') recorder.stop();
  };
  mic.addEventListener('click', async () => {
    if (recorder && recorder.state === 'recording') {
      stopRecording();
      return;
    }
    let stream: MediaStream;
    try {
      stream = await navigator.mediaDevices.getUserMedia({ audio: true });
    } catch {
      busy.textContent = 'Allow the microphone for this site to speak, or type your question.';
      return;
    }
    const type = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg'].find(
      (t) => MediaRecorder.isTypeSupported?.(t) ?? false,
    );
    const rec = new MediaRecorder(stream, type ? { mimeType: type } : undefined);
    recorder = rec;
    const parts: Blob[] = [];
    rec.addEventListener('dataavailable', (e) => {
      if (e.data.size) parts.push(e.data);
    });
    rec.addEventListener('stop', async () => {
      stream.getTracks().forEach((t) => t.stop());
      mic.setAttribute('aria-pressed', 'false');
      mic.setAttribute('aria-label', 'Speak your question');
      mic.style.background = 'transparent';
      mic.style.color = '#4b5563';
      const blob = new Blob(parts, { type: rec.mimeType || 'audio/webm' });
      if (blob.size < 1200) {
        busy.textContent = 'I didn’t catch that. Tap the mic and speak, then tap it again to send.';
        return;
      }
      busy.textContent = 'Listening to what you said…';
      const form = new FormData();
      form.append('visitor', visitorKey());
      form.append('type', blob.type);
      form.append('audio', blob, blob.type.includes('mp4') ? 'speech.m4a' : 'speech.webm');
      const heard = await fetch(endpoints.voice ?? '', {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: form,
      })
        .then(async (r) => (r.ok ? ((await r.json()) as Heard) : null))
        .catch(() => null);
      busy.textContent = '';
      if (!heard || !heard.text) {
        busy.textContent =
          heard?.message ?? 'Sorry, I couldn’t hear that. Please try again or type it.';
        return;
      }
      if (saved && !saved.language && heard.language) {
        saved.language = heard.language; // they spoke before choosing: carry on in what they spoke
        save(saved);
        setLanguageLabel();
      }
      if (heard.unclear) {
        input.value = heard.text;
        input.focus();
        busy.textContent = 'Check what I heard, then press Send.';
        return;
      }
      sendText(heard.text);
    });
    rec.start();
    mic.setAttribute('aria-pressed', 'true');
    mic.setAttribute('aria-label', 'Stop and send');
    mic.style.background = '#b91c1c';
    mic.style.color = '#fff';
    busy.textContent = 'Listening… tap the mic again when you’re done.';
    stopTimer = window.setTimeout(stopRecording, 60000); // a minute at most
  });
  if (canRecord) field.insertBefore(mic, send);

  // Sprint 75: "Which language would you like?" first, in each language's own words.
  const languages = c.ai?.languages ?? [];
  const langButton = el('button', {
    type: 'button',
    title: 'Change language',
    style:
      'border:1px solid rgba(255,255,255,.5);background:none;color:#fff;border-radius:9999px;padding:4px 10px;cursor:pointer;font-size:.8rem;margin-left:auto;margin-right:8px',
  });
  const setLanguageLabel = () => {
    const now = languages.find((l) => l.code === saved?.language);
    langButton.textContent = now ? now.name : 'Language';
    // The spoken name starts with the visible words (WCAG 2.5.3), then says what it does.
    langButton.setAttribute('aria-label', `${langButton.textContent}, change language`);
    langButton.hidden = languages.length < 2;
    const v = voiceFor(saved?.language ?? 'en');
    aloudButton.hidden = !v;
    if (!v && aloud) {
      aloud = false;
      aloudButton.setAttribute('aria-pressed', 'false');
    }
  };
  const aloudButton = el(
    'button',
    {
      type: 'button',
      'aria-pressed': 'false',
      'aria-label': 'Read replies aloud',
      title: 'Read replies aloud',
      style:
        'border:1px solid rgba(255,255,255,.5);background:none;color:#fff;border-radius:9999px;width:32px;height:32px;cursor:pointer;margin-right:8px',
    },
    '🔊',
  );
  aloudButton.addEventListener('click', () => {
    aloud = !aloud;
    aloudButton.setAttribute('aria-pressed', String(aloud));
    aloudButton.style.background = aloud ? 'rgba(255,255,255,.25)' : 'none';
    if (!aloud) window.speechSynthesis?.cancel();
  });
  const picker = el('div', {
    role: 'group',
    'aria-label': 'Choose your language',
    style: 'display:flex;flex-wrap:wrap;gap:8px;padding:0 16px 8px',
  });
  const choose = (code: string) => {
    if (!saved) return;
    const first = !saved.language;
    saved.language = code;
    save(saved);
    picker.remove();
    setLanguageLabel();
    if (first) say({ from: 'bot', text: c.ai?.greeting ?? c.greeting });
    input.focus();
  };
  const showPicker = () => {
    picker.replaceChildren();
    const browser = (navigator.language || 'en').toLowerCase().split('-')[0];
    const ordered = [
      ...languages.filter((l) => l.code === browser),
      ...languages.filter((l) => l.code !== browser),
    ];
    for (const l of ordered) {
      const b = el(
        'button',
        {
          type: 'button',
          lang: l.code,
          style: `${l.code === saved?.language ? 'background:#1f2937;color:#fff;' : 'background:#fff;color:#111;'}border:1px solid #1f2937;border-radius:9999px;padding:8px 14px;cursor:pointer;min-height:40px`,
        },
        l.name,
      );
      b.addEventListener('click', () => choose(l.code));
      picker.append(b);
    }
    box.insertBefore(picker, quick);
    (picker.firstElementChild as HTMLElement | null)?.focus();
  };
  langButton.addEventListener('click', () => (picker.isConnected ? picker.remove() : showPicker()));
  handoff.addEventListener('click', () => {
    if (c.handoff_url || box.querySelector('[data-handoff]')) return;
    // Sprint 107: the form goes in the conversation, which scrolls — below the box it squashed the messages and
    // pushed the header and question box out of the panel.
    const form = handoffForm(c, transcript, say);
    log.append(form);
    // Sprint 113 (Obs 1): the button did nothing a second time — it steps aside while the form is open.
    handoff.style.display = 'none';
    form.querySelector<HTMLInputElement>('input')?.focus();
    form.scrollIntoView?.({ block: 'nearest' });
  });
  const notice = c.ai
    ? el(
        'p',
        {
          style:
            'margin:0;padding:8px 16px;font-size:.75rem;background:#f9fafb;color:#374151;border-bottom:1px solid #e5e7eb',
        },
        c.ai.notice,
      )
    : null;
  if (saved && languages.length > 1) {
    headTools.append(langButton, aloudButton);
    head.insertBefore(headTools, close);
  }
  // A slim scrollbar that only darkens while in use, and the focus ring on the whole input box (Dec 2026).
  const look = el(
    'style',
    {},
    '.wurk-chat-log{scrollbar-width:thin;scrollbar-color:#d1d5db transparent}' +
      '.wurk-chat-log::-webkit-scrollbar{width:6px}' +
      '.wurk-chat-log::-webkit-scrollbar-track{background:transparent}' +
      '.wurk-chat-log::-webkit-scrollbar-thumb{background:#d1d5db;border-radius:9999px}' +
      '.wurk-chat-log::-webkit-scrollbar-thumb:hover{background:#9ca3af}' +
      '.wurk-chat-log::-webkit-scrollbar-button{display:none;height:0}' +
      '.wurk-chat-field:focus-within{border-color:#1f2937;box-shadow:0 0 0 3px rgba(31,41,55,.15)}' +
      '.wurk-chat-field button:focus-visible{outline:2px solid #1f2937;outline-offset:2px}',
  );
  box.append(look, head, ...(notice ? [notice] : []), log, busy, choicesRow, quick, ask);
  setLanguageLabel();
  const earlier = saved?.lines ?? [];
  if (saved) saved.lines = [];
  if (earlier.length) {
    for (const line of earlier) say({ from: line.from, text: line.text }, null, line.cards ?? []); // carried over from the last page
  } else if (saved && languages.length > 1 && !saved.language) {
    say({ from: 'bot', text: 'Hello! Which language would you like to chat in?' }); // 75: their language first
    showPicker();
  } else {
    say({ from: 'bot', text: c.ai?.greeting ?? c.greeting });
  }
  transcript.shift(); // the first line was recorded twice

  const hide = () => {
    box.hidden = true;
    opener.setAttribute('aria-expanded', 'false');
    opener.focus();
  };
  close.addEventListener('click', hide);
  // Sprint 111: coming back to the page (Back, or a restored tab) starts with the chat closed, not as it was left.
  window.addEventListener('pageshow', (e) => {
    if (e.persisted && !box.hidden) {
      box.hidden = true;
      opener.setAttribute('aria-expanded', 'false');
    }
  });
  // Escape closes the chat wherever focus is while it's open.
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !box.hidden) hide();
  });
  box.addEventListener('keydown', (e) => {
    if (e.key !== 'Tab') return; // keep focus inside the dialog
    const focusable = [
      ...box.querySelectorAll<HTMLElement>(
        'button, a[href], input, textarea, [tabindex]:not([tabindex="-1"])',
      ),
    ].filter((n) => !n.hidden && n.offsetParent !== null);
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (!first || !last) return;
    if (e.shiftKey && document.activeElement === first) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault();
      first.focus();
    }
  });
  return box;
}

/** A booking or cart card: what it is, when, the price, and one clear action. */
function cardView(card: Card): HTMLElement {
  const rows: [string, string | null | undefined][] = [
    ['What', card.service],
    ['When', card.when],
    ['Price', card.price],
    ['Deposit', card.deposit],
  ];
  const list = el('dl', {
    style: 'display:grid;grid-template-columns:auto 1fr;gap:2px 10px;margin:0',
  });
  for (const [label, value] of rows) {
    if (value)
      list.append(
        el('dt', { style: 'font-weight:600' }, label),
        el('dd', { style: 'margin:0' }, value),
      );
  }
  const box = el(
    'div',
    {
      'data-card': card.type ?? 'booking',
      style:
        'margin-top:8px;padding:10px;border:1px solid #d1d5db;border-radius:10px;background:#fff;color:#111;display:grid;gap:8px',
    },
    list,
  );
  const href = card.action ? safeUrl(card.action.url) : null;
  if (card.action && href) {
    box.append(
      el(
        'a',
        {
          href,
          target: '_blank',
          rel: 'noopener',
          style:
            'justify-self:start;background:#1f2937;color:#fff;border-radius:9999px;padding:6px 14px;font-weight:600;text-decoration:none',
        },
        card.action.label,
        el(
          'span',
          { style: 'position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)' },
          ' (opens in a new tab)',
        ),
      ),
    );
  }
  return box;
}

function handoffForm(c: Config, transcript: Line[], say: (l: Line) => void): HTMLFormElement {
  const id = (n: string) => `wurk-chat-${n}`;
  const field = (
    name: string,
    label: string,
    type = 'text',
    extra: Record<string, string> = {},
  ) => {
    const input =
      type === 'textarea'
        ? el('textarea', { id: id(name), name, rows: '2', maxlength: '1000', ...extra })
        : el('input', { id: id(name), name, type, ...extra });
    input.setAttribute(
      'style',
      'width:100%;box-sizing:border-box;border:1px solid #d1d5db;border-radius:8px;padding:6px 10px;font:inherit',
    );
    return el(
      'label',
      { for: id(name), style: 'display:grid;gap:4px;font-size:.875rem' },
      label,
      input,
    );
  };
  const status = el('p', { role: 'status', style: 'margin:0;font-size:.875rem' });
  const form = el(
    'form',
    {
      'data-handoff': '',
      'aria-label': 'Ask someone to get back to you',
      style: 'display:grid;gap:8px;margin-top:12px;padding:12px 0 0;border-top:1px solid #e5e7eb',
    },
    el('p', { style: 'margin:0;font-weight:600' }, 'Contact our team'),
    field('name', 'Your name', 'text', { required: '', maxlength: '80', autocomplete: 'name' }),
    field('phone', 'Phone', 'tel', { maxlength: '20', autocomplete: 'tel' }),
    field('email', 'Email', 'email', { maxlength: '120', autocomplete: 'email' }),
    field('message', 'Anything to add? (optional)', 'textarea'),
    el(
      'label',
      { style: 'display:flex;gap:8px;align-items:flex-start;font-size:.875rem' },
      el('input', { type: 'checkbox', name: 'consent', value: '1', required: '' }),
      'I agree to be contacted about this.',
    ),
    el(
      'label',
      { style: 'display:flex;gap:8px;align-items:flex-start;font-size:.875rem' },
      el('input', { type: 'checkbox', name: 'news', value: '1' }),
      'Send me news and offers (optional).',
    ),
    el(
      'div',
      { 'aria-hidden': 'true', style: 'position:absolute;left:-9999px' },
      el('input', { type: 'text', name: 'website', tabindex: '-1', autocomplete: 'off' }),
    ),
    el(
      'button',
      {
        type: 'submit',
        style:
          'border:0;background:#1f2937;color:#fff;border-radius:9999px;padding:8px 14px;cursor:pointer;justify-self:start',
      },
      'Send',
    ),
    status,
  );
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const data = new FormData(form);
    if (!String(data.get('phone') ?? '').trim() && !String(data.get('email') ?? '').trim()) {
      status.textContent = 'Give a phone number or an email so we can reply.';
      return;
    }
    status.textContent = 'Sending…';
    const body = { ...Object.fromEntries(data.entries()), transcript: transcript.slice(-30) };
    const r = await fetch('/chat/handoff', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify(body),
    }).catch(() => null);
    const json = r
      ? ((await r.json().catch(() => ({}))) as { reply?: string; message?: string })
      : {};
    if (!r || !r.ok) {
      status.textContent = json.message ?? 'That didn’t send — please try again.';
      return;
    }
    const back = form.closest('[role="dialog"]')?.querySelector<HTMLElement>('[data-first]');
    form.remove();
    back?.focus(); // the form had focus: keep it inside the chat
    say({
      from: 'bot',
      text: json.reply ?? `Thanks — ${c.reply.charAt(0).toLowerCase()}${c.reply.slice(1)}`,
    });
  });
  return form;
}
