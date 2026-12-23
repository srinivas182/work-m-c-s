import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { Field } from '@/design-system/components/field';
import { PageHeader } from '@/design-system/components/feedback';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import { Timeline } from '@/components/page-kit/Timeline';
import AppShell from '@/layouts/AppShell';
import { rand } from '@/lib/money';
import { __ } from '@/i18n';

interface Data {
  id: string;
  title: string;
  stage: string;
  value_cents: number | null;
  source: string;
  assigned_to: string | null;
  follow_up: string | null;
  closed: boolean;
  contact: { id: string; name: string; phone: string | null; email: string | null } | null;
}
const selectClass = 'border-border bg-bg h-10 w-full rounded-md border px-3 text-sm';
const EVENT: Record<string, string> = {
  created: 'Opened',
  moved: 'Moved to',
  assigned: 'Assigned to',
  follow_up: 'Follow-up',
  note: 'Note',
  enquiry: 'Got in touch again', // 118.2
  lost_reason: 'Why it didn’t go ahead', // 118.3
};
const SOURCE: Record<string, string> = {
  manual: 'Added by hand',
  form: 'Website form',
  chat: 'Chat',
  quote: 'Quote request',
  whatsapp: 'WhatsApp',
  call: 'Phone call',
};

export default function Lead({
  lead: l,
  stages,
  team,
  history,
  canManage,
}: {
  lead: Data;
  stages: { id: string; name: string; kind: string }[];
  team: { id: string; name: string }[];
  history: {
    event: string;
    detail: string | null;
    by: string | null;
    at: string;
    at_iso?: string;
  }[];
  canManage: boolean;
}) {
  const base = window.location.pathname.replace(/\/$/, '');
  const leads = base.replace(/\/[^/]+$/, '');
  const contacts = leads.replace(/\/leads$/, '/contacts');
  const [followUp, setFollowUp] = useState(l.follow_up ?? '');
  const [note, setNote] = useState('');
  const post = (path: string, data: Record<string, string | null>) =>
    router.post(`${base}/${path}`, data, { preserveScroll: true });
  // 126.2: where the lead is, how long it's been open, and when to follow up — at a glance.
  const [now] = useState(() => Date.now());
  const opened = history.length > 0 ? history[history.length - 1]?.at_iso : undefined;
  const days = opened
    ? Math.max(0, Math.floor((now - new Date(opened).getTime()) / 86_400_000))
    : null;
  const due = l.follow_up ? new Date(l.follow_up) : null;
  const overdue = due !== null && !l.closed && due.getTime() < now;
  const stageAt = stages.findIndex((s) => s.id === l.stage);
  const digits = (l.contact?.phone ?? '').replace(/\D/g, '');
  return (
    <AppShell title={l.title}>
      <Head title={l.title} />
      <div className="grid max-w-5xl gap-6">
        <PageHeader
          title={l.title}
          description={`${SOURCE[l.source] ?? l.source}${l.value_cents != null ? ` · ${rand(l.value_cents)}` : ''}`}
          actions={l.closed ? <Badge tone="neutral">{__('Closed')}</Badge> : undefined}
        />
        <p>
          <Link href={leads} className="underline">
            {__('← All leads')}
          </Link>
        </p>
        <KeyNumbers
          items={[
            { label: __('Worth'), value: l.value_cents != null ? rand(l.value_cents) : '—' },
            { label: __('Stage'), value: stages[stageAt]?.name ?? '—' },
            {
              label: __('Open for'),
              value: days === null ? '—' : days === 1 ? __('1 day') : __(':n days', { n: days }),
            },
            {
              label: __('Follow up'),
              value: due
                ? due.toLocaleDateString('en-ZA', { day: 'numeric', month: 'short' })
                : __('Not set'),
              hint: overdue ? __('Overdue') : undefined,
              tone: overdue ? 'danger' : undefined,
            },
          ]}
        />
        {stages.length > 1 && (
          <ol aria-label={__('Stages')} className="flex flex-wrap gap-1.5 text-sm">
            {stages.map((s, i) => (
              <li
                key={s.id}
                aria-current={i === stageAt ? 'step' : undefined}
                className={`rounded-full border px-3 py-1 ${
                  i === stageAt
                    ? 'border-brand-9 bg-brand-9 font-medium text-white'
                    : i < stageAt
                      ? 'border-brand-6 bg-brand-3 text-brand-11'
                      : 'border-border text-fg-muted'
                }`}
              >
                {s.name}
              </li>
            ))}
          </ol>
        )}
        {l.contact && (
          <Card>
            <CardContent className="flex flex-wrap items-center justify-between gap-3 pt-6">
              <p className="text-sm">
                <Link className="font-medium underline" href={`${contacts}/${l.contact.id}`}>
                  {l.contact.name}
                </Link>
                <span className="text-fg-muted">
                  {[l.contact.phone, l.contact.email].filter(Boolean).map((x) => ` · ${x}`)}
                </span>
              </p>
              <span className="flex flex-wrap gap-2">
                {digits && (
                  <Button size="sm" variant="secondary" asChild>
                    <a href={`https://wa.me/${digits}`} target="_blank" rel="noreferrer">
                      {__('WhatsApp')}
                    </a>
                  </Button>
                )}
                {l.contact.phone && (
                  <Button size="sm" variant="secondary" asChild>
                    <a href={`tel:${l.contact.phone}`}>{__('Call')}</a>
                  </Button>
                )}
                {l.contact.email && (
                  <Button size="sm" variant="secondary" asChild>
                    <a href={`mailto:${l.contact.email}`}>{__('Email')}</a>
                  </Button>
                )}
              </span>
            </CardContent>
          </Card>
        )}
        <div className="grid items-start gap-6 lg:grid-cols-2">
          {canManage && (
            <Card>
              <CardHeader>
                <CardTitle>{__('Follow up')}</CardTitle>
              </CardHeader>
              <CardContent className="grid gap-4 sm:grid-cols-2">
                <Field label={__('Stage')}>
                  <select
                    className={selectClass}
                    value={l.stage}
                    onChange={(e) => post('move', { stage: e.target.value })}
                  >
                    {stages.map((s) => (
                      <option key={s.id} value={s.id}>
                        {s.name}
                      </option>
                    ))}
                  </select>
                </Field>
                <Field label={__('Assigned to')}>
                  <select
                    className={selectClass}
                    value={l.assigned_to ?? ''}
                    onChange={(e) => post('assign', { member: e.target.value || null })}
                  >
                    <option value="">{__('No one')}</option>
                    {team.map((m) => (
                      <option key={m.id} value={m.id}>
                        {m.name}
                      </option>
                    ))}
                  </select>
                </Field>
                <form
                  aria-label={__('Follow-up date')}
                  className="flex flex-wrap items-end gap-2 sm:col-span-2"
                  onSubmit={(e) => {
                    e.preventDefault();
                    post('follow-up', { at: followUp || null });
                  }}
                >
                  <Field label={__('Follow up on')}>
                    <input
                      type="datetime-local"
                      className={selectClass}
                      value={followUp}
                      onChange={(e) => setFollowUp(e.target.value)}
                    />
                  </Field>
                  <Button type="submit" variant="secondary">
                    {__('Save follow-up')}
                  </Button>
                </form>
                <form
                  aria-label={__('Add a note')}
                  className="grid gap-2 sm:col-span-2"
                  onSubmit={(e) => {
                    e.preventDefault();
                    if (note.trim())
                      router.post(
                        `${base}/note`,
                        { text: note },
                        { preserveScroll: true, onSuccess: () => setNote('') },
                      );
                  }}
                >
                  <Field label={__('Note')}>
                    <textarea
                      className="border-border bg-bg min-h-20 rounded-md border p-2 text-sm"
                      value={note}
                      onChange={(e) => setNote(e.target.value)}
                    />
                  </Field>
                  <Button type="submit" variant="secondary" className="justify-self-start">
                    {__('Add note')}
                  </Button>
                </form>
              </CardContent>
            </Card>
          )}
          <Card>
            <CardHeader>
              <CardTitle>{__('History')}</CardTitle>
            </CardHeader>
            <CardContent>
              <Timeline
                label={__('History')}
                emptyText={__('Nothing yet.')}
                items={history.map((h, k) => ({
                  id: k,
                  at: h.at_iso ?? h.at,
                  title: `${__(EVENT[h.event] ?? h.event)}${h.detail ? ` ${h.detail}` : ''}`,
                  detail: h.by,
                  tone:
                    h.event === 'note'
                      ? 'neutral'
                      : h.event === 'lost_reason'
                        ? 'danger'
                        : h.event === 'follow_up'
                          ? 'warning'
                          : 'brand',
                }))}
              />
            </CardContent>
          </Card>
        </div>
      </div>
    </AppShell>
  );
}
