import { router, useForm } from '@inertiajs/react';
import { RankBars } from '@/components/charts';
import { DataTable } from '@/components/page-kit/DataTable';
import { JumpNav } from '@/components/page-kit/JumpNav';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { PageHeader } from '@/design-system/components/feedback';
import { Input } from '@/design-system/components/input';
import { cn } from '@/design-system/lib/cn';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Kpi {
  key: string;
  label: string;
  value: string | null;
  target: string;
  status: 'good' | 'watch' | 'poor' | 'none';
  detail: string;
}
interface Task {
  key: string;
  label: string;
  done: number;
  rated: number;
  ease: number | null;
  median: number | null;
  target: number;
  within: number | null;
}
interface Props {
  days: number;
  kpis: Kpi[];
  tasks: Task[];
  slowPages: { page: string; kind: string; p75: number; visits: number }[];
  badSaves: { page: string; bad: number; saves: number; rate: number }[];
  adoption: { module: string; businesses: number; share: number }[];
  sus: {
    score: number | null;
    count: number;
    byRole: { role: string; score: number; count: number }[];
  };
  tests: {
    role: string;
    task: string;
    runs: number;
    success: number;
    helped: number;
    median: number;
  }[];
  comments: { task: string; score: number | null; comment: string; at: string }[];
  kit: Record<string, { label: string; tasks: { key: string; task: string; target: number }[] }>;
}

const STATUS = {
  good: { label: 'On target', tone: 'success', ring: 'border-success-6' },
  watch: { label: 'Close', tone: 'warning', ring: 'border-warning-6' },
  poor: { label: 'Needs work', tone: 'danger', ring: 'border-danger-6' },
  none: { label: 'Not enough data yet', tone: 'neutral', ring: 'border-border' },
} as const;

const secs = (s: number | null) =>
  s === null
    ? '—'
    : s >= 60
      ? `${Math.floor(s / 60)} min ${s % 60 ? `${s % 60} s` : ''}`.trim()
      : `${s} s`;

/**
 * HQ → UX health (Sprint 127): how easy WURK is to use, from its own data — each KPI against the target that makes it
 * a 9 out of 10, the hardest tasks first, slow pages, saves that fail, what businesses use, the SUS survey, and the
 * timed task tests the team types in.
 */
