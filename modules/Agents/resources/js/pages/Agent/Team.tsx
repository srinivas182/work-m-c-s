import { Badge } from '@/design-system/components/badge';
import { EmptyState } from '@/design-system/components/feedback';
import { Users } from 'lucide-react';
import { RankBars } from '@/components/charts';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import { AgentLayout } from '../../components/AgentLayout';
import { __ } from '@/i18n';

interface Member {
  level: number;
  name: string;
  code: string;
  status: 'active' | 'suspended';
  businesses: number;
}

/** The agent's team by level — counts only, never others' earnings. */
export default function AgentTeam({ team }: { team: Member[] }) {
  const levels = [...new Set(team.map((m) => m.level))];
  return (
    <AgentLayout title={__('Your team')}>
      {team.length === 0 ? (
        <EmptyState
          icon={Users}
          title={__('No team yet')}
          description={__('Agents WURK places under you appear here.')}
        />
      ) : (
        <div className="grid gap-6">
          {/* 126.5: the team at a glance — counts only, never others' earnings. */}
          <KeyNumbers
            items={[
              { label: __('Agents in your team'), value: String(team.length) },
              {
                label: __('Your direct team'),
                value: String(team.filter((m) => m.level === 1).length),
              },
              {
                label: __('Businesses they brought'),
                value: String(team.reduce((a, m) => a + m.businesses, 0)),
              },
            ]}
          />
          {levels.length > 1 && (
            <section className="border-border bg-surface grid gap-2 rounded-2xl border p-4">
              <h2 className="text-sm font-medium">{__('Agents by level')}</h2>
              <RankBars
                title={__('Agents by level')}
                points={levels.map((l) => ({
                  label: __('Level :n', { n: l }),
                  value: team.filter((m) => m.level === l).length,
                }))}
                format={(v) => String(v)}
              />
            </section>
          )}
          {levels.map((lvl) => (
            <section key={lvl} aria-label={`Level ${lvl}`} className="grid gap-2">
              <h2 className="font-medium">
                {lvl === 1 ? 'Level 1 — your direct team' : `Level ${lvl}`}
              </h2>
              <ul className="grid gap-1 text-sm">
                {team
                  .filter((m) => m.level === lvl)
                  .map((m) => (
                    <li key={m.code} className="flex flex-wrap items-center gap-2">
                      {m.name} <span className="font-mono">{m.code}</span> ·{' '}
                      {m.businesses === 1 ? '1 business' : `${m.businesses} businesses`}
                      {m.status === 'suspended' && <Badge tone="warning">{__('Suspended')}</Badge>}
                    </li>
                  ))}
              </ul>
            </section>
          ))}
        </div>
      )}
    </AgentLayout>
  );
}
