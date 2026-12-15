import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { MessageCircle, Sparkles } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input, Textarea } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface ChatRow {
  id: string;
  name: string;
  phone: string | null;
  email: string | null;
  message: string | null;
  transcript: { from: 'visitor' | 'bot'; text: string }[];
  status: 'new' | 'read' | 'archived';
  at: string;
  contact_id: string | null;
  lead_id: string | null;
}

/** An AI assistant conversation with a customer (19.4b). */
interface Conversation {
  id: string;
  name: string | null;
  phone: string | null;
  email: string | null;
  status: 'ai' | 'waiting' | 'person' | 'closed';
  outcome: 'answered' | 'booked' | 'ordered' | 'handed_over' | null;
  at: string;
  replies: number;
  contact_id: string | null;
  /** 'whatsapp' for WhatsApp conversations (21.2); web chats otherwise. */
  channel?: string;
  /** WhatsApp: free-form replies are allowed until 24 hours after the customer's last message. */
  window_open?: boolean | null;
  window_ends?: string | null;
  lines: {
    from: 'customer' | 'assistant' | 'person';
    text: string;
    delivery?: 'sent' | 'delivered' | 'read' | 'failed' | null;
    error?: string | null;
    file?: { url: string; name: string; kind: string } | { blocked: string } | null;
    /** A voice note (21.4): its words are `text`. */
    voice?: {
      seconds: number | null;
      unclear: boolean;
      language: string | null;
      transcribed: boolean;
    } | null;
  }[];
}
type Show = 'open' | 'archived' | 'ai' | 'whatsapp';

const DELIVERY: Record<string, string> = {
  sent: 'Sent',
  delivered: 'Delivered',
  read: 'Read',
  failed: 'Not delivered',
};
const BLOCKED: Record<string, string> = {
  infected: 'A file that failed the virus check (not kept)',
  too_large: 'A file too large to keep',
  unavailable: 'A file WhatsApp no longer has',
  expired: 'The recording was deleted after 30 days; its words are kept',
};

const OUTCOME: Record<string, [string, 'success' | 'info' | 'warning' | 'neutral']> = {
  booked: ['Booked', 'success'],
  ordered: ['Ordered', 'success'],
  handed_over: ['Passed to you', 'warning'],
  answered: ['Answered', 'neutral'],
};
const STATUS: Record<Conversation['status'], string> = {
  ai: 'The assistant is answering',
  waiting: 'Waiting for you',
  person: 'You have this chat',
  closed: 'Closed',
};

