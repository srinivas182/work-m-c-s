import { Head, router, useForm } from '@inertiajs/react';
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
import { useState } from 'react';
import { RankBars } from '@/components/charts';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import AppShell from '@/layouts/AppShell';
import { rand } from '@/lib/money';
import { __, moneyShort } from '@/i18n';

interface Summary {
  from: string;
  to: string;
  took: number;
  output_vat: number;
  spent: number;
  input_vat: number;
  vat_payable: number;
  made: number;
  by_category: Record<string, number>;
  slips_without_vat: number;
}

interface Props {
  profile: {
    vat_registered: boolean;
    vat_cycle: string;
    employees: boolean;
    turnover_tax: boolean;
    company: boolean;
    registered_on: string | null;
    bbbee_signed_on: string | null;
    popia_registered: boolean;
  };
  deadlines: {
    key: string;
    title: string;
    due_on: string;
    what: string;
    link: string;
    done: boolean;
  }[];
  vat: Summary | null;
  half: Summary;
  categories: Record<string, string>;
}

const base = () => '/' + window.location.pathname.split('/')[1] + '/money/paperwork';
const day = (d: string) =>
  new Date(d + 'T12:00:00').toLocaleDateString(undefined, {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  });

function Figures({
  s,
  vat,
  categories,
}: {
  s: Summary;
  vat: boolean;
  categories: Record<string, string>;
}) {
  const rows: [string, number][] = [
    [vat ? __('Takings (VAT included)') : __('Takings'), s.took],
    ...(vat
      ? ([[__('VAT in your takings (output tax)'), s.output_vat]] as [string, number][])
      : []),
    [__('Expenses'), s.spent],
    ...(vat ? ([[__('VAT on your slips (input tax)'), s.input_vat]] as [string, number][]) : []),
  ];
  return (
    <div className="grid gap-3">
      <dl className="grid gap-1 text-sm">
        {rows.map(([label, cents]) => (
          <div key={label} className="flex justify-between gap-4">
            <dt>{label}</dt>
            <dd className="tabular-nums">{rand(cents)}</dd>
          </div>
        ))}
        <div className="border-border flex justify-between gap-4 border-t pt-1 font-semibold">
          <dt>{vat ? __('VAT to pay') : __('Profit before tax')}</dt>
          <dd className="tabular-nums">{rand(vat ? s.vat_payable : s.made)}</dd>
        </div>
      </dl>
      {vat && s.slips_without_vat > 0 && (
        <p className="text-warning-11 text-sm">
          {__(':n expenses have no VAT recorded. Add it from the slip to claim it back.', {
            n: s.slips_without_vat,
          })}
        </p>
      )}
      {!vat && Object.keys(s.by_category).length > 0 && (
        // 126.3: where the money went, as bars rather than a line of sums.
        <RankBars
          title={__('Expenses by kind')}
          points={Object.entries(s.by_category)
            .sort(([, a], [, b]) => b - a)
            .map(([k, c]) => ({ label: categories[k] ?? k, value: c }))}
          format={moneyShort}
        />
      )}
      <Button asChild variant="secondary" size="sm" className="w-fit">
        <a href={`${base()}/export?from=${s.from}&to=${s.to}`}>
          {__('Download for your accountant (CSV)')}
        </a>
      </Button>
    </div>
  );
}

