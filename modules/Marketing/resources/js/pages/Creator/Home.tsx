import { router, useForm } from '@inertiajs/react';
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
import { __, zar } from '@/i18n';
import { CreatorLayout } from '../../components/CreatorLayout';
import {
  Completeness,
  InfluencerProfileForm,
  type ProfileFormData,
} from '../../components/InfluencerProfileForm';

interface Plan {
  key: string;
  name: string;
  monthly_cents: number;
  businesses: number;
  samples: number;
  verified: boolean;
  featured: boolean;
  quotes: { months: number; amount_cents: number; until: string }[];
}

interface Request {
  id: string;
  business: string;
  message: string;
  status: string;
  rate_bp: number | null;
  new_customer_cents: number | null;
  at: string;
}

interface Props {
  profile: ProfileFormData;
  plan: { key: string; name: string; businesses: number; samples: number };
  planUntil: string | null;
  working: number;
  requests: Request[];
  plans: Plan[];
  methods: { provider: string; name: string }[];
  payments: {
    reference: string;
    plan: string;
    months: number;
    amount_cents: number;
    paid_at: string | null;
    until: string | null;
  }[];
  niches: string[];
  platforms: string[];
  directoryOn: boolean;
  publicUrl: string;
}

const date = (iso: string) =>
  new Date(iso).toLocaleDateString('en-ZA', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'Africa/Johannesburg',
  });

function terms(r: Pick<Request, 'rate_bp' | 'new_customer_cents'>) {
  const parts = [
    r.rate_bp !== null ? __(':p% of every sale you bring', { p: String(r.rate_bp / 100) }) : null,
    r.new_customer_cents !== null
      ? __(':r for each new customer', { r: zar(r.new_customer_cents) })
      : null,
  ].filter(Boolean);
  return parts.length ? parts.join(' · ') : __('Their usual partner rate');
}

/** The influencer's back office (Sprint 69): requests, the businesses they work with, their plan, and their profile. */
export default function CreatorHome(props: Props) {
  const { profile, plan } = props;
  const limit = plan.businesses === 0 ? null : plan.businesses;
  const full = limit !== null && props.working >= limit;
  const open = props.requests.filter((r) => r.status === 'sent');
  const accepted = props.requests.filter((r) => r.status === 'accepted');
  return (
    <CreatorLayout
      title={__('Hi :name', { name: profile.name.split(' ')[0] ?? profile.name })}
      signedIn
    >
      <Card>
        <CardHeader>
          <CardTitle>
            {profile.status === 'live'
              ? __('Your profile is live')
              : profile.status === 'paused'
                ? __('Your profile is paused')
                : __('Finish your profile')}
          </CardTitle>
          <CardDescription>
            {profile.status === 'live'
              ? props.directoryOn
                ? __('Businesses near you can find you and send requests.')
                : __(
                    'Approved — it shows to businesses as soon as WURK opens the influencer directory.',
                  )
              : profile.status === 'paused'
                ? __(
                    'WURK has paused your profile. Your partnerships carry on; contact WURK to restart it.',
                  )
                : profile.missing.length === 0
                  ? __('Complete — WURK is checking it and will put it live.')
                  : __('When it’s 100% complete, WURK checks it and puts it live.')}
          </CardDescription>
        </CardHeader>
        <CardContent className="grid gap-3">
          <Completeness profile={profile} />
          {profile.status === 'live' && props.directoryOn && (
            <a
              href={props.publicUrl}
              className="text-link text-sm underline"
              target="_blank"
              rel="noopener"
            >
              {__('See your public profile')}
            </a>
          )}
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>{__('Requests from businesses')}</CardTitle>
          <CardDescription>
            {limit === null
              ? __('You work with :n businesses. Your plan has no limit.', {
                  n: String(props.working),
                })
              : __('You work with :n of :limit businesses your plan allows.', {
                  n: String(props.working),
                  limit: String(limit),
                })}
          </CardDescription>
        </CardHeader>
        <CardContent className="grid gap-3">
          {open.length === 0 && (
            <p className="text-fg-muted text-sm">{__('No new requests right now.')}</p>
          )}
          {open.map((r) => (
            <div key={r.id} className="border-border grid gap-2 rounded-lg border p-3">
              <p className="font-semibold">{r.business}</p>
              <p className="text-sm whitespace-pre-line">{r.message}</p>
              <p className="text-sm font-medium">{terms(r)}</p>
              {full && (
                <p className="text-warning-11 text-sm">
                  {__('Your plan is full. Upgrade below, or end one partnership, to accept.')}
                </p>
              )}
              <div className="flex gap-2">
                <Button
                  size="sm"
                  disabled={full}
                  onClick={() =>
                    router.post(`/creator/requests/${r.id}/accept`, {}, { preserveScroll: true })
                  }
                >
                  {__('Accept')}
                </Button>
                <Button
                  size="sm"
                  variant="secondary"
                  onClick={() =>
                    router.post(`/creator/requests/${r.id}/decline`, {}, { preserveScroll: true })
                  }
                >
                  {__('Decline')}
                </Button>
              </div>
            </div>
          ))}
          {accepted.length > 0 && (
            <>
              <h3 className="mt-2 font-semibold">{__('Businesses you promote')}</h3>
              <ul className="grid gap-2">
                {accepted.map((r) => (
                  <li
                    key={r.id}
                    className="flex flex-wrap items-center justify-between gap-2 text-sm"
                  >
                    <span>
                      <span className="font-medium">{r.business}</span> · {terms(r)}
                    </span>
                    <Button
                      size="sm"
                      variant="ghost"
                      onClick={() =>
                        router.post(`/creator/requests/${r.id}/end`, {}, { preserveScroll: true })
                      }
                    >
                      {__('End')}
                    </Button>
                  </li>
                ))}
              </ul>
              <p className="text-fg-muted text-sm">
                {__('Your link for each business, and what you’ve earned there this month, are in')}{' '}
                <a href="/" className="text-link underline">
                  {__('My WURK')}
                </a>
                .
              </p>
            </>
          )}
        </CardContent>
      </Card>

      <PlanCard {...props} />

      <Card>
        <CardHeader>
          <CardTitle>{__('Your profile')}</CardTitle>
          <CardDescription>
            {__('Businesses see everything here except your phone, email and bank details.')}
          </CardDescription>
        </CardHeader>
        <CardContent>
          <InfluencerProfileForm
            profile={profile}
            niches={props.niches}
            platforms={props.platforms}
            action="/creator"
            photoAction="/creator/photo"
            maxSamples={plan.samples}
          />
        </CardContent>
      </Card>
    </CreatorLayout>
  );
}

