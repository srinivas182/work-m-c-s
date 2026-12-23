import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { Gift } from 'lucide-react';
import { BarChart, RankBars } from '@/components/charts';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Props {
  settings: {
    on: boolean;
    reward: string;
    kind: 'percent' | 'amount';
    value: number;
    max_cents: number | null;
    stamps: number;
    min_spend_cents: number;
    counts: ('booking' | 'order' | 'sale')[];
  };
  stats: { cards: number; ready: number; used: number };
  example: string;
  brand: { name: string; logo: string | null; color: string; on: string } | null;
  progress: { stamps: number; cards: number }[];
  stampsByMonth: { label: string; value: number }[];
}

const COUNTS = [
  ['booking', 'Bookings and classes'],
  ['order', 'Online shop orders'],
  ['sale', 'In-store sales'],
] as const;

/**
 * Customers → Loyalty card (Sprint 26.5): a stamp after each paid visit, order or sale; a full card gives one reward,
 * used once at the next booking or checkout. The customer follows it on WhatsApp and their account page — no app.
 */
/**
 * 126.2: the card itself, as customers see it — in the business's colour, redrawn as the owner changes the number
 * of stamps or the reward, so they can see what they're setting up.
 */
function StampCard({
  stamps,
  reward,
  brand,
}: {
  stamps: number;
  reward: string;
  brand: Props['brand'];
}) {
  const n = Math.min(30, Math.max(2, stamps || 2));
  const have = Math.max(0, n - 2);
  const color = brand?.color ?? 'var(--color-primary)';
  const on = brand?.on ?? '#ffffff';
  return (
    <figure
      aria-label={__('Your loyalty card, as customers see it')}
      className="m-0 overflow-hidden rounded-2xl shadow-md"
      style={{ background: color, color: on }}
    >
      <div className="flex items-center gap-3 px-5 pt-5">
        {brand?.logo ? (
          <img src={brand.logo} alt="" className="size-9 rounded-lg bg-white object-contain p-1" />
        ) : null}
        <div className="min-w-0">
          <p className="truncate text-sm font-semibold">{brand?.name ?? __('Your business')}</p>
          <p className="text-xs">{__('Loyalty card')}</p>
        </div>
      </div>
      <ol className="grid grid-cols-5 gap-2 px-5 py-4" aria-hidden="true">
        {Array.from({ length: n }, (_, i) => {
          const last = i === n - 1;
          const filled = i < have;
          return (
            <li
              key={i}
              className="grid aspect-square place-items-center rounded-full border-2 text-xs font-bold"
              style={{
                borderColor: on,
                background: filled ? on : 'transparent',
                color: filled ? color : on,
              }}
            >
              {last ? <Gift className="size-4" /> : filled ? '✓' : i + 1}
            </li>
          );
        })}
      </ol>
      <figcaption className="bg-black/20 px-5 py-3 text-sm">
        {__(':have of :n stamps — :left more for :reward', {
          have,
          n,
          left: n - have,
          reward: reward || __('your reward'),
        })}
      </figcaption>
    </figure>
  );
}