/** Money → Tax and deadlines (Sprint 37). */
export default function Paperwork({ profile, deadlines, vat, half, categories }: Props) {
  const form = useForm({
    ...profile,
    registered_on: profile.registered_on ?? '',
    bbbee_signed_on: profile.bbbee_signed_on ?? '',
  });
  const toggle = (
    k: 'vat_registered' | 'employees' | 'turnover_tax' | 'company' | 'popia_registered',
    label: string,
  ) => (
    <label className="flex items-center gap-2 text-sm">
      <Switch checked={form.data[k]} onCheckedChange={(v) => form.setData(k, v)} />
      {label}
    </label>
  );
  const open = deadlines.filter((d) => !d.done);
  // 126.3: how many days until each date, so what's close stands out.
  const [today] = useState(() => {
    const t = new Date();
    t.setHours(12, 0, 0, 0);
    return t.getTime();
  });
  const daysTo = (d: string) =>
    Math.round((new Date(d + 'T12:00:00').getTime() - today) / 86_400_000);
  const soon = open.filter((d) => daysTo(d.due_on) <= 30);
  const next = open[0];
  return (
    <AppShell title={__('Tax and deadlines')}>
      <Head title={__('Tax and deadlines')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('Tax and deadlines')}
          description={__(
            'Your SARS, CIPC, B-BBEE and POPIA dates in one place, with a reminder a week before and the day before — and the figures for your VAT and provisional tax from your own takings and slips. WURK doesn’t file for you; check with your accountant.',
          )}
        />
        <KeyNumbers
          items={[
            {
              label: __('Next date'),
              value: next
                ? daysTo(next.due_on) < 0
                  ? __('Overdue')
                  : daysTo(next.due_on) === 0
                    ? __('Today')
                    : __('In :n days', { n: daysTo(next.due_on) })
                : '—',
              hint: next?.title,
              tone: next && daysTo(next.due_on) <= 7 ? 'warning' : undefined,
            },
            { label: __('Due in the next 30 days'), value: String(soon.length) },
            ...(vat ? [{ label: __('VAT to pay so far'), value: rand(vat.vat_payable) }] : []),
            { label: __('Profit this half-year'), value: rand(half.made) },
          ]}
        />
        <Card>
          <CardHeader>
            <CardTitle>{__('Coming up')}</CardTitle>
          </CardHeader>
          <CardContent>
            {open.length === 0 ? (
              <p className="text-fg-muted text-sm">
                {__('Nothing due. Tell us about your business below to see your dates.')}
              </p>
            ) : (
              <ol
                aria-label={__('Coming up')}
                className="border-border ml-1.5 grid gap-4 border-l pl-5"
              >
                {open.slice(0, 12).map((d) => {
                  const n = daysTo(d.due_on);
                  return (
                    <li key={d.key + d.due_on} className="relative grid gap-1">
                      <span
                        aria-hidden
                        className={`ring-surface absolute top-1.5 -left-[1.6rem] size-2.5 rounded-full ring-4 ${
                          n < 0 ? 'bg-danger-9' : n <= 7 ? 'bg-warning-9' : 'bg-brand-9'
                        }`}
                      />
                      <div className="flex flex-wrap items-center justify-between gap-2">
                        <strong>{d.title}</strong>
                        <span className="flex items-center gap-2">
                          <Badge tone={n < 0 ? 'danger' : n <= 7 ? 'warning' : 'neutral'}>
                            {n < 0
                              ? __('Overdue')
                              : n === 0
                                ? __('Today')
                                : n === 1
                                  ? __('Tomorrow')
                                  : __('In :n days', { n })}
                          </Badge>
                          <span className="text-fg-muted text-sm">{day(d.due_on)}</span>
                        </span>
                      </div>
                      <p className="text-fg-muted text-sm">{d.what}</p>
                      <div className="flex gap-2">
                        <Button asChild size="sm" variant="ghost">
                          <a href={d.link} target="_blank" rel="noreferrer">
                            {__('Open the website')}
                          </a>
                        </Button>
                        <Button
                          size="sm"
                          variant="secondary"
                          onClick={() =>
                            router.post(
                              `${base()}/done`,
                              { key: d.key, due_on: d.due_on },
                              { preserveScroll: true },
                            )
                          }
                        >
                          {__('Done')}
                        </Button>
                      </div>
                    </li>
                  );
                })}
              </ol>
            )}
          </CardContent>
        </Card>
        {vat && (
          <Card>
            <CardHeader>
              <CardTitle>
                {__('VAT for :from to :to', { from: day(vat.from), to: day(vat.to) })}
              </CardTitle>
              <CardDescription>
                {__(
                  'For your VAT201: output tax from your takings, input tax from the VAT on your slips.',
                )}
              </CardDescription>
            </CardHeader>
            <CardContent>
              <Figures s={vat} vat categories={categories} />
            </CardContent>
          </Card>
        )}
        <Card>
          <CardHeader>
            <CardTitle>
              {__('This half of the tax year: :from to today', { from: day(half.from) })}
            </CardTitle>
            <CardDescription>
              {__('Your profit so far, for your provisional tax estimate (IRP6).')}
            </CardDescription>
          </CardHeader>
          <CardContent>
            <Figures s={half} vat={false} categories={categories} />
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>{__('About your business')}</CardTitle>
          </CardHeader>
          <CardContent>
            <form
              className="grid gap-3"
              onSubmit={(e) => {
                e.preventDefault();
                form.transform((d) => ({
                  ...d,
                  registered_on: d.registered_on || null,
                  bbbee_signed_on: d.bbbee_signed_on || null,
                }));
                form.put(base(), { preserveScroll: true });
              }}
            >
              {toggle('vat_registered', __('Registered for VAT'))}
              {form.data.vat_registered && (
                <Field label={__('VAT periods')}>
                  <select
                    className="border-border bg-bg h-9 w-72 rounded-md border px-2 text-sm"
                    value={form.data.vat_cycle}
                    onChange={(e) => form.setData('vat_cycle', e.target.value)}
                  >
                    <option value="even">
                      {__('Every two months, ending Feb, Apr, Jun… (Category A)')}
                    </option>
                    <option value="odd">
                      {__('Every two months, ending Jan, Mar, May… (Category B)')}
                    </option>
                    <option value="monthly">{__('Every month (Category C)')}</option>
                  </select>
                </Field>
              )}
              {toggle('employees', __('I pay staff (PAYE and UIF)'))}
              {toggle('turnover_tax', __('Registered for turnover tax'))}
              {toggle('company', __('A company registered with CIPC'))}
              {form.data.company && (
                <Field label={__('Registration date')} error={form.errors.registered_on}>
                  <Input
                    type="date"
                    className="w-48"
                    value={form.data.registered_on}
                    onChange={(e) => form.setData('registered_on', e.target.value)}
                  />
                </Field>
              )}
              <Field
                label={__('Last B-BBEE affidavit signed (optional)')}
                error={form.errors.bbbee_signed_on}
              >
                <Input
                  type="date"
                  className="w-48"
                  value={form.data.bbbee_signed_on}
                  onChange={(e) => form.setData('bbbee_signed_on', e.target.value)}
                />
              </Field>
              {toggle(
                'popia_registered',
                __('Information Officer registered with the Information Regulator (POPIA)'),
              )}
              <Button type="submit" variant="secondary" className="w-fit" loading={form.processing}>
                {__('Save')}
              </Button>
            </form>
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}
