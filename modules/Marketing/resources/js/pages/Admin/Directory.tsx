import { Head, router } from '@inertiajs/react';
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
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Props {
  on: boolean;
  listed: number;
  samples: number;
  notListed: number;
  url: string;
}

/** Admin → Business directory (Sprint 67): open or close it on the website, and sample businesses for a new server. */
export default function Directory({ on, listed, samples, notListed, url }: Props) {
  return (
    <AppShell title={__('Business directory')}>
      <Head title={__('Business directory')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('Business directory')}
          description={__(
            'Every business with a published website can be found on the directory, free. Close it until you have enough businesses; their listings are kept and appear the moment it opens.',
          )}
        />
        <Card>
          <CardHeader>
            <CardTitle>{__('Open on the website')}</CardTitle>
            <CardDescription>
              {on
                ? __(
                    'Open: “Find a business” is in the website’s menu and businesses see their listing.',
                  )
                : __('Closed: the directory’s pages don’t open, and its links are hidden.')}
            </CardDescription>
          </CardHeader>
          <CardContent className="flex flex-wrap items-center gap-4">
            <label className="flex items-center gap-2 text-sm font-medium">
              <Switch
                checked={on}
                onCheckedChange={(v) =>
                  router.put('/directory', { on: v }, { preserveScroll: true })
                }
              />
              {on ? __('Open') : __('Closed')}
            </label>
            {on && (
              <a href={url} target="_blank" rel="noopener" className="text-link text-sm underline">
                {__('See it on the website')}
              </a>
            )}
          </CardContent>
        </Card>
        <div className="grid gap-4 sm:grid-cols-3">
          <StatCard label={__('Businesses listed')} value={listed.toLocaleString('en-ZA')} />
          <StatCard label={__('Sample businesses')} value={samples.toLocaleString('en-ZA')} />
          <StatCard label={__('Not showing yet')} value={notListed.toLocaleString('en-ZA')} />
        </div>
        <Card>
          <CardHeader>
            <CardTitle>{__('Sample businesses')}</CardTitle>
            <CardDescription>
              {__(
                'Fifteen invented businesses in different trades and towns, so the directory has something to show before real businesses join. Each is marked “Sample”, shows no phone numbers and is hidden from search engines. Remove them all before you launch.',
              )}
            </CardDescription>
          </CardHeader>
          <CardContent className="flex flex-wrap gap-3">
            <Button
              variant="secondary"
              onClick={() => router.post('/directory/samples', {}, { preserveScroll: true })}
            >
              {samples > 0 ? __('Add any that are missing') : __('Add sample businesses')}
            </Button>
            {samples > 0 && (
              <Button
                variant="ghost"
                onClick={() => router.delete('/directory/samples', { preserveScroll: true })}
              >
                {__('Remove all samples')}
              </Button>
            )}
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}
