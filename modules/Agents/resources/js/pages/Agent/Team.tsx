import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { EmptyState } from '@/design-system/components/feedback';
import { Users } from 'lucide-react';
import { RankBars } from '@/components/charts';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import { AgentLayout } from '../../components/AgentLayout';
import { rand } from '@/lib/money';
import { __ } from '@/i18n';

interface Member {
  level: number;
  name: string;
  code: string;
  status: 'active' | 'suspended' | 'pending';
  businesses: number;
  id: string;
  sponsor_id: string;
  joined: string;
  team: number;
}

/** The agent's team by level — counts only, never others' earnings. */
export default function AgentTeam({
  team,
  self,
  recruit,
  levels: byLevel = [],
}: {
  team: Member[];
  self: string;
  recruit: string;
  levels?: { level: number; people: number; businesses: number; earned_cents: number }[];
}) {
  const levels = [...new Set(team.map((m) => m.level))];
  return (
    <AgentLayout title={__('Your network')}>
      {byLevel.length > 0 && <LevelTable rows={byLevel} />}
      {team.length === 0 ? (
        <EmptyState
          icon={Users}
          title={__('No team yet')}
          description={__(
            'Share your join link — everyone who joins with it appears here, and you earn when the businesses they bring pay for WURK.',
          )}
          action={
            <Button asChild>
              <a
                href={`https://wa.me/?text=${encodeURIComponent(`Join my WURK team and earn by helping businesses get online: ${recruit}`)}`}
                target="_blank"
                rel="noopener noreferrer"
              >
                {__('Invite on WhatsApp')}
              </a>
            </Button>
          }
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
          {/* 132: the whole team as a tree — who joined under whom. */}
          <section
            aria-label={__('Your team tree')}
            className="border-border bg-surface grid gap-2 rounded-2xl border p-4"
          >
            <div className="flex flex-wrap items-center justify-between gap-2">
              <h2 className="font-medium">{__('Your team tree')}</h2>
              <a
                className="text-primary text-sm font-semibold underline-offset-4 hover:underline"
                href={`https://wa.me/?text=${encodeURIComponent(`Join my WURK team and earn by helping businesses get online: ${recruit}`)}`}
                target="_blank"
                rel="noopener noreferrer"
              >
                {__('Invite someone')}
              </a>
            </div>
            <Tree team={team} parent={self} depth={0} />
          </section>
        </div>
      )}
    </AgentLayout>
  );
}

function Tree({ team, parent, depth }: { team: Member[]; parent: string; depth: number }) {
  const kids = team.filter((m) => m.sponsor_id === parent);
  if (kids.length === 0) return null;
  return (
    <ul className={depth === 0 ? 'grid gap-1' : 'border-border ml-3 grid gap-1 border-l pl-3'}>
      {kids.map((m) => (
        <li key={m.id}>
          <details open={depth < 1} className="group">
            <summary className="hover:bg-neutral-3 flex min-h-11 cursor-pointer list-none flex-wrap items-center gap-2 rounded-lg px-2 text-sm">
              <span
                aria-hidden
                className="text-fg-muted w-4 text-center group-open:rotate-90 motion-safe:transition-transform"
              >
                {m.team > 0 ? '›' : '·'}
              </span>
              <span className="font-medium">{m.name}</span>
              <span className="text-fg-muted font-mono text-xs">{m.code}</span>
              <span className="text-fg-muted">
                · {m.businesses === 1 ? '1 business' : `${m.businesses} businesses`}
                {m.team > 0 ? ` · ${m.team} in their team` : ''} · {__('joined')} {m.joined}
              </span>
              {m.status === 'pending' && <Badge tone="neutral">{__('Waiting for approval')}</Badge>}
              {m.status === 'suspended' && <Badge tone="warning">{__('Suspended')}</Badge>}
            </summary>
            <Tree team={team} parent={m.id} depth={depth + 1} />
          </details>
        </li>
      ))}
    </ul>
  );
}

/** 134c: what each level of the network brings — people, businesses and what you earned from it. */
function LevelTable({
  rows,
}: {
  rows: { level: number; people: number; businesses: number; earned_cents: number }[];
}) {
  return (
    <section
      aria-labelledby="levels-heading"
      tabIndex={0}
      className="border-border bg-surface overflow-x-auto rounded-xl border"
    >
      <h2 id="levels-heading" className="px-4 pt-4 font-semibold">
        {__('Earnings by level')}
      </h2>
      <table className="w-full min-w-[28rem] text-sm">
        <thead className="text-fg-muted text-left">
          <tr>
            <th className="px-4 py-2 font-medium">{__('Level')}</th>
            <th className="px-4 py-2 font-medium">{__('People')}</th>
            <th className="px-4 py-2 font-medium">{__('Businesses')}</th>
            <th className="px-4 py-2 text-right font-medium">{__('You earned')}</th>
          </tr>
        </thead>
        <tbody>
          {rows.map((r) => (
            <tr key={r.level} className="border-border border-t">
              <td className="px-4 py-2">
                {r.level === 0 ? __('You (your own businesses)') : __('Level :n', { n: r.level })}
              </td>
              <td className="px-4 py-2">{r.level === 0 ? '—' : r.people}</td>
              <td className="px-4 py-2">{r.businesses}</td>
              <td className="px-4 py-2 text-right font-medium">{rand(r.earned_cents)}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </section>
  );
}
