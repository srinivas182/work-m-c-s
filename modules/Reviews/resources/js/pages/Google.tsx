import { Head, router, useForm } from '@inertiajs/react';
import { ExternalLink, MapPin, MousePointerClick, Phone } from 'lucide-react';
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
import { __ } from '@/i18n';

interface Row {
  key: string;
  label: string;
  wurk: string;
  google: string;
  same: boolean;
  pushable: boolean;
}

interface Props {
  available: boolean;
  connected: boolean;
  account: string | null;
  listing: { title: string; maps: string | null; review_link: string | null } | null;
  listings: { account: string; name: string; title: string; address: string }[];
  compare: Row[];
  insights: { calls: number; directions: number; website: number } | null;
  verification: string | null;
  verifyOptions:
    { method: string; label: string; phone: string | null; email: string | null }[] | null;
  awaitingCode: boolean;
  error: string | null;
  categories: { name: string; label: string }[];
  facts: { name: string; phone: string; address: string } | null;
}

const base = () => '/' + window.location.pathname.split('/')[1] + '/google';

/** Not set up by WURK yet (waiting for Google's approval): how to do it by hand meanwhile. */
function ByHand() {
  return (
    <Card>
      <CardHeader>
        <CardTitle>{__('Coming soon: look after your Google profile from here')}</CardTitle>
        <CardDescription>
          {__(
            'WURK is finishing Google’s approval. Until then, three steps on Google get you most of the way:',
          )}
        </CardDescription>
      </CardHeader>
      <CardContent>
        <ol className="grid list-decimal gap-2 pl-5 text-sm">
          <li>
            {__('Open')}{' '}
            <a
              className="text-link underline"
              href="https://business.google.com/create"
              target="_blank"
              rel="noreferrer"
            >
              business.google.com
            </a>{' '}
            {__(
              'and add or claim your business. Use the same name, phone and hours as your website.',
            )}
          </li>
          <li>{__('Verify it with the code Google sends (SMS, call, email or video).')}</li>
          <li>
            {__(
              'Copy your “Ask for reviews” link and paste it in Reviews → Settings, so every customer is offered it.',
            )}
          </li>
        </ol>
      </CardContent>
    </Card>
  );
}

function Choose({ listings, categories, facts }: Pick<Props, 'listings' | 'categories' | 'facts'>) {
  const [search, setSearch] = useState('');
  const form = useForm({
    category: '',
    address: facts?.address ?? '',
    city: '',
    postcode: '',
    service_area: '',
  });
  return (
    <>
      {listings.length > 0 && (
        <Card>
          <CardHeader>
            <CardTitle>{__('Which listing is yours?')}</CardTitle>
            <CardDescription>
              {__('WURK looks after one listing for this business.')}
            </CardDescription>
          </CardHeader>
          <CardContent>
            <ul className="divide-border grid divide-y">
              {listings.map((l) => (
                <li key={l.name} className="flex flex-wrap items-center justify-between gap-2 py-3">
                  <span>
                    <span className="font-medium">{l.title}</span>
                    <span className="text-fg-muted block text-sm">{l.address}</span>
                  </span>
                  <Button
                    size="sm"
                    variant="secondary"
                    onClick={() =>
                      router.post(`${base()}/choose`, {
                        account: l.account,
                        location: l.name,
                        title: l.title,
                      })
                    }
                  >
                    {__('This one')}
                  </Button>
                </li>
              ))}
            </ul>
          </CardContent>
        </Card>
      )}
      <Card>
        <CardHeader>
          <CardTitle>
            {listings.length > 0 ? __('Or create a new listing') : __('Create your Google listing')}
          </CardTitle>
          <CardDescription>
            {__(
              'WURK fills it in from your website: :name, :phone, your hours and what you do. Google shows it once you’ve verified it.',
              { name: facts?.name ?? '', phone: facts?.phone || __('no phone yet') },
            )}
          </CardDescription>
        </CardHeader>
        <CardContent>
          <form
            className="grid gap-4"
            onSubmit={(e) => {
              e.preventDefault();
              form.post(`${base()}/create`, { preserveScroll: true });
            }}
          >
            <Field label={__('What kind of business is it?')} error={form.errors.category}>
              <div className="flex gap-2">
                <Input
                  value={search}
                  placeholder={__('e.g. hair salon, plumber, crèche')}
                  onChange={(e) => setSearch(e.target.value)}
                />
                <Button
                  type="button"
                  variant="secondary"
                  disabled={search.trim().length < 2}
                  onClick={() =>
                    router.get(
                      base(),
                      { category: search },
                      { preserveState: true, preserveScroll: true },
                    )
                  }
                >
                  {__('Find')}
                </Button>
              </div>
            </Field>
            {categories.length > 0 && (
              <fieldset className="grid gap-1 text-sm">
                <legend className="sr-only">{__('Google’s categories')}</legend>
                {categories.map((c) => (
                  <label key={c.name} className="flex items-center gap-2">
                    <input
                      type="radio"
                      name="category"
                      checked={form.data.category === c.name}
                      onChange={() => form.setData('category', c.name)}
                    />
                    {c.label}
                  </label>
                ))}
              </fieldset>
            )}
            <Field
              label={__('Street address (leave empty if customers don’t come to you)')}
              error={form.errors.address}
            >
              <Input
                value={form.data.address}
                onChange={(e) => form.setData('address', e.target.value)}
              />
            </Field>
            <div className="grid gap-4 sm:grid-cols-2">
              <Field label={__('Town or city')} error={form.errors.city}>
                <Input
                  value={form.data.city}
                  onChange={(e) => form.setData('city', e.target.value)}
                />
              </Field>
              <Field label={__('Postal code')} error={form.errors.postcode}>
                <Input
                  inputMode="numeric"
                  maxLength={4}
                  value={form.data.postcode}
                  onChange={(e) => form.setData('postcode', e.target.value)}
                />
              </Field>
            </div>
            <Field
              label={__('Area you serve (if you go to customers)')}
              hint={__('e.g. Soweto, or Durban North')}
              error={form.errors.service_area}
            >
              <Input
                value={form.data.service_area}
                onChange={(e) => form.setData('service_area', e.target.value)}
              />
            </Field>
            <Button
              type="submit"
              className="w-fit"
              loading={form.processing}
              disabled={form.data.category === ''}
            >
              {__('Create my listing')}
            </Button>
          </form>
        </CardContent>
      </Card>
    </>
  );
}