export default function Chats({
  chats,
  show,
  assistant = false,
  whatsapp = false,
  conversations = [],
}: {
  chats: ChatRow[];
  show: Show;
  assistant?: boolean;
  whatsapp?: boolean;
  conversations?: Conversation[];
}) {
  const base = window.location.pathname.replace(/\/$/, '');
  const appBase = `/${window.location.pathname.split('/')[1] ?? ''}`;
  const status = (c: ChatRow, to: ChatRow['status']) =>
    router.put(`${base}/${c.id}`, { status: to }, { preserveScroll: true });
  return (
    <AppShell title={__('Chat inbox')}>
      <Head title={__('Chat inbox')} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          title={__('Chat inbox')}
          description={__(
            'People who asked, in your website chat, for you to get back to them — with the conversation.',
          )}
        />
        <nav aria-label={__('Which chats')} className="flex flex-wrap gap-4 text-sm">
          {(
            [
              ['open', 'Asked for a person', base],
              ...(whatsapp ? [['whatsapp', 'WhatsApp', `${base}?show=whatsapp`] as const] : []),
              ...(assistant
                ? [['ai', 'AI assistant conversations', `${base}?show=ai`] as const]
                : []),
              ['archived', 'Archived', `${base}?show=archived`],
            ] as const
          ).map(([key, label, href]) => (
            <Link
              key={key}
              href={href}
              className={show === key ? 'font-semibold' : 'underline'}
              aria-current={show === key ? 'page' : undefined}
            >
              {label}
            </Link>
          ))}
        </nav>
        {show === 'ai' || show === 'whatsapp' ? (
          conversations.length === 0 ? (
            <EmptyState
              icon={MessageCircle}
              title={__('No conversations yet')}
              description={
                show === 'whatsapp'
                  ? 'When customers message your WhatsApp number, the conversations appear here.'
                  : 'When customers chat with your AI assistant, the conversations appear here.'
              }
            />
          ) : (
            <ul
              aria-label={
                show === 'whatsapp' ? 'WhatsApp conversations' : 'AI assistant conversations'
              }
              className="grid gap-4"
            >
              {conversations.map((c) => (
                <ConversationItem key={c.id} c={c} base={base} appBase={appBase} />
              ))}
            </ul>
          )
        ) : chats.length === 0 ? (
          <EmptyState
            icon={MessageCircle}
            title={__('No chats yet')}
            description={__(
              'When someone in your website chat asks for a person, it appears here.',
            )}
          />
        ) : (
          <ul aria-label={__('Chats')} className="grid gap-4">
            {chats.map((c) => (
              <li key={c.id} className="border-border grid gap-3 rounded-lg border p-4">
                <div className="flex flex-wrap items-center gap-2">
                  <strong>{c.name}</strong>
                  {c.status === 'new' && <Badge tone="warning">{__('New')}</Badge>}
                  <span className="text-fg-muted text-sm">{c.at}</span>
                </div>
                <p className="text-sm">{[c.phone, c.email].filter(Boolean).join(' · ')}</p>
                {c.message && <p className="whitespace-pre-line">{c.message}</p>}
                <ol
                  aria-label={`Conversation with ${c.name}`}
                  className="bg-muted grid gap-1 rounded-md p-3 text-sm"
                >
                  {c.transcript.map((l, k) => (
                    <li key={k}>
                      <strong>{l.from === 'visitor' ? c.name : 'Chat'}:</strong> {l.text}
                    </li>
                  ))}
                </ol>
                <div className="flex flex-wrap gap-3 text-sm">
                  {c.contact_id && (
                    <a className="underline" href={`${appBase}/contacts/${c.contact_id}`}>
                      {__('Contact')}
                    </a>
                  )}
                  {c.lead_id && (
                    <a className="underline" href={`${appBase}/leads/${c.lead_id}`}>
                      {__('Lead')}
                    </a>
                  )}
                  {c.status === 'new' && (
                    <Button size="sm" variant="ghost" onClick={() => status(c, 'read')}>
                      {__('Mark as read')}
                    </Button>
                  )}
                  {c.status !== 'archived' ? (
                    <Button size="sm" variant="ghost" onClick={() => status(c, 'archived')}>
                      {__('Archive')}
                    </Button>
                  ) : (
                    <Button size="sm" variant="ghost" onClick={() => status(c, 'read')}>
                      {__('Restore')}
                    </Button>
                  )}
                </div>
              </li>
            ))}
          </ul>
        )}
      </div>
    </AppShell>
  );
}

