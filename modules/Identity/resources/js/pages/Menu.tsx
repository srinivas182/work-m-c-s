import { router } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import { useState } from 'react';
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
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface MenuItem {
  route: string;
  label: string;
  section: string;
  shown: boolean;
  locked: boolean;
}

/**
 * "Your menu" (Sprint 115.2): the owner shows only what the business uses. Hiding never switches anything off — the
 * page still opens and Plan & usage still lists it — and the whole team's menu follows.
 */
export default function Menu({
  groups,
  basics,
  urls,
}: {
  groups: { title: string; items: MenuItem[] }[];
  basics: number;
  urls: { update: string; basics: string; everything: string };
}) {
  const [busy, setBusy] = useState<string | null>(null);
  const hidden = groups.flatMap((g) => g.items).filter((i) => !i.shown).length;
  const opts = (key: string) => ({
    preserveScroll: true,
    onStart: () => setBusy(key),
    onFinish: () => setBusy(null),
  });
  const set = (item: MenuItem, shown: boolean) =>
    router.put(urls.update, { route: item.route, shown }, opts(item.route));

  const [open, setOpen] = useState<Record<string, boolean>>({});
  return (
    <AppShell title={__('Your menu')}>
      <div className="mx-auto grid w-full max-w-3xl gap-6">
        <PageHeader
          title={__('Your menu')}
          description={__(
            'Show only what you use. Taking something out of the menu doesn’t switch it off — it still works, and you can put it back here any time. Your team’s menu changes too.',
          )}
        />
        <Card>
          <CardHeader>
            <CardTitle>{__('Quick choices')}</CardTitle>
            <CardDescription>
              {hidden === 0
                ? __('Everything your package includes is in your menu.')
                : __(':n items are out of your menu.', { n: hidden })}
            </CardDescription>
          </CardHeader>
          <CardContent className="flex flex-wrap gap-2">
            <Button
              disabled={busy !== null || basics === 0}
              onClick={() => router.post(urls.basics, {}, opts('basics'))}
            >
              {__('Just the basics')}
            </Button>
            <Button
              variant="secondary"
              disabled={busy !== null || hidden === 0}
              onClick={() => router.post(urls.everything, {}, opts('everything'))}
            >
              {__('Show everything')}
            </Button>
          </CardContent>
        </Card>
        {/* 125.3: each part of the menu folds away with how much of it shows, two side by side on a laptop —
            the page was 6,000 pixels of switches. */}
        <div className="grid items-start gap-4 lg:grid-cols-2">
          {groups.map((g) => (
            <section
              key={g.title}
              aria-label={g.title}
              className="border-border bg-surface rounded-2xl border shadow-xs"
            >
              {/* A button, not <details>: a closed <details> keeps its switches' transitions waiting forever. */}
              <button
                type="button"
                aria-expanded={open[g.title] === true}
                onClick={() => setOpen({ ...open, [g.title]: !open[g.title] })}
                className="focus-visible:outline-ring flex w-full cursor-pointer items-center justify-between gap-3 rounded-2xl p-5 text-left focus-visible:outline-2"
              >
                <span className="font-semibold">{g.title}</span>
                <span className="text-fg-muted text-sm">
                  {__(':n of :total shown', {
                    n: g.items.filter((i) => i.shown).length,
                    total: g.items.length,
                  })}
                </span>
              </button>
              {open[g.title] === true && (
                <div className="px-5 pb-5">
                  <ul className="divide-border grid divide-y">
                    {g.items.map((item) => {
                      const id = `menu-${item.route.replace(/\./g, '-')}`;
                      return (
                        <li
                          key={item.route}
                          className="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0"
                        >
                          <label htmlFor={id} className="min-w-0 flex-1 font-medium">
                            {item.label}
                            {item.locked && (
                              <span className="text-fg-muted ml-2 inline-flex items-center gap-1 text-xs font-normal">
                                <Lock aria-hidden className="size-3" />
                                {__('always in the menu')}
                              </span>
                            )}
                          </label>
                          <Switch
                            id={id}
                            checked={item.shown}
                            disabled={item.locked || busy !== null}
                            onCheckedChange={(v) => set(item, v)}
                            aria-label={`${__('In my menu')}: ${item.label}`}
                          />
                        </li>
                      );
                    })}
                  </ul>
                </div>
              )}
            </section>
          ))}
        </div>
      </div>
    </AppShell>
  );
}
