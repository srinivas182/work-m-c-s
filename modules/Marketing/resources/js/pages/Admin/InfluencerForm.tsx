import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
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
import AppShell from '@/layouts/AppShell';
import { __, zar } from '@/i18n';
import {
  Completeness,
  InfluencerProfileForm,
  type ProfileFormData,
} from '../../components/InfluencerProfileForm';

interface Props {
  influencer: ProfileFormData;
  plans: { key: string; name: string; monthly_cents: number; businesses: number }[];
  niches: string[];
  platforms: string[];
  businesses: number;
  payments: {
    reference: string;
    plan: string;
    months: number;
    amount_cents: number;
    status: string;
    at: string;
    until: string | null;
  }[];
}

const date = (iso: string) =>
  new Date(iso).toLocaleDateString('en-ZA', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'Africa/Johannesburg',
  });

/** Admin → Influencers → one influencer (Sprint 69): check or complete the profile, approve, pause, plan, remove. */
export default function InfluencerForm({
  influencer: i,
  plans,
  niches,
  platforms,
  businesses,
  payments,
}: Props) {
  const errors = usePage().props.errors as Record<string, string | undefined>;
  const plan = useForm({ plan: i.plan_requested ?? i.plan, months: 1 });
  return (
    <AppShell title={i.name}>
      <Head title={i.name} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          eyebrow={__('Influencers')}
          title={i.name}
          description={[i.phone, i.email].filter(Boolean).join(' · ')}
          actions={
            <Link href="/influencers" className="text-link text-sm underline">
              {__('All influencers')}
            </Link>
          }
        />
        <Card>
          <CardHeader>
            <CardTitle className="flex flex-wrap items-center gap-2">
              {__('Status')}{' '}
              <Badge
                tone={
                  i.status === 'live' ? 'success' : i.status === 'paused' ? 'warning' : 'neutral'
                }
              >
                {i.status}
              </Badge>
              {i.sample && <Badge tone="warning">{__('Sample')}</Badge>}
              {i.verified && <Badge tone="info">{__('Verified')}</Badge>}
            </CardTitle>
            <CardDescription>
              {__('Works with :n businesses now.', { n: String(businesses) })}
            </CardDescription>
          </CardHeader>
          <CardContent className="grid gap-4">
            <Completeness profile={i} />
            {errors.profile && <p className="text-danger-11 text-sm">{errors.profile}</p>}
            <div className="flex flex-wrap gap-2">
              {i.status !== 'live' && (
                <Button
                  disabled={i.completeness < 100}
                  onClick={() =>
                    router.post(
                      `/influencers/${i.id}/status`,
                      { status: 'live' },
                      { preserveScroll: true },
                    )
                  }
                >
                  {__('Approve and put live')}
                </Button>
              )}
              {i.status === 'live' && (
                <Button
                  variant="secondary"
                  onClick={() =>
                    router.post(
                      `/influencers/${i.id}/status`,
                      { status: 'paused' },
                      { preserveScroll: true },
                    )
                  }
                >
                  {__('Pause')}
                </Button>
              )}
              <Button
                variant="secondary"
                onClick={() =>
                  router.post(
                    `/influencers/${i.id}/status`,
                    { status: i.status, verified: !i.verified },
                    { preserveScroll: true },
                  )
                }
              >
                {i.verified ? __('Remove Verified badge') : __('Mark followers verified')}
              </Button>
              <Button
                variant="danger"
                onClick={() => {
                  if (
                    window.confirm(
                      __('Remove :name? Their partnerships end; what they earned stays theirs.', {
                        name: i.name,
                      }),
                    )
                  )
                    router.delete(`/influencers/${i.id}`);
                }}
              >
                {__('Remove')}
              </Button>
            </div>
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>{__('Plan')}</CardTitle>
            <CardDescription>
              {__(
                'Influencers pay by card in their back office and the plan switches on by itself. Use this only for an invoice paid by EFT.',
              )}
              {i.plan_requested && ` ${__('They asked for :p.', { p: i.plan_requested })}`}
            </CardDescription>
          </CardHeader>
          <CardContent className="grid gap-4">
            <p className="text-sm">
              {__('Now: :p', { p: i.plan })}
              {i.plan_until && ` · ${__('paid until :d', { d: date(i.plan_until) })}`}
            </p>
            <form
              className="flex flex-wrap items-end gap-3"
              onSubmit={(e) => {
                e.preventDefault();
                plan.post(`/influencers/${i.id}/plan`, { preserveScroll: true });
              }}
            >
              <label className="grid gap-1 text-sm font-medium">
                {__('Plan')}
                <select
                  className="border-border bg-surface h-10 rounded-md border px-2"
                  value={plan.data.plan}
                  onChange={(e) => plan.setData('plan', e.target.value)}
                >
                  {plans.map((p) => (
                    <option key={p.key} value={p.key}>
                      {p.name} ({p.monthly_cents === 0 ? __('free') : zar(p.monthly_cents)})
                    </option>
                  ))}
                </select>
              </label>
              <label className="grid gap-1 text-sm font-medium">
                {__('Months paid')}
                <input
                  type="number"
                  min={1}
                  max={24}
                  className="border-border bg-surface h-10 w-24 rounded-md border px-2"
                  value={plan.data.months}
                  onChange={(e) => plan.setData('months', Number(e.target.value) || 1)}
                />
              </label>
              <Button type="submit" variant="secondary" loading={plan.processing}>
                {__('Save plan')}
              </Button>
            </form>
            {payments.length > 0 && (
              <ul className="grid gap-1 text-sm">
                {payments.map((p) => (
                  <li key={p.reference} className="flex flex-wrap justify-between gap-2">
                    <span>
                      {date(p.at)} · {p.plan} × {p.months} ·{' '}
                      <Badge
                        tone={
                          p.status === 'paid'
                            ? 'success'
                            : p.status === 'failed'
                              ? 'danger'
                              : 'neutral'
                        }
                      >
                        {p.status}
                      </Badge>
                    </span>
                    <span className="tabular-nums">{zar(p.amount_cents)}</span>
                  </li>
                ))}
              </ul>
            )}
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>{__('Profile')}</CardTitle>
          </CardHeader>
          <CardContent>
            <InfluencerProfileForm
              profile={i}
              niches={niches}
              platforms={platforms}
              action={`/influencers/${i.id}`}
              photoAction={`/influencers/${i.id}/photo`}
              maxSamples={0}
            />
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}
