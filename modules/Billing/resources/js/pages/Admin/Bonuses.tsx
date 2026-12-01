import { Head, router } from '@inertiajs/react';
import { Gift } from 'lucide-react';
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
import { __ } from '@/i18n';

interface Bonus {
  id: string;
  business: string;
  handle: string | null;
  status: 'waiting' | 'requested';
  domain: string | null;
  wants_build: boolean;
  notes: string | null;
  requested_at: string | null;
  earned: string;
}

const day = (iso: string | null) =>
  iso
    ? new Date(iso).toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
      })
    : '—';

/** Admin → Yearly bonuses (Sprint 30b): a free .co.za domain and a website built by WURK, per yearly payment. */
export default function Bonuses({ bonuses }: { bonuses: Bonus[] }) {
  return (
    <AppShell title={__('Yearly bonuses')}>
      <Head title={__('Yearly bonuses')} />
      <PageHeader
        title={__('Yearly bonuses')}
        description={__(
          'Each yearly payment earns a free .co.za domain for the year and, if the owner wants it, a website built by WURK. Register the domain, connect it in the business’s Website → Your domain, build the site, then mark it delivered.',
        )}
      />
      {bonuses.length === 0 ? (
        <EmptyState
          icon={Gift}
          title={__('Nothing waiting')}
          description={__('New requests appear here.')}
        />
      ) : (
        <Table label={__('Yearly bonuses')}>
          <TableHeader>
            <TableRow>
              <TableHead>{__('Business')}</TableHead>
              <TableHead>{__('Domain')}</TableHead>
              <TableHead>{__('Website')}</TableHead>
              <TableHead>{__('Asked')}</TableHead>
              <TableHead>
                <span className="sr-only">{__('Actions')}</span>
              </TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            {bonuses.map((b) => (
              <TableRow key={b.id}>
                <TableCell>
                  <span className="font-medium">{b.business}</span>
                  {b.notes && <span className="text-fg-muted block text-xs">{b.notes}</span>}
                </TableCell>
                <TableCell>
                  {b.status === 'waiting' ? (
                    <Badge tone="neutral">{__('Owner hasn’t chosen yet')}</Badge>
                  ) : (
                    b.domain
                  )}
                </TableCell>
                <TableCell>{b.wants_build ? __('Build it') : __('Not needed')}</TableCell>
                <TableCell>
                  {b.status === 'requested' ? day(b.requested_at) : day(b.earned)}
                </TableCell>
                <TableCell>
                  {b.status === 'requested' && (
                    <Button
                      size="sm"
                      variant="secondary"
                      onClick={() =>
                        router.put(`/billing/bonuses/${b.id}/done`, {}, { preserveScroll: true })
                      }
                    >
                      {__('Delivered')}
                    </Button>
                  )}
                </TableCell>
              </TableRow>
            ))}
          </TableBody>
        </Table>
      )}
    </AppShell>
  );
}