function ConversationItem({
  c,
  base,
  appBase,
}: {
  c: Conversation;
  base: string;
  appBase: string;
}) {
  const [teaching, setTeaching] = useState(false);
  const lastQuestion = [...c.lines].reverse().find((l) => l.from === 'customer')?.text ?? '';
  const teach = useForm({
    keywords: lastQuestion
      .toLowerCase()
      .replace(/[^\p{L}\p{N}\s]+/gu, ' ')
      .split(/\s+/)
      .filter((w) => w.length > 3)
      .slice(0, 6)
      .join(', '),
    answer: '',
  });
  const act = (action: 'take_over' | 'hand_back' | 'close') =>
    router.put(`${base}/ai/${c.id}`, { action }, { preserveScroll: true });
  const who = c.name ?? 'A visitor';
  const outcome = c.outcome ? OUTCOME[c.outcome] : undefined;
  return (
    <li className="border-border grid gap-3 rounded-lg border p-4">
      <div className="flex flex-wrap items-center gap-2">
        <strong>{who}</strong>
        {outcome && <Badge tone={outcome[1]}>{outcome[0]}</Badge>}
        <span className="text-fg-muted text-sm">
          {STATUS[c.status]} · {c.at}
        </span>
      </div>
      {(c.phone || c.email) && (
        <p className="text-sm">{[c.phone, c.email].filter(Boolean).join(' · ')}</p>
      )}
      <ol
        aria-label={`Conversation with ${who}`}
        className="bg-muted grid gap-1 rounded-md p-3 text-sm"
      >
        {c.lines.map((l, k) => (
          <li key={k} className="whitespace-pre-line">
            <strong>
              {l.from === 'customer' ? who : l.from === 'assistant' ? 'Assistant' : 'You'}:
            </strong>{' '}
            {l.voice ? <VoiceNote line={l} /> : l.text}
            {l.file && 'url' in l.file && l.file.kind !== 'audio' && (
              <>
                {' '}
                <a className="underline" href={l.file.url}>
                  {__('Download')} {l.file.kind === 'image' ? 'photo' : l.file.kind}
                  <span className="sr-only">: {l.file.name}</span>
                </a>
              </>
            )}
            {l.file && 'blocked' in l.file && (
              <span className="text-fg-muted">
                {' '}
                ({BLOCKED[l.file.blocked] ?? 'A file not kept'})
              </span>
            )}
            {l.delivery && (
              <span
                className={l.delivery === 'failed' ? 'text-danger-11' : 'text-fg-muted'}
                title={l.error ?? undefined}
              >
                {' '}
                · {DELIVERY[l.delivery]}
                {l.delivery === 'failed' && l.error ? `: ${l.error}` : ''}
              </span>
            )}
          </li>
        ))}
      </ol>
      <div className="flex flex-wrap gap-3 text-sm">
        {c.contact_id && (
          <a className="underline" href={`${appBase}/contacts/${c.contact_id}`}>
            {__('Contact')}
          </a>
        )}
        {c.channel === 'whatsapp' && <Badge tone="info">{__('WhatsApp')}</Badge>}
        {c.status === 'ai' || c.status === 'waiting' ? (
          <Button size="sm" variant="secondary" onClick={() => act('take_over')}>
            {__('Take over')}
          </Button>
        ) : c.status === 'person' ? (
          <Button size="sm" variant="ghost" onClick={() => act('hand_back')}>
            {__('Hand back to the assistant')}
          </Button>
        ) : null}
        {c.status !== 'closed' && (
          <Button size="sm" variant="ghost" onClick={() => act('close')}>
            {__('Close')}
          </Button>
        )}
        <Button
          size="sm"
          variant="ghost"
          aria-expanded={teaching}
          onClick={() => setTeaching(!teaching)}
        >
          {__('Teach it')}
        </Button>
      </div>
      {c.channel === 'whatsapp' && c.status !== 'closed' && <WhatsAppReply c={c} base={base} />}
      {teaching && (
        <form
          aria-label={`Teach the assistant an answer, from the chat with ${who}`}
          className="border-border grid gap-3 rounded-md border p-3"
          onSubmit={(e) => {
            e.preventDefault();
            teach.post(`${base}/ai/${c.id}/teach`, {
              preserveScroll: true,
              onSuccess: () => setTeaching(false),
            });
          }}
        >
          <p className="text-fg-muted text-sm">
            {__(
              'Your answer is added to your chat’s answers (Website → Chat settings). The assistant uses it from now on.',
            )}
          </p>
          <Field
            label={__('Words people use when they ask this')}
            hint={__('Separate with commas.')}
            error={teach.errors.keywords}
          >
            <Input
              value={teach.data.keywords}
              onChange={(e) => teach.setData('keywords', e.target.value)}
            />
          </Field>
          <Field label={__('Your answer')} error={teach.errors.answer}>
            <Textarea
              rows={3}
              maxLength={600}
              value={teach.data.answer}
              onChange={(e) => teach.setData('answer', e.target.value)}
            />
          </Field>
          <Button type="submit" size="sm" className="justify-self-start" loading={teach.processing}>
            {__('Save the answer')}
          </Button>
        </form>
      )}
    </li>
  );
}

/** A customer's voice note (21.4): its words (when WURK AI could make them out) and a player. */
function VoiceNote({ line }: { line: Conversation['lines'][number] }) {
  const v = line.voice;
  if (!v) return null;
  const length = v.seconds
    ? ` · ${Math.floor(v.seconds / 60)}:${String(v.seconds % 60).padStart(2, '0')}`
    : '';
  return (
    <span className="inline-grid gap-1 align-top">
      <span>
        <Badge tone={v.unclear ? 'warning' : 'neutral'}>
          {__('Voice note')}
          {length}
          {v.language ? ` · ${v.language}` : ''}
          {v.unclear ? ' · words may be wrong' : ''}
        </Badge>{' '}
        {v.transcribed ? line.text.replace(/^\[Voice note, unclear\] /, '') : line.text}
      </span>
      {line.file && 'url' in line.file && (
        <audio controls preload="none" src={line.file.url} className="h-8 max-w-xs">
          <a href={line.file.url}>{__('Download the voice note')}</a>
        </audio>
      )}
    </span>
  );
}

