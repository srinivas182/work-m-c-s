import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { Dialog, DialogContent, DialogFooter } from '@/design-system/components/dialog';
import { Field } from '@/design-system/components/field';
import { PageHeader } from '@/design-system/components/feedback';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/design-system/components/select';
import { Input, Textarea } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface ModuleRow {
  key: string;
  name: string;
  installed: boolean;
  enabled: boolean;
  override: { granted: boolean; reason: string } | null;
  /** 122.5: why it's off — not in the package, or switched off for everyone in Admin → Modules. */
  why_off: 'package' | 'everyone' | null;
}

interface Props {
  business: { id: string; name: string };
  subscription: {
    package: string | null;
    package_id: string;
    version: number | null;
    status: string;
    trial_ends_at: string | null;
    trial_days: number;
    latest: boolean;
    missing: string[];
  } | null;
  packages: { id: string; name: string }[];
  modules: ModuleRow[];
  canManage: boolean;
}

function OverrideDialog({
  business,
  row,
  onClose,
}: {
  business: Props['business'];
  row: ModuleRow;
  onClose: () => void;
}) {
  const form = useForm({ module: row.key, state: row.enabled ? 'revoke' : 'grant', reason: '' });
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.post(`/businesses/${business.id}/plan/modules`, {
      preserveScroll: true,
      onSuccess: onClose,
    });
  };
  return (
    <Dialog open onOpenChange={(o) => !o && onClose()}>
      <DialogContent
        title={`${row.enabled ? 'Remove' : 'Give'} ${row.name}`}
        description={__('An exception to this business’s package, recorded in the audit log.')}
      >
        <form onSubmit={submit}>
          <Field label={__('Reason')} error={form.errors.reason} required>
            <Textarea
              value={form.data.reason}
              onChange={(e) => form.setData('reason', e.target.value)}
            />
          </Field>
          <DialogFooter>
            {row.override && (
              <Button
                type="button"
                variant="secondary"
                onClick={() => {
                  form.setData('state', 'package');
                  form.post(`/businesses/${business.id}/plan/modules`, {
                    preserveScroll: true,
                    onSuccess: onClose,
                  });
                }}
              >
                {__('Follow the package again')}
              </Button>
            )}
            <Button type="submit" loading={form.processing}>
              {row.enabled ? 'Remove access' : 'Give access'}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}

