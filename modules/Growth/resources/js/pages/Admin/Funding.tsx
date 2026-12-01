import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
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
import { rand } from '@/lib/money';
import { __ } from '@/i18n';

interface Partner {
  id: string;
  name: string;
  kind: string;
  blurb: string;
  ncr_number: string | null;
  min_months: number;
  min_monthly_cents: number;
  max_amount_cents: number | null;
  fee_bp: number;
  email: string;
  website: string | null;
  active: boolean;
}

interface Request {
  id: string;
  business: string;
  partner: string;
  amount_cents: number;
  purpose: string;
  status: string;
  funded_cents: number | null;
  fee_cents: number | null;
  note: string | null;
  date: string;
}

interface Props {
  kinds: Record<string, string>;
  partners: Partner[];
  requests: Request[];
  fees: { earned_cents: number; funded_cents: number };
}

function PartnerForm({
  kinds,
  p,
  onDone,
}: {
  kinds: Record<string, string>;
  p?: Partner;
  onDone?: () => void;
}) {
  const form = useForm({
    name: p?.name ?? '',
    kind: p?.kind ?? 'cash_advance',
    blurb: p?.blurb ?? '',
    ncr_number: p?.ncr_number ?? '',
    min_months: String(p?.min_months ?? 6),
    min_monthly: String((p?.min_monthly_cents ?? 0) / 100),
    max_amount: p?.max_amount_cents ? String(p.max_amount_cents / 100) : '',
    fee_pct: String((p?.fee_bp ?? 0) / 100),
    email: p?.email ?? '',
    website: p?.website ?? '',
    active: p?.active ?? true,
  });
  const text = (
    k:
      | 'name'
      | 'blurb'
      | 'ncr_number'
      | 'min_months'
      | 'min_monthly'
      | 'max_amount'
      | 'fee_pct'
      | 'email'
      | 'website',
    label: string,
  ) => (
    <Field label={label} error={form.errors[k]}>
      <Input value={form.data[k]} onChange={(e) => form.setData(k, e.target.value)} />
    </Field>
  );
  return (
    <form
      className="grid gap-3"
      onSubmit={(e) => {
        e.preventDefault();
        form.transform((d) => ({
          ...d,
          ncr_number: d.ncr_number || null,
          max_amount: d.max_amount || null,
          website: d.website || null,
        }));
        const done = { preserveScroll: true, onSuccess: () => (p ? onDone?.() : form.reset()) };
        if (p) form.put(`/funding/partners/${p.id}`, done);
        else form.post('/funding/partners', done);
      }}
    >
      <div className="grid gap-3 sm:grid-cols-2">
        {text('name', __('Name'))}
        <Field label={__('Kind')}>
          <select
            className="border-border bg-bg h-9 rounded-md border px-2 text-sm"
            value={form.data.kind}
            onChange={(e) => form.setData('kind', e.target.value)}
          >
            {Object.entries(kinds).map(([k, l]) => (
              <option key={k} value={k}>
                {l}
              </option>
            ))}
          </select>
        </Field>
        {text('ncr_number', __('NCR registration (if it lends)'))}
        {text('email', __('Where requests go (email)'))}
        {text('min_months', __('Months on WURK, at least'))}
        {text('min_monthly', __('Average monthly takings, at least (R)'))}
        {text('max_amount', __('Funds up to (R, optional)'))}
        {text('fee_pct', __('WURK’s referral fee (% of amount funded)'))}
        {text('website', __('Website (optional)'))}
      </div>
      {text('blurb', __('What they offer, in plain words'))}
      <label className="flex items-center gap-2 text-sm">
        <Switch checked={form.data.active} onCheckedChange={(v) => form.setData('active', v)} />
        {__('Shown to businesses')}
      </label>
      <Button type="submit" className="w-fit" loading={form.processing}>
        {__('Save')}
      </Button>
    </form>
  );
}

