import { router, useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { Input } from '@/design-system/components/input';
import { __ } from '@/i18n';

export interface SampleBookingSetup {
  mode: 'appointments' | 'tables' | 'classes';
  services: { name: string; minutes: number; price_cents: number; description: string | null }[];
  hours: { opens: string; closes: string }[];
  edited: boolean;
}

const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

/**
 * Admin → Templates → a design → Sample booking (Sprint 70): the services, prices and hours the preview books
 * against, and that a business choosing this design starts with (it changes them in Booking settings).
 */
export function SampleBooking({ base, setup }: { base: string; setup: SampleBookingSetup }) {
  const form = useForm({
    mode: setup.mode,
    services: setup.services.map((s) => ({ ...s, price: (s.price_cents / 100).toFixed(0) })),
    hours: setup.hours,
  });
  const errors = form.errors as Record<string, string | undefined>;
  const set = (i: number, patch: Partial<(typeof form.data.services)[number]>) =>
    form.setData(
      'services',
      form.data.services.map((s, j) => (j === i ? { ...s, ...patch } : s)),
    );
  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex flex-wrap items-center gap-2">
          {__('Sample booking')}
          <Badge tone={setup.edited ? 'info' : 'neutral'}>
            {setup.edited ? __('Edited by WURK') : __('From the design’s price list')}
          </Badge>
        </CardTitle>
        <CardDescription>
          {__(
            'Anyone previewing this design can book with these services and times. A business that signs up with it starts with them as its booking settings, and changes prices, lengths and hours itself.',
          )}
        </CardDescription>
      </CardHeader>
      <CardContent>
        <form
          className="grid gap-5"
          onSubmit={(e) => {
            e.preventDefault();
            form.transform((d) => ({
              ...d,
              services: d.services.map((s) => ({
                name: s.name,
                minutes: Number(s.minutes) || 0,
                price_cents: Math.round(Number(s.price) * 100) || 0,
                description: s.description,
              })),
            }));
            form.put(`${base}/booking`, { preserveScroll: true });
          }}
        >
          <label className="grid max-w-xs gap-1 text-sm font-medium">
            {__('Customers book')}
            <select
              className="border-border bg-surface h-10 rounded-md border px-2"
              value={form.data.mode}
              onChange={(e) => form.setData('mode', e.target.value as SampleBookingSetup['mode'])}
            >
              <option value="appointments">{__('Appointments')}</option>
              <option value="tables">{__('Tables')}</option>
              <option value="classes">{__('Classes')}</option>
            </select>
          </label>
          <fieldset className="grid gap-2">
            <legend className="mb-1 text-sm font-medium">{__('Services')}</legend>
            {form.data.services.map((s, i) => (
              <div key={i} className="grid gap-2 sm:grid-cols-[1fr_6rem_7rem_auto] sm:items-end">
                <label className="grid gap-1 text-xs">
                  {__('Name')}
                  <Input value={s.name} onChange={(e) => set(i, { name: e.target.value })} />
                </label>
                <label className="grid gap-1 text-xs">
                  {__('Minutes')}
                  <Input
                    inputMode="numeric"
                    value={String(s.minutes)}
                    onChange={(e) =>
                      set(i, { minutes: Number(e.target.value.replace(/\D/g, '')) || 0 })
                    }
                  />
                </label>
                <label className="grid gap-1 text-xs">
                  {__('Price (R)')}
                  <Input
                    inputMode="decimal"
                    value={s.price}
                    onChange={(e) => set(i, { price: e.target.value })}
                  />
                </label>
                <Button
                  type="button"
                  variant="ghost"
                  aria-label={__('Remove :name', { name: s.name })}
                  onClick={() =>
                    form.setData(
                      'services',
                      form.data.services.filter((_, j) => j !== i),
                    )
                  }
                >
                  <Trash2 />
                </Button>
                {(errors[`services.${i}.name`] ?? errors[`services.${i}.minutes`]) && (
                  <p className="text-danger-11 text-sm sm:col-span-4">
                    {errors[`services.${i}.name`] ?? errors[`services.${i}.minutes`]}
                  </p>
                )}
              </div>
            ))}
            {form.data.services.length < 30 && (
              <Button
                type="button"
                variant="secondary"
                className="justify-self-start"
                onClick={() =>
                  form.setData('services', [
                    ...form.data.services,
                    { name: '', minutes: 30, price_cents: 0, price: '0', description: null },
                  ])
                }
              >
                <Plus /> {__('Add a service')}
              </Button>
            )}
          </fieldset>
          <fieldset className="grid gap-2">
            <legend className="mb-1 text-sm font-medium">
              {__('Opening hours (leave empty when closed)')}
            </legend>
            {DAYS.map((day, i) => (
              <div
                key={day}
                className="grid grid-cols-[5rem_minmax(0,1fr)_minmax(0,1fr)] items-center gap-2 text-sm sm:max-w-md"
              >
                <span>{__(day)}</span>
                <Input
                  className="min-w-0"
                  type="time"
                  aria-label={__(':day opens', { day: __(day) })}
                  value={form.data.hours[i]?.opens ?? ''}
                  onChange={(e) =>
                    form.setData(
                      'hours',
                      form.data.hours.map((h, j) =>
                        j === i ? { ...h, opens: e.target.value } : h,
                      ),
                    )
                  }
                />
                <Input
                  className="min-w-0"
                  type="time"
                  aria-label={__(':day closes', { day: __(day) })}
                  value={form.data.hours[i]?.closes ?? ''}
                  onChange={(e) =>
                    form.setData(
                      'hours',
                      form.data.hours.map((h, j) =>
                        j === i ? { ...h, closes: e.target.value } : h,
                      ),
                    )
                  }
                />
              </div>
            ))}
          </fieldset>
          <div className="flex flex-wrap gap-2">
            <Button type="submit" loading={form.processing}>
              {__('Save sample booking')}
            </Button>
            {setup.edited && (
              <Button
                type="button"
                variant="ghost"
                onClick={() =>
                  router.put(`${base}/booking`, { reset: true }, { preserveScroll: true })
                }
              >
                {__('Use the design’s price list again')}
              </Button>
            )}
          </div>
        </form>
      </CardContent>
    </Card>
  );
}
