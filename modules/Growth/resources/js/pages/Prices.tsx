import { Head, Link } from '@inertiajs/react';
import { Badge } from '@/design-system/components/badge';
import { Card, CardContent } from '@/design-system/components/card';
import { PageHeader } from '@/design-system/components/feedback';
import AppShell from '@/layouts/AppShell';
import { rand } from '@/lib/money';
import { __ } from '@/i18n';

interface Props {
  compared: {
    trade: string | null;
    city: string | null;
    services: {
      name: string;
      yours: number;
      others: number;
      low: number;
      median: number;
      high: number;
      where: 'town' | 'country';
    }[];
    unmatched: number;
  };
  minOthers: number;
}

/** Where a price sits on the low–high range, as a position along a bar (0–100). */
const position = (v: number, low: number, high: number) => {
  const span = Math.max(high - low, 1);
  return Math.min(100, Math.max(0, 15 + ((v - low) / span) * 70));
};

/** Reports → Prices near you (Sprint 39). */
export default function Prices({ compared, minOthers }: Props) {
  const handle = window.location.pathname.split('/')[1];
  return (
    <AppShell title={__('Prices near you')}>
      <Head title={__('Prices near you')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('Prices near you')}
          description={__(
            'Your prices next to what similar businesses publish on their websites — as a range, never who charges what. The middle half of businesses charge between the low and high marks.',
          )}
        />
        {compared.trade === null || compared.services.length === 0 ? (
          <p role="status" className="bg-bg-subtle rounded-lg p-4 text-sm">
            {compared.trade === null
              ? __(
                  'Choose your type of business in Settings, and publish your services with prices, to compare.',
                )
              : __(
                  'Not enough similar businesses publish these services yet (we need at least :n for each, to keep everyone’s prices private). Check back as more join.',
                  { n: minOthers },
                )}{' '}
            <Link href={`/${handle}/directory`} className="underline">
              {__('Your directory listing')}
            </Link>
          </p>
        ) : (
          <ul className="grid gap-3">
            {compared.services.map((s) => {
              const tone = s.yours < s.low ? 'warning' : s.yours > s.high ? 'brand' : 'success';
              return (
                <li key={s.name}>
                  <Card>
                    <CardContent className="grid gap-3 pt-4">
                      <div className="flex flex-wrap items-center justify-between gap-2">
                        <span className="font-medium">{s.name}</span>
                        <Badge tone={tone}>
                          {s.yours < s.low
                            ? __('Lower than most')
                            : s.yours > s.high
                              ? __('Higher than most')
                              : __('In the usual range')}
                        </Badge>
                      </div>
                      <div className="bg-bg-subtle relative h-3 rounded-full" aria-hidden="true">
                        <div className="bg-brand-4 absolute inset-y-0 right-[15%] left-[15%] rounded-full" />
                        <div
                          className="bg-fg absolute -top-1 h-5 w-1 rounded"
                          style={{ left: `${position(s.yours, s.low, s.high)}%` }}
                        />
                      </div>
                      <p className="text-fg-muted text-sm">
                        {__('You: :yours · :n others :where: :low to :high, middle :median', {
                          yours: rand(s.yours),
                          n: s.others,
                          where:
                            s.where === 'town' ? __('in your town') : __('across South Africa'),
                          low: rand(s.low),
                          high: rand(s.high),
                          median: rand(s.median),
                        })}
                      </p>
                    </CardContent>
                  </Card>
                </li>
              );
            })}
          </ul>
        )}
        {compared.unmatched > 0 && compared.services.length > 0 && (
          <p className="text-fg-muted text-sm">
            {__(':n of your services have too few similar ones to compare yet.', {
              n: compared.unmatched,
            })}
          </p>
        )}
      </div>
    </AppShell>
  );
}