function Verify({
  verifyOptions,
  awaitingCode,
  verification,
}: Pick<Props, 'verifyOptions' | 'awaitingCode' | 'verification'>) {
  const code = useForm({ pin: '' });
  const start = useForm({ method: '', phone: '', email: '' });
  return (
    <Card>
      <CardHeader>
        <CardTitle>{__('Verify your listing')}</CardTitle>
        <CardDescription>
          {__('Google shows your business on Search and Maps once it knows it’s really yours.')}
        </CardDescription>
      </CardHeader>
      <CardContent className="grid gap-4">
        {awaitingCode || verification === 'pending' ? (
          <form
            className="flex flex-wrap items-end gap-2"
            onSubmit={(e) => {
              e.preventDefault();
              code.post(`${base()}/verify/complete`, { preserveScroll: true });
            }}
          >
            <Field label={__('Code from Google')} error={code.errors.pin}>
              <Input
                className="w-40"
                autoComplete="one-time-code"
                value={code.data.pin}
                onChange={(e) => code.setData('pin', e.target.value.trim())}
              />
            </Field>
            <Button type="submit" loading={code.processing}>
              {__('Verify')}
            </Button>
          </form>
        ) : null}
        {verifyOptions === null ? (
          <Button
            variant="secondary"
            className="w-fit"
            onClick={() => router.get(base(), { verify: 1 }, { preserveScroll: true })}
          >
            {awaitingCode || verification === 'pending'
              ? __('Send a new code')
              : __('How can Google verify it?')}
          </Button>
        ) : verifyOptions.length === 0 ? (
          <p className="text-sm">
            {__(
              'Google has no quick way for this listing yet. Open it on business.google.com and follow “Verify”.',
            )}
          </p>
        ) : (
          <fieldset className="grid gap-2 text-sm">
            <legend className="mb-1 font-medium">{__('Choose how')}</legend>
            {verifyOptions.map((o) => (
              <label
                key={o.method + (o.phone ?? o.email ?? '')}
                className="flex items-center gap-2"
              >
                <input
                  type="radio"
                  name="method"
                  checked={
                    start.data.method === o.method &&
                    (start.data.phone === (o.phone ?? '') || start.data.email === (o.email ?? ''))
                  }
                  onChange={() =>
                    start.setData({ method: o.method, phone: o.phone ?? '', email: o.email ?? '' })
                  }
                />
                {o.label}
              </label>
            ))}
            {start.errors.method && <p className="text-danger-11">{start.errors.method}</p>}
            <Button
              className="w-fit"
              disabled={start.data.method === ''}
              loading={start.processing}
              onClick={() => start.post(`${base()}/verify`, { preserveScroll: true })}
            >
              {__('Send me the code')}
            </Button>
          </fieldset>
        )}
      </CardContent>
    </Card>
  );
}

