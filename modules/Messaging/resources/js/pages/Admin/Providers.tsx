import { Head, useForm } from '@inertiajs/react';
import { CheckCircle2, CircleAlert, Send } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { Field, Label } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { PageHeader } from '@/design-system/components/feedback';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/design-system/components/select';
import { Switch } from '@/design-system/components/choice';
import { toast } from '@/design-system/components/toast';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/design-system/components/table';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Driver {
  key: string;
  name: string;
  fields: Record<string, { label: string; secret: boolean }>;
  settings: Record<string, string>;
  /** Sprint 94: where to get the keys, step by step, and what to paste back into the provider. */
  guide: Guide | null;
}

interface Guide {
  link: string;
  link_label: string;
  steps: string[];
  paste: { label: string; value: string }[];
  note: string | null;
}

/** "How to get these keys" — shown on request, so the page stays short. */
function KeysGuide({ guide }: { guide: Guide }) {
  const [open, setOpen] = useState(false);
  const [copied, setCopied] = useState<string | null>(null);
  const copy = (value: string) => {
    void navigator.clipboard?.writeText(value).then(() => setCopied(value));
  };
  return (
    <div className="bg-sunken rounded-2xl p-4 text-sm">
      <Button
        type="button"
        size="sm"
        variant="ghost"
        aria-expanded={open}
        onClick={() => setOpen((o) => !o)}
      >
        {open ? __('Hide how to get these keys') : __('How to get these keys')}
      </Button>
      {open && (
        <div className="mt-3 grid gap-3">
          <p>
            <a
              href={guide.link}
              target="_blank"
              rel="noopener noreferrer"
              className="font-semibold underline underline-offset-4"
            >
              {guide.link_label} ↗
            </a>
          </p>
          <ol className="grid list-decimal gap-1.5 pl-5">
            {guide.steps.map((step) => (
              <li key={step}>{step}</li>
            ))}
          </ol>
          {guide.paste.length > 0 && (
            <div className="grid gap-2">
              <p className="font-semibold">{__('Paste into the provider')}</p>
              {guide.paste.map((p) => (
                <div key={p.label} className="grid gap-1">
                  <span className="text-fg-muted text-xs">{p.label}</span>
                  <div className="flex items-center gap-2">
                    <code className="bg-surface min-w-0 flex-1 rounded px-2 py-1 text-xs break-all">
                      {p.value}
                    </code>
                    {p.value.startsWith('http') && (
                      <Button type="button" size="sm" variant="ghost" onClick={() => copy(p.value)}>
                        {copied === p.value ? __('Copied') : __('Copy')}
                      </Button>
                    )}
                  </div>
                </div>
              ))}
            </div>
          )}
          {guide.paste.some((p) => p.value.includes('YOUR-WEBHOOK-TOKEN')) && (
            <p className="text-fg-muted">
              {__('Save a webhook token first: it replaces YOUR-WEBHOOK-TOKEN in these addresses.')}
            </p>
          )}
          {guide.note && <p className="text-fg-muted">{guide.note}</p>}
        </div>
      )}
    </div>
  );
}

interface Current {
  driver: string;
  active: boolean;
  settings: Record<string, string>;
  credentials: Record<string, { set: boolean; hint: string | null }>;
  last_test: { at: string; ok: boolean; message: string | null } | null;
}

interface Channel {
  channel: string;
  drivers: Driver[];
  current: Current | null;
}

const TITLES: Record<string, [string, string]> = {
  sms: [
    'SMS',
    'Sign-in codes when WhatsApp isn’t available, invitations by mobile, and business messages.',
  ],
  whatsapp: ['WhatsApp', 'Sign-in codes and business messages through approved templates.'],
  email: ['Email', 'Sign-in codes, invitations and receipts.'],
  'domains.cloudflare': [
    'Owners’ own domains',
    'Lets businesses show their website on a domain they own (Website → Your domain), with its own certificate.',
  ],
  'errors.sentry': [
    'Error tracking',
    'Server errors also go to Sentry, already masked by Watchtower (no personal data or keys). Optional.',
  ],
};

/** The name a provider goes by in the tabs (payments by their gateway, the rest by what they do). */
const NAMES: Record<string, string> = {
  ussd: 'USSD',
  voice: 'Voice calls',
  'ai.anthropic': 'AI · Anthropic',
  'ai.google': 'AI · Google',
  'ai.openai': 'AI · OpenAI',
  'meetings.google': 'Google Meet',
  'meetings.zoom': 'Zoom',
  'meetings.microsoft': 'Microsoft Teams',
  'google.business': 'Google Business Profile',
  'places.google': 'Google Places',
  'social.meta': 'Facebook & Instagram',
};
const channelTitle = (c: Channel) =>
  c.channel.startsWith('payments.')
    ? (c.drivers.find((d) => d.key === c.current?.driver)?.name ?? c.drivers[0]?.name ?? c.channel)
    : (TITLES[c.channel]?.[0] ??
      NAMES[c.channel] ??
      c.channel.replace(/[._]/g, ' ').replace(/^./, (x) => x.toUpperCase()));

