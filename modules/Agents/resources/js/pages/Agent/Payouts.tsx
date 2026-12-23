import { Badge } from '@/design-system/components/badge';
import { EmptyState } from '@/design-system/components/feedback';
import { Wallet } from 'lucide-react';
import { DataTable } from '@/components/page-kit/DataTable';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import { rand } from '@/lib/money';
import { AgentLayout } from '../../components/AgentLayout';
import { __ } from '@/i18n';

interface Payout {
  reference: string;
  date: string;
  cents: number;
  bank: string;
  status: 'being_paid' | 'paid' | 'bounced';
}

const STATUS = {
  being_paid: ['Being paid', 'warning'],
  paid: ['Paid', 'success'],
  bounced: ['Bounced — back in your balance', 'danger'],
} as const;

/** What WURK has paid the agent. */
export default function AgentPayouts({ payouts }: { payouts: Payout[] }) {
  return (
    <AgentLayout title={__('Payouts')}>
      {payouts.length === 0 ? (
        <EmptyState
          icon={Wallet}
          title={__('No payouts yet')}
          description={__(
            'When WURK pays your commission, it appears here with the bank reference.',
          )}
        />
      ) : (
        <div className="grid gap-6">
          {/* 126.5: what's been paid and what's on its way, then every payout with its bank reference. */}
          <KeyNumbers
            items={[
              {
                label: __('Paid to you'),
                value: rand(
                  payouts.filter((p) => p.status === 'paid').reduce((a, p) => a + p.cents, 0),
                ),
                hint: __(':n payouts', { n: payouts.filter((p) => p.status === 'paid').length }),
              },
              {
                label: __('Being paid'),
                value: rand(
                  payouts.filter((p) => p.status === 'being_paid').reduce((a, p) => a + p.cents, 0),
                ),
              },
              {
                label: __('Bounced'),
                value: String(payouts.filter((p) => p.status === 'bounced').length),
                hint: __('check your bank details'),
                tone: payouts.some((p) => p.status === 'bounced') ? 'danger' : undefined,
              },
            ]}
          />
          <DataTable
            label={__('Payouts')}
            rows={payouts}
            rowKey={(p) => p.reference + p.status}
            columns={[
              {
                key: 'cents',
                header: __('Amount'),
                primary: true,
                sort: (p) => p.cents,
                cell: (p) => <strong>{rand(p.cents)}</strong>,
              },
              { key: 'date', header: __('Date'), cell: (p) => p.date },
              { key: 'bank', header: __('Bank'), cell: (p) => p.bank },
              {
                key: 'ref',
                header: __('Reference'),
                cell: (p) => <span className="font-mono">{p.reference}</span>,
              },
              {
                key: 'status',
                header: __('Status'),
                cell: (p) => <Badge tone={STATUS[p.status][1]}>{__(STATUS[p.status][0])}</Badge>,
              },
            ]}
          />
        </div>
      )}
    </AgentLayout>
  );
}
