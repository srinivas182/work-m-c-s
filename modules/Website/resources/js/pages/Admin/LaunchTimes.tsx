import { Head } from '@inertiajs/react';
import { Clock } from 'lucide-react';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { BarChart } from '@/components/charts';
import { DataTable } from '@/components/page-kit/DataTable';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Props {
  median: number | null;
  withinHour: number | null;
  count: number;
  launches: {
    business: string;
    template: string | null;
    minutes: number | null;
    launched: string;
  }[];
}

/** Launch times grouped so the shape is visible at a glance. */
const buckets = (launches: Props['launches']) => {
  const edges: [string, number][] = [
    ['< 15 min', 15],
    ['15–30 min', 30],
    ['30–60 min', 60],
    ['1–2 h', 120],
    ['2 h – 1 day', 1440],
    ['> 1 day', Infinity],
  ];
  const counts = edges.map(() => 0);
  for (const l of launches) {
    const m = l.minutes;
    if (m === null) continue;
    const i = edges.findIndex(([, max]) => m < max);
    counts[i] = (counts[i] ?? 0) + 1;
  }
  return edges.map(([label], i) => ({ label, value: counts[i] ?? 0 }));
};

const duration = (m: number | null) =>
  m === null ? '—' : m < 60 ? `${m} min` : `${Math.floor(m / 60)} h ${m % 60} min`;

export default function LaunchTimes({ median, withinHour, count, launches }: Props) {
  return (
    <AppShell title={__('Time to launch')}>
      <Head title={__('Time to launch')} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          title={__('Time to launch')}
          description={__(
            'From creating a business to first publishing its website. The goal: a premium site in under an hour.',
          )}
        />
        {count === 0 ? (
          <EmptyState
            icon={Clock}
            title={__('No launches yet')}
            description={__(
              'Each business appears here the first time it publishes its home page.',
            )}
          />
        ) : (
          <>
            <KeyNumbers
              items={[
                { label: __('Median time to launch'), value: duration(median) },
                {
                  label: __('Launched within an hour'),
                  value: withinHour === null ? '—' : `${withinHour}%`,
                  tone: withinHour !== null && withinHour < 50 ? 'warning' : undefined,
                },
                { label: __('Businesses launched'), value: String(count) },
              ]}
            />
            <Card>
              <CardHeader>
                <CardTitle>{__('How long launches take')}</CardTitle>
                <CardDescription>
                  {__('Most should sit on the left. Anything over an hour is worth a look.')}
                </CardDescription>
              </CardHeader>
              <CardContent>
                <BarChart
                  title={__('How long launches take')}
                  points={buckets(launches)}
                  format={(v) => String(v)}
                />
              </CardContent>
            </Card>
            <DataTable
              label={__('Recent launches')}
              rows={launches}
              rowKey={(l) => l.business + l.launched}
              search={(l) => `${l.business} ${l.template ?? ''}`}
              searchPlaceholder={__('Find a business')}
              filters={[
                {
                  key: 'slow',
                  label: __('Over an hour'),
                  test: (l) => l.minutes !== null && l.minutes > 60,
                },
              ]}
              initialSort={{ key: 'launched', dir: 'desc' }}
              columns={[
                {
                  key: 'business',
                  header: __('Business'),
                  primary: true,
                  sort: (l) => l.business,
                  cell: (l) => l.business,
                },
                {
                  key: 'template',
                  header: __('Template'),
                  sort: (l) => l.template,
                  cell: (l) => <span className="text-fg-muted">{l.template ?? '—'}</span>,
                },
                {
                  key: 'minutes',
                  header: __('Time to launch'),
                  align: 'right',
                  sort: (l) => l.minutes,
                  cell: (l) => (
                    <span className={l.minutes !== null && l.minutes > 60 ? 'text-warning-11' : ''}>
                      {duration(l.minutes)}
                    </span>
                  ),
                },
                {
                  key: 'launched',
                  header: __('Launched'),
                  align: 'right',
                  sort: (l) => l.launched,
                  cell: (l) => new Date(l.launched).toLocaleDateString('en-ZA'),
                },
              ]}
            />
          </>
        )}
      </div>
    </AppShell>
  );
}
