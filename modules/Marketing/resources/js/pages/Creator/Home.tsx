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
  /** Sprint 77: paid collaborations */
  collaborations?: CreatorCollab[];
  earned?: number;
  feePercent?: number;
}

interface CreatorCollab {
  id: string;
  business: string;
  title: string;
  deliverables: string;
  brief: string;
  due_on: string;
  price_cents: number;
  payout_cents: number;
  counter_cents: number | null;
  status: string;
  delivery: { url: string }[];
  changes_asked: string | null;
  link: string | null;
  paid_out_at: string | null;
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

      <PaidWork
        items={props.collaborations ?? []}
        earned={props.earned ?? 0}
        feePercent={props.feePercent ?? 10}
      />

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

const STEP: Record<string, string> = {
  proposed: 'New brief — answer it',
  countered: 'Waiting for them to agree to your price',
  accepted: 'Waiting for them to pay',
  funded: 'Paid — make it and add your links',
  delivered: 'Waiting for their approval',
  approved: 'Approved — WURK pays you within 5 working days',
  paid_out: 'Paid to you',
  disputed: 'WURK is looking at it',
  refunded: 'Refunded to the business',
};

/** Sprint 77: briefs to answer, work to deliver, and what WURK has paid them. */
function PaidWork({
  items,
  earned,
  feePercent,
}: {
  items: CreatorCollab[];
  earned: number;
  feePercent: number;
}) {
  const [countering, setCountering] = useState<string | null>(null);
  const [delivering, setDelivering] = useState<string | null>(null);
  const post = (id: string, action: string, data: Record<string, unknown> = {}) =>
    router.post(`/creator/collaborations/${id}/${action}`, data as never, { preserveScroll: true });
  return (
    <Card id="collaborations" className="scroll-mt-20">
      <CardHeader>
        <CardTitle>{__('Paid work')}</CardTitle>
        <CardDescription>
          {__(
            'Businesses pay WURK before you start, so the money is there. You get the price less WURK’s :p% once they approve your posts (or 7 days after you deliver).',
            { p: String(feePercent) },
          )}{' '}
          {earned > 0 && __('Paid to you so far: :r.', { r: zar(earned) })}
        </CardDescription>
      </CardHeader>
      <CardContent>
        {items.length === 0 ? (
          <p className="text-fg-muted text-sm">
            {__('No paid briefs yet. Keep your profile complete and your rates up to date.')}
          </p>
        ) : (
          <ul className="divide-border grid divide-y">
            {items.map((c) => (
              <li key={c.id} className="grid gap-2 py-4 text-sm">
                <div className="flex flex-wrap items-center gap-2">
                  <span className="font-semibold">{c.title}</span>
                  <span className="text-fg-muted">
                    · {c.business} · {__('by :date', { date: c.due_on })}
                  </span>
                  <Badge
                    tone={c.status === 'proposed' || c.status === 'funded' ? 'warning' : 'neutral'}
                  >
                    {__(STEP[c.status] ?? c.status)}
                  </Badge>
                </div>
                <p>
                  {__(':r — you get :you', { r: zar(c.price_cents), you: zar(c.payout_cents) })}
                </p>
                <p className="font-medium">{c.deliverables}</p>
                <p className="text-fg-muted whitespace-pre-line">{c.brief}</p>
                {c.changes_asked && c.status === 'funded' && (
                  <p className="bg-warning-3 rounded-md p-2">
                    {__('They asked for changes:')} {c.changes_asked}
                  </p>
                )}
                {c.link && ['funded', 'delivered'].includes(c.status) && (
                  <p>
                    {__('Share this link in your posts, so they can see what you brought:')}{' '}
                    <span className="font-mono break-all">{c.link}</span>
                  </p>
                )}
                {c.status === 'proposed' && countering !== c.id && (
                  <div className="flex flex-wrap gap-2">
                    <Button size="sm" onClick={() => post(c.id, 'accept')}>
                      {__('Accept :r', { r: zar(c.price_cents) })}
                    </Button>
                    <Button size="sm" variant="secondary" onClick={() => setCountering(c.id)}>
                      {__('Suggest another price')}
                    </Button>
                    <Button size="sm" variant="ghost" onClick={() => post(c.id, 'decline')}>
                      {__('No thanks')}
                    </Button>
                  </div>
                )}
                {countering === c.id && (
                  <CounterForm
                    onSend={(price, note) => {
                      post(c.id, 'counter', { price, note });
                      setCountering(null);
                    }}
                    onCancel={() => setCountering(null)}
                  />
                )}
                {c.status === 'funded' &&
                  (delivering === c.id ? (
                    <DeliverForm
                      onSend={(links, note) => {
                        post(c.id, 'deliver', { links, note });
                        setDelivering(null);
                      }}
                      onCancel={() => setDelivering(null)}
                    />
                  ) : (
                    <Button
                      size="sm"
                      className="justify-self-start"
                      onClick={() => setDelivering(c.id)}
                    >
                      {__('Add the links to your posts')}
                    </Button>
                  ))}
                {c.delivery.length > 0 && c.status !== 'funded' && (
                  <ul className="grid gap-1">
                    {c.delivery.map((d) => (
                      <li key={d.url} className="break-all">
                        {d.url}
                      </li>
                    ))}
                  </ul>
                )}
              </li>
            ))}
          </ul>
        )}
      </CardContent>
    </Card>
  );
}

function CounterForm({
  onSend,
  onCancel,
}: {
  onSend: (price: string, note: string) => void;
  onCancel: () => void;
}) {
  const [price, setPrice] = useState('');
  const [note, setNote] = useState('');
  return (
    <form
      className="grid gap-2 sm:grid-cols-[10rem_1fr_auto]"
      onSubmit={(e) => {
        e.preventDefault();
        onSend(price, note);
      }}
    >
      <label className="grid gap-1 text-sm font-medium">
        {__('Your price (R)')}
        <input
          inputMode="decimal"
          required
          value={price}
          onChange={(e) => setPrice(e.target.value)}
          className="border-border h-10 rounded-md border px-2"
        />
      </label>
      <label className="grid gap-1 text-sm font-medium">
        {__('Why (optional)')}
        <input
          value={note}
          maxLength={300}
          onChange={(e) => setNote(e.target.value)}
          className="border-border h-10 rounded-md border px-2"
        />
      </label>
      <div className="flex items-end gap-2">
        <Button type="submit" size="sm">
          {__('Send')}
        </Button>
        <Button type="button" size="sm" variant="ghost" onClick={onCancel}>
          {__('Cancel')}
        </Button>
      </div>
    </form>
  );
}

function DeliverForm({
  onSend,
  onCancel,
}: {
  onSend: (links: string[], note: string) => void;
  onCancel: () => void;
}) {
  const [links, setLinks] = useState('');
  const [note, setNote] = useState('');
  return (
    <form
      className="grid gap-2"
      onSubmit={(e) => {
        e.preventDefault();
        onSend(
          links
            .split(/\s+/)
            .map((l) => l.trim())
            .filter(Boolean)
            .slice(0, 10),
          note,
        );
      }}
    >
      <label className="grid gap-1 text-sm font-medium">
        {__('Links to your posts (one per line)')}
        <textarea
          required
          rows={3}
          value={links}
          onChange={(e) => setLinks(e.target.value)}
          placeholder="https://www.instagram.com/p/…"
          className="border-border rounded-md border p-2"
        />
      </label>
      <label className="grid gap-1 text-sm font-medium">
        {__('A note for them (optional)')}
        <input
          value={note}
          maxLength={600}
          onChange={(e) => setNote(e.target.value)}
          className="border-border h-10 rounded-md border px-2"
        />
      </label>
      <div className="flex gap-2">
        <Button type="submit" size="sm">
          {__('Send for approval')}
        </Button>
        <Button type="button" size="sm" variant="ghost" onClick={onCancel}>
          {__('Cancel')}
        </Button>
      </div>
    </form>
  );
}