export default function Settings({
  settings,
  stats,
  example,
  brand,
  progress,
  stampsByMonth,
}: Props) {
  const form = useForm({
    on: settings.on,
    reward: settings.reward,
    kind: settings.kind,
    value: String(settings.value / 100),
    max: settings.max_cents === null ? '' : String(settings.max_cents / 100),
    stamps: settings.stamps,
    min_spend: settings.min_spend_cents === 0 ? '' : String(settings.min_spend_cents / 100),
    counts: settings.counts as string[],
  });

  return (
    <AppShell title={__('Loyalty card')}>
      <Head title={__('Loyalty card')} />
      <div className="grid gap-6">
        <PageHeader
          title={__('Loyalty card')}
          description={__(
            'A stamp after each paid visit. Customers see their card on WhatsApp — no app to download.',
          )}
        />
        <KeyNumbers
          items={[
            { label: __('Customers with a card'), value: String(stats.cards) },
            {
              label: __('Stamps this month'),
              value: String(stampsByMonth[stampsByMonth.length - 1]?.value ?? 0),
            },
            {
              label: __('Rewards ready'),
              value: String(stats.ready),
              hint: __('waiting for their next visit'),
            },
            { label: __('Rewards used'), value: String(stats.used) },
          ]}
        />
        <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
          <div className="grid gap-6">
            <Card>
              <CardHeader>
                <CardTitle>{__('How it works')}</CardTitle>
              </CardHeader>
              <CardContent>
                <form
                  className="grid gap-4 text-sm"
                  onSubmit={(e) => {
                    e.preventDefault();
                    form.put(window.location.pathname, { preserveScroll: true });
                  }}
                >
                  <label className="flex items-center gap-2">
                    <input
                      type="checkbox"
                      checked={form.data.on}
                      onChange={(e) => form.setData('on', e.target.checked)}
                    />
                    {__('Give customers a loyalty card')}
                  </label>
                  <div className="grid gap-3 sm:grid-cols-2">
                    <Field
                      label={__('Stamps for a reward')}
                      error={form.errors.stamps}
                      hint={__('From 2 to 30.')}
                    >
                      <Input
                        type="number"
                        min={2}
                        max={30}
                        value={form.data.stamps}
                        onChange={(e) => form.setData('stamps', Number(e.target.value))}
                      />
                    </Field>
                    <Field
                      label={__('The reward, in your words')}
                      error={form.errors.reward}
                      hint={__('For example: your 8th haircut free')}
                    >
                      <Input
                        value={form.data.reward}
                        maxLength={80}
                        onChange={(e) => form.setData('reward', e.target.value)}
                      />
                    </Field>
                  </div>
                  <fieldset className="grid gap-2">
                    <legend className="font-medium">{__('What the reward takes off')}</legend>
                    <label className="flex items-center gap-2">
                      <input
                        type="radio"
                        name="kind"
                        checked={form.data.kind === 'percent'}
                        onChange={() => form.setData('kind', 'percent')}
                      />
                      {__('A percentage (100% = free)')}
                    </label>
                    <label className="flex items-center gap-2">
                      <input
                        type="radio"
                        name="kind"
                        checked={form.data.kind === 'amount'}
                        onChange={() => form.setData('kind', 'amount')}
                      />
                      {__('An amount')}
                    </label>
                  </fieldset>
                  <div className="grid gap-3 sm:grid-cols-3">
                    <Field
                      label={form.data.kind === 'percent' ? __('Percentage') : __('Amount')}
                      error={form.errors.value}
                    >
                      <Input
                        inputMode="decimal"
                        value={form.data.value}
                        onChange={(e) => form.setData('value', e.target.value)}
                      />
                    </Field>
                    <Field
                      label={__('At most (optional)')}
                      error={form.errors.max}
                      hint={__('The most the reward can take off.')}
                    >
                      <Input
                        inputMode="decimal"
                        value={form.data.max}
                        onChange={(e) => form.setData('max', e.target.value)}
                      />
                    </Field>
                    <Field
                      label={__('Least spend for a stamp (optional)')}
                      error={form.errors.min_spend}
                    >
                      <Input
                        inputMode="decimal"
                        value={form.data.min_spend}
                        onChange={(e) => form.setData('min_spend', e.target.value)}
                      />
                    </Field>
                  </div>
                  <fieldset className="grid gap-2">
                    <legend className="font-medium">{__('What earns a stamp')}</legend>
                    {COUNTS.map(([key, label]) => (
                      <label key={key} className="flex items-center gap-2">
                        <input
                          type="checkbox"
                          checked={form.data.counts.includes(key)}
                          onChange={(e) =>
                            form.setData(
                              'counts',
                              e.target.checked
                                ? [...form.data.counts, key]
                                : form.data.counts.filter((c) => c !== key),
                            )
                          }
                        />
                        {__(label)}
                      </label>
                    ))}
                    {form.errors.counts && (
                      <p role="alert" className="text-danger-11">
                        {form.errors.counts}
                      </p>
                    )}
                  </fieldset>
                  <p className="text-fg-muted">
                    {__(
                      'The reward never adds to a coupon: the customer gets whichever takes off more. It’s used once.',
                    )}
                  </p>
                  <div>
                    <Button type="submit" disabled={form.processing}>
                      {__('Save')}
                    </Button>
                  </div>
                </form>
              </CardContent>
            </Card>
            <Card>
              <CardHeader>
                <CardTitle>{__('Stamps given, by month')}</CardTitle>
              </CardHeader>
              <CardContent>
                <BarChart
                  title={__('Stamps given, by month')}
                  points={stampsByMonth}
                  format={(v) => String(v)}
                />
              </CardContent>
            </Card>
          </div>
          <div className="grid gap-4 lg:sticky lg:top-20">
            <StampCard stamps={form.data.stamps} reward={form.data.reward} brand={brand} />
            <p className="text-fg-muted text-sm">
              {__('What customers see:')} “{example}”
            </p>
            {progress.length > 0 && (
              <Card>
                <CardHeader>
                  <CardTitle>{__('How close customers are')}</CardTitle>
                </CardHeader>
                <CardContent>
                  <RankBars
                    title={__('How close customers are')}
                    points={progress
                      .slice()
                      .sort((x, y) => y.stamps - x.stamps)
                      .map((p) => ({
                        label: __(':n of :total stamps', { n: p.stamps, total: settings.stamps }),
                        value: p.cards,
                      }))}
                    format={(v) => (v === 1 ? __('1 customer') : __(':n customers', { n: v }))}
                  />
                </CardContent>
              </Card>
            )}
          </div>
        </div>
      </div>
    </AppShell>
  );
}
