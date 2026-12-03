import { Head, Link, router, useForm } from '@inertiajs/react';
import { Gift } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Field } from '@/design-system/components/field';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { Input } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { rand } from '@/lib/money';
import { __ } from '@/i18n';

interface Member {
  id: string;
  name: string;
  code: string;
  link: string;
  referred_by: string | null;
  referred: number;
  pending_cents: number;
  available_cents: number;
  kind: Kind;
  status: 'active' | 'pending' | 'paused' | 'removed';
  rate_bp: number | null;
  new_customer_cents: number | null;
  business_name: string | null;
  application: { about?: string; links?: string[]; where?: string } | null;
}
type Kind = 'customer' | 'staff' | 'affiliate' | 'partner';
type Tab = 'all' | Kind | 'pending';
interface Props {
  enabled: boolean;
  code: string;
  members: Member[];
  pages: { current: number; last: number; total: number };
  tab?: Tab;
  counts?: Partial<Record<Tab, number>>;
  top?: { name: string; earned_cents: number; sales: number }[];
  partnerBusinesses?: boolean;
}

const KIND_NAMES: Record<Kind, string> = {
  customer: 'Customer',
  staff: 'Staff',
  affiliate: 'Affiliate',
  partner: 'Partner business',
};

/** Add a partner yourself: staff, an affiliate or influencer, or a partner business. */
function AddPartner({ base, partnerBusinesses }: { base: string; partnerBusinesses: boolean }) {
  const [open, setOpen] = useState(false);
  const form = useForm({ kind: 'affiliate', name: '', phone: '', email: '', business_name: '' });
  if (!open) {
    return (
      <Button className="w-fit" onClick={() => setOpen(true)}>
        {__('Add a partner')}
      </Button>
    );
  }
  return (
    <form
      aria-label={__('Add a partner')}
      className="border-border grid gap-3 rounded-xl border p-4 sm:grid-cols-2"
      onSubmit={(e) => {
        e.preventDefault();
        form.post(base, { preserveScroll: true, onSuccess: () => setOpen(false) });
      }}
    >
      <Field label={__('Who')} className="sm:col-span-2">
        <select
          className="border-border bg-surface h-10 rounded-lg border px-3 text-sm"
          value={form.data.kind}
          onChange={(e) => form.setData('kind', e.target.value)}
        >
          <option value="affiliate">{__('Affiliate or influencer')}</option>
          <option value="staff">{__('Someone on your team')}</option>
          {partnerBusinesses && <option value="partner">{__('Partner business')}</option>}
        </select>
      </Field>
      <Field label={__('Name')} error={form.errors.name}>
        <Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
      </Field>
      {form.data.kind === 'partner' && (
        <Field label={__('Business name')} error={form.errors.business_name}>
          <Input
            value={form.data.business_name}
            onChange={(e) => form.setData('business_name', e.target.value)}
          />
        </Field>
      )}
      <Field label={__('Mobile number')} error={form.errors.phone}>
        <Input
          inputMode="tel"
          value={form.data.phone}
          onChange={(e) => form.setData('phone', e.target.value)}
        />
      </Field>
      <Field label={__('Email (optional)')} error={form.errors.email}>
        <Input
          type="email"
          value={form.data.email}
          onChange={(e) => form.setData('email', e.target.value)}
        />
      </Field>
      <div className="flex gap-2 sm:col-span-2">
        <Button type="submit" loading={form.processing}>
          {__('Add')}
        </Button>
        <Button type="button" variant="ghost" onClick={() => setOpen(false)}>
          {__('Cancel')}
        </Button>
      </div>
    </form>
  );
}

