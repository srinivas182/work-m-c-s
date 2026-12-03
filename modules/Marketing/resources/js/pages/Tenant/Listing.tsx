import { Head, useForm } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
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
  };
  url: string;
  missing: string[];
  rootDomain: string;
  /** Sprint 67: WURK has opened the directory to the public. */
  directoryOn?: boolean;
}

/** Website → Directory listing (Sprint 34). */
export default function Listing({ listing, url, missing, rootDomain, directoryOn = true }: Props) {
  const form = useForm({
    listed: listing.listed,
    suburb: listing.suburb ?? '',
    city: listing.city ?? '',
  });
  return (
    <AppShell title={__('Directory listing')}>
      <Head title={__('Directory listing')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('Directory listing')}
          description={__(
            'People looking for a business like yours on :site/find see your listing for free — no commission, and nobody pays to be first. It shows what your website already says: your services and prices, how to reach you, and your reviews.',
            { site: rootDomain },
          )}
        />
        {!directoryOn && (
          <p role="status" className="bg-sunken rounded-xl p-4 text-sm">
            {__(
              'The directory opens to the public soon. Your listing is ready and will show as soon as it does.',
            )}
          </p>
        )}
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
            {listing.visible && (
              <Button asChild variant="secondary" size="sm" className="w-fit">
                <a href={url} target="_blank" rel="noreferrer">
                  <ExternalLink /> {__('See your listing')}
                </a>
              </Button>
            )}
            {missing.length > 0 && (
              <p className="bg-warning-3 rounded-lg p-3 text-sm">
                {__('Customers choose listings that are complete. Add to your website:')}{' '}
                {missing.join('; ')}.
              </p>
            )}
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
