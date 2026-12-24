import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { AlertTriangle, Plus, Wrench } from 'lucide-react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { EmptyState, PageHeader, StatCard } from '@/design-system/components/feedback';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';
import { MainAction } from '@/components/page-kit/MainAction';

interface Stage {
  key: string;
  label: string;
  tell: boolean;
}

interface JobRow {
  id: string;
  label: string;
  subject: string;
  customer: string;
  stage: string;
  assigned: string | null;
  quote: string;
  ready_by: string | null;
  late: boolean;
  find?: string;
}

interface FollowUp {
  id: string;
  label: string;
  customer: string;
  subject: string;
  declined: string[];
  total: string;
}

interface Props {
  stats: { on_time: number | null; approved: number | null; done: number } | null;
  followUps: FollowUp[];
  enabled: boolean;
  stages: Stage[];
  mine: boolean;
  canManage: boolean;
  late: number;
  jobs: JobRow[];
}

const base = () => '/' + window.location.pathname.split('/')[1] + '/jobs';

/** Jobs (Sprint 103): every job by stage — or "My jobs" for the team — late ones first to see. */
export default function Board({
  enabled,
  stages,
  mine,
  canManage,
  late,
  jobs,
  stats,
  followUps,
}: Props) {
  const pct = (n: number | null) => (n === null ? '—' : `${n}%`);
  // Sprint 108: find a job by number, registration, name or phone digits; narrow by person or by what needs attention.
  const [query, setQuery] = useState('');
  const [person, setPerson] = useState('');
  const [only, setOnly] = useState<'' | 'late' | 'waiting'>('');
  const people = [...new Set(jobs.map((j) => j.assigned).filter((a): a is string => !!a))].sort();
  const q = query.trim().toLowerCase();
  const shown = jobs.filter(
    (j) =>
      (q === '' || (j.find ?? `${j.label} ${j.subject} ${j.customer}`.toLowerCase()).includes(q)) &&
      (person === '' || (person === '-' ? !j.assigned : j.assigned === person)) &&
      (only === '' || (only === 'late' ? j.late : j.quote === 'sent')),
  );
  const nextOf = (stage: string) => {
    const i = stages.findIndex((s) => s.key === stage);
    return i >= 0 ? stages[i + 1] : undefined;
  };
  return (
    <AppShell title={mine ? __('My jobs') : __('Jobs')}>
      <Head title={mine ? __('My jobs') : __('Jobs')} />
      {canManage && <MainAction label={__('New job')} href={`${base()}/new`} />}
      <div className="grid gap-6">
        <PageHeader
          title={mine ? __('My jobs') : __('Jobs')}
          description={__(
            'Every job from request to collection. Customers follow theirs on a link and are told at the stages you choose.',
          )}
          actions={
            canManage ? (
              <div className="flex flex-wrap gap-2">
                <Button variant="secondary" asChild>
                  <Link href={`${base()}${mine ? '' : '?mine=1'}`}>
                    {mine ? __('All jobs') : __('My jobs')}
                  </Link>
                </Button>
                <Button asChild className="hidden md:inline-flex">
                  <Link href={`${base()}/new`}>
                    <Plus /> {__('New job')}
                  </Link>
                </Button>
              </div>
            ) : undefined
          }
        />
        {!enabled && canManage && jobs.length === 0 && (
          <p className="bg-warning-3 text-warning-11 rounded-lg p-3 text-sm">
            {__('Jobs are switched off for your business.')}{' '}
            <Link className="underline" href={`${base()}/settings`}>
              {__('Switch them on in Job settings.')}
            </Link>
          </p>
        )}
        {stats && (
          <div className="grid gap-4 sm:grid-cols-3">
            <StatCard
              label={__('Ready on time')}
              value={pct(stats.on_time)}
              hint={__('Last 30 days, jobs with a promised time')}
            />
            <StatCard
              label={__('Quotes approved')}
              value={pct(stats.approved)}
              hint={__('Last 30 days, fully or in part')}
            />
            <StatCard
              label={__('Jobs done')}
              value={String(stats.done)}
              hint={__('Last 30 days')}
            />
          </div>
        )}
        {late > 0 && (
          <p className="bg-danger-3 text-danger-11 flex items-center gap-2 rounded-lg p-3 text-sm font-medium">
            <AlertTriangle className="size-4" aria-hidden />
            {__(':n jobs are past the time you promised. Let the customers know.', {
              n: String(late),
            })}
          </p>
        )}
        {followUps.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Worth asking again')}</CardTitle>
              <p className="text-fg-muted text-sm">
                {__('Work these customers said “not now” to, a month or more ago.')}
              </p>
            </CardHeader>
            <CardContent>
              <ul className="divide-border grid divide-y">
                {followUps.map((f) => (
                  <li key={f.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                    <span>
                      <span className="font-medium">{f.customer}</span> · {f.subject}
                      <span className="text-fg-muted block text-sm">
                        {f.declined.join(', ')} · {f.total}
                      </span>
                    </span>
                    <Button
                      size="sm"
                      variant="secondary"
                      onClick={() =>
                        router.post(`${base()}/${f.id}/follow-up`, {}, { preserveScroll: true })
                      }
                    >
                      {__('Ask them')}
                    </Button>
                  </li>
                ))}
              </ul>
            </CardContent>
          </Card>
        )}
        {jobs.length > 0 && (
          <div
            className="flex flex-wrap items-end gap-3"
            role="search"
            aria-label={__('Find a job')}
          >
            <label className="grid gap-1 text-sm">
              <span className="font-medium">{__('Find')}</span>
              <input
                type="search"
                value={query}
                onChange={(e) => setQuery(e.target.value)}
                placeholder={__('Job number, registration, name or phone')}
                className="border-border bg-surface h-10 w-72 max-w-full rounded-lg border px-3"
              />
            </label>
            {canManage && !mine && people.length > 0 && (
              <label className="grid gap-1 text-sm">
                <span className="font-medium">{__('Person')}</span>
                <select
                  value={person}
                  onChange={(e) => setPerson(e.target.value)}
                  className="border-border bg-surface h-10 rounded-lg border px-3"
                >
                  <option value="">{__('Everyone')}</option>
                  <option value="-">{__('Nobody yet')}</option>
                  {people.map((p) => (
                    <option key={p} value={p}>
                      {p}
                    </option>
                  ))}
                </select>
              </label>
            )}
            <div className="flex gap-2" role="group" aria-label={__('Show')}>
              {(
                [
                  ['', __('All')],
                  ['late', __('Late')],
                  ['waiting', __('Waiting for the customer’s OK')],
                ] as const
              ).map(([key, label]) => (
                <Button
                  key={key}
                  size="sm"
                  variant={only === key ? 'primary' : 'secondary'}
                  aria-pressed={only === key}
                  onClick={() => setOnly(key)}
                >
                  {label}
                </Button>
              ))}
            </div>
          </div>
        )}
        {jobs.length === 0 ? (
          <EmptyState
            icon={Wrench}
            title={mine ? __('No jobs for you right now') : __('No jobs yet')}
            description={__(
              'Jobs come in from your website chat, WhatsApp and your team. Add one yourself with “New job”.',
            )}
          />
        ) : (
          <div className="-mx-4 overflow-x-auto px-4 pb-2">
            <div className="flex min-w-max gap-4">
              {stages.map((s) => {
                const here = shown.filter((j) => j.stage === s.key);
                return (
                  <section
                    key={s.key}
                    aria-label={s.label}
                    className="bg-surface-sunken w-72 shrink-0 rounded-xl p-3"
                  >
                    <h2 className="mb-3 flex items-center justify-between text-sm font-semibold">
                      {s.label}
                      <span className="text-fg-muted font-normal">{here.length}</span>
                    </h2>
                    <ul className="grid gap-2">
                      {here.map((j) => (
                        <li key={j.id}>
                          <Link
                            href={`${base()}/${j.id}`}
                            className={`bg-surface hover:border-border-strong block rounded-lg border p-3 text-sm ${
                              j.late
                                ? 'border-danger-7 border-l-danger-9 border-l-4'
                                : j.quote === 'sent'
                                  ? 'border-warning-7 border-l-warning-9 border-l-4'
                                  : 'border-border'
                            }`}
                          >
                            <span className="flex items-center justify-between gap-2">
                              <span className="font-semibold">{j.subject}</span>
                              <span className="text-fg-muted text-xs">{j.label}</span>
                            </span>
                            <span className="text-fg-muted block">{j.customer}</span>
                            <span className="mt-2 flex flex-wrap items-center gap-1.5">
                              {j.late && <Badge tone="danger">{__('Late')}</Badge>}
                              {j.quote === 'sent' && (
                                <Badge tone="warning">{__('Waiting for OK')}</Badge>
                              )}
                              {j.quote === 'approved' && (
                                <Badge tone="success">{__('Approved')}</Badge>
                              )}
                              {j.quote === 'partly' && (
                                <Badge tone="warning">{__('Partly approved')}</Badge>
                              )}
                              {j.ready_by && <Badge>{j.ready_by}</Badge>}
                              {j.assigned && <Badge tone="brand">{j.assigned}</Badge>}
                            </span>
                          </Link>
                          {nextOf(j.stage) && (
                            <button
                              type="button"
                              className="text-brand-11 mt-1 w-full rounded-md py-1 text-left text-xs font-medium hover:underline"
                              onClick={() =>
                                router.post(
                                  `${base()}/${j.id}/stage`,
                                  { stage: nextOf(j.stage)?.key },
                                  { preserveScroll: true },
                                )
                              }
                            >
                              {__('→ :stage', { stage: nextOf(j.stage)?.label ?? '' })}
                            </button>
                          )}
                        </li>
                      ))}
                    </ul>
                  </section>
                );
              })}
            </div>
          </div>
        )}
      </div>
    </AppShell>
  );
}
