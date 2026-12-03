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
import { PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input, Textarea } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __, zar } from '@/i18n';
import { InfluencerAvatar } from '../../components/InfluencerAvatar';
import { NICHE_NAMES, PLATFORM_NAMES, followers, type PublicInfluencer } from '../../influencers';

type Found = PublicInfluencer & { id: string; asked: string | null };

interface Props {
  city: string;
  niche: string | null;
  niches: string[];
  influencers: Found[];
  requests: {
    id: string;
    influencer: string;
    status: string;
    rate_bp: number | null;
    new_customer_cents: number | null;
    at: string;
  }[];
  partnersUrl: string;
}

const STATUS: Record<
  string,
  { label: string; tone: 'success' | 'warning' | 'neutral' | 'danger' | 'info' }
> = {
  sent: { label: 'Waiting for them', tone: 'info' },
  accepted: { label: 'Promoting you', tone: 'success' },
  declined: { label: 'Declined', tone: 'neutral' },
  withdrawn: { label: 'Withdrawn', tone: 'neutral' },
  ended: { label: 'Ended', tone: 'neutral' },
};

/** Marketing → Influencers (Sprint 69): find local creators and ask them to promote the business. */
export default function TenantInfluencers(props: Props) {
  const [asking, setAsking] = useState<string | null>(null);
  const [suggest, setSuggest] = useState(false);
  const search = (city: string, niche: string | null) =>
    router.get(
      window.location.pathname,
      { city, ...(niche ? { niche } : {}) },
      { preserveState: true, preserveScroll: true },
    );
  return (
    <AppShell title={__('Influencers')}>
      <Head title={__('Influencers')} />
      <div className="grid gap-6">
        <PageHeader
          title={__('Influencers')}
          description={__(
            'Local creators approved by WURK. Ask one to promote you and choose what they earn — they’re paid only from sales they bring. Once they accept they’re one of your partners.',
          )}
          actions={
            <Link href={props.partnersUrl} className="text-link text-sm font-semibold underline">
              {__('Your partners')}
            </Link>
          }
        />
        {props.requests.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Your requests')}</CardTitle>
            </CardHeader>
            <CardContent>
              <ul className="grid gap-2 text-sm">
                {props.requests.map((r) => (
                  <li key={r.id} className="flex flex-wrap items-center justify-between gap-2">
                    <span>
                      <span className="font-medium">{r.influencer}</span>{' '}
                      <Badge tone={STATUS[r.status]?.tone ?? 'neutral'}>
                        {__(STATUS[r.status]?.label ?? r.status)}
                      </Badge>
                    </span>
                    {(r.status === 'sent' || r.status === 'accepted') && (
                      <Button
                        size="sm"
                        variant="ghost"
                        onClick={() =>
                          router.post(
                            `${window.location.pathname}/requests/${r.id}/withdraw`,
                            {},
                            { preserveScroll: true },
                          )
                        }
                      >
                        {r.status === 'sent' ? __('Withdraw') : __('End')}
                      </Button>
                    )}
                  </li>
                ))}
              </ul>
            </CardContent>
          </Card>
        )}
        <form
          className="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
          onSubmit={(e) => {
            e.preventDefault();
            const f = new FormData(e.currentTarget);
            search(String(f.get('city') ?? ''), (f.get('niche') as string) || null);
          }}
        >
          <Field label={__('Town')}>
            <Input name="city" defaultValue={props.city} placeholder={__('Anywhere')} />
          </Field>
          <label className="grid gap-2 text-sm font-medium">
            {__('Posts about')}
            <select
              name="niche"
              defaultValue={props.niche ?? ''}
              className="border-border bg-surface h-10 rounded-md border px-2"
            >
              <option value="">{__('Anything')}</option>
              {props.niches.map((n) => (
                <option key={n} value={n}>
                  {NICHE_NAMES[n] ?? n}
                </option>
              ))}
            </select>
          </label>
          <Button type="submit" variant="secondary">
            {__('Search')}
          </Button>
        </form>
        {props.influencers.length === 0 ? (
          <Card>
            <CardContent className="grid gap-3 pt-6">
              <p>
                {props.city
                  ? __('No influencers in :town yet.', { town: props.city })
                  : __('No influencers yet.')}
              </p>
              {props.city && (
                <Button
                  variant="secondary"
                  className="justify-self-start"
                  onClick={() => search('', props.niche)}
                >
                  {__('Show everywhere')}
                </Button>
              )}
            </CardContent>
          </Card>
        ) : (
          <ul className="grid gap-4 md:grid-cols-2">
            {props.influencers.map((i) => (
              <li
                key={i.id}
                className="border-border bg-surface grid content-start gap-3 rounded-xl border p-4"
              >
                <div className="flex items-center gap-3">
                  <InfluencerAvatar name={i.name} photo={i.photo} size="md" />
                  <div>
                    <p className="font-semibold">
                      {i.name}
                      {i.sample && (
                        <Badge className="ml-2" tone="warning">
                          {__('Sample')}
                        </Badge>
                      )}
                      {i.verified && (
                        <Badge className="ml-2" tone="success">
                          {__('Verified')}
                        </Badge>
                      )}
                    </p>
                    <p className="text-fg-muted text-sm">
                      {[i.suburb, i.city].filter(Boolean).join(', ')}
                    </p>
                  </div>
                </div>
                {i.bio && <p className="text-sm">{i.bio}</p>}
                <p className="text-sm">
                  <span className="font-semibold">{followers(i.followers)}</span> {__('followers')}{' '}
                  ·{' '}
                  {i.platforms
                    .map(
                      (p) =>
                        `${PLATFORM_NAMES[p.platform] ?? p.platform} ${followers(p.followers)}`,
                    )
                    .join(', ')}
                </p>
                <p className="flex flex-wrap gap-1">
                  {i.niches.map((n) => (
                    <Badge key={n}>{NICHE_NAMES[n] ?? n}</Badge>
                  ))}
                </p>
                {i.rates && <p className="text-fg-muted text-sm">{i.rates}</p>}
                {i.asked ? (
                  <Badge tone={STATUS[i.asked]?.tone ?? 'neutral'} className="justify-self-start">
                    {__(STATUS[i.asked]?.label ?? i.asked)}
                  </Badge>
                ) : asking === i.id ? (
                  <AskForm influencer={i} onDone={() => setAsking(null)} />
                ) : (
                  <Button className="justify-self-start" onClick={() => setAsking(i.id)}>
                    {__('Ask them to promote you')}
                  </Button>
                )}
              </li>
            ))}
          </ul>
        )}
        <Card>
          <CardHeader>
            <CardTitle>{__('Know someone who isn’t listed?')}</CardTitle>
            <CardDescription>
              {__(
                'Suggest them: WURK checks their profile and invites them. Once approved, they show here.',
              )}
            </CardDescription>
          </CardHeader>
          <CardContent>
            {suggest ? (
              <SuggestForm onDone={() => setSuggest(false)} />
            ) : (
              <Button variant="secondary" onClick={() => setSuggest(true)}>
                {__('Suggest an influencer')}
              </Button>
            )}
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}