/** One partner's own rate and reward (empty = the programme's). */
function Terms({
  m,
  base,
  partnerBusinesses,
}: {
  m: Member;
  base: string;
  partnerBusinesses: boolean;
}) {
  const form = useForm({
    kind: m.kind,
    rate_bp: m.rate_bp === null ? '' : String(m.rate_bp / 100),
    new_customer_cents: m.new_customer_cents === null ? '' : String(m.new_customer_cents / 100),
    business_name: m.business_name ?? '',
  });
  return (
    <form
      aria-label={`${m.name}: ${__('terms')}`}
      className="grid gap-2 sm:grid-cols-4 sm:items-end"
      onSubmit={(e) => {
        e.preventDefault();
        form.transform((d) => ({
          kind: d.kind,
          rate_bp: d.rate_bp.trim() === '' ? null : Math.round(Number(d.rate_bp) * 100),
          new_customer_cents:
            d.new_customer_cents.trim() === ''
              ? null
              : Math.round(Number(d.new_customer_cents) * 100),
          business_name: d.business_name,
        }));
        form.put(`${base}/${m.id}`, { preserveScroll: true });
      }}
    >
      <Field label={__('Kind')}>
        <select
          className="border-border bg-surface h-10 rounded-lg border px-3 text-sm"
          value={form.data.kind}
          onChange={(e) => form.setData('kind', e.target.value as Kind)}
        >
          {(Object.keys(KIND_NAMES) as Kind[])
            .filter((k) => k !== 'partner' || partnerBusinesses || m.kind === 'partner')
            .map((k) => (
              <option key={k} value={k}>
                {__(KIND_NAMES[k])}
              </option>
            ))}
        </select>
      </Field>
      <Field label={__('Their rate (%)')} error={form.errors.rate_bp}>
        <Input
          inputMode="decimal"
          placeholder={__('Programme’s')}
          value={form.data.rate_bp}
          onChange={(e) => form.setData('rate_bp', e.target.value)}
        />
      </Field>
      <Field label={__('Per new customer')} error={form.errors.new_customer_cents}>
        <Input
          inputMode="decimal"
          placeholder={__('Programme’s')}
          value={form.data.new_customer_cents}
          onChange={(e) => form.setData('new_customer_cents', e.target.value)}
        />
      </Field>
      <Button type="submit" size="sm" variant="secondary" loading={form.processing}>
        {__('Save')}
      </Button>
    </form>
  );
}

