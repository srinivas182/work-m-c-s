import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { PageHeader } from '@/design-system/components/feedback';
import { HelpTip } from '@/components/HelpTip';
import { PairBars } from '@/components/charts';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import AppShell from '@/layouts/AppShell';
import { rand } from '@/lib/money';
import { __, moneyShort } from '@/i18n';

interface Pkg {
  id: string;
  name: string;
  paying: number;
  mrr_cents: number;
  monthly_cents: number;
}
interface Props {
  canEdit: boolean;
  channels: Record<string, string>;
  provider: Record<string, number | null>;
  running: number | null;
  runningByPackage: Record<string, number>;
  packages: Pkg[];
}

const toRand = (c: number | null | undefined) =>
  c === null || c === undefined ? '' : (c / 100).toFixed(2);

/** Admin → Profitability: what things cost WURK (so profit is real), and a pricing "what if". */
export default function Profitability(p: Props) {
  const form = useForm({
    provider: Object.fromEntries(
      Object.keys(p.channels).map((ch) => [ch, toRand(p.provider[ch])]),
    ) as Record<string, string>,
    running: toRand(p.running),
    running_by_package: Object.fromEntries(
      p.packages.map((k) => [k.id, toRand(p.runningByPackage[k.id])]),
    ) as Record<string, string>,
  });
  const [prices, setPrices] = useState<Record<string, string>>(
    Object.fromEntries(p.packages.map((k) => [k.id, toRand(k.monthly_cents)])),
  );
  // 126.4: the what-if worked out once, for the numbers, the chart and the table.
  const rows = p.packages.map((k) => {
    const price = Math.round(parseFloat(prices[k.id] || '0') * 100) || 0;
    const projected =
      k.monthly_cents > 0 ? Math.round((k.mrr_cents * price) / k.monthly_cents) : k.paying * price;
    return { ...k, price, projected, diff: projected - k.mrr_cents };
  });
  const mrr = rows.reduce((a, r) => a + r.mrr_cents, 0);
  const whatIf = rows.reduce((a, r) => a + r.projected, 0);
  const notSet =
    Object.keys(p.channels).filter((ch) => p.provider[ch] === null).length +
    (p.running === null ? 1 : 0);
  return (
    <AppShell title={__('Profitability')}>
      <Head title={__('Profitability')} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          title={__('Profitability')}
          description={__(
            'What things cost WURK — profit in Metrics uses these. Leave a field empty if you don’t know it yet: it’s reported as not set, never guessed.',
          )}
        />
        <KeyNumbers
          items={[
            { label: __('Monthly recurring revenue'), value: rand(mrr) },
            {
              label: __('Paying businesses'),
              value: String(rows.reduce((a, r) => a + r.paying, 0)),
            },
            {
              label: __('At the prices below'),
              value: rand(whatIf),
              change: mrr > 0 && whatIf !== mrr ? Math.round(((whatIf - mrr) / mrr) * 100) : null,
            },
            {
              label: __('Costs not set'),
              value: String(notSet),
              hint: notSet > 0 ? __('profit is reported as not set until they are') : __('all set'),
              tone: notSet > 0 ? 'warning' : 'success',
            },
          ]}
        />
        <Card>
          <CardHeader>
            <CardTitle>{__('Costs')}</CardTitle>
          </CardHeader>
          <CardContent>
            <form
              aria-label={__('Costs')}
              className="grid gap-3 text-sm sm:grid-cols-2"
              onSubmit={(e) => {
                e.preventDefault();
                form.put(`${window.location.pathname}/costs`, { preserveScroll: true });
              }}
            >
              {Object.entries(p.channels).map(([ch, label]) => (
                <Field
                  key={ch}
                  label={`${label}: provider cost per 1 000 messages (R)`}
                  error={(form.errors as Record<string, string>)[`provider.${ch}`]}
                >
                  <Input
                    inputMode="decimal"
                    disabled={!p.canEdit}
                    value={form.data.provider[ch]}
                    onChange={(e) =>
                      form.setData('provider', { ...form.data.provider, [ch]: e.target.value })
                    }
                  />
                </Field>
              ))}
              <p className="text-fg-muted flex items-center gap-1 sm:col-span-2">
                {__('Running cost')}{' '}
                <HelpTip>
                  {__(
                    'Your monthly cost per business: hosting, storage, backups and support time, divided by how many businesses you serve. Trials count too.',
                  )}
                </HelpTip>
              </p>
              <Field
                label={__('Running cost per business per month (R) — hosting, storage, support')}
                error={form.errors.running}
              >
                <Input
                  inputMode="decimal"
                  disabled={!p.canEdit}
                  value={form.data.running}
                  onChange={(e) => form.setData('running', e.target.value)}
                />
              </Field>
              {p.packages.map((k) => (
                <Field key={k.id} label={`${k.name}: running cost per month if different (R)`}>
                  <Input
                    inputMode="decimal"
                    disabled={!p.canEdit}
                    value={form.data.running_by_package[k.id] ?? ''}
                    onChange={(e) =>
                      form.setData('running_by_package', {
                        ...form.data.running_by_package,
                        [k.id]: e.target.value,
                      })
                    }
                  />
                </Field>
              ))}
              {p.canEdit && (
                <Button type="submit" className="justify-self-start" loading={form.processing}>
                  {__('Save costs')}
                </Button>
              )}
            </form>
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>{__('Pricing “what if”')}</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-3 text-sm">
            <p className="text-fg-muted">
              {__(
                'Change a monthly price to see MRR if today’s paying businesses stayed (yearly plans scale with it). Nothing is changed.',
              )}
            </p>
            {rows.some((r) => r.mrr_cents > 0 || r.projected > 0) && (
              <PairBars
                title={__('MRR now and at these prices, by package')}
                points={rows.map((r) => ({ label: r.name, a: r.mrr_cents, b: r.projected }))}
                names={[__('Now'), __('At these prices')]}
                format={moneyShort}
              />
            )}
            <div
              className="overflow-x-auto"
              tabIndex={0}
              role="region"
              aria-label={__('Pricing what if')}
            >
              <table className="w-full text-left">
                <thead>
                  <tr>
                    <th scope="col">{__('Package')}</th>
                    <th scope="col">{__('Paying')}</th>
                    <th scope="col">{__('MRR now')}</th>
                    <th scope="col">{__('Monthly price (R)')}</th>
                    <th scope="col">{__('MRR at that price')}</th>
                    <th scope="col">{__('Difference')}</th>
                  </tr>
                </thead>
                <tbody>
                  {rows.map((k) => (
                    <tr key={k.id}>
                      <th scope="row">{k.name}</th>
                      <td>{k.paying}</td>
                      <td>{rand(k.mrr_cents)}</td>
                      <td>
                        <Input
                          aria-label={`${k.name} monthly price`}
                          inputMode="decimal"
                          value={prices[k.id]}
                          onChange={(e) => setPrices({ ...prices, [k.id]: e.target.value })}
                        />
                      </td>
                      <td>{rand(k.projected)}</td>
                      <td
                        className={
                          k.diff < 0 ? 'text-danger-11' : k.diff > 0 ? 'text-success-11' : undefined
                        }
                      >
                        {(k.diff >= 0 ? '+' : '') + rand(k.diff)}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}
