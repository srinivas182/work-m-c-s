import { Head, Link, router } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Card, CardContent } from '@/design-system/components/card';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Flag {
  id: string;
  kind: 'report' | 'site_blocked' | 'campaign_review' | string;
  label: string;
  summary: string;
  site: string | null;
  contact: string | null;
  status: 'open' | 'approved' | 'rejected' | 'dismissed' | string;
  business: { id: string; name: string | null } | null;
  details: Record<string, unknown>;
  created_at: string;
  reviewed_at: string | null;
}

const STATUS: Record<string, { text: string; tone: 'warning' | 'success' | 'danger' | 'neutral' }> =
  {
    open: { text: 'Waiting', tone: 'warning' },
    approved: { text: 'Approved', tone: 'success' },
    rejected: { text: 'Rejected', tone: 'danger' },
    dismissed: { text: 'Dealt with', tone: 'neutral' },
  };

/** Admin → Trust and safety (Sprint 130): reports, stopped pages and first big campaigns, across every business. */
export default function Trust({ flags, open }: { flags: Flag[]; open: number }) {
  const decide = (id: string, decision: 'approved' | 'rejected' | 'dismissed') =>
    router.post(`/trust/${id}`, { decision }, { preserveScroll: true });

  return (
    <AppShell title={__('Trust and safety')}>
      <Head title={__('Trust and safety')} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          title={__('Trust and safety')}
          description={__(
            'Websites visitors reported, pages WURK stopped from going live, and new businesses’ first big campaigns waiting for a check. To stop a business, suspend it from its page.',
          )}
        />
        <p role="status" className="text-fg-muted text-sm">
          {open === 0 ? __('Nothing waiting.') : __(':n waiting for a look', { n: open })}
        </p>
        {flags.length === 0 ? (
          <EmptyState
            icon={ShieldCheck}
            title={__('Nothing to look at')}
            description={__('Reports and checks will appear here.')}
          />
        ) : (
          <ul className="grid gap-3">
            {flags.map((f) => {
              const s = STATUS[f.status] ?? { text: 'Dealt with', tone: 'neutral' as const };
              return (
                <li key={f.id}>
                  <Card>
                    <CardContent className="grid gap-3 pt-5">
                      <div className="flex flex-wrap items-center justify-between gap-2">
                        <h2 className="text-base font-semibold">{__(f.label)}</h2>
                        <Badge tone={s.tone}>{__(s.text)}</Badge>
                      </div>
                      <p className="text-sm">{f.summary}</p>
                      <dl className="text-fg-muted grid gap-1 text-sm sm:grid-cols-[9rem_1fr]">
                        {f.business && (
                          <>
                            <dt>{__('Business')}</dt>
                            <dd>
                              <Link className="underline" href={`/businesses/${f.business.id}`}>
                                {f.business.name ?? __('Open the business')}
                              </Link>
                            </dd>
                          </>
                        )}
                        {f.site && (
                          <>
                            <dt>{__('Website')}</dt>
                            <dd className="break-all">{f.site}</dd>
                          </>
                        )}
                        {f.contact && (
                          <>
                            <dt>{__('Reported by')}</dt>
                            <dd className="break-all">{f.contact}</dd>
                          </>
                        )}
                        {typeof f.details.message === 'string' && f.details.message !== '' && (
                          <>
                            <dt>{__('Details')}</dt>
                            <dd className="whitespace-pre-line">{f.details.message}</dd>
                          </>
                        )}
                        <dt>{__('When')}</dt>
                        <dd>{new Date(f.created_at.replace(' ', 'T') + 'Z').toLocaleString()}</dd>
                      </dl>
                      {f.status === 'open' && (
                        <div className="flex flex-wrap gap-2">
                          {f.kind === 'campaign_review' ? (
                            <>
                              <Button size="sm" onClick={() => decide(f.id, 'approved')}>
                                {__('Approve and send')}
                              </Button>
                              <Button
                                size="sm"
                                variant="secondary"
                                onClick={() => decide(f.id, 'rejected')}
                              >
                                {__('Reject')}
                              </Button>
                            </>
                          ) : (
                            <Button
                              size="sm"
                              variant="secondary"
                              onClick={() => decide(f.id, 'dismissed')}
                            >
                              {__('Mark as dealt with')}
                            </Button>
                          )}
                        </div>
                      )}
                    </CardContent>
                  </Card>
                </li>
              );
            })}
          </ul>
        )}
      </div>
    </AppShell>
  );
}
