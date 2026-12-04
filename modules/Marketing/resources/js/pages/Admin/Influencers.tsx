import { Head, Link, router, useForm } from '@inertiajs/react';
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
import { Switch } from '@/design-system/components/choice';
import { PageHeader, StatCard } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __, zar } from '@/i18n';

interface Row {
  id: string;
  name: string;
  city: string | null;
  status: string;
  plan: string;
  plan_requested: string | null;
  completeness: number;
  followers: number;
  businesses: number;
  sample: boolean;
  linked: boolean;
}

interface Props {
  on: boolean;
  status: string | null;
  counts: { draft: number; ready: number; live: number; paused: number; samples: number };
  influencers: Row[];
  requests: { business: string; influencer: string | null; status: string; at: string }[];
  nominations: {
    id: string;
    name: string;
    contact: string;
    links: string | null;
    note: string | null;
  }[];
  myUrl: string;
  /** Sprint 77 */
  collabFeePercent?: number;
  collaborations?: AdminCollab[];
}

interface AdminCollab {
  id: string;
  business: string;
  creator: string;
  creator_id: string;
  title: string;
  status: string;
  price_cents: number;
  fee_cents: number;
  payout_cents: number;
  has_bank: boolean;
  problem: string | null;
  delivery: { url: string }[];
  reference: string | null;
  approved_at: string | null;
  paid_out_at: string | null;
  payout_reference: string | null;
}

const TONE: Record<string, 'success' | 'warning' | 'neutral'> = {
  live: 'success',
  paused: 'warning',
  draft: 'neutral',
};

