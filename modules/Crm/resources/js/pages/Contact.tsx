import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { PageHeader } from '@/design-system/components/feedback';
import { BarChart } from '@/components/charts';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import { Timeline } from '@/components/page-kit/Timeline';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';
import { rand } from '@/lib/money';

/** Sprint 118.4: the customer at a glance. */
interface Summary {
  since: string | null;
  visits: number;
  orders: number;
  spent_cents: number;
  lead: { id: string; title: string; stage: string } | null;
  whatsapp: string | null;
  book: string | null;
}

interface Data {
  id: string;
  name: string;
  phone: string | null;
  email: string | null;
  tags: string[];
  notes: string | null;
  /** Sprint 89: day and month only. */
  birth_month: number | null;
  birth_day: number | null;
  consent: { at: string; source: string | null } | null;
}

const MONTHS = [
  'January',
  'February',
  'March',
  'April',
  'May',
  'June',
  'July',
  'August',
  'September',
  'October',
  'November',
  'December',
];
const selectClass = 'border-border bg-bg h-10 rounded-md border px-2 text-sm';

const TONE: Record<string, 'brand' | 'success' | 'warning' | 'neutral'> = {
  booking: 'brand',
  class: 'brand',
  order: 'success',
  sale: 'success',
  form: 'warning',
  chat: 'neutral',
};

const KIND: Record<string, string> = {
  booking: 'Booking',
  order: 'Order',
  class: 'Class',
  form: 'Form',
  chat: 'Chat',
  sale: 'Sale',
};