/** Upgrade or renew: choose a plan and how long, then pay by card (or another way WURK offers), like a business pays. */
function PlanCard({ plan, planUntil, plans, methods, payments, profile }: Props) {
  const paid = plans.filter((p) => p.monthly_cents > 0);
  const [choice, setChoice] = useState(
    paid.find((p) => p.key === plan.key)?.key ?? paid[0]?.key ?? '',
  );
  const pay = useForm({ plan: choice, months: 1, method: methods[0]?.provider ?? '' });
  const selected = paid.find((p) => p.key === choice);
  const quote = selected?.quotes.find((q) => q.months === pay.data.months);
  return (
    <Card id="plan">
      <CardHeader>
        <CardTitle>
          {__('Your plan: :plan', { plan: plan.name })}
          {planUntil && (
            <Badge className="ml-2" tone="success">
              {__('paid until :d', { d: date(planUntil) })}
            </Badge>
          )}
        </CardTitle>
        <CardDescription>
          {planUntil
            ? __(
                'Renew before it ends to keep it. If it isn’t renewed you move to Free — nothing is deleted and your partnerships carry on.',
              )
            : __(
                'Upgrade to work with more businesses at once, get the Verified badge and show more of your work.',
              )}
        </CardDescription>
      </CardHeader>
      <CardContent className="grid gap-4">
        <div
          className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"
          role="radiogroup"
          aria-label={__('Plans')}
        >
          {plans.map((p) => {
            const on = p.key === choice;
            const current = p.key === plan.key;
            return (
              <button
                key={p.key}
                type="button"
                role="radio"
                aria-checked={on}
                disabled={p.monthly_cents === 0}
                onClick={() => {
                  setChoice(p.key);
                  pay.setData('plan', p.key);
                }}
                className={`grid gap-1 rounded-lg border p-3 text-left text-sm ${on ? 'border-brand-9 ring-brand-9 ring-2' : 'border-border'} disabled:opacity-70`}
              >
                <span className="flex items-center justify-between font-semibold">
                  {p.name}
                  {current && <Badge>{__('Now')}</Badge>}
                </span>
                <span className="text-lg font-bold">
                  {p.monthly_cents === 0
                    ? __('Free')
                    : __(':r a month', { r: zar(p.monthly_cents) })}
                </span>
                <span>
                  {p.businesses === 0
                    ? __('Unlimited businesses')
                    : __(':n businesses at once', { n: String(p.businesses) })}
                </span>
                <span>
                  {p.samples === 0
                    ? __('Unlimited samples')
                    : __(':n samples of your work', { n: String(p.samples) })}
                </span>
                {p.verified && <span>{__('Verified badge')}</span>}
                {p.featured && <span>{__('Shown first in your area')}</span>}
              </button>
            );
          })}
        </div>
        {selected && (
          <form
            className="grid gap-3"
            onSubmit={(e) => {
              e.preventDefault();
              pay.post('/creator/pay');
            }}
          >
            <fieldset className="flex flex-wrap gap-2">
              <legend className="mb-1 text-sm font-medium">{__('How long')}</legend>
              {selected.quotes.map((q) => (
                <label
                  key={q.months}
                  className={`flex cursor-pointer items-center gap-2 rounded-full border px-3 py-1.5 text-sm ${pay.data.months === q.months ? 'border-brand-9 bg-brand-3' : 'border-border'}`}
                >
                  <input
                    type="radio"
                    name="months"
                    className="sr-only"
                    checked={pay.data.months === q.months}
                    onChange={() => pay.setData('months', q.months)}
                  />
                  {q.months === 1 ? __('1 month') : __(':n months', { n: String(q.months) })}
                </label>
              ))}
            </fieldset>
            {methods.length > 1 && (
              <label className="grid gap-1 text-sm font-medium">
                {__('Pay with')}
                <select
                  className="border-border bg-surface h-10 rounded-md border px-2"
                  value={pay.data.method}
                  onChange={(e) => pay.setData('method', e.target.value)}
                >
                  {methods.map((m) => (
                    <option key={m.provider} value={m.provider}>
                      {m.name}
                    </option>
                  ))}
                </select>
              </label>
            )}
            {quote && (
              <p className="text-sm">
                {__('You pay :r now (VAT included). :plan runs until :d.', {
                  r: zar(quote.amount_cents),
                  plan: selected.name,
                  d: date(quote.until),
                })}
              </p>
            )}
            {pay.errors.plan && <p className="text-danger-11 text-sm">{pay.errors.plan}</p>}
            {methods.length > 0 ? (
              <Button type="submit" className="justify-self-start" loading={pay.processing}>
                {selected.key === plan.key && planUntil
                  ? __('Renew and pay')
                  : __('Upgrade and pay')}
              </Button>
            ) : (
              <div className="grid gap-2">
                <p className="text-fg-muted text-sm">
                  {__(
                    'Online payment isn’t switched on yet. Ask for this plan and WURK will send you an invoice.',
                  )}
                </p>
                <Button
                  type="button"
                  variant="secondary"
                  className="justify-self-start"
                  disabled={profile.plan_requested === selected.key}
                  onClick={() =>
                    router.post('/creator/plan', { plan: selected.key }, { preserveScroll: true })
                  }
                >
                  {profile.plan_requested === selected.key
                    ? __('Asked — WURK will be in touch')
                    : __('Ask for :plan', { plan: selected.name })}
                </Button>
              </div>
            )}
          </form>
        )}
        {payments.length > 0 && (
          <details className="text-sm">
            <summary className="cursor-pointer font-medium">{__('Payments')}</summary>
            <ul className="mt-2 grid gap-1">
              {payments.map((p) => (
                <li key={p.reference} className="flex flex-wrap justify-between gap-2">
                  <span>
                    {p.paid_at && date(p.paid_at)} · {p.plan} ·{' '}
                    {p.months === 1 ? __('1 month') : __(':n months', { n: String(p.months) })}
                  </span>
                  <span className="tabular-nums">{zar(p.amount_cents)}</span>
                </li>
              ))}
            </ul>
          </details>
        )}
      </CardContent>
    </Card>
  );
}
