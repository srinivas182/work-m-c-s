import { router } from '@inertiajs/react';
import { Badge } from '@/design-system/components/badge';
import { EmptyState } from '@/design-system/components/feedback';
import { Coins } from 'lucide-react';
import { RankBars } from '@/components/charts';
import { DataTable } from '@/components/page-kit/DataTable';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import { rand } from '@/lib/money';
import { AgentLayout } from '../../components/AgentLayout';
import { __ } from '@/i18n';

interface Line {
  at: string;
  business: string;
  level: number;
  kind: 'earned' | 'reversed';
  cents: number;
  payable: string;
  pending: boolean;
}

/** Every commission line for a period — downloadable for the agent's own records. */
export default function AgentEarnings({
  period,
  periods,
  lines,
}: {
  period: string;
  periods: Record<string, string>;
  lines: Line[];
}) {
  const total = lines.reduce((a, l) => a + l.cents, 0);
  const payable = lines.filter((l) => !l.pending).reduce((a, l) => a + l.cents, 0);
  const byBusiness = Object.entries(
    lines.reduce<Record<string, number>>(
      (m, l) => ({ ...m, [l.business]: (m[l.business] ?? 0) + l.cents }),
      {},
    ),
  )
    .map(([label, value]) => ({ label, value }))
    .sort((x, y) => y.value - x.value);
  return (
    <AgentLayout title={__('Earnings')}>
      <div className="flex flex-wrap items-end gap-3 text-sm">
        <label className="flex items-center gap-2">
          {__('Period')}
          <select
            className="border-border bg-bg h-10 rounded-md border px-3"
            value={period}
            onChange={(e) =>
              router.get('/agent/earnings', { period: e.target.value }, { preserveScroll: true })
            }
          >
            {Object.entries(periods).map(([k, label]) => (
              <option key={k} value={k}>
                {label}
              </option>
            ))}
          </select>
        </label>
        <a className="underline" href={`/agent/earnings?period=${period}&format=csv`}>
          {__('Download CSV')}
        </a>
      </div>
      {lines.length === 0 ? (
        <EmptyState
          icon={Coins}
          title={__('No earnings in this period')}
          description={__(
            'Commission appears here when businesses you brought pay their WURK subscription.',
          )}
        />
      ) : (
        <div className="grid gap-6">
          {/* 126.5: what's ready to be paid, what's still waiting, and who it came from. */}
          <KeyNumbers
            items={[
              { label: __('Earned in this period'), value: rand(total) },
              {
                label: __('Payable now'),
                value: rand(payable),
                tone: payable > 0 ? 'success' : undefined,
              },
              {
                label: __('Still in the waiting time'),
                value: rand(total - payable),
                hint: __('becomes payable once the business’s refund window ends'),
              },
              { label: __('Businesses'), value: String(byBusiness.length) },
            ]}
          />
          {byBusiness.length > 1 && (
            <section className="border-border bg-surface grid gap-2 rounded-2xl border p-4">
              <h2 className="text-sm font-medium">{__('Where it came from')}</h2>
              <RankBars
                title={__('Where it came from')}
                points={byBusiness.slice(0, 8)}
                format={(v) => rand(v)}
              />
            </section>
          )}
          <DataTable
            label={__('Earnings')}
            rows={lines.map((l, i) => ({ ...l, i }))}
            rowKey={(l) => l.i}
            search={(l) => l.business}
            searchPlaceholder={__('Find a business')}
            filters={[
              { key: 'pending', label: __('Waiting'), test: (l) => l.pending },
              { key: 'own', label: __('My own businesses'), test: (l) => l.level === 0 },
              { key: 'team', label: __('From my team'), test: (l) => l.level > 0 },
            ]}
            columns={[
              {
                key: 'business',
                header: __('Business'),
                primary: true,
                sort: (l) => l.business,
                cell: (l) => l.business,
              },
              { key: 'at', header: __('Date'), cell: (l) => l.at },
              {
                key: 'level',
                header: __('Level'),
                sort: (l) => l.level,
                cell: (l) => (l.level === 0 ? __('Own') : __('Level :n', { n: l.level })),
              },
              {
                key: 'cents',
                header: __('Amount'),
                align: 'right',
                sort: (l) => l.cents,
                cell: (l) => (
                  <>
                    {rand(l.cents)}
                    {l.kind === 'reversed' && (
                      <span className="text-fg-muted"> {__('(refund)')}</span>
                    )}
                  </>
                ),
              },
              {
                key: 'payable',
                header: __('Payable'),
                cell: (l) =>
                  l.pending ? (
                    <Badge tone="neutral">
                      {__('From')} {l.payable}
                    </Badge>
                  ) : (
                    __('Payable')
                  ),
              },
            ]}
          />
        </div>
      )}
    </AgentLayout>
  );
}