export default function UxHealth(p: Props) {
  const form = useForm({
    role: 'owner',
    task: p.kit.owner?.tasks[0]?.key ?? '',
    minutes: 0,
    seconds: 30,
    success: true,
    helped: false,
    tester: '',
    note: '',
  });
  const kitTask = (role: string, key: string) => p.kit[role]?.tasks.find((t) => t.key === key);

  return (
    <AppShell title={__('UX health')}>
      <div className="grid gap-6">
        <PageHeader
          title={__('UX health')}
          description={__(
            'How easy WURK is to use, from real visits — not opinions. Each number shows its target for a 9 out of 10; anything without enough answers yet says so instead of guessing.',
          )}
        />
        <div className="flex flex-wrap items-center gap-2">
          <span className="text-fg-muted text-sm">{__('Period')}</span>
          {[7, 30, 90].map((d) => (
            <button
              key={d}
              type="button"
              aria-pressed={p.days === d}
              onClick={() =>
                router.get(window.location.pathname, { days: d }, { preserveScroll: true })
              }
              className={cn(
                'rounded-full border px-3 py-1.5 text-sm font-medium',
                p.days === d
                  ? 'border-brand-9 bg-brand-9 text-white'
                  : 'border-border bg-surface hover:border-border-strong',
              )}
            >
              {__('Last :n days', { n: d })}
            </button>
          ))}
        </div>

        <ul aria-label={__('KPIs')} className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
          {p.kpis.map((k) => (
            <li
              key={k.key}
              className={cn('bg-surface grid gap-1 rounded-2xl border p-4', STATUS[k.status].ring)}
            >
              <div className="flex items-start justify-between gap-2">
                <span className="text-fg-muted text-sm font-medium">{__(k.label)}</span>
                <Badge tone={STATUS[k.status].tone}>{__(STATUS[k.status].label)}</Badge>
              </div>
              <span className="font-display text-2xl font-semibold tabular-nums">
                {k.value ?? '—'}
              </span>
              <span className="text-fg-muted text-sm">
                {__('Target :t', { t: k.target })} · {k.detail}
              </span>
            </li>
          ))}
        </ul>

        <JumpNav
          items={[
            ['tasks', __('Key tasks')],
            ['speed', __('Slow pages')],
            ['saves', __('Saves that fail')],
            ['adoption', __('What businesses use')],
            ['sus', __('SUS survey')],
            ['tests', __('Timed tests')],
          ]}
        />

        <Card id="tasks" className="scroll-mt-32">
          <CardHeader>
            <CardTitle>{__('Key tasks, hardest first')}</CardTitle>
            <CardDescription>
              {__(
                'From “Was that easy?” after each task, and the time from opening the page to saving.',
              )}
            </CardDescription>
          </CardHeader>
          <CardContent className="grid gap-5">
            <DataTable
              label={__('Key tasks')}
              rows={p.tasks}
              rowKey={(t) => t.key}
              columns={[
                {
                  key: 'label',
                  header: __('Task'),
                  primary: true,
                  sort: (t) => t.label,
                  cell: (t) => __(t.label),
                },
                {
                  key: 'done',
                  header: __('Done'),
                  align: 'right',
                  sort: (t) => t.done,
                  cell: (t) => t.done,
                },
                {
                  key: 'ease',
                  header: __('Ease (of 5)'),
                  align: 'right',
                  sort: (t) => t.ease,
                  cell: (t) => (
                    <span
                      className={
                        t.ease !== null && t.ease < 4.5 ? 'text-warning-11 font-medium' : undefined
                      }
                    >
                      {t.ease ?? '—'} <span className="text-fg-muted text-xs">({t.rated})</span>
                    </span>
                  ),
                },
                {
                  key: 'median',
                  header: __('Typical time'),
                  align: 'right',
                  sort: (t) => t.median,
                  cell: (t) => secs(t.median),
                },
                {
                  key: 'target',
                  header: __('Target'),
                  align: 'right',
                  cell: (t) => secs(t.target),
                },
                {
                  key: 'within',
                  header: __('Within target'),
                  align: 'right',
                  sort: (t) => t.within,
                  cell: (t) => (t.within === null ? '—' : `${t.within}%`),
                },
              ]}
            />
            {p.comments.length > 0 && (
              <div className="grid gap-2">
                <h3 className="text-sm font-medium">{__('What made it hard — in their words')}</h3>
                <ul className="grid gap-2 text-sm">
                  {p.comments.map((c, i) => (
                    <li key={i} className="border-border rounded-xl border p-3">
                      <span className="text-fg-muted">
                        {__(c.task)} · {c.score ?? '—'}/5 · {c.at}
                      </span>
                      <p>“{c.comment}”</p>
                    </li>
                  ))}
                </ul>
              </div>
            )}
          </CardContent>
        </Card>

        <div className="grid gap-6 lg:grid-cols-2">
          <Card id="speed" className="scroll-mt-32">
            <CardHeader>
              <CardTitle>{__('Slowest pages on phones')}</CardTitle>
              <CardDescription>
                {__(
                  '75% of visits are this fast or faster. Target: first page under 2.5 s, next page under 1 s.',
                )}
              </CardDescription>
            </CardHeader>
            <CardContent>
              {p.slowPages.length === 0 ? (
                <p className="text-fg-muted text-sm">{__('Not enough phone visits yet.')}</p>
              ) : (
                <RankBars
                  title={__('Slowest pages on phones')}
                  points={p.slowPages.map((s) => ({
                    label: `${s.page} · ${s.kind === 'load' ? __('first page') : __('next page')}`,
                    value: s.p75,
                  }))}
                  format={(v) => (v >= 1000 ? `${(v / 1000).toFixed(1)} s` : `${v} ms`)}
                />
              )}
            </CardContent>
          </Card>
          <Card id="saves" className="scroll-mt-32">
            <CardHeader>
              <CardTitle>{__('Pages where saves fail most')}</CardTitle>
              <CardDescription>
                {__('Share of saves that came back with something to fix. Target under 5%.')}
              </CardDescription>
            </CardHeader>
            <CardContent>
              {p.badSaves.length === 0 ? (
                <p className="text-fg-muted text-sm">{__('No page has failing saves yet.')}</p>
              ) : (
                <RankBars
                  title={__('Pages where saves fail most')}
                  points={p.badSaves.map((s) => ({
                    label: `${s.page} · ${s.bad} ${__('of')} ${s.saves}`,
                    value: s.rate,
                  }))}
                  format={(v) => `${v}%`}
                />
              )}
            </CardContent>
          </Card>
        </div>

        <div className="grid gap-6 lg:grid-cols-2">
          <Card id="adoption" className="scroll-mt-32">
            <CardHeader>
              <CardTitle>{__('What businesses use (last 30 days)')}</CardTitle>
              <CardDescription>
                {__('Share of active businesses that opened each part of WURK.')}
              </CardDescription>
            </CardHeader>
            <CardContent>
              {p.adoption.length === 0 ? (
                <p className="text-fg-muted text-sm">{__('Not enough visits yet.')}</p>
              ) : (
                <RankBars
                  title={__('What businesses use (last 30 days)')}
                  points={p.adoption.slice(0, 15).map((a) => ({ label: a.module, value: a.share }))}
                  format={(v) => `${v}%`}
                />
              )}
            </CardContent>
          </Card>
          <Card id="sus" className="scroll-mt-32">
            <CardHeader>
              <CardTitle>{__('SUS survey')}</CardTitle>
              <CardDescription>
                {__(
                  'Offered once to each person after a business’s first 14 days. About 68 is average; 80 and over is an A.',
                )}
              </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-3 text-sm">
              <p>
                <span className="font-display text-3xl font-semibold tabular-nums">
                  {p.sus.score ?? '—'}
                </span>
                <span className="text-fg-muted">
                  {' '}
                  / 100 · {__(':n answers', { n: p.sus.count })}
                </span>
              </p>
              {p.sus.byRole.length > 0 && (
                <RankBars
                  title={__('SUS score by role')}
                  points={p.sus.byRole.map((r) => ({
                    label: `${r.role} · ${r.count}`,
                    value: r.score,
                  }))}
                  format={(v) => String(v)}
                />
              )}
            </CardContent>
          </Card>
        </div>

        <Card id="tests" className="scroll-mt-32">
          <CardHeader>
            <CardTitle>{__('Timed task tests')}</CardTitle>
            <CardDescription>
              {__(
                'The team times first-timers on each task from the test kit, without helping. Type each result in here.',
              )}
            </CardDescription>
          </CardHeader>
          <CardContent className="grid gap-6">
            <form
              className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"
              onSubmit={(e) => {
                e.preventDefault();
                form.post('/ux-health/tests', {
                  preserveScroll: true,
                  onSuccess: () => form.reset('tester', 'note'),
                });
              }}
            >
              <label className="grid gap-1 text-sm">
                <span className="font-medium">{__('Role')}</span>
                <select
                  className="border-border bg-surface h-10 rounded-lg border px-2"
                  value={form.data.role}
                  onChange={(e) =>
                    form.setData({
                      ...form.data,
                      role: e.target.value,
                      task: p.kit[e.target.value]?.tasks[0]?.key ?? '',
                    })
                  }
                >
                  {Object.entries(p.kit).map(([k, r]) => (
                    <option key={k} value={k}>
                      {__(r.label)}
                    </option>
                  ))}
                </select>
              </label>
              <label className="grid gap-1 text-sm sm:col-span-1 lg:col-span-3">
                <span className="font-medium">{__('Task')}</span>
                <select
                  className="border-border bg-surface h-10 rounded-lg border px-2"
                  value={form.data.task}
                  onChange={(e) => form.setData('task', e.target.value)}
                >
                  {(p.kit[form.data.role]?.tasks ?? []).map((t) => (
                    <option key={t.key} value={t.key}>
                      {__(t.task)} ({__('target')} {secs(t.target)})
                    </option>
                  ))}
                </select>
              </label>
              <label className="grid gap-1 text-sm">
                <span className="font-medium">{__('Minutes')}</span>
                <Input
                  type="number"
                  min={0}
                  max={120}
                  value={form.data.minutes}
                  onChange={(e) => form.setData('minutes', Number(e.target.value))}
                />
              </label>
              <label className="grid gap-1 text-sm">
                <span className="font-medium">{__('Seconds')}</span>
                <Input
                  type="number"
                  min={0}
                  max={59}
                  value={form.data.seconds}
                  onChange={(e) => form.setData('seconds', Number(e.target.value))}
                />
              </label>
              <fieldset className="grid gap-1 text-sm">
                <legend className="font-medium">{__('Done?')}</legend>
                <span className="flex gap-3">
                  <label className="flex items-center gap-1.5">
                    <input
                      type="radio"
                      name="success"
                      checked={form.data.success}
                      onChange={() => form.setData('success', true)}
                    />
                    {__('Yes')}
                  </label>
                  <label className="flex items-center gap-1.5">
                    <input
                      type="radio"
                      name="success"
                      checked={!form.data.success}
                      onChange={() => form.setData('success', false)}
                    />
                    {__('Gave up')}
                  </label>
                </span>
              </fieldset>
              <label className="flex items-center gap-2 self-end text-sm">
                <input
                  type="checkbox"
                  checked={form.data.helped}
                  onChange={(e) => form.setData('helped', e.target.checked)}
                />
                {__('Needed help')}
              </label>
              <label className="grid gap-1 text-sm">
                <span className="font-medium">{__('Tester (optional)')}</span>
                <Input
                  value={form.data.tester}
                  maxLength={60}
                  onChange={(e) => form.setData('tester', e.target.value)}
                />
              </label>
              <label className="grid gap-1 text-sm sm:col-span-1 lg:col-span-2">
                <span className="font-medium">{__('What got in the way (optional)')}</span>
                <Input
                  value={form.data.note}
                  maxLength={300}
                  onChange={(e) => form.setData('note', e.target.value)}
                />
              </label>
              <Button
                type="submit"
                loading={form.processing}
                className="self-end justify-self-start"
              >
                {__('Save result')}
              </Button>
            </form>
            <DataTable
              label={__('Timed task tests')}
              rows={p.tests}
              rowKey={(t) => `${t.role}|${t.task}`}
              empty={
                <p className="text-fg-muted text-sm">
                  {__(
                    'No results typed in yet. Print the test kit, run it with the team, and add each result above.',
                  )}
                </p>
              }
              filters={Object.entries(p.kit).map(([k, r]) => ({
                key: k,
                label: __(r.label),
                test: (t: Props['tests'][number]) => t.role === k,
              }))}
              columns={[
                {
                  key: 'task',
                  header: __('Task'),
                  primary: true,
                  sort: (t) => t.task,
                  cell: (t) => __(kitTask(t.role, t.task)?.task ?? t.task),
                },
                {
                  key: 'role',
                  header: __('Role'),
                  cell: (t) => __(p.kit[t.role]?.label ?? t.role),
                },
                {
                  key: 'runs',
                  header: __('Runs'),
                  align: 'right',
                  sort: (t) => t.runs,
                  cell: (t) => t.runs,
                },
                {
                  key: 'success',
                  header: __('Done unaided'),
                  align: 'right',
                  sort: (t) => t.success,
                  cell: (t) => (
                    <span className={t.success < 90 ? 'text-warning-11 font-medium' : undefined}>
                      {t.success}%
                    </span>
                  ),
                },
                {
                  key: 'median',
                  header: __('Typical time'),
                  align: 'right',
                  sort: (t) => t.median,
                  cell: (t) => {
                    const target = kitTask(t.role, t.task)?.target ?? 0;
                    return (
                      <span
                        className={
                          target && t.median > target ? 'text-warning-11 font-medium' : undefined
                        }
                      >
                        {secs(t.median)}{' '}
                        <span className="text-fg-muted text-xs">/ {secs(target)}</span>
                      </span>
                    );
                  },
                },
                {
                  key: 'helped',
                  header: __('Needed help'),
                  align: 'right',
                  sort: (t) => t.helped,
                  cell: (t) => `${t.helped}%`,
                },
              ]}
            />
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}