function ChannelCard({ channel }: { channel: Channel }) {
  const initialDriver = channel.current?.driver ?? channel.drivers[0]?.key ?? '';
  const form = useForm({
    driver: initialDriver,
    credentials: {} as Record<string, string>,
    settings: (channel.current?.settings ?? {}) as Record<string, string>,
    active: channel.current?.active ?? false,
  });
  const test = useForm({ to: '' });
  // Message providers send a real test; the others (AI, Paystack, meetings) check the keys (19.6).
  const sends = ['sms', 'whatsapp', 'email'].includes(channel.channel);
  const driver = channel.drivers.find((d) => d.key === form.data.driver) ?? channel.drivers[0];
  const sameDriver = channel.current?.driver === form.data.driver;
  const [title, description] = channel.channel.startsWith('payments.')
    ? [driver?.name ?? channel.channel, 'Stored securely; used to collect WURK’s subscriptions.']
    : (TITLES[channel.channel] ?? [channel.channel, '']);

  const save = (e: FormEvent) => {
    e.preventDefault();
    // Sprint 112 (H-06): say what happened — a save that failed for a field not on screen looked like nothing at all.
    form.put(`/providers/${channel.channel}`, {
      preserveScroll: true,
      onSuccess: () => form.setData('credentials', {}),
      onError: (errors) => {
        const shown = Object.keys(errors).some(
          (k) => k.startsWith('credentials.') || k.startsWith('settings.'),
        );
        if (!shown) toast.error(Object.values(errors)[0] ?? __('Not saved — please try again.'));
      },
    });
  };

  if (!driver) return null;

  return (
    <Card>
      <CardHeader>
        <div className="flex items-start justify-between gap-3">
          <div>
            <CardTitle>{title}</CardTitle>
            <CardDescription>{description}</CardDescription>
          </div>
          {channel.current?.active ? (
            <Badge tone="success" dot>
              {__('On')}
            </Badge>
          ) : (
            <Badge>{__('Off')}</Badge>
          )}
        </div>
      </CardHeader>
      <CardContent className="grid gap-6">
        <form onSubmit={save} className="grid gap-5" noValidate>
          {channel.drivers.length > 1 && (
            <Field label={__('Provider')} className="sm:max-w-xs">
              {(control) => (
                <Select
                  value={form.data.driver}
                  onValueChange={(v) =>
                    form.setData((d) => ({ ...d, driver: v, credentials: {}, settings: {} }))
                  }
                >
                  <SelectTrigger {...control}>
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    {channel.drivers.map((d) => (
                      <SelectItem key={d.key} value={d.key}>
                        {d.name}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              )}
            </Field>
          )}
          {driver.guide && <KeysGuide guide={driver.guide} />}
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            {Object.entries(driver.fields).map(([key, f]) => {
              const saved = sameDriver ? channel.current?.credentials[key] : undefined;
              return (
                <Field
                  key={key}
                  label={f.label}
                  error={form.errors[`credentials.${key}` as keyof typeof form.errors]}
                  hint={
                    saved?.set
                      ? f.secret
                        ? `Saved (${saved.hint}) — leave blank to keep`
                        : undefined
                      : undefined
                  }
                >
                  <Input
                    type={f.secret ? 'password' : 'text'}
                    autoComplete="off"
                    value={
                      form.data.credentials[key] ?? (!f.secret && saved?.hint ? saved.hint : '')
                    }
                    onChange={(e) =>
                      form.setData('credentials', {
                        ...form.data.credentials,
                        [key]: e.target.value,
                      })
                    }
                  />
                </Field>
              );
            })}
            {Object.entries(driver.settings).map(([key, label]) => (
              <Field
                key={key}
                label={label}
                error={form.errors[`settings.${key}` as keyof typeof form.errors]}
              >
                <Input
                  value={form.data.settings[key] ?? ''}
                  onChange={(e) =>
                    form.setData('settings', { ...form.data.settings, [key]: e.target.value })
                  }
                />
              </Field>
            ))}
          </div>
          <div className="flex flex-wrap items-center justify-between gap-4">
            <div className="flex items-center gap-3">
              <Switch
                id={`active-${channel.channel}`}
                checked={form.data.active}
                onCheckedChange={(v) => form.setData('active', v)}
              />
              <Label htmlFor={`active-${channel.channel}`}>{__('Use this provider')}</Label>
            </div>
            <Button type="submit" loading={form.processing}>
              {__('Save')}
            </Button>
          </div>
        </form>
        {channel.current && (
          <form
            onSubmit={(e) => {
              e.preventDefault();
              test.post(`/providers/${channel.channel}/test`, { preserveScroll: true });
            }}
            className="border-border flex flex-col gap-3 border-t pt-5 sm:flex-row sm:items-end"
          >
            {sends && (
              <Field
                label={
                  channel.channel === 'email' ? 'Send a test to (email)' : 'Send a test to (mobile)'
                }
                className="sm:w-72"
              >
                <Input value={test.data.to} onChange={(e) => test.setData('to', e.target.value)} />
              </Field>
            )}
            <Button
              type="submit"
              variant="secondary"
              loading={test.processing}
              disabled={sends && !test.data.to}
            >
              <Send /> {sends ? 'Send test' : 'Test connection'}
            </Button>
            {channel.current.last_test && (
              <p
                className={`flex items-center gap-1.5 text-sm ${channel.current.last_test.ok ? 'text-success-11' : 'text-danger-11'}`}
              >
                {channel.current.last_test.ok ? (
                  <CheckCircle2 className="size-4" aria-hidden />
                ) : (
                  <CircleAlert className="size-4" aria-hidden />
                )}
                {channel.current.last_test.ok
                  ? sends
                    ? 'Last test sent'
                    : 'Connected'
                  : channel.current.last_test.message}
              </p>
            )}
          </form>
        )}
      </CardContent>
    </Card>
  );
}

interface Props {
  channels: Channel[];
  recent: {
    channel: string;
    driver: string;
    to_masked: string;
    purpose: string;
    status: string;
    error: string | null;
    at: string;
  }[];
}

export default function Providers({ channels, recent }: Props) {
  const messaging = channels.filter((c) => !c.channel.startsWith('payments.'));
  const payments = channels.filter((c) => c.channel.startsWith('payments.'));
  const [picked, setPicked] = useState(channels[0]?.channel ?? '');

  return (
    <AppShell title={__('Providers')}>
      <Head title={__('Providers')} />
      <div className="grid max-w-4xl gap-8">
        <PageHeader
          title={__('Providers')}
          description={__(
            'The services WURK uses to send messages and collect payments. Secrets are stored encrypted and never shown again.',
          )}
        />
        {/* 125.4: one provider at a time (the page was every provider's keys, 7,000 pixels long). */}
        <div role="tablist" aria-label={__('Which provider')} className="grid gap-3">
          {[
            [__('Messages'), messaging],
            [__('Payment gateways'), payments],
          ].map(([label, list]) => (
            <div key={String(label)} className="flex flex-wrap items-center gap-2">
              <span className="text-fg-muted w-36 text-sm font-medium">{String(label)}</span>
              {(list as Channel[]).map((c) => (
                <button
                  key={c.channel}
                  type="button"
                  role="tab"
                  aria-selected={c.channel === picked}
                  onClick={() => setPicked(c.channel)}
                  className={`focus-visible:outline-ring rounded-full border px-3 py-1.5 text-sm font-medium focus-visible:outline-2 ${c.channel === picked ? 'bg-primary text-primary-fg border-transparent' : 'border-border bg-surface hover:border-border-strong'}`}
                >
                  {channelTitle(c)}
                  {c.current?.active ? ' ✓' : ''}
                </button>
              ))}
            </div>
          ))}
        </div>
        {channels
          .filter((c) => c.channel === picked)
          .map((c) => (
            <div key={c.channel} role="tabpanel" aria-label={channelTitle(c)}>
              <ChannelCard channel={c} />
            </div>
          ))}
        {recent.length > 0 && (
          <Table label={__('Recent platform messages')}>
            <TableHeader>
              <TableRow>
                <TableHead>{__('When')}</TableHead>
                <TableHead>{__('Channel')}</TableHead>
                <TableHead>{__('To')}</TableHead>
                <TableHead>{__('Purpose')}</TableHead>
                <TableHead>{__('Status')}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {recent.map((r, i) => (
                <TableRow key={i}>
                  <TableCell className="text-fg-muted">{new Date(r.at).toLocaleString()}</TableCell>
                  <TableCell>
                    {r.channel} · {r.driver}
                  </TableCell>
                  <TableCell className="font-mono text-xs">{r.to_masked}</TableCell>
                  <TableCell>{r.purpose.replace(/_/g, ' ')}</TableCell>
                  <TableCell>
                    <Badge
                      tone={
                        r.status === 'failed'
                          ? 'danger'
                          : r.status === 'delivered'
                            ? 'success'
                            : 'neutral'
                      }
                      title={r.error ?? undefined}
                    >
                      {r.status}
                    </Badge>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        )}
      </div>
    </AppShell>
  );
}
