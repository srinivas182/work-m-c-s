import { Head, Link, router, useForm } from '@inertiajs/react';
import { Download, Lightbulb, Sparkles } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { Checkbox } from '@/design-system/components/choice';
import { EmptyState, PageHeader, StatCard } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input, Textarea } from '@/design-system/components/input';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/design-system/components/select';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/design-system/components/tabs';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface IdeaRow {
  id: string;
  business: string;
  source: string;
  industry: string;
  template: string | null;
  area: string;
  need: string;
  why: string | null;
  answers: Record<string, string>;
  code: string | null;
  theme_id: string | null;
  matched_by: string | null;
  state: string;
  reply: string | null;
  follow_up: boolean;
  sent: string;
}

interface Theme {
  id: string;
  code: string;
  title: string;
  summary: string | null;
  how_it_works: string | null;
  industry: string;
  area: string;
  status: string;
  ideas: number;
  businesses: number;
  live_in: string | null;
  build_request: string;
  announcement: string | null;
}

interface Reward {
  id: string;
  business: string;
  code: string;
  title: string;
  kind: string;
  credits: number;
}

interface Filters {
  industry: string;
  area: string;
  status: string;
  q: string;
}

interface Props {
  filters: Filters;
  industries: { key: string; name: string }[];
  areas: string[];
  statuses: string[];
  ideas: IdeaRow[];
  themes: Theme[];
  rewards: Reward[];
  counts: { new_week: number; loose: number; owed: number };
  rules: { first: number; also: number; cap: number };
  recipients: string[];
}

const BASE = '/ideas';
const ALL = '_all';

function query(f: Filters): string {
  const p = new URLSearchParams();
  (Object.keys(f) as (keyof Filters)[]).forEach((k) => {
    if (f[k]) p.set(k, f[k]);
  });
  const s = p.toString();
  return s ? `?${s}` : '';
}

function Copy({ text, label }: { text: string; label: string }) {
  const [done, setDone] = useState(false);
  return (
    <Button
      type="button"
      variant="secondary"
      size="sm"
      onClick={() => {
        void navigator.clipboard?.writeText(text).then(() => setDone(true));
      }}
    >
      {done ? __('Copied') : label}
    </Button>
  );
}

