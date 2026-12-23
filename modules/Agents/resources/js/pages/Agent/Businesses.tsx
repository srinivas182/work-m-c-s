import { Badge } from '@/design-system/components/badge';
import { EmptyState } from '@/design-system/components/feedback';
import { Store } from 'lucide-react';
import { ShareBar } from '@/components/charts';
import { DataTable } from '@/components/page-kit/DataTable';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import { rand } from '@/lib/money';
import { AgentLayout } from '../../components/AgentLayout';
import { __ } from '@/i18n';

interface Business {
  id: string;
  name: string;
  joined: string;
  package: string | null;
  status: 'trial' | 'new' | 'active' | 'at_risk' | 'churned';
  monthly_cents: number;
  earned_cents: number;
}

const STATUS = {
  trial: { label: 'Trial', tone: 'neutral' },
  new: { label: 'New — first payment due', tone: 'neutral' },
  active: { label: 'Active', tone: 'success' },
  at_risk: { label: 'At risk — payment overdue', tone: 'danger' },
  churned: { label: 'Churned', tone: 'neutral' },
} as const;

/**
 * The businesses the agent brought to WURK — at-risk first, so they can help keep them. 126.5: the numbers and the
 * split by status first, then a list to search, filter and sort (cards on phones).
 */
export default function AgentBusinesses({ businesses }: { businesses: Business[] }) {
  const count = (s: Business['status']) => businesses.filter((b) => b.status === s).length;
  const paying = businesses.filter((b) => b.status === 'active' || b.status === 'at_risk');
  return (
    <AgentLayout title={__('My businesses')}>
      {businesses.length === 0 ? (
        <EmptyState
          icon={Store}
          title={__('No businesses yet')}
          description={__('Businesses that sign up through your link appear here.')}
        />
      ) : (
        <div className="grid gap-6">
          <KeyNumbers
            items={[
              { label: __('Businesses'), value: String(businesses.length) },
              { label: __('Paying'), value: String(paying.length), tone: 'success' },
              {
                label: __('At risk'),
                value: String(count('at_risk')),
                hint: count('at_risk') > 0 ? __('a call from you can keep them') : undefined,
                tone: count('at_risk') > 0 ? 'danger' : undefined,
              },
              {
                label: __('You’ve earned'),
                value: rand(businesses.reduce((a, b) => a + b.earned_cents, 0)),
              },
            ]}
          />
          <section className="border-border bg-surface grid gap-2 rounded-2xl border p-4">
            <h2 className="text-sm font-medium">{__('Where your businesses are')}</h2>
            <ShareBar
              title={__('Where your businesses are')}
              points={(['active', 'trial', 'new', 'at_risk', 'churned'] as const).map((s) => ({
                label: __(STATUS[s].label.split(' — ')[0] ?? s),
                value: count(s),
              }))}
              format={(v) => String(v)}
              colors={[
                'var(--color-success-9)',
                'var(--color-primary)',
                'var(--color-fg-muted)',
                'var(--color-danger-9)',
                'var(--color-neutral-8)',
              ]}
            />
          </section>
          <DataTable
            label={__('My businesses')}
            rows={businesses}
            rowKey={(b) => b.id}
            search={(b) => `${b.name} ${b.package ?? ''}`}
            searchPlaceholder={__('Find a business')}
            filters={[
              { key: 'risk', label: __('At risk'), test: (b) => b.status === 'at_risk' },
              {
                key: 'trial',
                label: __('On trial'),
                test: (b) => b.status === 'trial' || b.status === 'new',
              },
              { key: 'active', label: __('Active'), test: (b) => b.status === 'active' },
            ]}
            columns={[
              {
                key: 'name',
                header: __('Business'),
                primary: true,
                sort: (b) => b.name,
                cell: (b) => b.name,
              },
              {
                key: 'status',
                header: __('Status'),
                sort: (b) => ['at_risk', 'new', 'trial', 'active', 'churned'].indexOf(b.status),
                cell: (b) => (
                  <Badge tone={STATUS[b.status].tone}>{__(STATUS[b.status].label)}</Badge>
                ),
              },
              {
                key: 'package',
                header: __('Package'),
                sort: (b) => b.package,
                cell: (b) => (b.package ? `${b.package} · ${rand(b.monthly_cents)}` : '—'),
              },
              { key: 'joined', header: __('Joined'), cell: (b) => b.joined },
              {
                key: 'earned',
                header: __('You’ve earned'),
                align: 'right',
                sort: (b) => b.earned_cents,
                cell: (b) => rand(b.earned_cents),
              },
            ]}
          />
        </div>
      )}
    </AgentLayout>
  );
}
