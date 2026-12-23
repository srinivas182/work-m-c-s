import { Head, router, useForm } from '@inertiajs/react';
import { Check, Lock, Plus, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { Checkbox } from '@/design-system/components/choice';
import { Field, Label } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { PageHeader } from '@/design-system/components/feedback';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Props {
  permissions: { key: string; label: string }[];
  system: { key: string; name: string; permissions: string[] }[];
  custom: { id: string; name: string; permissions: string[] }[];
}

export default function Roles({ permissions, system, custom }: Props) {
  const roles = [
    ...system.map((r) => ({ ...r, builtIn: true as const, id: r.key })),
    ...custom.map((r) => ({ ...r, builtIn: false as const })),
  ];
  const form = useForm<{ name: string; permissions: string[] }>({ name: '', permissions: [] });
  const toggle = (k: string, on: boolean) =>
    form.setData(
      'permissions',
      on ? [...form.data.permissions, k] : form.data.permissions.filter((p) => p !== k),
    );
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.post('/roles', { preserveScroll: true, onSuccess: () => form.reset() });
  };

  return (
    <AppShell title={__('Staff roles')}>
      <Head title={__('Staff roles')} />
      <div className="grid gap-8">
        <PageHeader
          title={__('Staff roles')}
          description={__(
            'What each WURK staff role can do. Built-in roles are always up to date; create custom roles for special cases.',
          )}
        />
        {/* 125.4: the roles side by side — one row per thing staff can do, a tick where a role allows it — so
            two roles can be compared at a glance (it was a card of text per role). */}
        <div
          className="border-border bg-surface overflow-x-auto rounded-2xl border"
          tabIndex={0}
          role="region"
          aria-label={__('What each role can do')}
        >
          <table className="w-full min-w-[40rem] text-sm">
            <caption className="sr-only">{__('What each role can do')}</caption>
            <thead>
              <tr className="border-border border-b">
                <th
                  scope="col"
                  className="bg-surface sticky left-0 px-4 py-3 text-left font-medium"
                >
                  {__('Can')}
                </th>
                {roles.map((r) => (
                  <th key={r.id} scope="col" className="px-3 py-3 text-center font-medium">
                    <span className="inline-flex items-center gap-1">
                      {r.name}
                      {r.builtIn ? (
                        <Lock aria-label={__('Built-in')} className="text-fg-muted size-3.5" />
                      ) : (
                        <Button
                          variant="ghost"
                          size="icon-sm"
                          aria-label={`Delete ${r.name}`}
                          onClick={() => router.delete(`/roles/${r.id}`, { preserveScroll: true })}
                        >
                          <Trash2 />
                        </Button>
                      )}
                    </span>
                    <span className="text-fg-muted block text-xs font-normal">
                      {__(':n of :total', { n: r.permissions.length, total: permissions.length })}
                    </span>
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {permissions.map((p) => (
                <tr key={p.key} className="border-border border-b last:border-0">
                  <th
                    scope="row"
                    className="bg-surface sticky left-0 px-4 py-2 text-left font-normal"
                  >
                    {p.label}
                  </th>
                  {roles.map((r) => (
                    <td key={r.id} className="px-3 py-2 text-center">
                      {r.permissions.includes(p.key) ? (
                        <Check aria-label={__('Yes')} className="text-success-11 mx-auto size-4" />
                      ) : (
                        <span aria-label={__('No')} className="text-fg-subtle">
                          ·
                        </span>
                      )}
                    </td>
                  ))}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <Card>
          <CardHeader>
            <CardTitle>{__('New custom role')}</CardTitle>
            <CardDescription>{__('Choose exactly what this role allows.')}</CardDescription>
          </CardHeader>
          <CardContent>
            <form onSubmit={submit} className="grid gap-5">
              <Field
                label={__('Role name')}
                error={form.errors.name}
                required
                className="sm:max-w-sm"
              >
                <Input
                  value={form.data.name}
                  onChange={(e) => form.setData('name', e.target.value)}
                />
              </Field>
              <fieldset className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <legend className="mb-2 text-sm font-medium">{__('Permissions')}</legend>
                {permissions.map((p) => (
                  <div key={p.key} className="flex items-center gap-3">
                    <Checkbox
                      id={`perm-${p.key}`}
                      checked={form.data.permissions.includes(p.key)}
                      onCheckedChange={(v) => toggle(p.key, v === true)}
                    />
                    <Label htmlFor={`perm-${p.key}`} className="font-normal">
                      {p.label}
                    </Label>
                  </div>
                ))}
              </fieldset>
              {form.errors.permissions && (
                <p className="text-danger-11 text-sm" role="alert">
                  {form.errors.permissions}
                </p>
              )}
              <Button type="submit" className="w-fit" loading={form.processing}>
                <Plus /> {__('Create role')}
              </Button>
            </form>
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}
