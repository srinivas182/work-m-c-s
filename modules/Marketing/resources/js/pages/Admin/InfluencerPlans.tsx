import { Head, Link, useForm } from '@inertiajs/react';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { Switch } from '@/design-system/components/choice';
import { PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Plan {
  key: string;
  name: string;
  monthly_cents: number;
  businesses: number;
  samples: number;
  verified: boolean;
  featured: boolean;
  can_apply: boolean;
  team: boolean;
  active: boolean;
}

/** Admin → Influencers → Plans (Sprint 69): never public — influencers see them only in their own back office. */
export default function InfluencerPlans({ plans }: { plans: Plan[] }) {
  return (
    <AppShell title={__('Influencer plans')}>
      <Head title={__('Influencer plans')} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          eyebrow={__('Influencers')}
          title={__('Influencer plans')}
          description={__(
            'Not shown on the website: influencers see and pay for these in their own back office. A price change applies from their next payment.',
          )}
          actions={
            <Link href="/influencers" className="text-link text-sm underline">
              {__('All influencers')}
            </Link>
          }
        />
        {plans.map((p) => (
          <PlanForm key={p.key} plan={p} />
        ))}
      </div>
    </AppShell>
  );
}

function PlanForm({ plan }: { plan: Plan }) {
  const form = useForm({ ...plan, price: (plan.monthly_cents / 100).toFixed(2) });
  const flags: [keyof Plan, string][] = [
    ['verified', __('Verified badge')],
    ['featured', __('Shown first in their area')],
    ['can_apply', __('May approach businesses')],
    ['team', __('Agency (several creators)')],
    ['active', __('Offered')],
  ];
  return (
    <Card>
      <CardHeader>
        <CardTitle>{plan.name}</CardTitle>
      </CardHeader>
      <CardContent>
        <form
          className="grid gap-4"
          onSubmit={(e) => {
            e.preventDefault();
            form.transform((d) => ({
              ...d,
              monthly_cents: Math.round(Number(d.price) * 100) || 0,
            }));
            form.put(`/influencers/plans/${plan.key}`, { preserveScroll: true });
          }}
        >
          <div className="grid gap-3 sm:grid-cols-4">
            <Field label={__('Name')} error={form.errors.name}>
              <Input
                value={form.data.name}
                onChange={(e) => form.setData('name', e.target.value)}
              />
            </Field>
            <Field label={__('Rand a month (VAT incl.)')} error={form.errors.monthly_cents}>
              <Input
                inputMode="decimal"
                disabled={plan.key === 'free'}
                value={form.data.price}
                onChange={(e) => form.setData('price', e.target.value)}
              />
            </Field>
            <Field label={__('Businesses at once (0 = unlimited)')} error={form.errors.businesses}>
              <Input
                inputMode="numeric"
                value={String(form.data.businesses)}
                onChange={(e) => form.setData('businesses', Number(e.target.value) || 0)}
              />
            </Field>
            <Field label={__('Samples (0 = unlimited)')} error={form.errors.samples}>
              <Input
                inputMode="numeric"
                value={String(form.data.samples)}
                onChange={(e) => form.setData('samples', Number(e.target.value) || 0)}
              />
            </Field>
          </div>
          <div className="flex flex-wrap gap-4">
            {flags.map(([k, label]) => (
              <label key={k} className="flex items-center gap-2 text-sm">
                <Switch
                  checked={Boolean(form.data[k])}
                  disabled={k === 'active' && plan.key === 'free'}
                  onCheckedChange={(v) => form.setData(k, v as never)}
                />
                {label}
              </label>
            ))}
          </div>
          <Button
            type="submit"
            className="justify-self-start"
            variant="secondary"
            loading={form.processing}
          >
            {__('Save :name', { name: plan.name })}
          </Button>
        </form>
      </CardContent>
    </Card>
  );
}