export default function Contact({
  contact: c,
  history,
  merged,
  canManage,
  summary,
}: {
  contact: Data;
  history: { type: string; summary: string; branch: string | null; at: string; at_iso?: string }[];
  merged: { id: string; name: string }[];
  canManage: boolean;
  summary?: Summary;
}) {
  const base = window.location.pathname.replace(/\/$/, '');
  const list = base.replace(/\/[^/]+$/, '');
  const [editing, setEditing] = useState(false);
  const [kind, setKind] = useState('');
  const kinds = [...new Set(history.map((h) => h.type))];
  const visits = history.filter((h) => ['booking', 'class', 'order'].includes(h.type));
  const lastVisit = visits[0]?.at ?? null;
  // The last 12 months, oldest first.
  const byMonth = Array.from({ length: 12 }, (_, i) => {
    const d = new Date();
    d.setDate(1);
    d.setMonth(d.getMonth() - (11 - i));
    const key = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
    return {
      label: d.toLocaleDateString('en-ZA', { month: 'short' }),
      value: visits.filter((h) => (h.at_iso ?? '').startsWith(key)).length,
    };
  });
  const [mergeQ, setMergeQ] = useState('');
  const [found, setFound] = useState<
    { id: string; name: string; phone: string | null; email: string | null }[] | null
  >(null);
  const lead = useForm({ contact: c.id, title: '', value: '' });
  const form = useForm({
    name: c.name,
    phone: c.phone ?? '',
    email: c.email ?? '',
    tags: c.tags.join(', '),
    notes: c.notes ?? '',
    birth_month: c.birth_month ? String(c.birth_month) : '',
    birth_day: c.birth_day ? String(c.birth_day) : '',
  });
  const find = async () => {
    const r = await fetch(`${list}/search?q=${encodeURIComponent(mergeQ)}`, {
      headers: { Accept: 'application/json' },
    }).catch(() => null);
    const body =
      r && r.ok
        ? ((await r.json()) as {
            contacts: { id: string; name: string; phone: string | null; email: string | null }[];
          })
        : { contacts: [] };
    setFound(body.contacts.filter((x) => x.id !== c.id));
  };
  return (
    <AppShell title={c.name}>
      <Head title={c.name} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          title={c.name}
          description={[c.phone, c.email].filter(Boolean).join(' · ') || 'No phone or email'}
        />
        <p>
          <Link href={list} className="underline">
            {__('← All customers')}
          </Link>
        </p>
        {summary && (
          <Card aria-label={__('At a glance')}>
            <CardContent className="grid gap-4 pt-6">
              <KeyNumbers
                items={[
                  { label: __('Customer since'), value: summary.since ?? '—' },
                  {
                    label: __('Visits'),
                    value: String(summary.visits),
                    hint: lastVisit ? __('last on :day', { day: lastVisit }) : undefined,
                  },
                  { label: __('Orders'), value: String(summary.orders) },
                  { label: __('Spent'), value: rand(summary.spent_cents) },
                ]}
              />
              {summary.lead && (
                <p className="text-sm">
                  {__('Open lead:')}{' '}
                  <Link
                    href={`${list.replace(/\/contacts$/, '')}/leads/${summary.lead.id}`}
                    className="font-medium underline"
                  >
                    {summary.lead.title}
                  </Link>{' '}
                  · {summary.lead.stage}
                </p>
              )}
              <div className="flex flex-wrap gap-2">
                {summary.whatsapp && (
                  <Button size="sm" variant="secondary" asChild>
                    <a href={summary.whatsapp} target="_blank" rel="noreferrer">
                      {__('WhatsApp')}
                    </a>
                  </Button>
                )}
                {c.phone && (
                  <Button size="sm" variant="secondary" asChild>
                    <a href={`tel:${c.phone}`}>{__('Call')}</a>
                  </Button>
                )}
                {c.email && (
                  <Button size="sm" variant="secondary" asChild>
                    <a href={`mailto:${c.email}`}>{__('Email')}</a>
                  </Button>
                )}
                {summary.book && (
                  <Button size="sm" variant="secondary" asChild>
                    <Link href={summary.book}>{__('Book them in')}</Link>
                  </Button>
                )}
              </div>
            </CardContent>
          </Card>
        )}
        {/* 126.2: what happened with this customer, newest first — with how often they come, month by month. */}
        <Card>
          <CardHeader>
            <CardTitle>{__('History')}</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-5">
            {byMonth.some((m) => m.value > 0) && (
              <BarChart
                title={__('Visits and orders, the last 12 months')}
                points={byMonth}
                format={(v) => String(v)}
              />
            )}
            {kinds.length > 1 && (
              <div role="group" aria-label={__('Show')} className="flex flex-wrap gap-1.5">
                {['', ...kinds].map((k) => (
                  <button
                    key={k || 'all'}
                    type="button"
                    aria-pressed={kind === k}
                    onClick={() => setKind(k)}
                    className={`rounded-full border px-3 py-1.5 text-sm font-medium ${
                      kind === k
                        ? 'border-brand-9 bg-brand-9 text-white'
                        : 'border-border bg-surface hover:border-border-strong'
                    }`}
                  >
                    {k === '' ? __('All') : __(KIND[k] ?? k)}
                  </button>
                ))}
              </div>
            )}
            <Timeline
              label={__('History')}
              emptyText={__(
                'Nothing yet. Bookings, orders, forms and chats with this customer appear here as they happen.',
              )}
              items={history
                .filter((h) => kind === '' || h.type === kind)
                .slice(0, 50)
                .map((h, k) => ({
                  id: k,
                  at: h.at_iso ?? h.at,
                  title: `${__(KIND[h.type] ?? h.type)} · ${h.summary}`,
                  detail: h.branch,
                  tone: TONE[h.type] ?? 'neutral',
                }))}
            />
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>{__('Details')}</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-3 text-sm">
            <p className="flex flex-wrap gap-1">
              {c.tags.length ? (
                c.tags.map((t) => (
                  <Badge key={t} tone="neutral">
                    {t}
                  </Badge>
                ))
              ) : (
                <span className="text-fg-muted">{__('No tags')}</span>
              )}
            </p>
            <p>
              {c.consent
                ? `Agreed to marketing on ${c.consent.at}${c.consent.source ? ` (${c.consent.source})` : ''}.`
                : 'Hasn’t agreed to marketing messages.'}
            </p>
            {c.birth_month && c.birth_day && (
              <p>
                {__('Birthday: :date', {
                  date: `${c.birth_day} ${__(MONTHS[c.birth_month - 1] ?? '')}`,
                })}
              </p>
            )}
            {c.notes && <p className="whitespace-pre-wrap">{c.notes}</p>}
            {canManage && !editing && (
              <Button
                variant="secondary"
                size="sm"
                className="justify-self-start"
                onClick={() => setEditing(true)}
              >
                {__('Edit')}
              </Button>
            )}
            {canManage && !editing && (
              <Button
                variant="ghost"
                size="sm"
                className="text-danger-11 justify-self-start"
                onClick={() => {
                  if (
                    window.confirm(
                      `Delete ${c.name}? You can restore them for 30 days; after that their details are erased.`,
                    )
                  )
                    router.delete(window.location.pathname);
                }}
              >
                {__('Delete customer')}
              </Button>
            )}
            {editing && (
              <form
                aria-label={__('Edit contact')}
                className="grid gap-3 sm:grid-cols-2"
                onSubmit={(e) => {
                  e.preventDefault();
                  form.transform((d) => ({
                    ...d,
                    birth_month: d.birth_month === '' ? null : Number(d.birth_month),
                    birth_day: d.birth_day === '' ? null : Number(d.birth_day),
                    tags: d.tags
                      .split(',')
                      .map((t) => t.trim())
                      .filter(Boolean),
                  }));
                  form.put(base, { preserveScroll: true, onSuccess: () => setEditing(false) });
                }}
              >
                <Field label={__('Name')} error={form.errors.name}>
                  <Input
                    value={form.data.name}
                    onChange={(e) => form.setData('name', e.target.value)}
                  />
                </Field>
                <Field label={__('Phone')} error={form.errors.phone}>
                  <Input
                    type="tel"
                    value={form.data.phone}
                    onChange={(e) => form.setData('phone', e.target.value)}
                  />
                </Field>
                <Field label={__('Email')} error={form.errors.email}>
                  <Input
                    type="email"
                    value={form.data.email}
                    onChange={(e) => form.setData('email', e.target.value)}
                  />
                </Field>
                <Field label={__('Tags (separated by commas)')}>
                  <Input
                    value={form.data.tags}
                    onChange={(e) => form.setData('tags', e.target.value)}
                  />
                </Field>
                <Field
                  label={__('Birthday (day and month)')}
                  error={form.errors.birth_day ?? form.errors.birth_month}
                >
                  <span className="flex gap-2">
                    <select
                      aria-label={__('Day')}
                      className={selectClass}
                      value={form.data.birth_day}
                      onChange={(e) => form.setData('birth_day', e.target.value)}
                    >
                      <option value="">{__('Day')}</option>
                      {Array.from({ length: 31 }, (_, i) => (
                        <option key={i + 1} value={String(i + 1)}>
                          {i + 1}
                        </option>
                      ))}
                    </select>
                    <select
                      aria-label={__('Month')}
                      className={selectClass}
                      value={form.data.birth_month}
                      onChange={(e) => form.setData('birth_month', e.target.value)}
                    >
                      <option value="">{__('Month')}</option>
                      {MONTHS.map((m, i) => (
                        <option key={m} value={String(i + 1)}>
                          {__(m)}
                        </option>
                      ))}
                    </select>
                  </span>
                </Field>
                <Field label={__('Notes')}>
                  <textarea
                    className="border-border bg-bg min-h-24 rounded-md border p-2 text-sm"
                    value={form.data.notes}
                    onChange={(e) => form.setData('notes', e.target.value)}
                  />
                </Field>
                <Button
                  type="submit"
                  className="self-end justify-self-start"
                  loading={form.processing}
                >
                  {__('Save contact')}
                </Button>
              </form>
            )}
          </CardContent>
        </Card>
        {canManage && (
          <Card>
            <CardHeader>
              <CardTitle>{__('New lead')}</CardTitle>
            </CardHeader>
            <CardContent>
              <form
                aria-label={__('New lead')}
                className="flex flex-wrap items-end gap-3"
                onSubmit={(e) => {
                  e.preventDefault();
                  lead.post(list.replace(/\/contacts$/, '/leads'), { preserveScroll: true });
                }}
              >
                <Field label={__('What it’s about')} error={lead.errors.title}>
                  <Input
                    value={lead.data.title}
                    onChange={(e) => lead.setData('title', e.target.value)}
                  />
                </Field>
                <Field label={__('Value (R, optional)')} error={lead.errors.value}>
                  <Input
                    type="number"
                    min={0}
                    step={0.01}
                    className="w-32"
                    value={lead.data.value}
                    onChange={(e) => lead.setData('value', e.target.value)}
                  />
                </Field>
                <Button type="submit" variant="secondary" loading={lead.processing}>
                  {__('Add lead')}
                </Button>
              </form>
            </CardContent>
          </Card>
        )}
        {canManage && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Same person?')}</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-3 text-sm">
              {merged.map((m) => (
                <p key={m.id} className="flex flex-wrap items-center gap-2">
                  {__('Merged in:')} {m.name}
                  <Button
                    size="sm"
                    variant="ghost"
                    aria-label={`Split ${m.name} out again`}
                    onClick={() =>
                      router.post(`${base}/split/${m.id}`, {}, { preserveScroll: true })
                    }
                  >
                    {__('Split')}
                  </Button>
                </p>
              ))}
              <form
                aria-label={__('Find a contact to merge')}
                className="flex flex-wrap items-end gap-3"
                onSubmit={(e) => {
                  e.preventDefault();
                  void find();
                }}
              >
                <Field label={__('Find a contact to merge in')}>
                  <Input value={mergeQ} onChange={(e) => setMergeQ(e.target.value)} />
                </Field>
                <Button type="submit" variant="secondary">
                  {__('Find')}
                </Button>
              </form>
              {found && (
                <ul aria-label={__('Contacts to merge')} className="grid gap-2">
                  {found.length === 0 && (
                    <li className="text-fg-muted">{__('No one else matches.')}</li>
                  )}
                  {found.map((f) => (
                    <li key={f.id} className="flex flex-wrap items-center gap-2">
                      {f.name} {[f.phone, f.email].filter(Boolean).join(' · ')}
                      <Button
                        size="sm"
                        variant="secondary"
                        aria-label={`Merge ${f.name} into ${c.name}`}
                        onClick={() => {
                          if (
                            window.confirm(
                              `Merge ${f.name} into ${c.name}? Their history moves here. You can split them again.`,
                            )
                          )
                            router.post(
                              `${base}/merge`,
                              { other: f.id },
                              { preserveScroll: true, onSuccess: () => setFound(null) },
                            );
                        }}
                      >
                        {__('Merge')}
                      </Button>
                    </li>
                  ))}
                </ul>
              )}
            </CardContent>
          </Card>
        )}
      </div>
    </AppShell>
  );
}
