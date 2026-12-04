import { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import {
  CheckCircle2,
  Circle,
  ExternalLink,
  LocateFixed,
  MapPin,
  Pencil,
  Plus,
  RefreshCw,
} from 'lucide-react';
import { ShopMap, locate } from '../../components/ShopMap';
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
import { PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Props {
  listing: {
    name: string;
    summary: string | null;
    suburb: string | null;
    city: string | null;
    listed: boolean;
    visible: boolean;
    services: number;
    reviews: number;
    trade: string | null;
    bookable: boolean;
    /** Sprint 70: the WURK Trust Score that orders Shop Local, and what earned it */
    trust?: number;
    trustParts?: { key: string; label: string; points: number; max: number; tip: string }[];
    /** Sprint 74 */
    pin?: { lat: number; lng: number } | null;
  };
  url: string;
  rootDomain: string;
  /** Sprint 72: how complete the profile is, and where each part is edited on the website (null: not there yet). */
  strength?: {
    percent: number;
    parts: {
      key: string;
      label: string;
      points: number;
      max: number;
      done: boolean;
      tip: string;
    }[];
  };
  links?: Record<string, string | null>;
  mapStyle?: string;
  /** Sprint 67: WURK has opened the directory to the public. */
  directoryOn?: boolean;
  /** Sprint 76: the last 30 days, against the 30 before */
  results?: {
    totals: Record<string, number>;
    before: Record<string, number>;
    daily: { day: string; views: number; shown: number }[];
    site: { visitors: number; bookings: number; orders: number };
    siteBefore: { visitors: number; bookings: number; orders: number };
  };
}

/** Parts an owner can add to their website as a new section (Sprint 72). */
const ADDABLE = ['about', 'prices', 'photos', 'team', 'faqs', 'hours', 'contact', 'accreditations'];

/**
 * Website → Shop Local profile (Sprint 34 as "Directory listing"; Sprint 72: profile strength). The profile is built
 * from the business's own website, so every part opens the place on the website where it's edited — or adds it.
 */
export default function Listing({
  listing,
  url,
  rootDomain,
  directoryOn = true,
  strength,
  links = {},
  mapStyle,
  results,
}: Props) {
  const form = useForm({
    listed: listing.listed,
    suburb: listing.suburb ?? '',
    city: listing.city ?? '',
  });
  return (
    <AppShell title={__('Shop Local profile')}>
      <Head title={__('Shop Local profile')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('Shop Local profile')}
          description={__(
            'People looking for a business like yours on :site/find see your profile for free — no commission, and nobody pays to be first. It’s built from your website, so you edit it in one place: change your website, publish, and your profile follows.',
            { site: rootDomain },
          )}
          actions={
            <div className="flex flex-wrap gap-2">
              {listing.visible && (
                <Button asChild variant="secondary" size="sm">
                  <a href={url} target="_blank" rel="noreferrer">
                    <ExternalLink /> {__('View my profile')}
                  </a>
                </Button>
              )}
              <Button
                variant="secondary"
                size="sm"
                onClick={() =>
                  router.post(`${window.location.pathname}/refresh`, {}, { preserveScroll: true })
                }
              >
                <RefreshCw /> {__('Update my profile now')}
              </Button>
            </div>
          }
        />
        {!directoryOn && (
          <p role="status" className="bg-sunken rounded-xl p-4 text-sm">
            {__(
              'The directory opens to the public soon. Your listing is ready and will show as soon as it does.',
            )}
          </p>
        )}
        {results && listing.visible && <Results r={results} />}
        {strength && <Strength strength={strength} links={links} />}
        {mapStyle && <PinCard pin={listing.pin ?? null} mapStyle={mapStyle} />}
        {listing.trustParts && listing.trustParts.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>
                {__('Your Trust Score: :n / 100', { n: String(listing.trust ?? 0) })}
              </CardTitle>
              <CardDescription>
                {__(
                  'Shop Local shows the most trusted businesses first. Nobody can pay for it — here is how to raise yours.',
                )}
              </CardDescription>
            </CardHeader>
            <CardContent>
              <ul className="grid gap-4">
                {listing.trustParts.map((p) => (
                  <li key={p.key} className="grid gap-1 text-sm">
                    <span className="flex justify-between gap-3 font-medium">
                      <span>{__(p.label)}</span>
                      <span className="tabular-nums">
                        {p.points}/{p.max}
                      </span>
                    </span>
                    <span className="bg-sunken block h-2 overflow-hidden rounded-full">
                      <span
                        className="bg-brand-9 block h-full"
                        style={{ width: `${p.max ? (100 * p.points) / p.max : 0}%` }}
                      />
                    </span>
                    {p.points < p.max && <span className="text-fg-muted">{__(p.tip)}</span>}
                  </li>
                ))}
              </ul>
            </CardContent>
          </Card>
        )}
        <Card>
          <CardHeader>
            <div className="flex flex-wrap items-center justify-between gap-2">
              <CardTitle>{listing.name}</CardTitle>
              <Badge tone={listing.visible ? 'success' : 'warning'} dot>
                {listing.visible
                  ? __('Listed')
                  : listing.listed
                    ? __('Not showing yet')
                    : __('Not listed')}
              </Badge>
            </div>
            <CardDescription>
              {listing.visible
                ? __(':services services · :reviews reviews · :booking', {
                    services: listing.services,
                    reviews: listing.reviews,
                    booking: listing.bookable ? __('online booking') : __('no online booking'),
                  })
                : listing.listed
                  ? __('Your listing shows once your website is published.')
                  : __('Switched off: people searching won’t find you here.')}
            </CardDescription>
          </CardHeader>
          <CardContent className="grid gap-4">
            <form
              className="grid gap-4"
              onSubmit={(e) => {
                e.preventDefault();
                form.put(window.location.pathname, {
                  preserveScroll: true,
                });
              }}
            >
              <div className="grid gap-4 sm:grid-cols-2">
                <Field label={__('Suburb or area')} error={form.errors.suburb}>
                  <Input
                    value={form.data.suburb}
                    maxLength={80}
                    onChange={(e) => form.setData('suburb', e.target.value)}
                  />
                </Field>
                <Field label={__('Town or city')} error={form.errors.city}>
                  <Input
                    value={form.data.city}
                    maxLength={80}
                    onChange={(e) => form.setData('city', e.target.value)}
                  />
                </Field>
              </div>
              <label className="flex items-center gap-2 text-sm">
                <Switch
                  checked={form.data.listed}
                  onCheckedChange={(v) => form.setData('listed', v)}
                />
                {__('List my business in the WURK Directory')}
              </label>
              <Button type="submit" className="w-fit" loading={form.processing}>
                {__('Save')}
              </Button>
            </form>
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}

function Strength({
  strength,
  links,
}: {
  strength: NonNullable<Props['strength']>;
  links: Record<string, string | null>;
}) {
  const todo = strength.parts.filter((p) => !p.done);
  const done = strength.parts.filter((p) => p.done);
  const next = todo.slice().sort((a, b) => b.max - b.points - (a.max - a.points))[0];
  return (
    <Card>
      <CardHeader>
        <CardTitle>{__('Profile strength: :n%', { n: String(strength.percent) })}</CardTitle>
        <CardDescription>
          {strength.percent >= 100
            ? __('Your profile is complete. Customers see everything they need to choose you.')
            : next
              ? __('Next: :part. Complete profiles get more bookings and enquiries.', {
                  part: __(next.label).toLowerCase(),
                })
              : ''}
        </CardDescription>
        <span
          role="progressbar"
          aria-label={__('Profile strength')}
          aria-valuenow={strength.percent}
          aria-valuemin={0}
          aria-valuemax={100}
          className="bg-sunken mt-2 block h-3 overflow-hidden rounded-full"
        >
          <span
            className="bg-brand-9 block h-full rounded-full"
            style={{ width: `${strength.percent}%` }}
          />
        </span>
      </CardHeader>
      <CardContent>
        <ul className="divide-border grid divide-y">
          {[...todo, ...done].map((p) => {
            const href = links[p.key] ?? null;
            const canAdd = !href && ADDABLE.includes(p.key);
            return (
              <li key={p.key} className="flex flex-wrap items-start gap-3 py-3 sm:flex-nowrap">
                {p.done ? (
                  <CheckCircle2 aria-hidden className="text-success-11 mt-0.5 size-5 shrink-0" />
                ) : (
                  <Circle aria-hidden className="text-fg-muted mt-0.5 size-5 shrink-0" />
                )}
                <span className="grid min-w-0 flex-1 gap-0.5 text-sm">
                  <span className="font-medium">
                    {__(p.label)}{' '}
                    <span className="text-fg-muted font-normal tabular-nums">
                      {p.points}/{p.max}
                    </span>
                  </span>
                  {!p.done && <span className="text-fg-muted">{__(p.tip)}</span>}
                </span>
                {href ? (
                  <Button asChild size="sm" variant={p.done ? 'ghost' : 'secondary'}>
                    <a href={href}>
                      <Pencil /> {p.done ? __('Edit') : __('Edit on website')}
                    </a>
                  </Button>
                ) : p.key === 'map' ? (
                  <Button asChild size="sm" variant={p.done ? 'ghost' : 'secondary'}>
                    <a href="#pin">
                      <MapPin /> {p.done ? __('Move my pin') : __('Set my pin')}
                    </a>
                  </Button>
                ) : canAdd ? (
                  <Button
                    size="sm"
                    onClick={() =>
                      router.post(`${window.location.pathname}/sections`, { section: p.key })
                    }
                  >
                    <Plus /> {__('Add to my website')}
                  </Button>
                ) : null}
              </li>
            );
          })}
        </ul>
      </CardContent>
    </Card>
  );
}

/** Sprint 74: the business's place on Shop Local's map — tap the map, drag the pin, or use this device's location. */
function PinCard({
  pin,
  mapStyle,
}: {
  pin: { lat: number; lng: number } | null;
  mapStyle: string;
}) {
  const [at, setAt] = useState(pin);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const changed = at?.lat !== pin?.lat || at?.lng !== pin?.lng;
  const here = async () => {
    setBusy(true);
    setError(null);
    try {
      setAt(await locate());
    } catch {
      setError(
        __('We couldn’t get this device’s location. Tap the map where your business is instead.'),
      );
    } finally {
      setBusy(false);
    }
  };
  const save = (p: { lat: number; lng: number } | null) =>
    router.put(`${window.location.pathname}/pin`, p ?? { lat: null, lng: null }, {
      preserveScroll: true,
    });
  return (
    <Card id="pin" className="scroll-mt-20">
      <CardHeader>
        <CardTitle>{__('Your place on the map')}</CardTitle>
        <CardDescription>
          {__(
            'Customers who tap “Near me” on Shop Local find businesses by their pin. Tap the map where your business is, or drag the pin. If you’re there now, use your location.',
          )}
        </CardDescription>
      </CardHeader>
      <CardContent className="grid gap-3">
        <ShopMap
          style={mapStyle}
          label={__('Map: tap where your business is')}
          className="h-72"
          pick={at}
          onPick={setAt}
        />
        {error && (
          <p role="alert" className="text-danger-11 text-sm">
            {error}
          </p>
        )}
        <div className="flex flex-wrap gap-2">
          <Button variant="secondary" size="sm" onClick={here} disabled={busy}>
            <LocateFixed /> {busy ? __('Finding you…') : __('Use my location')}
          </Button>
          <Button size="sm" onClick={() => at && save(at)} disabled={!at || !changed}>
            <MapPin /> {__('Save my pin')}
          </Button>
          {pin && (
            <Button variant="ghost" size="sm" onClick={() => save(null)}>
              {__('Take my pin off the map')}
            </Button>
          )}
        </div>
      </CardContent>
    </Card>
  );
}

/** Sprint 76: what Shop Local did for the business in the last 30 days, against the 30 before. */
function Results({ r }: { r: NonNullable<Props['results']> }) {
  const t = r.totals;
  const b = r.before;
  const reach = (x: Record<string, number>) =>
    (x.book ?? 0) + (x.whatsapp ?? 0) + (x.call ?? 0) + (x.website ?? 0) + (x.directions ?? 0);
  const tiles: [string, number, number][] = [
    [__('Shown in searches'), t.shown ?? 0, b.shown ?? 0],
    [__('Profile views'), t.views ?? 0, b.views ?? 0],
    [__('Customers who reached out'), reach(t), reach(b)],
    [
      __('Bookings and orders'),
      r.site.bookings + r.site.orders,
      r.siteBefore.bookings + r.siteBefore.orders,
    ],
  ];
  const max = Math.max(1, ...r.daily.map((d) => d.views));
  const ways: [string, number][] = [
    [__('Book'), t.book ?? 0],
    [__('WhatsApp'), t.whatsapp ?? 0],
    [__('Call'), t.call ?? 0],
    [__('Website'), t.website ?? 0],
    [__('Directions'), t.directions ?? 0],
    [__('Shared or saved'), (t.share ?? 0) + (t.save ?? 0)],
  ];
  return (
    <Card>
      <CardHeader>
        <CardTitle>{__('What Shop Local did for you')}</CardTitle>
        <CardDescription>
          {__(
            'The last 30 days, against the 30 before. Counts only: Shop Local never records who visited. Your weekly or monthly summary email includes this too.',
          )}
        </CardDescription>
      </CardHeader>
      <CardContent className="grid gap-5">
        <dl className="grid grid-cols-2 gap-3 lg:grid-cols-4">
          {tiles.map(([label, now, before]) => (
            <div key={label} className="bg-sunken flex flex-col-reverse rounded-lg p-3">
              <dt className="text-fg-muted text-sm">{label}</dt>
              <dd className="text-2xl font-semibold tabular-nums">
                {now}
                <span
                  className={`ml-2 text-xs font-medium ${now >= before ? 'text-success-11' : 'text-danger-11'}`}
                >
                  {before === 0
                    ? now > 0
                      ? __('new')
                      : ''
                    : `${now >= before ? '▲' : '▼'} ${Math.abs(Math.round(((now - before) / before) * 100))}%`}
                </span>
              </dd>
            </div>
          ))}
        </dl>
        {r.daily.length > 0 && (
          <figure>
            <figcaption className="text-fg-muted mb-2 text-sm">
              {__('Profile views each day')}
            </figcaption>
            <div
              className="flex h-20 items-end gap-[3px]"
              role="img"
              aria-label={__('Profile views each day for the last 30 days')}
            >
              {r.daily.map((d) => (
                <span
                  key={d.day}
                  title={`${d.day}: ${d.views}`}
                  className="bg-brand-9 min-w-[3px] flex-1 rounded-t"
                  style={{ height: `${Math.max(4, (d.views / max) * 100)}%` }}
                />
              ))}
            </div>
          </figure>
        )}
        <div>
          <h3 className="text-sm font-semibold">{__('How customers reached you')}</h3>
          <ul className="mt-2 flex flex-wrap gap-2 text-sm">
            {ways.map(([label, n]) => (
              <li key={label} className="bg-sunken rounded-full px-3 py-1">
                {label} <span className="font-semibold tabular-nums">{n}</span>
              </li>
            ))}
          </ul>
        </div>
        {r.site.visitors > 0 && (
          <p className="text-sm">
            {__(':n people went from Shop Local to your website.', { n: String(r.site.visitors) })}
          </p>
        )}
      </CardContent>
    </Card>
  );
}
