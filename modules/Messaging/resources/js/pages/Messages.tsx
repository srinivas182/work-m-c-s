import { Head, router } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { Checkbox } from '@/design-system/components/choice';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { PageHeader } from '@/design-system/components/feedback';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Channel {
  channel: 'email' | 'sms';
  subject: string | null;
  text: string;
  own: boolean;
  preview: { subject: string | null; text: string };
}
interface Message {
  key: string;
  group: string;
  label: string;
  placeholders: string[];
  required: string[];
  sample: Record<string, string>;
  channels: Channel[];
  whatsapp: boolean;
  optional: boolean;
  enabled: boolean;
}

const fill = (text: string, sample: Record<string, string>) =>
  text.replace(/\{([a-z_]+)\}/g, (all, k: string) => sample[k] ?? all);
/** SMS parts: 160 characters for one, 153 each when split. */
export const smsParts = (length: number) => (length <= 160 ? 1 : Math.ceil(length / 153));

function ChannelEditor({ m, c, smsMax }: { m: Message; c: Channel; smsMax: number }) {
  const base = window.location.pathname.replace(/\/$/, '');
  const [subject, setSubject] = useState(c.subject ?? '');
  const [text, setText] = useState(c.text);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const box = useRef<HTMLTextAreaElement>(null);
  const id = `${m.key}-${c.channel}`.replace(/\./g, '-');
  const opts = {
    preserveScroll: true,
    onError: (e: Record<string, string>) => setErrors(e),
    onSuccess: () => setErrors({}),
  };
  const insert = (p: string) => {
    const el = box.current;
    const at = el?.selectionStart ?? text.length;
    setText(`${text.slice(0, at)}{${p}}${text.slice(el?.selectionEnd ?? at)}`);
    el?.focus();
  };
  const length = fill(text, m.sample).length;
  return (
    <section
      aria-label={`${m.label} — ${c.channel === 'email' ? 'Email' : 'SMS'}`}
      className="border-border grid gap-3 rounded-lg border p-3"
    >
      <div className="flex flex-wrap items-center gap-2 text-sm font-medium">
        {c.channel === 'email' ? 'Email' : 'SMS'}
        {c.own ? (
          <Badge tone="neutral">{__('Your wording')}</Badge>
        ) : (
          <Badge tone="neutral">{__('Standard wording')}</Badge>
        )}
      </div>
      {c.channel === 'email' && (
        <Field label={__('Subject')} error={errors.subject}>
          <Input
            id={`${id}-subject`}
            value={subject}
            maxLength={120}
            onChange={(e) => setSubject(e.target.value)}
          />
        </Field>
      )}
      <Field label={__('Message')} error={errors.text ?? errors.channel}>
        <textarea
          ref={box}
          id={`${id}-text`}
          className="border-border bg-bg min-h-24 rounded-md border p-2 text-sm"
          value={text}
          onChange={(e) => setText(e.target.value)}
        />
      </Field>
      <div
        className="flex flex-wrap items-center gap-2 text-sm"
        role="group"
        aria-label={__('Insert a placeholder')}
      >
        {m.placeholders.map((p) => (
          <button
            key={p}
            type="button"
            className="border-border rounded-full border px-2 py-0.5"
            onClick={() => insert(p)}
          >
            {`{${p}}`}
            {m.required.includes(p) ? ' (keep)' : ''}
          </button>
        ))}
      </div>
      {c.channel === 'sms' && (
        <p className="text-fg-muted text-sm" aria-live="polite">
          {__('About')} {length} {__('of')} {smsMax} {__('characters ·')} {smsParts(length)}{' '}
          {__('SMS')} {smsParts(length) === 1 ? 'part' : 'parts'}{' '}
          {__('per message (uses SMS credits)')}
        </p>
      )}
      <div className="bg-muted rounded-md p-3 text-sm">
        <p className="font-medium">{__('Preview')}</p>
        {c.channel === 'email' && (
          <p>
            {__('Subject:')} {fill(subject, m.sample)}
          </p>
        )}
        <p className="whitespace-pre-line">{fill(text, m.sample)}</p>
      </div>
      {errors.test && (
        <p role="alert" className="text-danger text-sm">
          {errors.test}
        </p>
      )}
      <div className="flex flex-wrap gap-2">
        <Button
          size="sm"
          onClick={() =>
            router.put(
              `${base}/${m.key}/${c.channel}`,
              { subject: c.channel === 'email' ? subject : null, text },
              opts,
            )
          }
        >
          {__('Save')}
        </Button>
        {c.own && (
          <Button
            size="sm"
            variant="ghost"
            onClick={() => router.delete(`${base}/${m.key}/${c.channel}`, opts)}
          >
            {__('Back to standard wording')}
          </Button>
        )}
        <Button
          size="sm"
          variant="secondary"
          onClick={() => router.post(`${base}/${m.key}/${c.channel}/test`, {}, opts)}
        >
          {c.channel === 'email' ? 'Send me a test email' : 'Send me a test SMS (uses credits)'}
        </Button>
      </div>
    </section>
  );
}