function Compare({ compare }: Pick<Props, 'compare'>) {
  const differing = compare.filter((r) => !r.same && r.pushable).map((r) => r.key);
  const [picked, setPicked] = useState<string[]>(differing);
  return (
    <Card>
      <CardHeader>
        <CardTitle>{__('Google and your website')}</CardTitle>
        <CardDescription>
          {differing.length === 0
            ? __('Everything WURK can check matches. Customers see the same details everywhere.')
            : __(
                'Customers trust a business whose details match everywhere. Tick what to put on Google.',
              )}
        </CardDescription>
      </CardHeader>
      <CardContent className="grid gap-4">
        <ul className="divide-border grid divide-y text-sm">
          {compare.map((r) => (
            <li
              key={r.key}
              className="grid gap-1 py-3 sm:grid-cols-[10rem_1fr_auto] sm:items-start sm:gap-3"
            >
              <span className="font-medium">{r.label}</span>
              <span className="grid gap-0.5">
                <span>
                  <span className="text-fg-muted">{__('Website:')}</span> {r.wurk || '—'}
                </span>
                {!r.same && (
                  <span>
                    <span className="text-fg-muted">{__('Google:')}</span> {r.google || '—'}
                  </span>
                )}
                {!r.same && !r.pushable && (r.key === 'name' || r.key === 'address') && (
                  <span className="text-fg-muted text-xs">
                    {__(
                      'Change this on Google itself: Google checks a new name or address again before showing it.',
                    )}
                  </span>
                )}
              </span>
              {r.same ? (
                <Badge tone="success">{__('Same')}</Badge>
              ) : r.pushable ? (
                <label className="flex items-center gap-2">
                  <input
                    type="checkbox"
                    checked={picked.includes(r.key)}
                    onChange={(e) =>
                      setPicked(
                        e.target.checked ? [...picked, r.key] : picked.filter((k) => k !== r.key),
                      )
                    }
                  />
                  {__('Put on Google')}
                </label>
              ) : (
                <Badge tone="warning">{__('Different')}</Badge>
              )}
            </li>
          ))}
        </ul>
        {differing.length > 0 && (
          <Button
            className="w-fit"
            disabled={picked.length === 0}
            onClick={() =>
              router.post(`${base()}/push`, { fields: picked }, { preserveScroll: true })
            }
          >
            {__('Update Google')}
          </Button>
        )}
      </CardContent>
    </Card>
  );
}

/** Customers → Google profile (Sprint 31). */
export default function Google(props: Props) {
  const { available, connected, account, listing, insights, verification, error } = props;
  return (
    <AppShell title={__('Google profile')}>
      <Head title={__('Google profile')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('Google profile')}
          description={__(
            'Most customers find a local business on Google. Keep your listing right, answer Google reviews and see who called or asked for directions — from here.',
          )}
        />
        {error && (
          <p role="alert" className="bg-warning-3 rounded-lg p-3 text-sm">
            {error}
          </p>
        )}
        {!available && !connected && <ByHand />}
        {available && !connected && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Connect your Google account')}</CardTitle>
              <CardDescription>
                {__(
                  'Sign in with the Google account that owns (or will own) your listing. WURK never sees your Google password, and you can disconnect any time.',
                )}
              </CardDescription>
            </CardHeader>
            <CardContent>
              <Button asChild>
                <a href={`${base()}/connect`}>{__('Connect Google')}</a>
              </Button>
            </CardContent>
          </Card>
        )}
        {connected && !listing && !error && <Choose {...props} />}
        {listing && (
          <>
            <Card>
              <CardHeader>
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <CardTitle>{listing.title}</CardTitle>
                  <Badge tone={verification === 'verified' ? 'success' : 'warning'} dot>
                    {verification === 'verified'
                      ? __('Verified')
                      : verification === 'pending'
                        ? __('Waiting for the code')
                        : __('Not verified yet')}
                  </Badge>
                </div>
                <CardDescription>{account}</CardDescription>
              </CardHeader>
              <CardContent className="flex flex-wrap gap-2">
                {listing.maps && (
                  <Button asChild variant="secondary" size="sm">
                    <a href={listing.maps} target="_blank" rel="noreferrer">
                      <ExternalLink /> {__('See it on Google Maps')}
                    </a>
                  </Button>
                )}
                {listing.review_link && (
                  <Button
                    variant="secondary"
                    size="sm"
                    onClick={() => void navigator.clipboard?.writeText(listing.review_link ?? '')}
                  >
                    {__('Copy your review link')}
                  </Button>
                )}
              </CardContent>
            </Card>
            {verification !== 'verified' && <Verify {...props} />}
            {insights && (
              <section aria-labelledby="g-insights" className="grid gap-3">
                <h2 id="g-insights" className="font-semibold">
                  {__('From Google in the last 30 days')}
                </h2>
                <div className="grid gap-3 sm:grid-cols-3">
                  {[
                    { icon: Phone, n: insights.calls, label: __('calls') },
                    { icon: MapPin, n: insights.directions, label: __('asked for directions') },
                    {
                      icon: MousePointerClick,
                      n: insights.website,
                      label: __('opened your website'),
                    },
                  ].map(({ icon: Icon, n, label }) => (
                    <Card key={label}>
                      <CardContent className="flex items-center gap-3 pt-5">
                        <Icon aria-hidden className="text-brand-11" />
                        <p>
                          <span className="block text-2xl font-semibold tabular-nums">{n}</span>
                          <span className="text-fg-muted text-sm">{label}</span>
                        </p>
                      </CardContent>
                    </Card>
                  ))}
                </div>
              </section>
            )}
            <Compare compare={props.compare} />
          </>
        )}
        {connected && (
          <Button
            variant="ghost"
            className="w-fit"
            onClick={() => router.delete(base(), { preserveScroll: true })}
          >
            {__('Disconnect Google')}
          </Button>
        )}
      </div>
    </AppShell>
  );
}
