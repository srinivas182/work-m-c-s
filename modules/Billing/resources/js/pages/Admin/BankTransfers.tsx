import { Head, Link, router } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/design-system/components/table';
import AppShell from '@/layouts/AppShell';
import { __, moneyShort } from '@/i18n';

interface Row {
  id: string;
  name: string;
  reference: string | null;
  amount_cents: number;
  at: string;
  package: string | null;
  status: string | null;
  open_until: string | null;
}

interface Props {
  rows: Row[];
  graceDays: number;
}

const when = (iso: string) =>
  new Date(iso).toLocaleString('en-ZA', {
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
  });

/** HQ (122.5): businesses that said they paid WURK by bank transfer, waiting for someone to check the bank. */
export default function BankTransfers({ rows, graceDays }: Props) {
  const notReceived = (r: Row) => {
    if (window.confirm(`${r.name}: mark the transfer as not received?`)) {
      router.post(`/billing/bank-transfers/${r.id}/not-received`, {}, { preserveScroll: true });
    }
  };
  return (
    <AppShell title={__('Bank payments to confirm')}>
      <Head title={__('Bank payments to confirm')} />
      <div className="grid gap-8">
        <PageHeader
          title={__('Bank payments to confirm')}
          description={
            graceDays > 0
              ? `Owners who said they paid WURK by bank transfer, oldest first. Check WURK’s bank account for the reference, then confirm. Their business stays open for ${graceDays} day${graceDays === 1 ? '' : 's'} while you check (change this in Invoice settings).`
              : __(
                  'Owners who said they paid WURK by bank transfer, oldest first. Check WURK’s bank account for the reference, then confirm.',
                )
          }
        />
        {rows.length === 0 ? (
          <EmptyState
            icon={CircleCheck}
            title={__('Nothing waiting')}
            description={__(
              'Businesses appear here when an owner taps “I’ve paid” on their Billing page.',
            )}
          />
        ) : (
          <Table label={__('Bank payments to confirm')}>
            <TableHeader>
              <TableRow>
                <TableHead>{__('Business')}</TableHead>
                <TableHead>{__('Reference')}</TableHead>
                <TableHead className="text-right">{__('Amount')}</TableHead>
                <TableHead>{__('Told us')}</TableHead>
                <TableHead>{__('Open until')}</TableHead>
                <TableHead>
                  <span className="sr-only">{__('Actions')}</span>
                </TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {rows.map((r) => {
                const late = r.open_until !== null && new Date(r.open_until) < new Date();
                return (
                  <TableRow key={r.id}>
                    <TableCell className="font-medium">
                      {r.name}
                      {r.package && (
                        <span className="text-fg-muted block text-xs">{r.package}</span>
                      )}
                    </TableCell>
                    <TableCell className="font-mono text-sm">{r.reference ?? '—'}</TableCell>
                    <TableCell className="text-right tabular-nums">
                      {moneyShort(r.amount_cents)}
                    </TableCell>
                    <TableCell>{when(r.at)}</TableCell>
                    <TableCell>
                      {r.open_until === null ? (
                        '—'
                      ) : late ? (
                        <Badge tone="danger" dot>
                          {__('Locked again')}
                        </Badge>
                      ) : (
                        when(r.open_until)
                      )}
                    </TableCell>
                    <TableCell>
                      <div className="flex justify-end gap-2">
                        <Button asChild size="sm">
                          <Link href={`/businesses/${r.id}/cash`}>{__('Confirm payment')}</Link>
                        </Button>
                        <Button size="sm" variant="ghost" onClick={() => notReceived(r)}>
                          {__('Not received')}
                        </Button>
                      </div>
                    </TableCell>
                  </TableRow>
                );
              })}
            </TableBody>
          </Table>
        )}
      </div>
    </AppShell>
  );
}
