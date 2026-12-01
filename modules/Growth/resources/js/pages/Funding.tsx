import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { rand } from '@/lib/money';
import { __ } from '@/i18n';

interface Partner {
  id: string;
  name: string;
  kind: string;
  blurb: string;
  ncr_number: string | null;
  max_amount_cents: number | null;
  website: string | null;
  fits: boolean;
  why: string | null;
  consent: string;
}

interface Props {
  snapshot: {
    months_on_wurk: number;
    monthly: { month: string; cents: number }[];
    average_cents: number;
    trend_pct: number | null;
    reviews: number;
    rating: number | null;
  };
  partners: Partner[];
  requests: {
    id: string;
    partner: string;
    amount_cents: number;
    purpose: string;
    status: string;
    funded_cents: number | null;
    date: string;
  }[];
}

const base = () => '/' + window.location.pathname.split('/')[1] + '/funding';
const STATUS: Record<string, string> = {
  sent: 'Sent',
  contacted: 'In touch',
  approved: 'Approved',
  funded: 'Paid out',
  declined: 'Not this time',
  withdrawn: 'Withdrawn',
};

function Ask({ partner, onClose }: { partner: Partner; onClose: () => void }) {
  const form = useForm({ partner: partner.id, amount: '', purpose: '', agreed: false });
  return (
    <form
      className="border-border grid gap-3 rounded-lg border p-3"
      onSubmit={(e) => {
        e.preventDefault();
        form.post(base(), { preserveScroll: true, onSuccess: onClose });
      }}
    >
      <div className="grid gap-3 sm:grid-cols-2">
        <Field label={__('How much (R)')} error={form.errors.amount}>
          <Input
            inputMode="numeric"
            value={form.data.amount}
            onChange={(e) => form.setData('amount', e.target.value.replace(/[^0-9]/g, ''))}
          />
        </Field>
        <Field label={__('What it’s for')} error={form.errors.purpose}>
          <Input
            value={form.data.purpose}
            maxLength={300}
            placeholder={__('e.g. a second chair and stock for December')}
            onChange={(e) => form.setData('purpose', e.target.value)}
          />
        </Field>
      </div>
      <label className="flex items-start gap-2 text-sm">
        <input
          type="checkbox"
          className="mt-1"
          checked={form.data.agreed}
          onChange={(e) => form.setData('agreed', e.target.checked)}
        />
        <span>{partner.consent}</span>
      </label>
      {(form.errors.agreed || form.errors.partner) && (
        <p className="text-danger-11 text-sm">{form.errors.agreed ?? form.errors.partner}</p>
      )}
      <div className="flex gap-2">
        <Button type="submit" disabled={!form.data.agreed} loading={form.processing}>
          {__('Send to :name', { name: partner.name })}
        </Button>
        <Button type="button" variant="ghost" onClick={onClose}>
          {__('Cancel')}
        </Button>
      </div>
    </form>
  );
}