function AskForm({ influencer, onDone }: { influencer: Found; onDone: () => void }) {
  const form = useForm({
    message: __(
      'Hi :name, we’d love you to promote :business to your followers. You’ll earn from every sale you bring.',
      { name: influencer.name.split(' ')[0] ?? influencer.name, business: __('our business') },
    ),
    percent: '10',
    new_customer: '',
  });
  return (
    <form
      className="grid gap-3"
      onSubmit={(e) => {
        e.preventDefault();
        form.post(`${window.location.pathname}/${influencer.id}/ask`, {
          preserveScroll: true,
          onSuccess: onDone,
        });
      }}
    >
      <Field label={__('Your message')} error={form.errors.message}>
        <Textarea
          rows={3}
          value={form.data.message}
          onChange={(e) => form.setData('message', e.target.value)}
        />
      </Field>
      <div className="grid gap-3 sm:grid-cols-2">
        <Field label={__('% of each sale they bring')} error={form.errors.percent}>
          <Input
            inputMode="decimal"
            value={form.data.percent}
            onChange={(e) => form.setData('percent', e.target.value)}
          />
        </Field>
        <Field label={__('Plus, per new customer (R, optional)')} error={form.errors.new_customer}>
          <Input
            inputMode="decimal"
            value={form.data.new_customer}
            onChange={(e) => form.setData('new_customer', e.target.value)}
          />
        </Field>
      </div>
      {form.data.new_customer && Number(form.data.new_customer) > 0 && (
        <p className="text-fg-muted text-sm">
          {__('They also get :r the first time each new customer buys.', {
            r: zar(Math.round(Number(form.data.new_customer) * 100)),
          })}
        </p>
      )}
      <div className="flex gap-2">
        <Button type="submit" loading={form.processing}>
          {__('Send request')}
        </Button>
        <Button type="button" variant="ghost" onClick={onDone}>
          {__('Cancel')}
        </Button>
      </div>
    </form>
  );
}

function SuggestForm({ onDone }: { onDone: () => void }) {
  const form = useForm({ name: '', contact: '', links: '', note: '' });
  return (
    <form
      className="grid gap-3"
      onSubmit={(e) => {
        e.preventDefault();
        form.post(`${window.location.pathname}/nominate`, {
          preserveScroll: true,
          onSuccess: onDone,
        });
      }}
    >
      <div className="grid gap-3 sm:grid-cols-2">
        <Field label={__('Their name')} error={form.errors.name}>
          <Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
        </Field>
        <Field label={__('Their phone or email')} error={form.errors.contact}>
          <Input
            value={form.data.contact}
            onChange={(e) => form.setData('contact', e.target.value)}
          />
        </Field>
      </div>
      <Field label={__('Links to their profiles')} error={form.errors.links}>
        <Input value={form.data.links} onChange={(e) => form.setData('links', e.target.value)} />
      </Field>
      <Field label={__('Anything else')} error={form.errors.note}>
        <Input value={form.data.note} onChange={(e) => form.setData('note', e.target.value)} />
      </Field>
      <Button type="submit" className="justify-self-start" loading={form.processing}>
        {__('Send suggestion')}
      </Button>
    </form>
  );
}