/** Admin → Influencers (Sprint 69): the switch, accounts and approval, plans, requests and businesses' suggestions. */
export default function Influencers(props: Props) {
  const create = useForm({ name: '', phone: '', email: '' });
  const filters: [string | null, string][] = [
    [null, __('All')],
    ['draft', __('Waiting')],
    ['live', __('Live')],
    ['paused', __('Paused')],
  ];
  return (
    <AppShell title={__('Influencers')}>
      <Head title={__('Influencers')} />
      <div className="grid gap-6">
        <PageHeader
          title={__('Influencers')}
          description={__(
            'You create each influencer’s account; they complete their profile at :url; you approve it when it’s 100% complete.',
            { url: props.myUrl },
          )}
          actions={
            <Link href="/influencers/plans" className="text-link text-sm font-semibold underline">
              {__('Influencer plans')}
            </Link>
          }
        />
        <Card>
          <CardHeader>
            <CardTitle>{__('Influencer directory')}</CardTitle>
            <CardDescription>
              {props.on
                ? __(
                    'Open: approved influencers show on the website, and Grow and Pro businesses see Marketing → Influencers.',
                  )
                : __('Closed: nobody sees influencers yet. Approve your first ones, then open it.')}
            </CardDescription>
          </CardHeader>
          <CardContent>
            <label className="flex items-center gap-2 text-sm font-medium">
              <Switch
                checked={props.on}
                onCheckedChange={(v) =>
                  router.put('/influencers/switch', { on: v }, { preserveScroll: true })
                }
              />
              {props.on ? __('Open') : __('Closed')}
            </label>
          </CardContent>
        </Card>
        <div className="grid gap-4 sm:grid-cols-4">
          <StatCard label={__('Live')} value={String(props.counts.live)} />
          <StatCard label={__('Ready to approve')} value={String(props.counts.ready)} />
          <StatCard
            label={__('Still completing')}
            value={String(props.counts.draft - props.counts.ready)}
          />
          <StatCard label={__('Samples')} value={String(props.counts.samples)} />
        </div>
        <Card>
          <CardHeader>
            <CardTitle>{__('Add an influencer')}</CardTitle>
            <CardDescription>
              {__('They sign in with this phone number or email to complete their profile.')}
            </CardDescription>
          </CardHeader>
          <CardContent>
            <form
              className="grid gap-3 sm:grid-cols-[1fr_1fr_1fr_auto] sm:items-end"
              onSubmit={(e) => {
                e.preventDefault();
                create.post('/influencers');
              }}
            >
              <Field label={__('Name')} error={create.errors.name}>
                <Input
                  value={create.data.name}
                  onChange={(e) => create.setData('name', e.target.value)}
                />
              </Field>
              <Field label={__('Mobile number')} error={create.errors.phone}>
                <Input
                  inputMode="tel"
                  value={create.data.phone}
                  onChange={(e) => create.setData('phone', e.target.value)}
                />
              </Field>
              <Field label={__('Email')} error={create.errors.email}>
                <Input
                  type="email"
                  value={create.data.email}
                  onChange={(e) => create.setData('email', e.target.value)}
                />
              </Field>
              <Button type="submit" loading={create.processing}>
                {__('Create account')}
              </Button>
            </form>
          </CardContent>
        </Card>
        {props.nominations.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Suggested by businesses')}</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-3">
              {props.nominations.map((n) => (
                <div
                  key={n.id}
                  className="border-border flex flex-wrap items-start justify-between gap-3 rounded-lg border p-3 text-sm"
                >
                  <div>
                    <p className="font-semibold">{n.name}</p>
                    <p>{n.contact}</p>
                    {n.links && <p className="text-fg-muted break-all">{n.links}</p>}
                    {n.note && <p className="text-fg-muted">{n.note}</p>}
                  </div>
                  <div className="flex gap-2">
                    <Button
                      size="sm"
                      onClick={() => router.post(`/influencers/nominations/${n.id}`, { add: true })}
                    >
                      {__('Add as draft')}
                    </Button>
                    <Button
                      size="sm"
                      variant="secondary"
                      onClick={() =>
                        router.post(
                          `/influencers/nominations/${n.id}`,
                          { add: false },
                          { preserveScroll: true },
                        )
                      }
                    >
                      {__('Decline')}
                    </Button>
                  </div>
                </div>
              ))}
            </CardContent>
          </Card>
        )}
        <nav aria-label={__('Show')} className="flex flex-wrap gap-2">
          {filters.map(([key, label]) => (
            <Link
              key={label}
              href={key ? `/influencers?status=${key}` : '/influencers'}
              className={`rounded-full px-3 py-1 text-sm ${props.status === key ? 'bg-brand-9 text-white' : 'ring-border ring-1'}`}
            >
              {label}
            </Link>
          ))}
        </nav>
        <div tabIndex={0} className="border-border relative overflow-x-auto rounded-xl border">
          <table className="w-full text-sm">
            <thead className="bg-sunken text-fg-muted text-left">
              <tr>
                <th scope="col" className="px-4 py-3 font-medium">
                  {__('Influencer')}
                </th>
                <th scope="col" className="px-4 py-3 font-medium">
                  {__('Status')}
                </th>
                <th scope="col" className="px-4 py-3 font-medium">
                  {__('Profile')}
                </th>
                <th scope="col" className="px-4 py-3 font-medium">
                  {__('Plan')}
                </th>
                <th scope="col" className="px-4 py-3 text-right font-medium">
                  {__('Businesses')}
                </th>
                <th scope="col" className="px-4 py-3 font-medium">
                  <span className="sr-only">{__('Actions')}</span>
                </th>
              </tr>
            </thead>
            <tbody>
              {props.influencers.length === 0 && (
                <tr>
                  <td colSpan={6} className="text-fg-muted px-4 py-6 text-center">
                    {__('No influencers here yet.')}
                  </td>
                </tr>
              )}
              {props.influencers.map((i) => (
                <tr key={i.id} className="border-border border-t">
                  <th scope="row" className="px-4 py-3 text-left font-normal">
                    <Link href={`/influencers/${i.id}`} className="font-semibold hover:underline">
                      {i.name}
                    </Link>
                    {i.sample && (
                      <Badge className="ml-2" tone="warning">
                        {__('Sample')}
                      </Badge>
                    )}
                    <span className="text-fg-muted block">
                      {[i.city, `${i.followers.toLocaleString('en-ZA')} ${__('followers')}`]
                        .filter(Boolean)
                        .join(' · ')}
                    </span>
                  </th>
                  <td className="px-4 py-3">
                    <Badge tone={TONE[i.status] ?? 'neutral'}>{i.status}</Badge>
                  </td>
                  <td className="px-4 py-3 tabular-nums">{i.completeness}%</td>
                  <td className="px-4 py-3">
                    {i.plan}
                    {i.plan_requested && (
                      <Badge className="ml-2" tone="info">
                        {__('wants :p', { p: i.plan_requested })}
                      </Badge>
                    )}
                  </td>
                  <td className="px-4 py-3 text-right tabular-nums">{i.businesses}</td>
                  <td className="px-4 py-3 text-right">
                    {i.status !== 'live' && i.completeness === 100 && (
                      <Button
                        size="sm"
                        onClick={() =>
                          router.post(
                            `/influencers/${i.id}/status`,
                            { status: 'live' },
                            { preserveScroll: true },
                          )
                        }
                      >
                        {__('Approve')}
                      </Button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {props.requests.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Latest requests')}</CardTitle>
            </CardHeader>
            <CardContent>
              <ul className="grid gap-1 text-sm">
                {props.requests.map((r, idx) => (
                  <li key={idx}>
                    {r.business} → {r.influencer ?? '—'} · <Badge>{r.status}</Badge>
                  </li>
                ))}
              </ul>
            </CardContent>
          </Card>
        )}
        <Card>
          <CardHeader>
            <CardTitle>{__('Sample influencers')}</CardTitle>
            <CardDescription>
              {__(
                'Twelve invented creators in different towns, so the directory has something to show. Marked “Sample”, no photos, no contact details, hidden from search engines. Remove them before you launch.',
              )}
            </CardDescription>
          </CardHeader>
          <CardContent className="flex flex-wrap gap-3">
            <Button
              variant="secondary"
              onClick={() => router.post('/influencers/samples', {}, { preserveScroll: true })}
            >
              {__('Add samples')}
            </Button>
            {props.counts.samples > 0 && (
              <Button
                variant="danger"
                onClick={() => router.delete('/influencers/samples', { preserveScroll: true })}
              >
                {__('Remove all :n samples', { n: String(props.counts.samples) })}
              </Button>
            )}
          </CardContent>
        </Card>
        <CollabsCard items={props.collaborations ?? []} fee={props.collabFeePercent ?? 10} />
      </div>
    </AppShell>
  );
}

/** Sprint 77: paid collaborations — WURK's fee, what's owed to creators, and problems to settle. */
function CollabsCard({ items, fee }: { items: AdminCollab[]; fee: number }) {
  const feeForm = useForm({ percent: String(fee) });
  const [refs, setRefs] = useState<Record<string, string>>({});
  const owed = items.filter((c) => c.status === 'approved');
  const disputed = items.filter((c) => c.status === 'disputed');
  const rest = items.filter((c) => c.status !== 'approved' && c.status !== 'disputed');
  const rand = (cents: number) => zar(cents);
  return (
    <Card>
      <CardHeader>
        <CardTitle>{__('Paid collaborations')}</CardTitle>
        <CardDescription>
          {__(
            'Businesses pay WURK up front; WURK pays creators by bank transfer once the work is approved. Problems come here to settle.',
          )}
        </CardDescription>
      </CardHeader>
      <CardContent className="grid gap-6">
        <form
          className="flex flex-wrap items-end gap-2"
          onSubmit={(e) => {
            e.preventDefault();
            feeForm.put('/influencers/collaborations/fee', { preserveScroll: true });
          }}
        >
          <Field label={__('WURK’s fee on new collaborations (%)')} error={feeForm.errors.percent}>
            <Input
              inputMode="decimal"
              className="w-28"
              value={feeForm.data.percent}
              onChange={(e) => feeForm.setData('percent', e.target.value)}
            />
          </Field>
          <Button type="submit" variant="secondary" loading={feeForm.processing}>
            {__('Save')}
          </Button>
        </form>

        <section aria-labelledby="owed-h" className="grid gap-2">
          <h3 id="owed-h" className="font-semibold">
            {__('Owed to creators (:n)', { n: String(owed.length) })}
          </h3>
          {owed.length === 0 && <p className="text-fg-muted text-sm">{__('Nothing owed.')}</p>}
          {owed.map((c) => (
            <form
              key={c.id}
              className="border-border grid gap-2 rounded-lg border p-3 text-sm sm:grid-cols-[1fr_auto] sm:items-end"
              onSubmit={(e) => {
                e.preventDefault();
                router.post(
                  `/influencers/collaborations/${c.id}/paid-out`,
                  { reference: refs[c.id] ?? '' },
                  { preserveScroll: true },
                );
              }}
            >
              <div className="grid gap-1">
                <span>
                  <span className="font-semibold">{rand(c.payout_cents)}</span> {__('to')}{' '}
                  <Link href={`/influencers/${c.creator_id}`} className="text-link underline">
                    {c.creator}
                  </Link>{' '}
                  · {c.title} · {c.business}
                </span>
                <span className="text-fg-muted">
                  {__('Paid by the business :p, WURK’s fee :f.', {
                    p: rand(c.price_cents),
                    f: rand(c.fee_cents),
                  })}{' '}
                  {!c.has_bank && <Badge tone="warning">{__('No bank details yet')}</Badge>}
                </span>
                <Field label={__('Bank payment reference')}>
                  <Input
                    required
                    value={refs[c.id] ?? ''}
                    onChange={(e) => setRefs({ ...refs, [c.id]: e.target.value })}
                  />
                </Field>
              </div>
              <Button type="submit" size="sm">
                {__('Mark paid')}
              </Button>
            </form>
          ))}
        </section>

        <section aria-labelledby="disputed-h" className="grid gap-2">
          <h3 id="disputed-h" className="font-semibold">
            {__('Problems to settle (:n)', { n: String(disputed.length) })}
          </h3>
          {disputed.length === 0 && <p className="text-fg-muted text-sm">{__('None.')}</p>}
          {disputed.map((c) => (
            <div key={c.id} className="border-border grid gap-2 rounded-lg border p-3 text-sm">
              <span>
                <span className="font-semibold">{c.title}</span> · {c.business} → {c.creator} ·{' '}
                {rand(c.price_cents)}{' '}
                {c.reference && <span className="text-fg-muted">({c.reference})</span>}
              </span>
              <p className="bg-danger-3 rounded-md p-2">{c.problem}</p>
              {c.delivery.length > 0 && (
                <ul className="grid gap-1">
                  {c.delivery.map((d) => (
                    <li key={d.url}>
                      <a
                        href={d.url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="text-link break-all underline"
                      >
                        {d.url}
                      </a>
                    </li>
                  ))}
                </ul>
              )}
              <div className="flex flex-wrap gap-2">
                <Button
                  size="sm"
                  onClick={() =>
                    router.post(
                      `/influencers/collaborations/${c.id}/settle`,
                      { outcome: 'pay' },
                      { preserveScroll: true },
                    )
                  }
                >
                  {__('Pay the creator')}
                </Button>
                <Button
                  size="sm"
                  variant="secondary"
                  onClick={() =>
                    router.post(
                      `/influencers/collaborations/${c.id}/settle`,
                      { outcome: 'refund' },
                      { preserveScroll: true },
                    )
                  }
                >
                  {__('Refund the business')}
                </Button>
              </div>
            </div>
          ))}
        </section>

        {rest.length > 0 && (
          <section aria-labelledby="latest-h" className="grid gap-2">
            <h3 id="latest-h" className="font-semibold">
              {__('Latest')}
            </h3>
            <ul className="grid gap-1 text-sm">
              {rest.map((c) => (
                <li key={c.id}>
                  {c.title} · {c.business} → {c.creator} · {rand(c.price_cents)} ·{' '}
                  <Badge>{c.status}</Badge>
                  {c.payout_reference && (
                    <span className="text-fg-muted"> · {c.payout_reference}</span>
                  )}
                </li>
              ))}
            </ul>
          </section>
        )}
      </CardContent>
    </Card>
  );
}
