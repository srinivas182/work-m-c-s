import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Input } from '@/design-system/components/input';
import { PageHeader } from '@/design-system/components/feedback';
import { Switch } from '@/design-system/components/choice';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Module {
  key: string;
  name: string;
  about: string;
  built: boolean;
  on: boolean;
  packages: string[];
  businesses: number;
}

/**
 * Admin → Modules (Sprint 67): everything WURK has built — what it does, which packages include it, how many
 * businesses have it — and a switch to turn a module off for every business at once.
 */
export default function Modules({ modules, canManage }: { modules: Module[]; canManage: boolean }) {
  const [q, setQ] = useState('');
  const shown = modules.filter((m) =>
    `${m.name} ${m.about}`.toLowerCase().includes(q.trim().toLowerCase()),
  );
  return (
    <AppShell title={__('Modules')}>
      <Head title={__('Modules')} />
      <div className="grid gap-6">
        <PageHeader
          title={__('Modules')}
          description={__(
            'Everything WURK does, in one place. Choose what each package includes in Packages; switch a module off here to turn it off for every business at once — nothing is deleted.',
          )}
          actions={
            <Link href="/packages" className="text-link text-sm font-semibold underline">
              {__('Packages')}
            </Link>
          }
        />
        <Input
          type="search"
          aria-label={__('Find a module')}
          placeholder={__('Find a module')}
          value={q}
          onChange={(e) => setQ(e.target.value)}
          className="max-w-sm"
        />
        <div tabIndex={0} className="border-border overflow-x-auto rounded-xl border">
          <table className="w-full text-sm">
            <thead className="bg-sunken text-fg-muted text-left">
              <tr>
                <th scope="col" className="px-4 py-3 font-medium">
                  {__('Module')}
                </th>
                <th scope="col" className="px-4 py-3 font-medium">
                  {__('In packages')}
                </th>
                <th scope="col" className="px-4 py-3 text-right font-medium">
                  {__('Businesses')}
                </th>
                <th scope="col" className="px-4 py-3 font-medium">
                  {__('On for everyone')}
                </th>
              </tr>
            </thead>
            <tbody>
              {shown.map((m) => (
                <tr key={m.key} className="border-border border-t align-top">
                  <th scope="row" className="px-4 py-3 text-left font-normal">
                    <span className="font-semibold">{m.name}</span>
                    {!m.built && (
                      <Badge className="ml-2" tone="warning">
                        {__('Not built yet')}
                      </Badge>
                    )}
                    {m.about && <span className="text-fg-muted mt-0.5 block">{m.about}</span>}
                  </th>
                  <td className="px-4 py-3">
                    {m.packages.length === 0 ? (
                      <span className="text-fg-muted">{__('None')}</span>
                    ) : (
                      <span className="flex flex-wrap gap-1">
                        {m.packages.map((p) => (
                          <Badge key={p}>{p}</Badge>
                        ))}
                      </span>
                    )}
                  </td>
                  <td className="px-4 py-3 text-right tabular-nums">{m.businesses}</td>
                  <td className="px-4 py-3">
                    <Switch
                      checked={m.on}
                      disabled={!canManage}
                      aria-label={`${m.name}: ${m.on ? __('on') : __('off')}`}
                      onCheckedChange={(on) => {
                        // 122.7: switching a module off hides it from every business at once — say so first.
                        if (
                          !on &&
                          !window.confirm(
                            `Switch ${m.name} off for EVERY business? ${m.businesses} business(es) lose its menu and pages straight away, even when their package includes it. Nothing is deleted; switching it on brings it back.`,
                          )
                        )
                          return;
                        router.put(`/modules/${m.key}`, { on }, { preserveScroll: true });
                      }}
                    />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </AppShell>
  );
}