/** Reply on WhatsApp from Chats (21.2): text, a photo or a PDF, inside WhatsApp's 24-hour window. */
function WhatsAppReply({ c, base }: { c: Conversation; base: string }) {
  const form = useForm<{ text: string; file: File | null }>({ text: '', file: null });
  const page = usePage<{ follow_up?: boolean; reply_credits?: string | null }>().props;
  const followUp = page.follow_up === true;
  const cost = page.reply_credits
    ? ` Each message uses ${page.reply_credits} credit${page.reply_credits === '1' ? '' : 's'}.`
    : '';
  const nudge = useForm<{ text: string }>({ text: '' });
  const [suggesting, setSuggesting] = useState(false);
  const [suggestError, setSuggestError] = useState<string | null>(null);
  const suggest = async () => {
    setSuggesting(true);
    setSuggestError(null);
    const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
    const res = await fetch(`${base}/ai/${c.id}/suggest`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(m?.[1] ?? '') },
    }).catch(() => null);
    const data = ((await res?.json().catch(() => ({}))) ?? {}) as {
      text?: string;
      message?: string;
    };
    setSuggesting(false);
    if (res?.ok && data.text) form.setData('text', data.text);
    else setSuggestError(data.message ?? __('Couldn’t suggest a reply just now.'));
  };
  if (!c.window_open) {
    return (
      <div className="grid gap-2">
        <p className="text-fg-muted text-sm">
          {__('More than 24 hours since')} {c.name ?? 'the customer'}{' '}
          {__('last wrote, so WhatsApp only allows an approved message.')}{' '}
          {followUp
            ? `Send your follow-up: when they reply, you can write freely again.${cost}`
            : `Your follow-up message is waiting for Meta’s approval (Settings → WhatsApp)${c.phone ? '. Or call ' + c.phone : ''}.`}
        </p>
        {followUp && (
          <div className="flex flex-wrap items-center gap-3">
            <Button
              size="sm"
              variant="secondary"
              loading={nudge.processing}
              onClick={() => nudge.post(`${base}/ai/${c.id}/follow-up`, { preserveScroll: true })}
            >
              {__('Send follow-up')}
            </Button>
            {nudge.errors.text && (
              <p role="alert" className="text-danger-11 text-sm">
                {nudge.errors.text}
              </p>
            )}
          </div>
        )}
      </div>
    );
  }
  return (
    <form
      aria-label={`Reply to ${c.name ?? 'the customer'} on WhatsApp`}
      className="grid gap-2"
      onSubmit={(e) => {
        e.preventDefault();
        form.post(`${base}/ai/${c.id}/reply`, {
          preserveScroll: true,
          forceFormData: true,
          onSuccess: () => form.reset(),
        });
      }}
    >
      <Field
        label={__('Your reply')}
        hint={
          c.window_ends
            ? `You can reply freely until ${c.window_ends}.${cost}`
            : cost.trim() || undefined
        }
        error={form.errors.text ?? form.errors.file}
      >
        <Textarea
          rows={2}
          maxLength={4096}
          value={form.data.text}
          onChange={(e) => form.setData('text', e.target.value)}
        />
      </Field>
      <div className="flex flex-wrap items-center gap-3">
        <Input
          type="file"
          accept="image/jpeg,image/png,application/pdf"
          aria-label={__('Attach a photo or PDF')}
          className="max-w-xs"
          onChange={(e) => form.setData('file', e.target.files?.[0] ?? null)}
        />
        <Button type="submit" size="sm" loading={form.processing}>
          {__('Send on WhatsApp')}
        </Button>
        {/* Sprint 81: WURK AI drafts it from your own facts; you check, change and send. */}
        <Button
          type="button"
          size="sm"
          variant="secondary"
          loading={suggesting}
          onClick={() => void suggest()}
        >
          <Sparkles /> {__('Suggest a reply')}
        </Button>
      </div>
      {suggestError && (
        <p role="alert" className="text-danger-11 text-sm">
          {suggestError}
        </p>
      )}
    </form>
  );
}
