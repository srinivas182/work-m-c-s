import { Head, Link, router } from '@inertiajs/react';
import { Sun } from 'lucide-react';
import { type ReactNode, useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { askWurk } from '@/components/AskWurk';
import { type Trend, WeekStrip } from '@/components/TrendPanel';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Action {
  label: string;
  url: string;
  data: Record<string, unknown>;
  tone: 'primary' | 'secondary' | 'danger';
  /** Sprint 85: opens Ask WURK with these words, instead of posting. */
  ask?: string;
  /** Opens the page, instead of posting. */
  link?: boolean;
}
interface Item {
  id: string;
  title: string;
  detail: string;
  time: string | null;
  badge: string | null;
  url: string | null;
  actions: Action[];
}
interface Section {
  key: string;
  title: string;
  empty: string | null;
  link: { label: string; url: string } | null;
  items: Item[];
}
interface Props {
  date: string;
  sections: Section[];
  week?: Trend[];
}

/** 129: the longer lists of things to do (set-up steps, quick wins, money to find); the rest is "your day". */
const TODO = ['ready', 'quick_wins', 'money_finders', 'wurk_results'];

/** One card on Today. A long list shows its first few, with "Show all". */
function SectionCard({
  s,
  render,
  limit,
}: {
  s: Section;
  render: (item: Item) => ReactNode;
  limit?: number;
}) {
  const [all, setAll] = useState(false);
  const shown = limit && !all ? s.items.slice(0, limit) : s.items;
  const hidden = s.items.length - shown.length;
  return (
    <Card className="h-full">
      <CardHeader className="flex flex-row items-center justify-between gap-3">
        <CardTitle>{s.title}</CardTitle>
        {s.link && (
          <Link href={s.link.url} className="text-sm font-medium underline">
            {s.link.label}
          </Link>
        )}
      </CardHeader>
      <CardContent>
        {s.items.length === 0 ? (
          <p className="text-fg-muted text-sm">{s.empty}</p>
        ) : (
          <ul className="divide-border grid divide-y" aria-label={s.title}>
            {shown.map(render)}
          </ul>
        )}
        {hidden > 0 && (
          <Button variant="ghost" size="sm" className="mt-2" onClick={() => setAll(true)}>
            {__('Show all :n', { n: String(s.items.length) })}
          </Button>
        )}
      </CardContent>
    </Card>
  );
}

const variant = (tone: Action['tone']) =>
  tone === 'primary' ? 'primary' : tone === 'danger' ? 'ghost' : 'secondary';

/**
 * Today (Sprint 26.2): where the WURK app opens. What this person has to do today — their next bookings, chats
 * waiting, orders to pack — each with its buttons, big enough for a thumb. Sprint 85: it opens with the brief (the day
 * ahead, or from 17:00 how the day went), the first week's quick wins and what WURK brought this week; some buttons
 * open Ask WURK with the words already in. Works with lite mode: on a weak signal,
 * the buttons queue and send when the phone is back online.
 */
export default function Today({ date, sections, week = [] }: Props) {
  const [busy, setBusy] = useState<string | null>(null);
  const run = (key: string, a: Action) => {
    if (a.ask) {
      askWurk(a.ask);
      return;
    }
    if (a.link) {
      router.visit(a.url);
      return;
    }
    setBusy(key);
    router.post(a.url, a.data as Record<string, string>, {
      preserveScroll: true,
      onFinish: () => setBusy(null),
    });
  };

  const renderItem = (item: Item) => (
    <li key={item.id} className="grid gap-3 py-3 first:pt-0 last:pb-0">
      <div className="flex items-start gap-3">
        {item.time && <span className="w-12 shrink-0 font-semibold tabular-nums">{item.time}</span>}
        <div className="min-w-0 flex-1">
          <p className="font-medium">
            {item.url ? (
              <Link href={item.url} className="underline-offset-2 hover:underline">
                {item.title}
              </Link>
            ) : (
              item.title
            )}
          </p>
          {item.detail && <p className="text-fg-muted text-sm">{item.detail}</p>}
        </div>
        {item.badge && <Badge>{item.badge}</Badge>}
      </div>
      {item.actions.length > 0 && (
        <div className="flex flex-wrap gap-2">
          {item.actions.map((a, i) => (
            <Button
              key={i}
              size="sm"
              variant={variant(a.tone)}
              disabled={busy !== null}
              aria-label={`${a.label}: ${item.title}`}
              onClick={() => run(`${item.id}:${i}`, a)}
            >
              {a.label}
            </Button>
          ))}
        </div>
      )}
    </li>
  );
  const day = sections.filter((x) => !TODO.includes(x.key));
  const todo = sections.filter((x) => TODO.includes(x.key));

  return (
    <AppShell title={__('Today')}>
      <Head title={__('Today')} />
      {/* Sprint 111: on wide screens the cards sit side by side instead of one long narrow column. */}
      <div className="mx-auto grid max-w-6xl gap-6">
        <PageHeader title={__('Today')} description={date} />
        {/* 125.2: how the week went, at a glance; the home has the 30-day picture. */}
        <WeekStrip
          trends={week}
          href={
            typeof window === 'undefined'
              ? '/'
              : `${window.location.pathname.replace(/\/today$/, '')}?days=7` /* 128.1: the same 7 days */
          }
        />
        {sections.length === 0 && (
          <EmptyState
            icon={Sun}
            title={__('Nothing for you today')}
            description={__('Your bookings, chats and orders show here when there are some.')}
          />
        )}
        {/* 129: your day first — short status cards in even rows — then the longer to-do lists side by side, each
            showing its next few steps (the rest one tap away), so the page scans at a glance. */}
        {day.length > 0 && (
          <section aria-label={__('Your day')} className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            {day.map((s) => (
              <SectionCard key={s.key} s={s} render={renderItem} />
            ))}
          </section>
        )}
        {todo.length > 0 && (
          <section aria-label={__('To do')} className="grid items-start gap-4 lg:grid-cols-2">
            {todo.map((s) => (
              <SectionCard key={s.key} s={s} render={renderItem} limit={3} />
            ))}
          </section>
        )}
      </div>
    </AppShell>
  );
}