/** Money → Funding (Sprint 39). */
export default function Funding({ snapshot, partners, requests }: Props) {
  const [asking, setAsking] = useState<string | null>(null);
  const top = Math.max(1, ...snapshot.monthly.map((m) => m.cents));
  return (
    <AppShell title={__('Funding')}>
      <Head title={__('Funding')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('Funding')}
          description={__(
            'Your WURK records are your proof of income — no bank statements to collect. Choose a lender WURK has checked, and your figures go to that lender only when you agree. WURK isn’t a lender, doesn’t give credit advice and never takes a cut of your sales; the lender pays WURK a referral fee.',
          )}
        />
        <Card>
          <CardHeader>
            <CardTitle>{__('Your business in figures')}</CardTitle>
            <CardDescription>{__('Exactly what a lender would see.')}</CardDescription>
          </CardHeader>
          <CardContent className="grid gap-4">
            <dl className="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
              <div>
                <dt className="text-fg-muted">{__('On WURK')}</dt>
                <dd className="text-lg font-semibold">
                  {__(':n months', { n: snapshot.months_on_wurk })}
                </dd>
              </div>
              <div>
                <dt className="text-fg-muted">{__('Average a month')}</dt>
                <dd className="text-lg font-semibold">{rand(snapshot.average_cents)}</dd>
              </div>
              <div>
                <dt className="text-fg-muted">{__('Trend')}</dt>
                <dd className="text-lg font-semibold">
                  {snapshot.trend_pct === null
                    ? '—'
                    : `${snapshot.trend_pct > 0 ? '+' : ''}${snapshot.trend_pct}%`}
                </dd>
              </div>
              <div>
                <dt className="text-fg-muted">{__('Reviews')}</dt>
                <dd className="text-lg font-semibold">
                  {snapshot.reviews}
                  {snapshot.rating !== null ? ` · ${snapshot.rating}★` : ''}
                </dd>
              </div>
            </dl>
            <ul className="grid gap-1" aria-label={__('Takings by month')}>
              {snapshot.monthly.map((m) => (
                <li
                  key={m.month}
                  className="grid grid-cols-[4rem_1fr_6rem] items-center gap-2 text-sm"
                >
                  <span className="text-fg-muted">{m.month}</span>
                  <span className="bg-bg-subtle h-2 rounded-full">
                    <span
                      className="bg-brand-9 block h-2 rounded-full"
                      style={{ width: `${(m.cents / top) * 100}%` }}
                    />
                  </span>
                  <span className="text-right tabular-nums">{rand(m.cents)}</span>
                </li>
              ))}
            </ul>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>{__('Lenders')}</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-3">
            {partners.length === 0 && (
              <p className="text-fg-muted text-sm">
                {__('WURK is choosing its lending partners. They’ll show here soon.')}
              </p>
            )}
            {partners.map((p) => (
              <div key={p.id} className="grid gap-2">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <span>
                    <span className="font-medium">{p.name}</span>{' '}
                    <span className="text-fg-muted text-sm">· {p.kind}</span>
                  </span>
                  {p.fits ? (
                    <Badge tone="success">{__('You qualify to ask')}</Badge>
                  ) : (
                    <Badge tone="neutral">{__('Not yet')}</Badge>
                  )}
                </div>
                <p className="text-sm">{p.blurb}</p>
                <p className="text-fg-muted text-xs">
                  {[
                    p.max_amount_cents
                      ? __('Up to :amount', { amount: rand(p.max_amount_cents) })
                      : null,
                    p.ncr_number ? __('NCR :n', { n: p.ncr_number }) : null,
                  ]
                    .filter(Boolean)
                    .join(' · ')}
                </p>
                {!p.fits && p.why && <p className="text-fg-muted text-sm">{p.why}</p>}
                {p.fits &&
                  (asking === p.id ? (
                    <Ask partner={p} onClose={() => setAsking(null)} />
                  ) : (
                    <Button size="sm" className="w-fit" onClick={() => setAsking(p.id)}>
                      {__('Ask :name', { name: p.name })}
                    </Button>
                  ))}
              </div>
            ))}
          </CardContent>
        </Card>

        {requests.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Your requests')}</CardTitle>
            </CardHeader>
            <CardContent>
              <ul className="divide-border grid divide-y">
                {requests.map((r) => (
                  <li
                    key={r.id}
                    className="flex flex-wrap items-center justify-between gap-2 py-3 text-sm"
                  >
                    <span>
                      <span className="font-medium">{r.partner}</span> · {rand(r.amount_cents)}
                      <span className="text-fg-muted block">
                        {r.date} · {r.purpose}
                      </span>
                    </span>
                    <span className="flex items-center gap-2">
                      <Badge tone={r.status === 'funded' ? 'success' : 'neutral'}>
                        {__(STATUS[r.status] ?? r.status)}
                        {r.funded_cents ? ` · ${rand(r.funded_cents)}` : ''}
                      </Badge>
                      {['sent', 'contacted', 'approved'].includes(r.status) && (
                        <Button
                          size="sm"
                          variant="ghost"
                          onClick={() =>
                            router.post(`${base()}/${r.id}/withdraw`, {}, { preserveScroll: true })
                          }
                        >
                          {__('Withdraw')}
                        </Button>
                      )}
                    </span>
                  </li>
                ))}
              </ul>
            </CardContent>
          </Card>
        )}
      </div>
    </AppShell>
  );
}
