import { Link } from '@inertiajs/react';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { rand } from '@/lib/money';
import { AgentLayout } from '../../components/AgentLayout';
import { PostArt } from '../../components/PostArt';
import type { Design } from '../../lib/postArt';
import { __ } from '@/i18n';

interface Props {
  code: string;
  link: string;
  status: 'active' | 'suspended' | 'pending';
  hasBank: boolean;
  businesses: {
    total: number;
    this_month: number;
    active: number;
    at_risk: number;
    churned: number;
  };
  commission: { pending: number; available: number; paid_out: number };
  this_month_cents: number;
  next_payout: {
    state: 'included' | 'held' | 'skipped' | 'nothing';
    reason: string | null;
    minimum_cents: number;
  };
  upcoming: { date: string; cents: number }[];
  months: { month: string; cents: number }[];
  sharing?: { clicks: number; businesses: number; team: number };
  today?: {
    id: string;
    title: string;
    tab: string;
    reply: string | null;
    whatsapp: string;
    link: string;
    design: Design | null;
  } | null;
}

const monthName = (m: string) =>
  new Date(`${m}-01T00:00:00`).toLocaleDateString('en-ZA', { month: 'short', year: '2-digit' });

/** The agent's dashboard (Sprint 14.6a). */
export default function AgentHome(p: Props) {
  const max = Math.max(1, ...p.months.map((m) => m.cents));
  return (
    <AgentLayout title={__('Share & Earn')}>
      {p.status === 'pending' && (
        <p role="status" className="bg-warning-3 text-warning-12 rounded-lg p-3 text-sm">
          {__(
            'Thanks for joining. WURK checks new agents first — usually within one working day. Your link starts working once you’re approved, and we’ll email you.',
          )}
        </p>
      )}
      {p.status === 'suspended' && (
        <p role="alert" className="text-danger text-sm">
          {__('Your agent account is suspended. Contact WURK.')}
        </p>
      )}
      {p.today && (
        <Card className="border-brand-6 bg-brand-2">
          <CardContent className="grid grid-cols-[6rem_1fr] gap-4 pt-6 text-sm sm:grid-cols-[8rem_1fr_auto] sm:items-center">
            {p.today.design ? (
              <PostArt design={p.today.design} link={p.today.link} className="rounded-lg" />
            ) : (
              <span aria-hidden className="bg-brand-4 aspect-square rounded-lg" />
            )}
            <div className="grid gap-1">
              <p className="text-brand-11 text-xs font-semibold tracking-wide uppercase">
                {__('Today’s post')}
              </p>
              <p className="text-base font-semibold">{p.today.title}</p>
              {p.today.reply && (
                <p className="text-fg-muted">{__('It asks people to: :r', { r: p.today.reply })}</p>
              )}
            </div>
            <div className="col-span-2 flex flex-wrap gap-2 sm:col-span-1">
              <Button asChild>
                <a href={p.today.whatsapp} target="_blank" rel="noopener noreferrer">
                  {__('Share on WhatsApp')}
                </a>
              </Button>
              <Button variant="secondary" asChild>
                <Link href={`/agent/kit?post=${p.today.id}`}>{__('See the picture')}</Link>
              </Button>
            </div>
          </CardContent>
        </Card>
      )}
      {p.sharing && (
        <section aria-labelledby="sharing-heading" className="grid gap-2">
          <h2 id="sharing-heading" className="text-fg-muted text-sm font-medium">
            {__('Your sharing — last 30 days')}
          </h2>
          <ul className="grid grid-cols-3 gap-2 sm:gap-3">
            {(
              [
                [__('Clicks'), p.sharing.clicks, '/agent/kit'],
                [__('Businesses joined'), p.sharing.businesses, '/agent/joined'],
                [__('Joined your team'), p.sharing.team, '/agent/joined'],
              ] as const
            ).map(([label, n, href]) => (
              <li key={label}>
                <Link
                  href={href}
                  className="border-border bg-surface hover:border-brand-7 grid h-full gap-1 rounded-lg border p-3 sm:p-4"
                >
                  <span className="font-display text-2xl font-bold">{n}</span>
                  <span className="text-fg-muted text-xs sm:text-sm">{label}</span>
                </Link>
              </li>
            ))}
          </ul>
        </section>
      )}
      <ul aria-label={__('At a glance')} className="grid gap-3 sm:grid-cols-2">
        <Tile
          label={__('Businesses')}
          value={String(p.businesses.total)}
          hint={`${p.businesses.this_month} this month`}
        />
        <Tile
          label={__('Active · at risk · churned')}
          value={`${p.businesses.active} · ${p.businesses.at_risk} · ${p.businesses.churned}`}
          hint={
            p.businesses.at_risk > 0
              ? 'At-risk businesses are behind on payment — see My businesses'
              : undefined
          }
        />
        <Tile
          label={__('Available to be paid')}
          value={rand(p.commission.available)}
          hint={`${rand(p.commission.pending)} pending · ${rand(p.commission.paid_out)} paid out`}
        />
        <Tile label={__('Earned this month')} value={rand(p.this_month_cents)} />
      </ul>

      <Card>
        <CardHeader>
          <CardTitle>{__('Next payout')}</CardTitle>
        </CardHeader>
        <CardContent className="text-sm">
          {p.next_payout.state === 'included' && (
            <p>{__('You’ll be in WURK’s next payout batch.')}</p>
          )}
          {p.next_payout.state === 'held' && (
            <p>
              {p.next_payout.reason} {__('— WURK will check with you before paying.')}
            </p>
          )}
          {p.next_payout.state === 'skipped' && (
            <p>
              {__('Not in the next batch:')} {p.next_payout.reason}
              {p.next_payout.reason === 'Below the minimum payout'
                ? ` (${rand(p.next_payout.minimum_cents)})`
                : ''}
              .
              {p.next_payout.reason === 'No banking details' && (
                <>
                  {' '}
                  <Link className="underline" href="/agent/bank">
                    {__('Add them')}
                  </Link>
                </>
              )}
            </p>
          )}
          {p.next_payout.state === 'nothing' && <p>{__('Nothing to pay yet.')}</p>}
        </CardContent>
      </Card>

      {p.upcoming.length > 0 && (
        <Card>
          <CardHeader>
            <CardTitle>{__('Becoming available (next 30 days)')}</CardTitle>
          </CardHeader>
          <CardContent>
            <ul className="grid gap-1 text-sm">
              {p.upcoming.map((u) => (
                <li key={u.date}>
                  {u.date}: {rand(u.cents)}
                </li>
              ))}
            </ul>
          </CardContent>
        </Card>
      )}

      <Card>
        <CardHeader>
          <CardTitle>{__('Earnings by month')}</CardTitle>
        </CardHeader>
        <CardContent>
          <div aria-hidden="true" className="flex h-32 items-end gap-1">
            {p.months.map((m) => (
              <div
                key={m.month}
                className="bg-primary flex-1 rounded-t"
                style={{ height: `${Math.max(2, (Math.max(0, m.cents) / max) * 100)}%` }}
                title={`${monthName(m.month)}: ${rand(m.cents)}`}
              />
            ))}
          </div>
          <table className="sr-only">
            <caption>{__('Earnings by month')}</caption>
            <tbody>
              {p.months.map((m) => (
                <tr key={m.month}>
                  <th scope="row">{monthName(m.month)}</th>
                  <td>{rand(m.cents)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </CardContent>
      </Card>

      <Card>
        <CardContent className="grid gap-2 pt-6 text-sm">
          <p>
            {__('Your link:')} <span className="font-mono break-all">{p.link}</span> {__('(code')}{' '}
            <span className="font-mono">{p.code}</span>)
          </p>
          {!p.hasBank && (
            <p>
              <Link className="underline" href="/agent/bank">
                {__('Add your banking details')}
              </Link>{' '}
              {__('so WURK can pay you.')}
            </p>
          )}
        </CardContent>
      </Card>
    </AgentLayout>
  );
}

function Tile({ label, value, hint }: { label: string; value: string; hint?: string }) {
  return (
    <li className="border-border grid gap-1 rounded-lg border p-4">
      <span className="text-fg-muted text-sm">{label}</span>
      <span className="text-2xl font-semibold">{value}</span>
      {hint && <span className="text-fg-muted text-sm">{hint}</span>}
    </li>
  );
}
