import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { Megaphone } from 'lucide-react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { RankBars } from '@/components/charts';
import AppShell from '@/layouts/AppShell';
import { rand } from '@/lib/money';
import { __ } from '@/i18n';
import Journeys, { type Journey } from '../components/Journeys';

interface Campaign {
  id: string;
  name: string;
  channel: 'email' | 'sms';
  status: 'draft' | 'scheduled' | 'review' | 'sending' | 'sent';
  scheduled_at: string | null;
  sent_at: string | null;
  sent: number;
  failed: number;
  total: number;
  opened: number;
  clicked: number;
  redeemed: number;
  sales_cents: number;
  brought?: { back: number; cents: number };
}
interface Ready {
  name: string;
  channel: string;
  about: string;
}

/** Customers → Campaigns. */
export default function Index({
  campaigns,
  readyMade,
  journeys = [],
  thisMonth,
  consent,
}: {
  campaigns: Campaign[];
  readyMade: Record<string, Ready>;
  journeys?: Journey[];
  thisMonth?: { back: number; cents: number };
  consent?: { agreed: number; total: number; link: string };
}) {
  const [copied, setCopied] = useState(false);
  const base = window.location.pathname.replace(/\/$/, '');
  return (
    <AppShell title={__('Campaigns')}>
      <Head title={__('Campaigns')} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          title={__('Campaigns')}
          description={__(
            'Email or SMS to customers who agreed to hear from you. Every message has an opt-out.',
          )}
          actions={
            <Button asChild>
              <Link href={`${base}/new`}>{__('New campaign')}</Link>
            </Button>
          }
        />
        {thisMonth && thisMonth.back > 0 && (
          // Sprint 119.4: what campaigns and journeys brought this month, in rands.
          <Card aria-label={__('This month')}>
            <CardContent className="pt-6">
              <p className="text-2xl font-semibold">{rand(thisMonth.cents)}</p>
              <p className="text-fg-muted text-sm">
                {__(':n customers came back within 2 weeks of a campaign or journey this month.', {
                  n: thisMonth.back,
                })}
              </p>
            </CardContent>
          </Card>
        )}
        {consent && (
          // Sprint 120.2: campaigns only reach customers who said yes — and a link that asks the rest.
          <Card aria-label={__('Who can hear from you')}>
            <CardContent className="grid gap-3 pt-6 text-sm">
              <p>
                <strong className="text-lg">
                  {__(':agreed of :total customers', {
                    agreed: consent.agreed,
                    total: consent.total,
                  })}
                </strong>{' '}
                {__('agreed to hear from you.')}
              </p>
              <p className="text-fg-muted">
                {__(
                  'Ask the rest: share your “Stay in touch” link on WhatsApp, at the till or on a poster. They tick yes and are added straight away.',
                )}
              </p>
              <div className="flex flex-wrap gap-2">
                <Button
                  size="sm"
                  variant="secondary"
                  onClick={() => {
                    void navigator.clipboard?.writeText(consent.link).then(() => setCopied(true));
                  }}
                >
                  {copied ? __('Link copied') : __('Copy the link')}
                </Button>
                <Button size="sm" variant="secondary" asChild>
                  <a
                    href={`https://wa.me/?text=${encodeURIComponent(`${__('Get our specials and news:')} ${consent.link}`)}`}
                    target="_blank"
                    rel="noreferrer"
                  >
                    {__('Share on WhatsApp')}
                  </a>
                </Button>
                <Button size="sm" variant="ghost" asChild>
                  <a href={consent.link} target="_blank" rel="noreferrer">
                    {__('See the page')}
                  </a>
                </Button>
              </div>
            </CardContent>
          </Card>
        )}
        <Journeys journeys={journeys} base={base} />
        <Card>
          <CardHeader>
            <CardTitle>{__('Ready-made')}</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-2 text-sm sm:grid-cols-2">
            {Object.entries(readyMade).map(([key, r]) => (
              <Link
                key={key}
                href={`${base}/new?ready=${key}`}
                className="border-border hover:bg-surface rounded-lg border p-3"
              >
                <strong>{r.name}</strong>{' '}
                <span className="text-fg-muted">({r.channel === 'sms' ? 'SMS' : 'email'})</span>
                <p className="text-fg-muted">{r.about}</p>
              </Link>
            ))}
          </CardContent>
        </Card>
        {/* 125.2: what the sent campaigns did — how many opened, and what came back in sales. */}
        {campaigns.some((c) => c.status === 'sent') && (
          <Card>
            <CardHeader>
              <CardTitle>{__('How your campaigns did')}</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-6 lg:grid-cols-2">
              <div className="grid gap-2">
                <p className="text-fg-muted text-sm">{__('Opened (email)')}</p>
                <RankBars
                  title={__('Opened (email)')}
                  points={campaigns
                    .filter((c) => c.status === 'sent' && c.channel === 'email')
                    .slice(0, 5)
                    .map((c) => ({ label: c.name, value: c.opened }))}
                />
              </div>
              <div className="grid gap-2">
                <p className="text-fg-muted text-sm">{__('Brought back in sales')}</p>
                <RankBars
                  title={__('Brought back in sales')}
                  points={campaigns
                    .filter((c) => c.status === 'sent')
                    .slice(0, 5)
                    .map((c) => ({
                      label: c.name,
                      value: c.sales_cents + (c.brought?.cents ?? 0),
                    }))}
                  format={rand}
                />
              </div>
            </CardContent>
          </Card>
        )}
        {campaigns.length === 0 ? (
          <EmptyState
            icon={Megaphone}
            title={__('No campaigns yet')}
            description={__('Start with a ready-made one above.')}
          />
        ) : (
          <ul aria-label={__('Campaigns')} className="grid gap-2">
            {campaigns.map((c) => (
              <li
                key={c.id}
                className="border-border flex flex-wrap items-center gap-3 rounded-lg border p-3 text-sm"
              >
                <Link className="font-semibold underline" href={`${base}/${c.id}`}>
                  {c.name}
                </Link>
                <span>{c.channel === 'sms' ? 'SMS' : 'Email'}</span>
                <Badge
                  tone={
                    c.status === 'sent'
                      ? 'success'
                      : c.status === 'scheduled' || c.status === 'review'
                        ? 'warning'
                        : 'neutral'
                  }
                >
                  {c.status === 'sent'
                    ? 'Sent'
                    : c.status === 'scheduled'
                      ? 'Scheduled'
                      : c.status === 'sending'
                        ? 'Sending'
                        : c.status === 'review'
                          ? __('Waiting for WURK’s check')
                          : 'Draft'}
                </Badge>
                {c.status === 'sending' && (
                  <span className="text-fg-muted" aria-live="polite">
                    {c.total > 0
                      ? `${c.sent + c.failed} of ${c.total} done`
                      : 'Getting the list ready…'}
                  </span>
                )}
                {c.status === 'sent' && (
                  <span className="text-fg-muted">
                    {c.sent} {__('sent')}
                    {c.failed > 0 ? ` · ${c.failed} failed` : ''}
                    {c.channel === 'email' ? ` · ${c.opened} opened` : ''} · {c.clicked}{' '}
                    {__('clicked')}
                    {c.redeemed > 0
                      ? ` · ${c.redeemed} redeemed · ${rand(c.sales_cents)} in sales`
                      : ''}
                  </span>
                )}
                {c.status === 'sent' && c.brought && c.brought.back > 0 && (
                  <strong className="text-success-11 block text-sm">
                    {__(':n came back within 2 weeks · :money', {
                      n: c.brought.back,
                      money: rand(c.brought.cents),
                    })}
                  </strong>
                )}
              </li>
            ))}
          </ul>
        )}
      </div>
    </AppShell>
  );
}