export default function BusinessPlan({
  business,
  subscription,
  packages,
  modules,
  canManage,
}: Props) {
  const form = useForm({ package_id: subscription?.package_id ?? '' });
  const trial = useForm({ days: subscription?.trial_days ?? 14 });
  const status = subscription?.status ?? null;
  const STATUS: Record<string, string> = {
    pending_payment: 'Waiting for the first payment — only Billing is open',
    trial: 'Free trial',
    active: 'Paid up',
    past_due: 'Payment failed',
    cancelled: 'Closed',
  };
  const [editing, setEditing] = useState<ModuleRow | null>(null);

  return (
    <AppShell title={`${business.name} — plan`}>
      <Head title={`${business.name} — plan`} />
      <div className="grid max-w-4xl gap-6">
        <Link
          href={`/businesses/${business.id}`}
          className="text-fg-muted hover:text-fg inline-flex w-fit items-center gap-1.5 text-sm font-medium"
        >
          <ArrowLeft className="size-4" aria-hidden /> {business.name}
        </Link>
        <PageHeader title={__('Plan and modules')} eyebrow={business.name} />
        <Card>
          <CardHeader>
            <CardTitle>{__('Package')}</CardTitle>
            <CardDescription>
              {subscription
                ? `${subscription.package} · version ${subscription.version}${subscription.latest ? '' : ' (older terms — kept until they change package)'}`
                : 'No package yet.'}
              {status && (
                <span className="mt-1 block">
                  <Badge
                    tone={status === 'active' || status === 'trial' ? 'success' : 'warning'}
                    dot
                  >
                    {STATUS[status] ?? status}
                    {status === 'trial' && subscription?.trial_ends_at
                      ? ` until ${new Date(subscription.trial_ends_at).toLocaleDateString('en-ZA', { day: 'numeric', month: 'short', year: 'numeric' })}`
                      : ''}
                  </Badge>
                </span>
              )}
            </CardDescription>
          </CardHeader>
          {canManage && subscription && !subscription.latest && (
            <CardContent>
              <div className="border-warning-6 bg-warning-2 grid gap-2 rounded-xl border p-3 text-sm">
                <p>
                  {subscription.missing.length > 0
                    ? `This business is on an older version of ${subscription.package} without: ${subscription.missing.map((k) => modules.find((m) => m.key === k)?.name ?? k).join(', ')}.`
                    : `This business is on an older version of ${subscription.package}.`}
                </p>
                <Button
                  type="button"
                  variant="secondary"
                  className="w-fit"
                  onClick={() =>
                    router.post(
                      `/businesses/${business.id}/plan/latest`,
                      {},
                      { preserveScroll: true },
                    )
                  }
                >
                  {__('Move to the current version')}
                </Button>
              </div>
            </CardContent>
          )}
          {canManage && (
            <CardContent>
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  form.put(`/businesses/${business.id}/plan`, { preserveScroll: true });
                }}
                className="flex flex-col gap-3 sm:flex-row sm:items-end"
              >
                <Field label={__('Change package')} className="sm:w-80">
                  {(control) => (
                    <Select
                      value={form.data.package_id}
                      onValueChange={(v) => form.setData('package_id', v)}
                    >
                      <SelectTrigger {...control}>
                        <SelectValue placeholder={__('Choose a package')} />
                      </SelectTrigger>
                      <SelectContent>
                        {packages.map((p) => (
                          <SelectItem key={p.id} value={p.id}>
                            {p.name}
                          </SelectItem>
                        ))}
                      </SelectContent>
                    </Select>
                  )}
                </Field>
                <Button type="submit" loading={form.processing} disabled={!form.data.package_id}>
                  {__('Apply')}
                </Button>
              </form>
            </CardContent>
          )}
        </Card>
        {canManage && (status === 'pending_payment' || status === 'trial') && (
          <Card>
            <CardHeader>
              <CardTitle>
                {status === 'trial' ? __('Add trial days') : __('Give a free trial')}
              </CardTitle>
              <CardDescription>
                {__(
                  'For a tester, a demo, or an owner whose free trial was used by an earlier business. Everything in their package opens straight away; recorded in the audit log.',
                )}
              </CardDescription>
            </CardHeader>
            <CardContent>
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  trial.post(`/businesses/${business.id}/plan/trial`, { preserveScroll: true });
                }}
                className="flex flex-col gap-3 sm:flex-row sm:items-end"
              >
                <Field label={__('Days')} error={trial.errors.days} className="sm:w-40">
                  <Input
                    type="number"
                    min={1}
                    max={90}
                    value={trial.data.days}
                    onChange={(e) => trial.setData('days', Number(e.target.value))}
                  />
                </Field>
                <Button type="submit" loading={trial.processing}>
                  {status === 'trial' ? __('Add days') : __('Give free trial')}
                </Button>
              </form>
            </CardContent>
          </Card>
        )}
        <Card>
          <CardHeader>
            <CardTitle>{__('Modules')}</CardTitle>
            <CardDescription>
              {__('From the package, plus any exceptions you set for this business.')}
            </CardDescription>
          </CardHeader>
          <CardContent>
            <ul className="divide-border divide-y">
              {modules.map((m) => (
                <li
                  key={m.key}
                  className="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between"
                >
                  <span>
                    <span className="font-medium">{m.name}</span>
                    {!m.installed && <Badge className="ml-2">{__('Coming')}</Badge>}
                    {m.override && (
                      <span className="text-fg-muted block text-sm">
                        {__('Exception:')} {m.override.reason}
                      </span>
                    )}
                    {!m.override && m.why_off === 'everyone' && (
                      <span className="text-warning-11 block text-sm">
                        {__('Switched off for every business in')}{' '}
                        <Link
                          href="/modules"
                          className="font-semibold underline underline-offset-4"
                        >
                          {__('Products → Modules')}
                        </Link>
                      </span>
                    )}
                    {!m.override && m.why_off === 'package' && m.installed && (
                      <span className="text-fg-muted block text-sm">
                        {__(
                          'Not in this business’s package version — switch it on in Products → Packages, or use Change.',
                        )}
                      </span>
                    )}
                  </span>
                  <span className="flex items-center gap-2">
                    <Badge tone={m.enabled ? 'success' : 'neutral'} dot>
                      {m.enabled ? 'Included' : 'Not included'}
                    </Badge>
                    {canManage && (
                      <Button variant="ghost" size="sm" onClick={() => setEditing(m)}>
                        {__('Change')}
                      </Button>
                    )}
                  </span>
                </li>
              ))}
            </ul>
          </CardContent>
        </Card>
      </div>
      {editing && (
        <OverrideDialog business={business} row={editing} onClose={() => setEditing(null)} />
      )}
    </AppShell>
  );
}