function RequestRow({ r }: { r: Request }) {
  const form = useForm({
    status: r.status === 'sent' ? 'contacted' : r.status,
    funded: '',
    note: r.note ?? '',
  });
  const closed = ['withdrawn', 'funded', 'declined'].includes(r.status);
  return (
    <li className="grid gap-2 py-3 text-sm">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <span>
          <span className="font-medium">{r.business}</span> → {r.partner} · {rand(r.amount_cents)}
          <span className="text-fg-muted block">
            {r.date} · {r.purpose}
          </span>
        </span>
        <Badge tone={r.status === 'funded' ? 'success' : 'neutral'}>
          {r.status}
          {r.fee_cents ? ` · ${__('fee')} ${rand(r.fee_cents)}` : ''}
        </Badge>
      </div>
      {!closed && (
        <form
          className="flex flex-wrap items-end gap-2"
          onSubmit={(e) => {
            e.preventDefault();
            form.transform((d) => ({ ...d, funded: d.funded || null, note: d.note || null }));
            form.put(`/funding/requests/${r.id}`, { preserveScroll: true });
          }}
        >
          <select
            aria-label={__('Status')}
            className="border-border bg-bg h-9 rounded-md border px-2 text-sm"
            value={form.data.status}
            onChange={(e) => form.setData('status', e.target.value)}
          >
            {['contacted', 'approved', 'funded', 'declined'].map((s) => (
              <option key={s} value={s}>
                {s}
              </option>
            ))}
          </select>
          {form.data.status === 'funded' && (
            <Field label={__('Amount funded (R)')} error={form.errors.funded}>
              <Input
                className="w-32"
                inputMode="numeric"
                value={form.data.funded}
                onChange={(e) => form.setData('funded', e.target.value)}
              />
            </Field>
          )}
          <Field label={__('Note')}>
            <Input value={form.data.note} onChange={(e) => form.setData('note', e.target.value)} />
          </Field>
          <Button size="sm" type="submit" variant="secondary" loading={form.processing}>
            {__('Update')}
          </Button>
        </form>
      )}
    </li>
  );
}

/** Admin → Funding partners (Sprint 39). */
export default function FundingAdmin({ kinds, partners, requests, fees }: Props) {
  const [editing, setEditing] = useState<string | null>(null);
  return (
    <AppShell title={__('Funding partners')}>
      <Head title={__('Funding partners')} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          title={__('Funding partners')}
          description={__(
            'Lenders WURK has checked (registered with the NCR where they lend). Businesses see the ones they qualify for and send their figures only with consent. WURK earns the referral fee on what is funded. :funded funded so far, :fees in fees.',
            { funded: rand(fees.funded_cents), fees: rand(fees.earned_cents) },
          )}
        />
        <Card>
          <CardHeader>
            <CardTitle>{__('Partners')}</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-4">
            {partners.map((p) =>
              editing === p.id ? (
                <PartnerForm key={p.id} kinds={kinds} p={p} onDone={() => setEditing(null)} />
              ) : (
                <div key={p.id} className="flex flex-wrap items-center justify-between gap-2">
                  <span>
                    <span className="font-medium">{p.name}</span>{' '}
                    <span className="text-fg-muted text-sm">
                      · {kinds[p.kind]} · {p.fee_bp / 100}% ·{' '}
                      {p.active ? __('shown') : __('hidden')}
                    </span>
                  </span>
                  <Button size="sm" variant="ghost" onClick={() => setEditing(p.id)}>
                    {__('Edit')}
                  </Button>
                </div>
              ),
            )}
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>{__('Add a partner')}</CardTitle>
          </CardHeader>
          <CardContent>
            <PartnerForm kinds={kinds} />
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>{__('Requests')}</CardTitle>
            <CardDescription>
              {__('Record what the lender reports. The business is told at each step.')}
            </CardDescription>
          </CardHeader>
          <CardContent>
            {requests.length === 0 ? (
              <p className="text-fg-muted text-sm">{__('No requests yet.')}</p>
            ) : (
              <ul className="divide-border grid divide-y">
                {requests.map((r) => (
                  <RequestRow key={r.id} r={r} />
                ))}
              </ul>
            )}
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}
