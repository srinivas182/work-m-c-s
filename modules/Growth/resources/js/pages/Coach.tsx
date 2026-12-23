import { Head, router, useForm } from '@inertiajs/react';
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
import { WeekStrip, type Trend } from '@/components/TrendPanel';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Props {
  settings: { enabled: boolean; whatsapp: boolean; brief: boolean };
  hasPhone: boolean;
  notes: { id: string; week_of: string; tips: string[]; helpful: string | null }[];
  week?: Trend[];
}

const base = () => '/' + window.location.pathname.split('/')[1] + '/coach';
const weekOf = (d: string) =>
  new Date(d + 'T12:00:00').toLocaleDateString(undefined, { day: 'numeric', month: 'long' });

/** Reports → Weekly coach (Sprint 39). */
export default function Coach({ settings, hasPhone, notes, week = [] }: Props) {
  const form = useForm(settings);
  const [latest, ...earlier] = notes;
  return (
    <AppShell title={__('Weekly coach')}>
      <Head title={__('Weekly coach')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('Weekly coach')}
          description={__(
            'Every Monday morning, three things to do this week — written by WURK AI from your own last week: takings, bookings, customers, reviews and your prices next to others nearby. On WhatsApp and here.',
          )}
        />
        {/* 126.3: the numbers the coaching reads, last 7 days against the week before. */}
        <WeekStrip trends={week} href={`${base().replace(/\/coach$/, '')}/reports`} />
        <Card>
          <CardHeader>
            <CardTitle>
              {latest ? __('Week of :date', { date: weekOf(latest.week_of) }) : __('This week')}
            </CardTitle>
          </CardHeader>
          <CardContent className="grid gap-4">
            {latest ? (
              <>
                <ol className="grid list-decimal gap-3 pl-5">
                  {latest.tips.map((t) => (
                    <li key={t}>{t}</li>
                  ))}
                </ol>
                <div className="flex flex-wrap items-center gap-2 text-sm">
                  <span className="text-fg-muted">{__('Was this useful?')}</span>
                  {(['yes', 'no'] as const).map((h) => (
                    <Button
                      key={h}
                      size="sm"
                      variant={latest.helpful === h ? 'primary' : 'ghost'}
                      onClick={() =>
                        router.post(
                          `${base()}/${latest.id}/helpful`,
                          { helpful: h },
                          { preserveScroll: true },
                        )
                      }
                    >
                      {h === 'yes' ? __('Yes') : __('Not really')}
                    </Button>
                  ))}
                </div>
              </>
            ) : (
              <div className="grid gap-3">
                <p className="text-fg-muted text-sm">
                  {__('Your first coaching arrives on Monday morning. Or get this week’s now.')}
                </p>
                <Button
                  className="w-fit"
                  onClick={() => router.post(`${base()}/now`, {}, { preserveScroll: true })}
                >
                  {__('Coach me now')}
                </Button>
              </div>
            )}
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>{__('Settings')}</CardTitle>
            <CardDescription>
              {hasPhone
                ? __(
                    'WhatsApp messages come from WURK’s number to owners’ verified mobiles and use a few credits.',
                  )
                : __('Verify your mobile number in your profile to get it on WhatsApp.')}
            </CardDescription>
          </CardHeader>
          <CardContent>
            <form
              className="grid gap-3"
              onSubmit={(e) => {
                e.preventDefault();
                form.put(base(), { preserveScroll: true });
              }}
            >
              <label className="flex items-center gap-2 text-sm">
                <Switch
                  checked={form.data.enabled}
                  onCheckedChange={(v) => form.setData('enabled', v)}
                />
                {__('Coach me every Monday')}
              </label>
              <label className="flex items-center gap-2 text-sm">
                <Switch
                  checked={form.data.whatsapp}
                  disabled={!form.data.enabled}
                  onCheckedChange={(v) => form.setData('whatsapp', v)}
                />
                {__('Send it on WhatsApp too')}
              </label>
              <label className="flex items-center gap-2 text-sm">
                <Switch
                  checked={form.data.brief}
                  onCheckedChange={(v) => form.setData('brief', v)}
                />
                {__('Morning brief and end-of-day check on Today')}
              </label>
              <Button type="submit" variant="secondary" className="w-fit" loading={form.processing}>
                {__('Save')}
              </Button>
            </form>
          </CardContent>
        </Card>
        {earlier.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Earlier weeks')}</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-4">
              {earlier.map((n) => (
                <div key={n.id} className="grid gap-1">
                  <p className="text-sm font-medium">{weekOf(n.week_of)}</p>
                  <ol className="text-fg-muted grid list-decimal gap-1 pl-5 text-sm">
                    {n.tips.map((t) => (
                      <li key={t}>{t}</li>
                    ))}
                  </ol>
                </div>
              ))}
            </CardContent>
          </Card>
        )}
      </div>
    </AppShell>
  );
}
