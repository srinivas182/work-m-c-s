import { Head, Link } from '@inertiajs/react';
import { AlertTriangle, Plus, Wrench } from 'lucide-react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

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
}

interface Props {
  enabled: boolean;
  stages: Stage[];
  mine: boolean;
  canManage: boolean;
  late: number;
  jobs: JobRow[];
}

const base = () => '/' + window.location.pathname.split('/')[1] + '/jobs';

/** Jobs (Sprint 103): every job by stage — or "My jobs" for the team — late ones first to see. */
export default function Board({ enabled, stages, mine, canManage, late, jobs }: Props) {
  return (
    <AppShell title={mine ? __('My jobs') : __('Jobs')}>
      <Head title={mine ? __('My jobs') : __('Jobs')} />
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
                <Button asChild>
                  <Link href={`${base()}/new`}>
                    <Plus /> {__('New job')}
                  </Link>
                </Button>
              </div>
            ) : undefined
          }
        />
        {!enabled && canManage && (
          <p className="bg-warning-3 text-warning-11 rounded-lg p-3 text-sm">
            {__('Jobs are switched off for your business.')}{' '}
            <Link className="underline" href={`${base()}/settings`}>
              {__('Switch them on in Job settings.')}
            </Link>
          </p>
        )}
        {late > 0 && (
          <p className="bg-danger-3 text-danger-11 flex items-center gap-2 rounded-lg p-3 text-sm font-medium">
            <AlertTriangle className="size-4" aria-hidden />
            {__(':n jobs are past the time you promised. Let the customers know.', {
              n: String(late),
            })}
          </p>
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
                const here = jobs.filter((j) => j.stage === s.key);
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
                            className="border-border bg-surface hover:border-border-strong block rounded-lg border p-3 text-sm"
                          >
                            <span className="flex items-center justify-between gap-2">
                              <span className="font-semibold">{j.subject}</span>
                              <span className="text-fg-muted text-xs">{j.label}</span>
                            </span>
                            <span className="text-fg-muted block">{j.customer}</span>
                            <span className="mt-2 flex flex-wrap gap-1.5">
                              {j.late && <Badge tone="danger">{__('Late')}</Badge>}
                              {j.quote === 'sent' && <Badge tone="info">{__('Quote sent')}</Badge>}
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
