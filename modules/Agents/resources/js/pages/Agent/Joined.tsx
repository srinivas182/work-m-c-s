import { Link } from '@inertiajs/react';
import { UserPlus } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { EmptyState } from '@/design-system/components/feedback';
import { AgentLayout } from '../../components/AgentLayout';
import { __ } from '@/i18n';

interface Row {
  kind: 'business' | 'agent';
  id: string;
  name: string;
  date: string;
  status: string;
  source: string;
  post: string | null;
}

const STATUS: Record<string, [string, 'success' | 'warning' | 'danger' | 'neutral' | 'info']> = {
  active: ['Paying', 'success'],
  trial: ['On trial', 'info'],
  new: ['First payment due', 'warning'],
  at_risk: ['Behind on payment', 'danger'],
  churned: ['Left', 'neutral'],
  pending: ['Waiting for WURK’s OK', 'warning'],
  suspended: ['Suspended', 'neutral'],
};

const SOURCE: Record<string, string> = {
  link: 'Your link',
  demo: 'Your demo site',
  staff: 'Added by WURK',
  onboarding: 'You set it up',
  owner: 'Owns a business',
  joined: 'Your join link',
  hq: 'Added by WURK',
};

/** 134c "Who joined": businesses that signed up through you and people who joined your team, newest first. */
export default function AgentJoined({ rows }: { rows: Row[] }) {
  const [show, setShow] = useState<'all' | 'business' | 'agent'>('all');
  const list = rows.filter((r) => show === 'all' || r.kind === show);
  const n = (k: Row['kind']) => rows.filter((r) => r.kind === k).length;
  return (
    <AgentLayout title={__('Who joined')}>
      {rows.length === 0 ? (
        <EmptyState
          icon={UserPlus}
          title={__('Nobody yet — your first one is a post away')}
          description={__(
            'Share a post. Businesses that sign up and people who join your team through your links appear here.',
          )}
          action={
            <Button asChild>
              <Link href="/agent/kit">{__('Find a post to share')}</Link>
            </Button>
          }
        />
      ) : (
        <>
          <div
            role="radiogroup"
            aria-label={__('Show')}
            className="bg-sunken flex w-fit rounded-lg p-1 text-sm"
          >
            {(
              [
                ['all', `${__('Everyone')} (${rows.length})`],
                ['business', `${__('Businesses')} (${n('business')})`],
                ['agent', `${__('Team')} (${n('agent')})`],
              ] as const
            ).map(([key, label]) => (
              <button
                key={key}
                type="button"
                role="radio"
                aria-checked={show === key}
                onClick={() => setShow(key)}
                className={`min-h-10 rounded-md px-3 font-medium ${show === key ? 'bg-surface shadow-sm' : 'text-fg-muted'}`}
              >
                {label}
              </button>
            ))}
          </div>
          <ul className="border-border bg-surface divide-border divide-y rounded-xl border">
            {list.map((r) => {
              const [label, tone] = STATUS[r.status] ?? [r.status, 'neutral'];
              return (
                <li
                  key={`${r.kind}-${r.id}`}
                  className="flex flex-wrap items-center justify-between gap-3 p-4 text-sm"
                >
                  <div className="grid gap-0.5">
                    <span className="font-medium">{r.name}</span>
                    <span className="text-fg-muted">
                      {r.kind === 'business' ? __('Business') : __('Team member')} · {r.date} ·{' '}
                      {__(SOURCE[r.source] ?? r.source)}
                      {r.post ? ` · ${__('from the post')} “${r.post}”` : ''}
                    </span>
                  </div>
                  <Badge tone={tone}>{__(label)}</Badge>
                </li>
              );
            })}
          </ul>
        </>
      )}
    </AgentLayout>
  );
}
