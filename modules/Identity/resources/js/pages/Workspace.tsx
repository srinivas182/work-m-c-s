import { Head, Link, router } from '@inertiajs/react';
import { Check, ChevronRight, CircleCheck, Copy, ExternalLink, Globe, Rocket } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { type Trend, TrendPanel, showTrend } from '@/components/TrendPanel';
import AppShell from '@/layouts/AppShell';
import ReadyCard, { type ReadyStep } from '../components/ReadyCard';
import { __ } from '@/i18n';
import { MainAction } from '@/components/page-kit/MainAction';

interface Tile {
  key: string;
  label: string;
  value: string;
  hint?: string;
  href?: string;
}

/** The business home: tiles from the modules this person may see (Sprint 13.9a). */
interface NeedAction {
  label: string;
  url: string;
  data: Record<string, string>;
  tone: 'primary' | 'secondary';
  link?: boolean;
}
interface Need {
  id: string;
  kind: string;
  title: string;
  detail: string;
  at: string;
  url: string | null;
  actions: NeedAction[];
}

/** Home's "Needs you now" (Sprint 26.3): one list across WURK, newest first, each with its action right there. */
function NeedsYouNow({ needs }: { needs: Need[] }) {
  const [busy, setBusy] = useState(false);
  return (
    <Card>
      <CardHeader>
        <CardTitle>{__('Needs you now')}</CardTitle>
      </CardHeader>
      <CardContent>
        {needs.length === 0 ? (
          <p className="text-fg-muted flex items-center gap-2 text-sm">
            <CircleCheck aria-hidden className="text-success-11 size-5" />
            {__('All done for now.')}
          </p>
        ) : (
          <ul aria-label={__('Needs you now')} className="divide-border grid divide-y">
            {needs.map((n) => (
              <li
                key={n.id}
                className="flex flex-wrap items-center gap-3 py-3 first:pt-0 last:pb-0"
              >
                <div className="min-w-0 flex-1">
                  <p className="text-fg-muted text-xs font-medium tracking-wide uppercase">
                    {n.kind}
                  </p>
                  <p className="font-medium">
                    {n.url ? (
                      <Link href={n.url} className="underline-offset-2 hover:underline">
                        {n.title}
                      </Link>
                    ) : (
                      n.title
                    )}
                  </p>
                  {n.detail && <p className="text-fg-muted text-sm">{n.detail}</p>}
                </div>
                <div className="flex flex-wrap gap-2">
                  {n.actions.map((a) =>
                    a.link ? (
                      <Button key={a.label} size="sm" variant={a.tone} asChild>
                        <Link href={a.url}>{a.label}</Link>
                      </Button>
                    ) : (
                      <Button
                        key={a.label}
                        size="sm"
                        variant={a.tone}
                        disabled={busy}
                        aria-label={`${a.label}: ${n.title}`}
                        onClick={() => {
                          setBusy(true);
                          router.post(a.url, a.data, {
                            preserveScroll: true,
                            onFinish: () => setBusy(false),
                          });
                        }}
                      >
                        {a.label}
                      </Button>
                    ),
                  )}
                </div>
              </li>
            ))}
          </ul>
        )}
      </CardContent>
    </Card>
  );
}