interface Reach {
  channel: 'email' | 'sms' | 'whatsapp';
  on: boolean;
  how: string;
  action: { label: string; url: string } | null;
}
const CHANNEL_NAME: Record<Reach['channel'], string> = {
  email: 'Email',
  sms: 'SMS',
  whatsapp: 'WhatsApp',
};

export default function Messages({
  messages,
  smsMax,
  channels = [],
}: {
  messages: Message[];
  smsMax: number;
  channels?: Reach[];
}) {
  const base = window.location.pathname.replace(/\/$/, '');
  const groups = [...new Set(messages.map((m) => m.group))];
  // 125.3: one group at a time (it was one page of every message, 12,000 pixels long).
  const [group, setGroup] = useState(groups[0] ?? '');
  return (
    <AppShell title={__('Messages to customers')}>
      <Head title={__('Messages to customers')} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          title={__('Messages to customers')}
          description={__(
            'What your customers receive. Reword emails and SMS in your own voice — the parts customers need (like the link to change a booking) stay. Saved wording is used straight away.',
          )}
        />
        {channels.length > 0 && (
          // Sprint 120.1: how messages reach customers, in plain words — and what to do when a way is off.
          <Card>
            <CardHeader>
              <CardTitle>{__('How your messages reach customers')}</CardTitle>
            </CardHeader>
            <CardContent>
              <ul className="divide-border grid divide-y">
                {channels.map((c) => (
                  <li
                    key={c.channel}
                    className="flex flex-wrap items-center gap-3 py-3 first:pt-0 last:pb-0"
                  >
                    <span className="w-24 font-medium">{__(CHANNEL_NAME[c.channel])}</span>
                    <Badge tone={c.on ? 'success' : 'neutral'}>
                      {c.on ? __('On') : __('Not yet')}
                    </Badge>
                    <span className="text-fg-muted min-w-0 flex-1 text-sm">{c.how}</span>
                    {c.action && (
                      <Button size="sm" variant="secondary" asChild>
                        <a href={c.action.url}>{c.action.label}</a>
                      </Button>
                    )}
                  </li>
                ))}
              </ul>
            </CardContent>
          </Card>
        )}
        <div role="tablist" aria-label={__('Which messages')} className="flex flex-wrap gap-2">
          {groups.map((g) => (
            <button
              key={g}
              type="button"
              role="tab"
              aria-selected={g === group}
              onClick={() => setGroup(g)}
              className={`focus-visible:outline-ring rounded-full border px-3 py-1.5 text-sm font-medium focus-visible:outline-2 ${g === group ? 'bg-primary text-primary-fg border-transparent' : 'border-border bg-surface hover:border-border-strong'}`}
            >
              {g}{' '}
              <span className="opacity-70">({messages.filter((m) => m.group === g).length})</span>
            </button>
          ))}
        </div>
        {groups
          .filter((g) => g === group)
          .map((g) => (
            <section key={g} aria-label={g} role="tabpanel" className="grid gap-4">
              <h2 className="text-lg font-semibold">{g}</h2>
              {messages
                .filter((m) => m.group === g)
                .map((m) => (
                  <Card key={m.key}>
                    <CardHeader>
                      <CardTitle className="flex flex-wrap items-center gap-2">
                        {m.label}
                        {m.optional &&
                          (m.enabled ? (
                            <Badge tone="success">{__('On')}</Badge>
                          ) : (
                            <Badge tone="neutral">{__('Off')}</Badge>
                          ))}
                      </CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                      {m.optional && (
                        <label className="flex items-center gap-2 text-sm">
                          <Checkbox
                            checked={m.enabled}
                            onCheckedChange={(on) =>
                              router.put(
                                `${base}/${m.key}`,
                                { enabled: on === true },
                                { preserveScroll: true },
                              )
                            }
                          />
                          {__('Send this message')}
                        </label>
                      )}
                      {m.channels.map((c) => (
                        <ChannelEditor key={c.channel} m={m} c={c} smsMax={smsMax} />
                      ))}
                      {m.whatsapp && (
                        <p className="text-fg-muted text-sm">
                          {__(
                            'WhatsApp uses wording approved by Meta for every WURK business, so it can’t be changed here.',
                          )}
                        </p>
                      )}
                    </CardContent>
                  </Card>
                ))}
            </section>
          ))}
      </div>
    </AppShell>
  );
}
