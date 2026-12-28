import { Head, Link, router, useForm } from '@inertiajs/react';
import { Archive, FileText, Inbox, Mail, MessageCircle, Phone, Zap } from 'lucide-react';
import { useEffect } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Switch } from '@/design-system/components/choice';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Enquiry {
  id: string;
  name: string;
  phone: string | null;
  email: string | null;
  service: string | null;
  message: string;
  status: 'new' | 'read' | 'archived';
  at: string;
  form: string;
  answers: { q: string; a: string }[];
  files: {
    id: string;
    name: string;
    size: number;
    status: 'pending' | 'clean' | 'infected' | 'removed';
  }[];
  contact_id: string | null;
  lead_id: string | null;
  quote_url: string | null;
}

const KIND: Record<string, string> = {
  quote: 'Quote request',
  enquiry: 'Enquiry',
  waiting_list: 'Waiting list',
  interest: 'Registration of interest',
};

interface FastReply {
  enabled: boolean;
  whatsapp: boolean;
  minutes: number;
  whatsappReady: boolean;
  speed: { minutes: number | null; withinHour: number; answered: number; waiting: number };
}

interface Props {
  view: 'open' | 'archived';
  enquiries: Enquiry[];
  newCount: number;
  notifyEmail: string;
  base: string;
  fastReply: FastReply;
  open: string | null;
}

/** 12 → "12 min", 135 → "2 h 15 min" */
const duration = (m: number) =>
  m < 60 ? __(':m min', { m }) : __(':h h :m min', { h: Math.floor(m / 60), m: m % 60 });

/** WhatsApp wants international digits only: 082… → 2782… */
const waNumber = (phone: string) => {
  const digits = phone.replace(/\D/g, '');
  return digits.startsWith('0') ? `27${digits.slice(1)}` : digits;
};