/** 129: the business's website, one tap away from home — open it, or copy its link to share. */
function WebsiteLink({ url }: { url: string }) {
  const [copied, setCopied] = useState(false);
  const host = url.replace(/^https?:\/\//, '');
  return (
    <div className="border-border bg-surface -mt-4 flex flex-wrap items-center gap-x-3 gap-y-2 rounded-xl border px-4 py-2.5 text-sm">
      <Globe aria-hidden className="text-fg-muted size-4 shrink-0" />
      <span className="text-fg-muted">{__('Your website')}</span>
      <span className="min-w-0 font-medium [overflow-wrap:anywhere]">{host}</span>
      <span className="ml-auto flex flex-wrap gap-2">
        <Button size="sm" variant="secondary" asChild>
          <a href={url} target="_blank" rel="noopener">
            <ExternalLink aria-hidden /> {__('View website')}
            <span className="sr-only">{__('(opens in a new tab)')}</span>
          </a>
        </Button>
        <Button
          size="sm"
          variant="ghost"
          onClick={() => {
            void navigator.clipboard?.writeText(url).then(() => {
              setCopied(true);
              window.setTimeout(() => setCopied(false), 2000);
            });
          }}
        >
          {copied ? <Check aria-hidden /> : <Copy aria-hidden />}
          {copied ? __('Copied') : __('Copy link')}
        </Button>
        <span role="status" className="sr-only">
          {copied ? __('Website link copied') : ''}
        </span>
      </span>
    </div>
  );
}

export default function Workspace({
  business,
  tiles = [],
  needs = [],
  ready = [],
  trends = [],
  days = 30,
  report = null,
  focus = null,
  website = null,
}: {
  business: { name: string; handle: string };
  tiles?: Tile[];
  needs?: Need[];
  ready?: ReadyStep[];
  trends?: Trend[];
  days?: number;
  report?: string | null;
  focus?: { focus: string; actions: { label: string; href: string }[] } | null;
  website?: string | null;
}) {
  const [first, ...more] = focus?.actions ?? [];
  // 125.2: one line that says how the month went, in the owner's words.
  const summary = trends
    .map((t) => `${showTrend(t, t.total)} ${t.label.toLowerCase()}`)
    .join(' · ');
  return (
    <AppShell title={business.name}>
      <Head title={business.name} />
      <div className="grid gap-8">
        <PageHeader
          eyebrow="Business back office"
          title={`Welcome to ${business.name}`}
          description={
            summary ? __('Last :days days: :summary', { days: String(days), summary }) : undefined
          }
          actions={
            first ? (
              <div className="hidden flex-wrap gap-2 md:flex">
                <Button asChild>
                  <Link href={first.href}>{first.label}</Link>
                </Button>
                {more.map((a) => (
                  <Button key={a.href} variant="secondary" asChild>
                    <Link href={a.href}>{a.label}</Link>
                  </Button>
                ))}
              </div>
            ) : undefined
          }
        />
        {website && <WebsiteLink url={website} />}
        {/* 128.4: the main job for this kind of business, one thumb away on phones. */}
        {first && <MainAction label={first.label} href={first.href} />}
        <TrendPanel
          trends={trends}
          days={days}
          title={__('How you’re doing — last :days days', { days: String(days) })}
          periods={[7, 30, 90].map((d) => ({ days: d, href: `/${business.handle}?days=${d}` }))}
          report={report}
        />
        <div className="grid gap-8 lg:grid-cols-2">
          <NeedsYouNow needs={needs} />
          <ReadyCard steps={ready} base={`/${business.handle}`} />
        </div>
        {tiles.length > 0 ? (
          <ul aria-label={__('At a glance')} className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {tiles.map((t) => (
              <li key={t.key}>
                {/* 128.1: the whole tile is the way in, not a small link under it. */}
                <Card
                  className={
                    t.href
                      ? 'hover:border-border-strong focus-within:outline-ring relative h-full transition-colors focus-within:outline-2'
                      : 'h-full'
                  }
                >
                  <CardContent className="grid gap-1 pt-6">
                    {t.href ? (
                      <Link
                        href={t.href}
                        className="text-fg-muted flex items-center justify-between text-sm after:absolute after:inset-0 after:content-[''] focus-visible:outline-none"
                      >
                        {t.label}
                        <ChevronRight aria-hidden className="size-4" />
                      </Link>
                    ) : (
                      <span className="text-fg-muted text-sm">{t.label}</span>
                    )}
                    <span className="text-2xl font-semibold">{t.value}</span>
                    {t.hint && <span className="text-fg-muted text-sm">{t.hint}</span>}
                  </CardContent>
                </Card>
              </li>
            ))}
          </ul>
        ) : (
          <EmptyState
            icon={Rocket}
            title={__('You’re signed in')}
            description={__(
              'Bookings, your shop, customers and reports will appear here as each module is delivered.',
            )}
            action={
              <Button variant="secondary" asChild>
                <Link href="/account/security">{__('Review account security')}</Link>
              </Button>
            }
          />
        )}
      </div>
    </AppShell>
  );
}
