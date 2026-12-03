import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Check, Package as PackageIcon, Plus, TriangleAlert } from 'lucide-react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import AppShell from '@/layouts/AppShell';
import { rand as money } from '@/lib/money';
import { __ } from '@/i18n';

export interface Terms {
  monthly_price: number;
  yearly_price: number;
  trial_days: number;
  storage_mb: number;
  staff_limit: number;
  multi_branch: boolean;
  max_branches: number;
  custom_domain: boolean;
  monthly_credits: number;
  credit_packs_allowed: boolean;
  prepaid?: boolean;
  referral_max_levels: number;
  referral_max_commission: number;
  managed_fee: number | null;
  modules: string[];
}

export interface PackageData {
  id: string;
  key: string;
  name: string;
  description: string;
  type: 'self_managed' | 'managed';
  visibility: 'public' | 'private';
  display_order: number;
  status: 'active' | 'archived';
  version: number | null;
  terms: Terms | null;
  subscribers?: number;
}

/** Rands (not cents), in the one format used across WURK (shared helper; locale formatting differs between runtimes). */
export const rand = (n: number) => money(Math.round(n * 100));

interface Props {
  packages: PackageData[];
  modules: Record<string, { name: string; installed: boolean }>;
  canManage: boolean;
  /** Nothing can be bought: sign-up's last step has no package to offer, so new businesses can't finish. */
  noneOnSale?: boolean;
}

/** Puts Start, Grow and Pro on sale in one step (offered while nothing is on sale). */
function StandardPackagesButton() {
  const [busy, setBusy] = useState(false);
  return (
    <Button
      loading={busy}
      onClick={() =>
        router.post(
          '/packages/standard',
          {},
          { onStart: () => setBusy(true), onFinish: () => setBusy(false) },
        )
      }
    >
      {__('Add the standard packages')}
    </Button>
  );
}

export default function Packages({ packages, modules, canManage, noneOnSale = false }: Props) {
  return (
    <AppShell title={__('Packages')}>
      <Head title={__('Packages')} />
      <div className="grid gap-8">
        <PageHeader
          title={__('Packages')}
          description={__(
            'What businesses can buy. Price changes create a new version — existing businesses keep their terms.',
          )}
          actions={
            canManage && (
              <Button asChild>
                <Link href="/packages/new">
                  <Plus /> {__('New package')}
                </Link>
              </Button>
            )
          }
        />
        {noneOnSale && packages.length > 0 && (
          <div
            role="status"
            className="border-warning-7 bg-warning-3 flex flex-wrap items-center gap-4 rounded-xl border p-4"
          >
            <TriangleAlert aria-hidden className="text-warning-11 size-5 shrink-0" />
            <div className="min-w-60 flex-1">
              <p className="font-semibold">
                {__('Nothing is on sale, so new businesses can’t finish signing up')}
              </p>
              <p className="text-fg-muted text-sm">
                {__(
                  'Put a package back on sale, or add the standard Start, Grow and Pro packages (R299, R699 and R1,499 a month including VAT).',
                )}
              </p>
            </div>
            {canManage && <StandardPackagesButton />}
          </div>
        )}
        {packages.length === 0 ? (
          <EmptyState
            icon={PackageIcon}
            title={__('No packages yet')}
            description={__(
              'Businesses can’t finish signing up until a package is on sale. Add the standard Start, Grow and Pro packages (R299, R699 and R1,499 a month including VAT) and change them any time, or create your own.',
            )}
            action={
              canManage && (
                <span className="flex flex-wrap justify-center gap-3">
                  <StandardPackagesButton />
                  <Button variant="secondary" asChild>
                    <Link href="/packages/new">{__('New package')}</Link>
                  </Button>
                </span>
              )
            }
          />
        ) : (
          <div className="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
            {packages.map((p) => (
              <Card key={p.id} className={p.status === 'archived' ? 'opacity-70' : undefined}>
                <CardHeader>
                  <div className="flex items-start justify-between gap-3">
                    <div>
                      <CardTitle>{p.name}</CardTitle>
                      <CardDescription>
                        {p.type === 'managed' ? 'Managed by WURK' : 'Self-managed'} {__('· v')}
                        {p.version}
                      </CardDescription>
                    </div>
                    <span className="flex flex-col items-end gap-1">
                      {p.status === 'archived' ? (
                        <Badge tone="warning">{__('Archived')}</Badge>
                      ) : (
                        <Badge tone="success" dot>
                          {__('On sale')}
                        </Badge>
                      )}
                      {p.visibility === 'private' && <Badge>{__('Private')}</Badge>}
                    </span>
                  </div>
                </CardHeader>
                <CardContent className="grid gap-4">
                  {p.terms && (
                    <p>
                      <span className="font-display text-3xl font-semibold tracking-tight">
                        {rand(p.terms.monthly_price)}
                      </span>
                      <span className="text-fg-muted"> {__('/ month + VAT')}</span>
                      <span className="text-fg-muted block text-sm">
                        {__('or')} {rand(p.terms.yearly_price)} {__('/ year')}
                        {p.terms.trial_days > 0 ? ` · ${p.terms.trial_days}-day free trial` : ''}
                      </span>
                    </p>
                  )}
                  <ul className="grid gap-1.5 text-sm">
                    {p.terms?.modules.map((m) => (
                      <li key={m} className="flex items-center gap-2">
                        <Check className="text-success-11 size-4" aria-hidden />{' '}
                        {modules[m]?.name ?? m}
                      </li>
                    ))}
                  </ul>
                  <div className="border-border flex items-center justify-between border-t pt-4 text-sm">
                    <span className="text-fg-muted">
                      {p.subscribers ?? 0} {__('businesses')}
                    </span>
                    <Button variant="secondary" size="sm" asChild>
                      <Link
                        href={`/packages/${p.id}`}
                        aria-label={`${canManage ? 'Edit' : 'View'} ${p.name}`}
                      >
                        {canManage ? 'Edit' : 'View'}
                      </Link>
                    </Button>
                  </div>
                </CardContent>
              </Card>
            ))}
          </div>
        )}
      </div>
    </AppShell>
  );
}