export default function Enquiries({
  view,
  enquiries,
  newCount,
  notifyEmail,
  base,
  fastReply,
  open,
}: Props) {
  const appBase = `/${window.location.pathname.split('/')[1] ?? ''}`; // the business's back office (/{handle})
  const form = useForm({ notify_email: notifyEmail });
  const setStatus = (e: Enquiry, status: Enquiry['status']) =>
    router.put(`${base}/${e.id}`, { status }, { preserveScroll: true });
  // Answering by phone, WhatsApp or email counts as answered (Sprint 138).
  const answered = (e: Enquiry) => {
    if (e.status === 'new') setStatus(e, 'read');
  };
  const fast = (next: Partial<Pick<FastReply, 'enabled' | 'whatsapp' | 'minutes'>>) =>
    router.put(
      `${base}/fast-reply`,
      {
        enabled: fastReply.enabled,
        whatsapp: fastReply.whatsapp,
        minutes: fastReply.minutes,
        ...next,
      },
      { preserveScroll: true },
    );
  useEffect(() => {
    if (open) document.getElementById(`enquiry-${open}`)?.scrollIntoView({ block: 'center' });
  }, [open]);
  const speed = fastReply.speed;

  return (
    <AppShell title={__('Enquiries')}>
      <Head title={__('Enquiries')} />
      <div className="grid max-w-4xl gap-8">
        <PageHeader
          title={__('Enquiries')}
          description={
            newCount > 0
              ? `${newCount} new request${newCount === 1 ? '' : 's'} from your website.`
              : 'Quote requests from your website arrive here.'
          }
          actions={
            <Button variant="secondary" asChild>
              <Link href={view === 'archived' ? base : `${base}?show=archived`}>
                {view === 'archived' ? 'Show open requests' : 'Show archived'}
              </Link>
            </Button>
          }
        />
        <Card>
          <CardContent className="flex flex-wrap items-center gap-x-6 gap-y-2 p-5">
            <Zap aria-hidden className="text-primary size-6" />
            <div className="grid">
              <span className="text-fg-muted text-xs font-medium">
                {__('Your average reply time (last 30 days)')}
              </span>
              <span className="text-2xl font-semibold tabular-nums">
                {speed.minutes === null ? '—' : duration(speed.minutes)}
              </span>
            </div>
            <p className="text-fg-muted max-w-md text-sm">
              {speed.answered > 0
                ? __(
                    ':n of :total answered within the hour. People who hear back fast are far more likely to book.',
                    {
                      n: speed.withinHour,
                      total: speed.answered,
                    },
                  )
                : __(
                    'Answer new requests quickly — people who hear back within the hour are far more likely to book.',
                  )}
            </p>
          </CardContent>
        </Card>
        {enquiries.length === 0 ? (
          <EmptyState
            icon={Inbox}
            title={view === 'archived' ? 'Nothing archived' : 'No requests yet'}
            description={__(
              'When a visitor sends your quote form, you’ll see it here — and by email if you set it below.',
            )}
          />
        ) : (
          <ul className="grid gap-4" aria-label={__('Enquiries')}>
            {enquiries.map((e) => (
              <li key={e.id} id={`enquiry-${e.id}`}>
                <Card className={open === e.id ? 'ring-primary ring-2' : undefined}>
                  <CardContent className="grid gap-3 p-5">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <span className="flex items-center gap-2 font-semibold">
                        {e.name}
                        {e.status === 'new' && <Badge tone="brand">{__('New')}</Badge>}
                      </span>
                      <span className="text-fg-muted text-sm">
                        {new Date(e.at).toLocaleString()}
                      </span>
                    </div>
                    <p className="text-fg-muted text-sm font-medium">
                      {KIND[e.form] ?? 'Enquiry'}
                      {e.service ? ` · ${e.service}` : ''}
                    </p>
                    {e.answers.length > 0 && (
                      <dl className="grid gap-1 text-sm sm:grid-cols-[auto_1fr] sm:gap-x-4">
                        {e.answers.map((a, k) => (
                          <div key={k} className="contents">
                            <dt className="font-medium">{a.q}</dt>
                            <dd>{a.a}</dd>
                          </div>
                        ))}
                      </dl>
                    )}
                    {e.message && <p className="whitespace-pre-line">{e.message}</p>}
                    {e.files.length > 0 && (
                      <ul aria-label={__('Files')} className="grid gap-1 text-sm">
                        {e.files.map((f) => (
                          <li key={f.id} className="flex flex-wrap gap-2">
                            {f.status === 'clean' ? (
                              <a
                                className="underline"
                                href={`${base}/${e.id}/files/${f.id}`}
                                download
                              >
                                {f.name}
                              </a>
                            ) : (
                              <span>{f.name}</span>
                            )}
                            <span className="text-fg-muted">
                              {f.status === 'pending'
                                ? 'Being checked'
                                : f.status === 'infected'
                                  ? 'Removed: it failed the malware check'
                                  : f.status === 'removed'
                                    ? 'Removed'
                                    : `${Math.max(1, Math.round(f.size / 1024))} KB`}
                            </span>
                          </li>
                        ))}
                      </ul>
                    )}
                    {(e.contact_id || e.lead_id) && (
                      <p className="flex flex-wrap gap-3 text-sm">
                        {e.contact_id && (
                          <a className="underline" href={`${appBase}/contacts/${e.contact_id}`}>
                            {__('Contact')}
                          </a>
                        )}
                        {e.lead_id && (
                          <a className="underline" href={`${appBase}/leads/${e.lead_id}`}>
                            {__('Lead')}
                          </a>
                        )}
                      </p>
                    )}
                    <div className="flex flex-wrap gap-2">
                      {e.phone && (
                        <>
                          <Button size="sm" variant="secondary" asChild>
                            <a href={`tel:${e.phone}`} onClick={() => answered(e)}>
                              <Phone /> {__('Call')}
                            </a>
                          </Button>
                          <Button size="sm" variant="secondary" asChild>
                            <a
                              href={`https://wa.me/${waNumber(e.phone)}`}
                              target="_blank"
                              rel="noopener"
                              onClick={() => answered(e)}
                            >
                              <MessageCircle /> {__('WhatsApp')}
                              <span className="sr-only"> {__('(opens in a new tab)')}</span>
                            </a>
                          </Button>
                        </>
                      )}
                      {e.email && (
                        <Button size="sm" variant="secondary" asChild>
                          <a href={`mailto:${e.email}`} onClick={() => answered(e)}>
                            <Mail /> {__('Email')}
                          </a>
                        </Button>
                      )}
                      {e.quote_url && (
                        <Button size="sm" asChild>
                          <a href={e.quote_url} onClick={() => answered(e)}>
                            <FileText /> {__('Send a quote')}
                          </a>
                        </Button>
                      )}
                      {e.status === 'new' && (
                        <Button size="sm" variant="ghost" onClick={() => setStatus(e, 'read')}>
                          {__('Mark as read')}
                        </Button>
                      )}
                      {e.status !== 'archived' ? (
                        <Button size="sm" variant="ghost" onClick={() => setStatus(e, 'archived')}>
                          <Archive /> {__('Archive')}
                        </Button>
                      ) : (
                        <Button size="sm" variant="ghost" onClick={() => setStatus(e, 'read')}>
                          {__('Move back to open')}
                        </Button>
                      )}
                    </div>
                  </CardContent>
                </Card>
              </li>
            ))}
          </ul>
        )}
        <Card>
          <CardHeader>
            <CardTitle>{__('Answer every request fast')}</CardTitle>
            <CardDescription>
              {__(
                'Your phone is told the moment a request arrives. These help you reply before they ask someone else.',
              )}
            </CardDescription>
          </CardHeader>
          <CardContent className="grid gap-5">
            <label className="flex items-start justify-between gap-4">
              <span className="grid gap-0.5">
                <span className="font-medium">{__('Instant “we got your message” reply')}</span>
                <span className="text-fg-muted text-sm">
                  {__('By email, the moment they send the form, with your opening hours. Free.')}
                </span>
              </span>
              <Switch checked={fastReply.enabled} onCheckedChange={(v) => fast({ enabled: v })} />
            </label>
            <label className="flex items-start justify-between gap-4">
              <span className="grid gap-0.5">
                <span className="font-medium">{__('Also reply on WhatsApp')}</span>
                <span className="text-fg-muted text-sm">
                  {fastReply.whatsappReady
                    ? __(
                        'Your approved follow-up message, sent to their phone. Uses WhatsApp credits.',
                      )
                    : __(
                        'Connect WhatsApp and get your follow-up message approved first (Settings → WhatsApp).',
                      )}
                </span>
              </span>
              <Switch
                checked={fastReply.whatsapp && fastReply.whatsappReady}
                disabled={!fastReply.whatsappReady || !fastReply.enabled}
                onCheckedChange={(v) => fast({ whatsapp: v })}
              />
            </label>
            <label className="flex flex-wrap items-center justify-between gap-3">
              <span className="font-medium">{__('Remind us if nobody has answered after')}</span>
              <select
                className="border-border bg-surface h-10 rounded-lg border px-3"
                value={fastReply.minutes}
                onChange={(ev) => fast({ minutes: Number(ev.target.value) })}
              >
                {[5, 15, 30, 60].map((m) => (
                  <option key={m} value={m}>
                    {duration(m)}
                  </option>
                ))}
              </select>
            </label>
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>{__('Email me new requests')}</CardTitle>
            <CardDescription>{__('Leave empty to turn email notifications off.')}</CardDescription>
          </CardHeader>
          <CardContent>
            <form
              onSubmit={(ev) => {
                ev.preventDefault();
                form.put(`${base}/settings`, { preserveScroll: true });
              }}
              className="flex flex-wrap items-end gap-3"
            >
              <Field
                label={__('Email address')}
                error={form.errors.notify_email}
                className="min-w-64 flex-1"
              >
                <Input
                  type="email"
                  value={form.data.notify_email}
                  onChange={(ev) => form.setData('notify_email', ev.target.value)}
                  autoComplete="email"
                />
              </Field>
              <Button type="submit" loading={form.processing}>
                {__('Save')}
              </Button>
            </form>
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}
