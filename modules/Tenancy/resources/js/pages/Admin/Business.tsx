import { Head, Link, useForm } from '@inertiajs/react';
import {
  ArrowLeft,
  Banknote,
  Coins,
  Receipt,
  ExternalLink,
  Package,
  ShieldCheck,
  Users,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import {
  Dialog,
  DialogContent,
  DialogFooter,
  DialogTrigger,
} from '@/design-system/components/dialog';
import { Field } from '@/design-system/components/field';
import { PageHeader } from '@/design-system/components/feedback';
import { Textarea } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { factTone, statusTone, type BusinessSummary } from './Businesses';
import { __ } from '@/i18n';

interface Props {
  business: BusinessSummary & {
    country: string;
    timezone: string;
    domains: { host: string; type: string; primary: boolean; verified: boolean }[];
  };
  canManage: boolean;
  auditUrl: string;
  columns?: { key: string; label: string }[];
  facts?: Record<string, { value: string; tone?: string }>;
}

function StatusChange({ business }: { business: Props['business'] }) {
  const suspending = business.status === 'active';
  const form = useForm({ reason: '' });
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.post(`/businesses/${business.id}/${suspending ? 'suspend' : 'reactivate'}`, {
      onSuccess: () => form.reset(),
    });
  };
  return (
    <Dialog>
      <DialogTrigger asChild>
        <Button variant={suspending ? 'danger' : 'primary'}>
          {suspending ? 'Suspend business' : 'Reactivate business'}
        </Button>
      </DialogTrigger>
      <DialogContent
        title={suspending ? `Suspend ${business.name}?` : `Reactivate ${business.name}?`}
        description={
          suspending
            ? 'Their website shows a neutral “temporarily unavailable” page and the team can’t use the back office. Nothing is deleted.'
            : 'Their website and back office come back immediately.'
        }
      >
        <form onSubmit={submit}>
          <Field
            label={__('Reason (recorded in the audit log)')}
            error={form.errors.reason}
            required
          >
            <Textarea
              value={form.data.reason}
              onChange={(e) => form.setData('reason', e.target.value)}
            />
          </Field>
          <DialogFooter>
            <Button
              type="submit"
              variant={suspending ? 'danger' : 'primary'}
              loading={form.processing}
            >
              {suspending ? 'Suspend' : 'Reactivate'}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}

export default function Business({
  business,
  canManage,
  auditUrl,
  columns = [],
  facts = {},
}: Props) {
  const details: [string, string][] = [
    ['Handle', business.handle],
    ['Country', business.country],
    ['Time zone', business.timezone],
    ['Database', business.shard ?? '—'],
    ['Created', business.created ? new Date(business.created).toLocaleDateString() : '—'],
  ];
  return (
    <AppShell title={business.name}>
      <Head title={business.name} />
      <div className="grid gap-8">
        <Link
          href="/businesses"
          className="text-fg-muted hover:text-fg inline-flex w-fit items-center gap-1.5 text-sm font-medium"
        >
          <ArrowLeft className="size-4" aria-hidden /> {__('Businesses')}
        </Link>
        <PageHeader
          title={business.name}
          eyebrow={business.domain ?? undefined}
          actions={
            <>
              <Badge tone={statusTone(business.status)} dot>
                {business.status}
              </Badge>
              {canManage && business.status !== 'provisioning' && (
                <StatusChange business={business} />
              )}
            </>
          }
        />
        {/* 125.4: the business at a glance — package, paying, health — before the details. */}
        {columns.length > 0 && (
          <ul aria-label={__('At a glance')} className="grid gap-3 sm:grid-cols-3">
            {columns.map((c) => (
              <li key={c.key} className="border-border bg-surface grid gap-1 rounded-xl border p-4">
                <span className="text-fg-muted text-sm">{c.label}</span>
                {facts[c.key] ? (
                  <Badge tone={factTone(facts[c.key]?.tone)} className="justify-self-start text-sm">
                    {facts[c.key]?.value}
                  </Badge>
                ) : (
                  <span className="text-fg-muted">—</span>
                )}
              </li>
            ))}
          </ul>
        )}
        <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
          <Card>
            <CardHeader>
              <CardTitle>{__('Details')}</CardTitle>
            </CardHeader>
            <CardContent>
              <dl className="grid grid-cols-[8rem_1fr] gap-y-3 text-sm">
                {details.map(([k, v]) => (
                  <div key={k} className="contents">
                    <dt className="text-fg-muted">{k}</dt>
                    <dd className="font-medium">{v}</dd>
                  </div>
                ))}
              </dl>
            </CardContent>
          </Card>
          <Card>
            <CardHeader>
              <CardTitle>{__('Web addresses')}</CardTitle>
              <CardDescription>
                {__('Custom domains arrive with the website engine (Sprint 5).')}
              </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-3">
              {business.domains.map((d) => (
                <div key={d.host} className="flex items-center justify-between gap-3">
                  <span className="inline-flex items-center gap-2 font-medium">
                    {d.host} <ExternalLink className="text-fg-muted size-3.5" aria-hidden />
                  </span>
                  <span className="flex gap-2">
                    {d.primary && <Badge tone="brand">{__('Primary')}</Badge>}
                    <Badge tone={d.verified ? 'success' : 'warning'}>
                      {d.verified ? 'Verified' : 'Pending'}
                    </Badge>
                  </span>
                </div>
              ))}
            </CardContent>
          </Card>
        </div>
        <div className="flex flex-wrap gap-3">
          <Button variant="secondary" asChild>
            <Link href={`/businesses/${business.id}/plan`}>
              <Package /> {__('Plan and modules')}
            </Link>
          </Button>
          <Button variant="secondary" asChild>
            <Link href={`/businesses/${business.id}/credits`}>
              <Coins /> {__('WURK Credits')}
            </Link>
          </Button>
          <Button variant="secondary" asChild>
            <Link href={`/businesses/${business.id}/agent`}>
              <Users /> {__('Agent')}
            </Link>
          </Button>
          <Button variant="secondary" asChild>
            <Link href={`/businesses/${business.id}/cash`}>
              <Banknote /> {__('Cash or EFT payment')}
            </Link>
          </Button>
          <Button variant="secondary" asChild>
            <Link href={`/businesses/${business.id}/billing`}>
              <Receipt /> {__('Invoices and payments')}
            </Link>
          </Button>
          <Button variant="secondary" asChild>
            <a href={auditUrl}>
              <ShieldCheck /> {__('View this business in the audit log')}
            </a>
          </Button>
        </div>
      </div>
    </AppShell>
  );
}
