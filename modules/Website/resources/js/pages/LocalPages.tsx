import { Head, router, usePage } from '@inertiajs/react';
import { ExternalLink, MapPin, Plus, X } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { Checkbox } from '@/design-system/components/choice';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { Input } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Props {
  services: { name: string; price: number; from: boolean }[];
  areas: string[];
  chosen: { services: string[]; areas: string[] };
  pages: { id: string; title: string; path: string }[];
  maxServices: number;
  maxAreas: number;
  base: string;
  site: string;
}

/**
 * Sprint 141: Local pages — "Box braids in Soweto": a page for each chosen service in each area the business serves,
 * built from its own prices and details, so people searching in their suburb find it.
 */
export default function LocalPages({
  services,
  areas,
  chosen,
  pages,
  maxServices,
  maxAreas,
  base,
  site,
}: Props) {
  const [picked, setPicked] = useState<string[]>(chosen.services);
  const [places, setPlaces] = useState<string[]>(
    chosen.areas.length > 0 ? chosen.areas : areas.slice(0, maxAreas),
  );
  const [typed, setTyped] = useState('');
  const [busy, setBusy] = useState(false);
  const errors = usePage().props.errors as Record<string, string>;
  const toggle = (name: string) =>
    setPicked((p) =>
      p.includes(name) ? p.filter((x) => x !== name) : p.length < maxServices ? [...p, name] : p,
    );
  const addPlace = () => {
    const v = typed.trim();
    if (
      v !== '' &&
      !places.some((p) => p.toLowerCase() === v.toLowerCase()) &&
      places.length < maxAreas
    )
      setPlaces([...places, v]);
    setTyped('');
  };
  const count = picked.length * places.length;

  return (
    <AppShell title={__('Local pages')}>
      <Head title={__('Local pages')} />
      <div className="grid max-w-3xl gap-8">
        <PageHeader
          title={__('Local pages')}
          description={__(
            'Be found when people search for your service in their area — “box braids in Soweto”, “plumber in Garsfontein”. One page for each service in each area you serve, made from your own prices and details.',
          )}
        />
        {services.length === 0 ? (
          <EmptyState
            icon={MapPin}
            title={__('Add your services first')}
            description={__(
              'Local pages are made from your prices. Add your services and prices to your website, publish, then come back.',
            )}
          />
        ) : (
          <>
            <Card>
              <CardHeader>
                <CardTitle>{__('1. Your services')}</CardTitle>
                <CardDescription>
                  {__('Up to :n — your most-booked ones.', { n: maxServices })}
                </CardDescription>
              </CardHeader>
              <CardContent className="grid gap-2 sm:grid-cols-2">
                {services.map((s) => (
                  <label
                    key={s.name}
                    className="border-border flex items-center gap-3 rounded-xl border p-3"
                  >
                    <Checkbox
                      checked={picked.includes(s.name)}
                      onCheckedChange={() => toggle(s.name)}
                    />
                    <span className="text-sm font-medium">{s.name}</span>
                  </label>
                ))}
              </CardContent>
            </Card>
            <Card>
              <CardHeader>
                <CardTitle>{__('2. The areas you serve')}</CardTitle>
                <CardDescription>
                  {__(
                    'Only places you really serve — up to :n. Taken from your “Areas we cover” section.',
                    { n: maxAreas },
                  )}
                </CardDescription>
              </CardHeader>
              <CardContent className="grid gap-3">
                <ul className="flex flex-wrap gap-2" aria-label={__('Areas')}>
                  {places.map((p) => (
                    <li
                      key={p}
                      className="bg-surface-2 flex items-center gap-1 rounded-full py-1 pr-1 pl-3 text-sm"
                    >
                      {p}
                      <button
                        type="button"
                        aria-label={__('Remove :area', { area: p })}
                        className="hover:bg-surface rounded-full p-1"
                        onClick={() => setPlaces(places.filter((x) => x !== p))}
                      >
                        <X className="size-3.5" />
                      </button>
                    </li>
                  ))}
                </ul>
                <form
                  className="flex gap-2"
                  onSubmit={(e) => {
                    e.preventDefault();
                    addPlace();
                  }}
                >
                  <Input
                    aria-label={__('Add an area')}
                    placeholder={__('Add a suburb or town')}
                    value={typed}
                    maxLength={60}
                    onChange={(e) => setTyped(e.target.value)}
                  />
                  <Button type="submit" variant="secondary" disabled={places.length >= maxAreas}>
                    <Plus /> {__('Add')}
                  </Button>
                </form>
              </CardContent>
            </Card>
            <div className="flex flex-wrap items-center gap-3">
              <Button
                disabled={count === 0}
                loading={busy}
                onClick={() =>
                  router.post(
                    base,
                    { services: picked, areas: places },
                    {
                      preserveScroll: true,
                      onStart: () => setBusy(true),
                      onFinish: () => setBusy(false),
                    },
                  )
                }
              >
                {pages.length > 0 ? __('Update my local pages') : __('Create my local pages')}
              </Button>
              <span className="text-fg-muted text-sm">
                {__(':n pages: each service in each area.', { n: count })}
              </span>
            </div>
            {errors.services && (
              <p role="alert" className="text-danger-11 text-sm">
                {errors.services}
              </p>
            )}
          </>
        )}
        {pages.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Your local pages')}</CardTitle>
              <CardDescription>
                {__(
                  'Live on your website and listed for search engines. They aren’t in your menu.',
                )}
              </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-3">
              <ul className="grid gap-1 sm:grid-cols-2">
                {pages.map((p) => (
                  <li key={p.id}>
                    <a
                      className="inline-flex items-center gap-1 text-sm underline"
                      href={`${site}${p.path}`}
                      target="_blank"
                      rel="noopener"
                    >
                      {p.title} <ExternalLink aria-hidden className="size-3.5" />
                      <span className="sr-only"> {__('(opens in a new tab)')}</span>
                    </a>
                  </li>
                ))}
              </ul>
              <Button
                variant="ghost"
                className="text-danger-11 w-fit"
                onClick={() => router.delete(base, { preserveScroll: true })}
              >
                {__('Remove all local pages')}
              </Button>
            </CardContent>
          </Card>
        )}
      </div>
    </AppShell>
  );
}
