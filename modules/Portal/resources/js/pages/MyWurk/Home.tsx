import { router } from '@inertiajs/react';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { rand } from '@/lib/money';
import { MyWurkLayout } from '../../components/MyWurkLayout';
import { __ } from '@/i18n';

interface BusinessCard {
  handle: string;
  business: string;
  wallet_cents: number | null;
  pending_cents: number | null;
  latest: string | null;
  /** Sprint 68: what this person brings the business as a partner (affiliate, influencer, staff, partner business). */
  partner?: {
    kind: 'staff' | 'affiliate' | 'partner';
    status: 'active' | 'pending' | 'paused' | 'removed';
    code: string;
    link: string;
    customers: number;
    sales_cents: number;
    earned_month_cents: number;
  } | null;
}

const STATUS: Record<string, string> = {
  active: 'Earning',
  pending: 'Waiting for approval',
  paused: 'Paused by the business',
  removed: 'No longer a partner',
};

/** One card per business — each built from that business only. */
export default function MyWurkHome({ cards }: { cards: BusinessCard[] }) {
  const promoting = cards.filter((c) => c.partner && c.partner.status === 'active').length;
  return (
    <MyWurkLayout title={__('Your businesses')} signedIn>
      {promoting > 0 && (
        <p className="bg-sunken mb-4 rounded-xl p-4 text-sm">
          {promoting === 1
            ? __('You promote 1 business. Each pays you separately, under its own terms.')
            : __('You promote :n businesses. Each pays you separately, under its own terms.', {
                n: promoting,
              })}
        </p>
      )}
      {cards.length === 0 ? (
        <p className="text-sm">
          {__('When you sign in to a business’s account page on WURK, it appears here.')}
        </p>
      ) : (
        <ul aria-label={__('Your businesses')} className="grid gap-4">
          {cards.map((c) => (
            <li key={c.handle}>
              <Card>
                <CardHeader>
                  <CardTitle>{c.business}</CardTitle>
                </CardHeader>
                <CardContent className="grid gap-2 text-sm">
                  {c.partner && (
                    <div className="border-border grid gap-1 rounded-lg border p-3">
                      <p className="font-semibold">
                        {__('Partner')} · {__(STATUS[c.partner.status] ?? '')}
                      </p>
                      <p>
                        {c.partner.customers === 1
                          ? __('1 customer brought')
                          : __(':n customers brought', { n: c.partner.customers })}{' '}
                        · {__('they spent')} {rand(c.partner.sales_cents)} ·{' '}
                        {__('this month you earned')}{' '}
                        <strong>{rand(c.partner.earned_month_cents)}</strong>
                      </p>
                      {c.partner.status === 'active' && (
                        <p className="text-fg-muted break-all">
                          {__('Your link:')} {c.partner.link} · {__('code')}{' '}
                          <span className="font-mono">{c.partner.code}</span>
                        </p>
                      )}
                    </div>
                  )}
                  {c.wallet_cents !== null && (
                    <p>
                      {__('Wallet:')} <strong>{rand(c.wallet_cents)}</strong>
                      {c.pending_cents ? ` · ${rand(c.pending_cents)} on its way` : ''}
                    </p>
                  )}
                  {c.latest && (
                    <p className="text-fg-muted">
                      {__('Latest:')} {c.latest}
                    </p>
                  )}
                  <div className="flex flex-wrap gap-2">
                    <Button size="sm" asChild>
                      <a href={`/open/${c.handle}`}>{__('Open')}</a>
                    </Button>
                    <Button
                      size="sm"
                      variant="ghost"
                      onClick={() => router.post(`/hide/${c.handle}`, {}, { preserveScroll: true })}
                    >
                      {__('Remove from My WURK')}
                    </Button>
                  </div>
                </CardContent>
              </Card>
            </li>
          ))}
        </ul>
      )}
    </MyWurkLayout>
  );
}