function ThemeCard({ theme, statuses }: { theme: Theme; statuses: string[] }) {
  const form = useForm({
    title: theme.title,
    summary: theme.summary ?? '',
    how_it_works: theme.how_it_works ?? '',
    status: theme.status,
  });
  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex flex-wrap items-center gap-2">
          <span className="text-fg-muted font-mono text-sm">{theme.code}</span>
          <span>{theme.title}</span>
        </CardTitle>
        <p className="text-fg-muted text-sm">
          {__(':industry · :area · :b businesses (:n ideas)', {
            industry: theme.industry,
            area: theme.area,
            b: String(theme.businesses),
            n: String(theme.ideas),
          })}
          {theme.live_in ? ` · ${__('live in :v', { v: theme.live_in })}` : ''}
        </p>
      </CardHeader>
      <CardContent>
        <form
          className="grid gap-4"
          onSubmit={(e) => {
            e.preventDefault();
            form.put(`${BASE}/themes/${theme.id}`, { preserveScroll: true });
          }}
        >
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label={__('Title')} error={form.errors.title}>
              <Input
                value={form.data.title}
                onChange={(e) => form.setData('title', e.target.value)}
              />
            </Field>
            <Field label={__('Where it stands')} error={form.errors.status}>
              {(control) => (
                <Select value={form.data.status} onValueChange={(v) => form.setData('status', v)}>
                  <SelectTrigger {...control}>
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    {statuses.map((s) => (
                      <SelectItem key={s} value={s}>
                        {__(s)}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              )}
            </Field>
          </div>
          <Field label={__('Summary')}>
            <Textarea
              rows={2}
              value={form.data.summary}
              onChange={(e) => form.setData('summary', e.target.value)}
            />
          </Field>
          <Field
            label={__('How it works')}
            hint={__(
              'Fill this in when it ships: it’s the automatic answer to owners who ask for it again.',
            )}
          >
            <Textarea
              rows={2}
              value={form.data.how_it_works}
              onChange={(e) => form.setData('how_it_works', e.target.value)}
            />
          </Field>
          <div className="flex flex-wrap gap-2">
            <Button type="submit" size="sm" disabled={form.processing}>
              {__('Save')}
            </Button>
            <Copy text={theme.build_request} label={__('Copy build request')} />
            {theme.announcement && (
              <Copy text={theme.announcement} label={__('Copy announcement')} />
            )}
          </div>
        </form>
      </CardContent>
    </Card>
  );
}

/** Admin → Owner ideas (Sprint 102). */
export default function Ideas(props: Props) {
  const { filters, industries, areas, statuses, ideas, themes, rewards, counts, rules } = props;
  const [picked, setPicked] = useState<string[]>([]);
  const group = useForm({ title: '', theme_id: '' });
  const recipients = useForm({ recipients: props.recipients.join(', ') });
  const loose = ideas.filter((i) => i.theme_id === null);
  const answered = ideas.filter((i) => i.matched_by !== null && i.matched_by !== 'hq');
  const go = (over: Partial<Filters>) =>
    router.get(`${BASE}${query({ ...filters, ...over })}`, {}, { preserveScroll: true });
  const exportHref = (format: 'csv' | 'md') =>
    `${BASE}/export${query(filters)}${query(filters) ? '&' : '?'}format=${format}`;

  const toggle = (id: string, on: boolean) =>
    setPicked((p) => (on ? [...p, id] : p.filter((x) => x !== id)));

  const submitGroup = (e: React.FormEvent) => {
    e.preventDefault();
    router.post(
      `${BASE}/group`,
      { ideas: picked, title: group.data.title || null, theme_id: group.data.theme_id || null },
      {
        preserveScroll: true,
        onSuccess: () => {
          setPicked([]);
          group.reset();
        },
      },
    );
  };

  return (
    <AppShell title={__('Owner ideas')}>
      <Head title={__('Owner ideas')} />
      <div className="grid gap-6">
        <PageHeader
          title={__('Owner ideas')}
          description={__(
            'What owners (and prospects in the website chat) say their business needs, by industry. Group them into numbered ideas, export the build requests, and thank owners when it ships — “Ships IDEA-…” in a release marks it live.',
          )}
          actions={
            <div className="flex flex-wrap gap-2">
              <Button
                variant="secondary"
                onClick={() => router.post(`${BASE}/auto-group`, {}, { preserveScroll: true })}
              >
                <Sparkles /> {__('Group with Ask WURK')}
              </Button>
              <Button variant="secondary" asChild>
                <a href={exportHref('csv')}>
                  <Download /> {__('Export spreadsheet')}
                </a>
              </Button>
              <Button variant="secondary" asChild>
                <a href={exportHref('md')}>
                  <Download /> {__('Export build requests')}
                </a>
              </Button>
            </div>
          }
        />

        <div className="grid gap-4 sm:grid-cols-3">
          <StatCard label={__('New this week')} value={String(counts.new_week)} />
          <StatCard label={__('Waiting to be grouped')} value={String(counts.loose)} />
          <StatCard label={__('Thank-you credits to pay')} value={String(counts.owed)} />
        </div>

        <div className="flex flex-wrap items-end gap-3">
          <Field label={__('Industry')} className="w-56">
            {(control) => (
              <Select
                value={filters.industry || ALL}
                onValueChange={(v) => go({ industry: v === ALL ? '' : v })}
              >
                <SelectTrigger {...control}>
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value={ALL}>{__('Every industry')}</SelectItem>
                  {industries
                    .filter((i) => i.key !== '')
                    .map((i) => (
                      <SelectItem key={i.key} value={i.key}>
                        {i.name}
                      </SelectItem>
                    ))}
                </SelectContent>
              </Select>
            )}
          </Field>
          <Field label={__('Area')} className="w-44">
            {(control) => (
              <Select
                value={filters.area || ALL}
                onValueChange={(v) => go({ area: v === ALL ? '' : v })}
              >
                <SelectTrigger {...control}>
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value={ALL}>{__('Every area')}</SelectItem>
                  {areas.map((a) => (
                    <SelectItem key={a} value={a}>
                      {__(a)}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            )}
          </Field>
          <Field label={__('Status')} className="w-44">
            {(control) => (
              <Select
                value={filters.status || ALL}
                onValueChange={(v) => go({ status: v === ALL ? '' : v })}
              >
                <SelectTrigger {...control}>
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value={ALL}>{__('Any')}</SelectItem>
                  <SelectItem value="loose">{__('Not grouped')}</SelectItem>
                  {statuses.map((s) => (
                    <SelectItem key={s} value={s}>
                      {__(s)}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            )}
          </Field>
          <form
            className="flex items-end gap-2"
            onSubmit={(e) => {
              e.preventDefault();
              go({ q: new FormData(e.currentTarget).get('q')?.toString() ?? '' });
            }}
          >
            <Field label={__('Words')} className="w-56">
              <Input name="q" defaultValue={filters.q} />
            </Field>
            <Button type="submit" variant="secondary">
              {__('Search')}
            </Button>
          </form>
        </div>

        <Tabs defaultValue="waiting">
          <TabsList>
            <TabsTrigger value="waiting">
              {__('Waiting (:n)', { n: String(loose.length) })}
            </TabsTrigger>
            <TabsTrigger value="ideas">
              {__('Numbered ideas (:n)', { n: String(themes.length) })}
            </TabsTrigger>
            <TabsTrigger value="credits">
              {__('Credits (:n)', { n: String(rewards.length) })}
            </TabsTrigger>
            <TabsTrigger value="auto">{__('Answered automatically')}</TabsTrigger>
          </TabsList>

          <TabsContent value="waiting" className="grid gap-4">
            {loose.length === 0 ? (
              <EmptyState
                icon={Lightbulb}
                title={__('Nothing waiting')}
                description={__('New ideas that weren’t matched automatically show here.')}
              />
            ) : (
              <>
                <form onSubmit={submitGroup} className="flex flex-wrap items-end gap-3">
                  <Field label={__('New idea title')} className="min-w-64 flex-1">
                    <Input
                      value={group.data.title}
                      onChange={(e) => group.setData('title', e.target.value)}
                      placeholder={__('e.g. Take a deposit to secure a booking')}
                    />
                  </Field>
                  <Field label={__('…or add to an idea')} className="w-64">
                    {(control) => (
                      <Select
                        value={group.data.theme_id || ALL}
                        onValueChange={(v) => group.setData('theme_id', v === ALL ? '' : v)}
                      >
                        <SelectTrigger {...control}>
                          <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                          <SelectItem value={ALL}>{__('A new idea')}</SelectItem>
                          {themes.map((t) => (
                            <SelectItem key={t.id} value={t.id}>
                              {t.code} · {t.title}
                            </SelectItem>
                          ))}
                        </SelectContent>
                      </Select>
                    )}
                  </Field>
                  <Button
                    type="submit"
                    disabled={picked.length === 0 || (!group.data.title && !group.data.theme_id)}
                  >
                    {__('Group :n', { n: String(picked.length) })}
                  </Button>
                </form>
                <ul className="grid gap-3">
                  {loose.map((i) => (
                    <li key={i.id}>
                      <Card>
                        <CardContent className="flex gap-3 pt-5">
                          <Checkbox
                            aria-label={__('Pick this idea')}
                            checked={picked.includes(i.id)}
                            onCheckedChange={(v) => toggle(i.id, v === true)}
                          />
                          <div className="grid min-w-0 gap-1">
                            <div className="flex flex-wrap items-center gap-2 text-xs">
                              <Badge tone={i.source === 'prospect' ? 'info' : 'neutral'}>
                                {i.business}
                              </Badge>
                              <span className="text-fg-muted">
                                {i.industry} · {i.area}
                                {i.template ? ` · ${i.template}` : ''} · {i.sent}
                              </span>
                              {i.follow_up && <Badge tone="warning">{__('Told us more')}</Badge>}
                            </div>
                            <p className="break-words whitespace-pre-line">{i.need}</p>
                            {i.why && (
                              <p className="text-fg-muted text-sm break-words">
                                {__('Why:')} {i.why}
                              </p>
                            )}
                            {Object.keys(i.answers).length > 0 && (
                              <p className="text-fg-muted text-xs">
                                {Object.values(i.answers).join(' · ')}
                              </p>
                            )}
                          </div>
                        </CardContent>
                      </Card>
                    </li>
                  ))}
                </ul>
              </>
            )}
          </TabsContent>

          <TabsContent value="ideas" className="grid gap-4">
            {themes.length === 0 ? (
              <EmptyState
                icon={Lightbulb}
                title={__('No numbered ideas yet')}
                description={__('Group ideas to number them.')}
              />
            ) : (
              themes.map((t) => <ThemeCard key={t.id} theme={t} statuses={statuses} />)
            )}
          </TabsContent>

          <TabsContent value="credits" className="grid gap-4">
            <p className="text-fg-muted text-sm">
              {__(
                ':first credits to the first business that asked, :also to the others; at most :cap credits a business a month.',
                { first: String(rules.first), also: String(rules.also), cap: String(rules.cap) },
              )}
            </p>
            {rewards.length === 0 ? (
              <EmptyState
                icon={Lightbulb}
                title={__('Nothing to pay')}
                description={__('When an idea ships, the owners who asked for it show here.')}
              />
            ) : (
              <ul className="grid gap-3">
                {rewards.map((r) => (
                  <li key={r.id}>
                    <Card>
                      <CardContent className="flex flex-wrap items-center justify-between gap-3 pt-5">
                        <div>
                          <p className="font-medium">{r.business}</p>
                          <p className="text-fg-muted text-sm">
                            {r.code} · {r.title} ·{' '}
                            {r.kind === 'first' ? __('first to ask') : __('also asked')}
                          </p>
                        </div>
                        <div className="flex gap-2">
                          <Button
                            size="sm"
                            onClick={() =>
                              router.post(
                                `${BASE}/rewards/${r.id}/pay`,
                                {},
                                { preserveScroll: true },
                              )
                            }
                          >
                            {__('Pay :n credits', { n: String(r.credits) })}
                          </Button>
                          <Button
                            size="sm"
                            variant="secondary"
                            onClick={() =>
                              router.post(
                                `${BASE}/rewards/${r.id}/skip`,
                                {},
                                { preserveScroll: true },
                              )
                            }
                          >
                            {__('Skip')}
                          </Button>
                        </div>
                      </CardContent>
                    </Card>
                  </li>
                ))}
              </ul>
            )}
          </TabsContent>

          <TabsContent value="auto" className="grid gap-4">
            {answered.length === 0 ? (
              <EmptyState
                icon={Lightbulb}
                title={__('None yet')}
                description={__(
                  'Ideas joined to an existing idea automatically show here, so you can undo a wrong match.',
                )}
              />
            ) : (
              <ul className="grid gap-3">
                {answered.map((i) => (
                  <li key={i.id}>
                    <Card>
                      <CardContent className="grid gap-2 pt-5">
                        <p className="text-fg-muted text-xs">
                          {i.business} · {i.code} ·{' '}
                          {i.matched_by === 'ai' ? __('by Ask WURK') : __('by matching words')}
                        </p>
                        <p className="break-words">{i.need}</p>
                        {i.reply && (
                          <p className="bg-surface-sunken rounded-lg p-3 text-sm whitespace-pre-line">
                            {i.reply}
                          </p>
                        )}
                        <div>
                          <Button
                            size="sm"
                            variant="secondary"
                            onClick={() =>
                              router.post(`${BASE}/${i.id}/unmatch`, {}, { preserveScroll: true })
                            }
                          >
                            {__('Wrong match — take it out')}
                          </Button>
                        </div>
                      </CardContent>
                    </Card>
                  </li>
                ))}
              </ul>
            )}
          </TabsContent>
        </Tabs>

        <Card>
          <CardHeader>
            <CardTitle>{__('Monday summary')}</CardTitle>
          </CardHeader>
          <CardContent>
            <form
              className="flex flex-wrap items-end gap-3"
              onSubmit={(e) => {
                e.preventDefault();
                recipients.post(`${BASE}/recipients`, { preserveScroll: true });
              }}
            >
              <Field
                label={__('Who gets it')}
                hint={__('Emails, separated by commas. Empty: whoever gets Watchtower’s alerts.')}
                error={recipients.errors.recipients}
                className="min-w-72 flex-1"
              >
                <Input
                  value={recipients.data.recipients}
                  onChange={(e) => recipients.setData('recipients', e.target.value)}
                />
              </Field>
              <Button type="submit" variant="secondary" disabled={recipients.processing}>
                {__('Save')}
              </Button>
            </form>
          </CardContent>
        </Card>
        <p className="text-fg-muted text-xs">
          <Link href="/watchtower" className="underline">
            {__('Watchtower')}
          </Link>{' '}
          {__('closes problems the same way, with “Fixes WT-…”.')}
        </p>
      </div>
    </AppShell>
  );
}
