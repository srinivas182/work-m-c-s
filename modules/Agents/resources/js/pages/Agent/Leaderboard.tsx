import { Link } from '@inertiajs/react';
import { Trophy } from 'lucide-react';
import { Button } from '@/design-system/components/button';
import { EmptyState } from '@/design-system/components/feedback';
import { AgentLayout } from '../../components/AgentLayout';
import { __ } from '@/i18n';

interface Row {
  rank: number;
  name: string;
  businesses: number;
  team: number;
  me: boolean;
}

/** 134c "Leaderboard": this month's top agents by businesses brought (then team members) — names shortened, never earnings. */
export default function AgentLeaderboard({
  month,
  top,
  me,
}: {
  month: string;
  top: Row[];
  me: { rank: number | null; businesses: number; team: number };
}) {
  return (
    <AgentLayout title={__('Leaderboard')}>
      <p className="text-fg-muted text-sm">
        {__(
          ':month — ranked by businesses brought, then team members who joined. Earnings are never shown.',
          { month },
        )}
      </p>
      <div className="from-brand-9 to-brand-11 text-primary-fg grid gap-1 rounded-2xl bg-gradient-to-br p-5">
        <p className="text-sm opacity-90">{__('Your place this month')}</p>
        <p className="font-display text-4xl font-bold">{me.rank === null ? '—' : `#${me.rank}`}</p>
        <p className="text-sm opacity-90">
          {__(':b businesses · :t team members', { b: me.businesses, t: me.team })}
        </p>
      </div>
      {top.length === 0 ? (
        <EmptyState
          icon={Trophy}
          title={__('The board is empty — first place is yours to take')}
          description={__('Bring one business this month and you’re on it.')}
          action={
            <Button asChild>
              <Link href="/agent/kit">{__('Share a post')}</Link>
            </Button>
          }
        />
      ) : (
        <ol className="border-border bg-surface divide-border divide-y rounded-xl border">
          {top.map((r) => (
            <li
              key={r.rank}
              className={`flex items-center gap-4 p-4 text-sm ${r.me ? 'bg-brand-3' : ''}`}
            >
              <span
                className={`grid size-9 shrink-0 place-items-center rounded-full font-bold ${r.rank <= 3 ? 'bg-warning-9 text-black' : 'bg-neutral-4'}`}
              >
                {r.rank}
              </span>
              <span className="flex-1 font-medium">
                {r.name}
                {r.me ? ` (${__('you')})` : ''}
              </span>
              <span className="text-right">
                <span className="font-semibold">{r.businesses}</span> {__('businesses')}
                <span className="text-fg-muted block text-xs">{__(':n team', { n: r.team })}</span>
              </span>
            </li>
          ))}
        </ol>
      )}
    </AgentLayout>
  );
}