export default function ReferralMembers({
  enabled,
  code,
  members,
  pages,
  tab = 'all',
  counts = {},
  top = [],
  partnerBusinesses = false,
}: Props) {
  const base = window.location.pathname.replace(/\/$/, '');
  const [editing, setEditing] = useState<string | null>(null);
  const status = (m: Member, to: Member['status']) =>
    router.post(`${base}/${m.id}/status`, { status: to }, { preserveScroll: true });
  const tabs: [Tab, string][] = [
    ['all', __('Everyone')],
    ['pending', __('Waiting for you')],
    ['affiliate', __('Affiliates & influencers')],
    ['partner', __('Partner businesses')],
    ['staff', __('Staff')],
    ['customer', __('Customers')],
  ];
  const [search, setSearch] = useState(code);
  const [copied, setCopied] = useState<string | null>(null);
  const copy = (m: Member) => {
    void navigator.clipboard?.writeText(m.link).then(() => setCopied(m.id));
  };
  return (
    <AppShell title={__('Partners')}>
      <Head title={__('Partners')} />
      <div className="grid max-w-5xl gap-6">
        <PageHeader
          title={__('Partners')}
          description={__(
            'Everyone who brings you customers: customers who share their link, your staff, affiliates and influencers, and partner businesses. They earn only on real sales, after your refunds window.',
          )}
        />
        <AddPartner base={base} partnerBusinesses={partnerBusinesses} />
        {top.length > 0 && (
          <section aria-labelledby="top-partners" className="border-border rounded-xl border p-4">
            <h2 id="top-partners" className="font-semibold">
              {__('Top partners this month')}
            </h2>
            <ol className="mt-2 grid gap-1 text-sm">
              {top.map((t, i) => (
                <li key={t.name + i} className="flex justify-between gap-4">
                  <span>
                    {i + 1}. {t.name}
                  </span>
                  <span className="text-fg-muted tabular-nums">
                    {t.sales} {t.sales === 1 ? __('sale') : __('sales')} · {rand(t.earned_cents)}
                  </span>
                </li>
              ))}
            </ol>
          </section>
        )}
        <nav aria-label={__('Show')} className="flex flex-wrap gap-2">
          {tabs.map(([key, label]) => (
            <Link
              key={key}
              href={key === 'all' ? base : `${base}?tab=${key}`}
              aria-current={tab === key ? 'page' : undefined}
              className={`rounded-full px-3 py-1.5 text-sm font-medium ${tab === key ? 'bg-fg text-canvas' : 'bg-sunken text-fg-muted hover:text-fg'}`}
            >
              {label}
              {counts[key] ? ` · ${counts[key]}` : ''}
            </Link>
          ))}
        </nav>
        {!enabled && (
          <p role="note" className="border-border rounded-lg border p-3 text-sm">
            {__('Your referral programme is off — links don’t credit anyone while it’s off.')}{' '}
            <Link
              className="underline"
              href={`${base.replace(/\/referrals$/, '')}/settings/referrals`}
            >
              {__('Set it up in Settings → Referrals')}
            </Link>
            .
          </p>
        )}
        <form
          role="search"
          aria-label={__('Find a customer by code')}
          className="flex max-w-sm gap-2"
          onSubmit={(e) => {
            e.preventDefault();
            router.get(base, search ? { code: search } : {}, { preserveState: true });
          }}
        >
          <Input
            aria-label={__('Referral code')}
            placeholder={__('Referral code')}
            value={search}
            maxLength={7}
            onChange={(e) => setSearch(e.target.value)}
          />
          <Button type="submit" variant="secondary">
            {__('Find')}
          </Button>
        </form>
        {members.length === 0 ? (
          <EmptyState
            icon={Gift}
            title={code ? 'No customer with that code' : 'No customers in the programme yet'}
            description={__(
              'Customers get a referral code once the programme is on and they book, order or get in touch.',
            )}
          />
        ) : (
          <ul aria-label={__('Partners')} className="grid gap-3">
            {members.map((m) => (
              <li
                key={m.id}
                className="border-border grid gap-2 rounded-lg border p-3 text-sm sm:grid-cols-[1fr_auto] sm:items-center"
              >
                <div className="grid gap-1">
                  <strong className="flex flex-wrap items-center gap-2">
                    {m.business_name ?? m.name}
                    {m.kind !== 'customer' && <Badge>{__(KIND_NAMES[m.kind])}</Badge>}
                    {m.status === 'pending' && (
                      <Badge tone="warning">{__('Waiting for you')}</Badge>
                    )}
                    {m.status === 'paused' && <Badge>{__('Paused')}</Badge>}
                    {m.status === 'removed' && <Badge>{__('Removed')}</Badge>}
                  </strong>
                  {m.application && m.status === 'pending' && (
                    <span className="text-fg-muted">
                      {[m.application.about, m.application.where, ...(m.application.links ?? [])]
                        .filter(Boolean)
                        .join(' · ')}
                    </span>
                  )}
                  <span>
                    {__('Code')} <span className="font-mono">{m.code}</span> ·{' '}
                    {m.referred === 1 ? '1 person referred' : `${m.referred} people referred`}
                    {m.referred_by ? ` · referred by ${m.referred_by}` : ''}
                  </span>
                  <span>
                    {__('Wallet:')} {rand(m.available_cents)} · {rand(m.pending_cents)}{' '}
                    {__('pending')}
                  </span>
                  <span className="text-fg-muted break-all">{m.link}</span>
                </div>
                <div className="flex flex-wrap gap-2">
                  {m.status === 'pending' && (
                    <Button size="sm" onClick={() => status(m, 'active')}>
                      {__('Approve')}
                    </Button>
                  )}
                  {m.status === 'paused' && (
                    <Button size="sm" variant="secondary" onClick={() => status(m, 'active')}>
                      {__('Resume')}
                    </Button>
                  )}
                  {m.status === 'active' && m.kind !== 'customer' && (
                    <Button size="sm" variant="ghost" onClick={() => status(m, 'paused')}>
                      {__('Pause')}
                    </Button>
                  )}
                  {m.kind !== 'customer' && m.status !== 'removed' && (
                    <Button size="sm" variant="ghost" onClick={() => status(m, 'removed')}>
                      {m.status === 'pending' ? __('Decline') : __('Remove')}
                    </Button>
                  )}
                  <Button
                    size="sm"
                    variant="ghost"
                    onClick={() => setEditing(editing === m.id ? null : m.id)}
                  >
                    {__('Terms')}
                  </Button>
                  <Button
                    size="sm"
                    variant="secondary"
                    aria-label={`Copy ${m.name}’s link`}
                    onClick={() => copy(m)}
                  >
                    {copied === m.id ? 'Copied' : 'Copy link'}
                  </Button>
                  <Button size="sm" variant="ghost" asChild>
                    <a
                      href={`${base}/${m.id}/qr.svg`}
                      download
                      aria-label={`Download ${m.name}’s QR code`}
                    >
                      {__('QR code')}
                    </a>
                  </Button>
                </div>
                {editing === m.id && (
                  <div className="sm:col-span-2">
                    <Terms m={m} base={base} partnerBusinesses={partnerBusinesses} />
                  </div>
                )}
              </li>
            ))}
          </ul>
        )}
        {pages.last > 1 && (
          <nav aria-label={__('Pages')} className="flex items-center gap-3 text-sm">
            {pages.current > 1 && (
              <Link
                className="underline"
                href={`${base}?page=${pages.current - 1}${code ? `&code=${code}` : ''}`}
              >
                {__('Previous')}
              </Link>
            )}
            <span>
              {__('Page')} {pages.current} {__('of')} {pages.last}
            </span>
            {pages.current < pages.last && (
              <Link
                className="underline"
                href={`${base}?page=${pages.current + 1}${code ? `&code=${code}` : ''}`}
              >
                {__('Next')}
              </Link>
            )}
          </nav>
        )}
      </div>
    </AppShell>
  );
}
