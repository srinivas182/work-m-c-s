import { Head, Link, useForm } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Printer } from 'lucide-react';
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

interface Slip {
  member_id: string;
  name: string;
  kind: string;
  hours: number;
  paye_capped?: boolean;
  basic_cents: number;
  commission_cents: number;
  tips_cents: number;
  gross_cents: number;
  uif_cents: number;
  uif_employer_cents: number;
  paye_cents: number;
  net_cents: number;
  leave_days: number;
}

interface Props {
  month: { value: string; label: string; previous: string; next: string };
  business: string;
  payslips: Slip[];
  settings: Record<
    string,
    {
      kind: string;
      amount_cents: number;
      paye_cents: number;
      uif: boolean;
      started_on: string | null;
    }
  >;
  members: { id: string; name: string; role?: string }[];
  uifCeilingCents: number;
}

const base = () => '/' + window.location.pathname.split('/')[1] + '/shifts/payslips';

function PaySettings({
  member,
  s,
}: {
  member: { id: string; name: string; role?: string };
  s: Props['settings'][string] | undefined;
}) {
  const form = useForm({
    kind: s?.kind ?? 'monthly',
    amount: s ? String(s.amount_cents / 100) : '',
    paye: s ? String(s.paye_cents / 100) : '0',
    uif: s?.uif ?? true,
    started_on: s?.started_on ?? '',
  });
  return (
    <form
      className="border-border grid gap-3 rounded-lg border p-3 sm:grid-cols-2 sm:items-end xl:grid-cols-[10rem_8rem_8rem_8rem_auto]"
      onSubmit={(e) => {
        e.preventDefault();
        form.put(`${base()}/${member.id}`, { preserveScroll: true });
      }}
    >
      <span className="font-medium">
        {member.name}
        {member.role && (
          <span className="text-fg-muted block text-xs font-normal capitalize">
            {member.role.replace('-', ' ')}
          </span>
        )}
      </span>
      <Field label={__('Paid')}>
        <select
          className="border-border bg-bg h-9 rounded-md border px-2 text-sm"
          value={form.data.kind}
          onChange={(e) => form.setData('kind', e.target.value)}
        >
          <option value="monthly">{__('a month')}</option>
          <option value="hourly">{__('an hour')}</option>
        </select>
      </Field>
      <Field label={__('Amount (R)')} error={form.errors.amount}>
        <Input
          inputMode="decimal"
          value={form.data.amount}
          onChange={(e) => form.setData('amount', e.target.value)}
        />
      </Field>
      <Field label={__('PAYE (R)')} hint={__('From SARS’s tables')} error={form.errors.paye}>
        <Input
          inputMode="decimal"
          value={form.data.paye}
          onChange={(e) => form.setData('paye', e.target.value)}
        />
      </Field>
      <div className="flex items-center gap-3">
        <label className="flex items-center gap-2 text-sm">
          <Switch checked={form.data.uif} onCheckedChange={(v) => form.setData('uif', v)} />
          UIF
        </label>
        <Button type="submit" size="sm" variant="secondary" loading={form.processing}>
          {__('Save')}
        </Button>
      </div>
    </form>
  );
}

/** Team → Payslips (Sprint 37). */
export default function Payslips({
  month,
  business,
  payslips,
  settings,
  members,
  uifCeilingCents,
}: Props) {
  return (
    <AppShell title={__('Payslips')}>
      <Head title={__('Payslips')} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          title={__('Payslips')}
          description={__(
            'Pay, commission and tips, less UIF (1% up to :ceiling a month) and the PAYE you work out from SARS’s tables — with annual leave left (1 day for every 17 days worked, less approved leave). Print each one for your team.',
            { ceiling: rand(uifCeilingCents) },
          )}
        />
        <div className="flex items-center gap-2 print:hidden">
          <Button asChild variant="ghost" size="icon" aria-label={__('Previous month')}>
            <Link href={`${base()}?month=${month.previous}`}>
              <ChevronLeft />
            </Link>
          </Button>
          <h2 className="text-lg font-semibold">{month.label}</h2>
          <Button asChild variant="ghost" size="icon" aria-label={__('Next month')}>
            <Link href={`${base()}?month=${month.next}`}>
              <ChevronRight />
            </Link>
          </Button>
          <Button variant="secondary" size="sm" className="ml-auto" onClick={() => window.print()}>
            <Printer /> {__('Print payslips')}
          </Button>
        </div>
        {payslips.map((p) => (
          <Card key={p.member_id} className="break-inside-avoid">
            <CardHeader>
              <CardTitle>{p.name}</CardTitle>
              <CardDescription>
                {business} · {__('Payslip for :month', { month: month.label })}
              </CardDescription>
            </CardHeader>
            <CardContent>
              <dl className="grid gap-1 text-sm">
                {(
                  [
                    [
                      p.kind === 'hourly' ? __(':h hours', { h: p.hours }) : __('Salary'),
                      p.basic_cents,
                    ],
                    [__('Commission'), p.commission_cents],
                    [__('Tips'), p.tips_cents],
                    [__('Gross pay'), p.gross_cents],
                    [__('UIF (1%)'), -p.uif_cents],
                    [__('PAYE'), -p.paye_cents],
                  ] as [string, number][]
                ).map(([label, cents]) => (
                  <div key={label} className="flex justify-between gap-4">
                    <dt>{label}</dt>
                    <dd className="tabular-nums">{rand(cents)}</dd>
                  </div>
                ))}
                <div className="border-border flex justify-between gap-4 border-t pt-1 font-semibold">
                  <dt>{__('Pay')}</dt>
                  <dd className="tabular-nums">{rand(p.net_cents)}</dd>
                </div>
              </dl>
              {p.paye_capped && (
                <p className="text-warning-11 mt-3 text-xs">
                  {__(
                    'PAYE is more than this month’s pay: only what there was is taken. Check the PAYE amount below.',
                  )}
                </p>
              )}
              <p className="text-fg-muted mt-3 text-xs">
                {__('Hours clocked this month: :h', { h: p.hours })}
                {' · '}
                {__('Employer UIF: :uif · Annual leave left: :days days', {
                  uif: rand(p.uif_employer_cents),
                  days: p.leave_days,
                })}
              </p>
            </CardContent>
          </Card>
        ))}
        <Card className="print:hidden">
          <CardHeader>
            <CardTitle>{__('How each person is paid')}</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-2">
            {members.map((m) => (
              <PaySettings key={m.id} member={m} s={settings[m.id]} />
            ))}
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}
