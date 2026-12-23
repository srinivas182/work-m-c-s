import { Head, router, useForm } from '@inertiajs/react';
import { CalendarDays, ChevronLeft, ChevronRight, Film } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { Switch } from '@/design-system/components/choice';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input, Textarea } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Post {
  id: string;
  at: string;
  caption: string;
  image_url: string | null;
  image_idea: string | null;
  kind: 'post' | 'reel';
  status: 'draft' | 'approved' | 'published' | 'failed';
  channels: string[];
  results: Record<string, { id?: string; error?: string }>;
}

interface Props {
  month: string;
  monthLabel: string;
  connected: { page: string | null; instagram: string | null } | null;
  available: boolean;
  choosePages: { id: string; name: string; instagram: string | null }[];
  plan: { tone: string; goals: string; per_week: number; auto_approve: boolean };
  tones: Record<string, string>;
  occasions: Record<string, string>;
  photos: { url: string; alt: string }[];
  posts: Post[];
}

const base = () => '/' + window.location.pathname.split('/')[1] + '/social';
const TONE = {
  draft: 'warning',
  approved: 'brand',
  published: 'success',
  failed: 'danger',
} as const;
const STATUS = {
  draft: 'Draft',
  approved: 'Approved',
  published: 'Published',
  failed: 'Didn’t go out',
} as const;

/** "2026-12-14T09:30" in the owner's own time, for a datetime-local input. */
const local = (iso: string) => {
  const d = new Date(iso);
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
};
const shift = (ym: string, by: number) => {
  const [y, m] = ym.split('-').map(Number) as [number, number];
  const d = new Date(y, m - 1 + by, 1);
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
};

function PostCard({ post, photos }: { post: Post; photos: Props['photos'] }) {
  const [editing, setEditing] = useState(false);
  const form = useForm({
    caption: post.caption,
    at: local(post.at),
    image_url: post.image_url,
    channels: post.channels,
  });
  const when = new Date(post.at).toLocaleString(undefined, {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
  });
  const locked = post.status === 'published';
  return (
    <li
      id={`post-${post.id}`}
      className="border-border grid scroll-mt-24 gap-3 rounded-lg border p-4"
    >
      <div className="flex flex-wrap items-center gap-2">
        <strong>{when}</strong>
        <Badge tone={TONE[post.status]}>{__(STATUS[post.status])}</Badge>
        {post.kind === 'reel' && (
          <Badge tone="neutral">
            <Film aria-hidden className="size-3" /> {__('Reel idea — film it yourself')}
          </Badge>
        )}
        <span className="text-fg-muted text-sm">
          {post.channels.map((c) => (c === 'facebook' ? 'Facebook' : 'Instagram')).join(' · ')}
        </span>
      </div>
      {editing ? (
        <form
          className="grid gap-3"
          onSubmit={(e) => {
            e.preventDefault();
            form.transform((d) => ({ ...d, at: new Date(d.at).toISOString() }));
            form.put(`${base()}/posts/${post.id}`, {
              preserveScroll: true,
              onSuccess: () => setEditing(false),
            });
          }}
        >
          <Field label={__('Caption')} error={form.errors.caption}>
            <Textarea
              rows={5}
              maxLength={2200}
              value={form.data.caption}
              onChange={(e) => form.setData('caption', e.target.value)}
            />
          </Field>
          <Field label={__('When')} error={form.errors.at}>
            <Input
              type="datetime-local"
              className="w-60"
              value={form.data.at}
              onChange={(e) => form.setData('at', e.target.value)}
            />
          </Field>
          <fieldset className="grid gap-2">
            <legend className="mb-1 text-sm font-medium">{__('Photo')}</legend>
            {photos.length === 0 ? (
              <p className="text-fg-muted text-sm">
                {__('Add photos in Website → Photos & files and they show here.')}
              </p>
            ) : (
              <div className="flex flex-wrap gap-2">
                <button
                  type="button"
                  aria-pressed={form.data.image_url === null}
                  className={`h-16 w-16 rounded-md border text-xs ${form.data.image_url === null ? 'ring-brand-9 ring-2' : ''}`}
                  onClick={() => form.setData('image_url', null)}
                >
                  {__('None')}
                </button>
                {photos.map((p) => (
                  <button
                    key={p.url}
                    type="button"
                    aria-pressed={form.data.image_url === p.url}
                    aria-label={p.alt || __('Photo')}
                    className={`h-16 w-16 overflow-hidden rounded-md border ${form.data.image_url === p.url ? 'ring-brand-9 ring-2' : ''}`}
                    onClick={() => form.setData('image_url', p.url)}
                  >
                    <img src={p.url} alt="" className="h-full w-full object-cover" />
                  </button>
                ))}
              </div>
            )}
          </fieldset>
          <fieldset className="flex flex-wrap gap-4 text-sm">
            <legend className="sr-only">{__('Where')}</legend>
            {['facebook', 'instagram'].map((c) => (
              <label key={c} className="flex items-center gap-2">
                <input
                  type="checkbox"
                  checked={form.data.channels.includes(c)}
                  onChange={(e) =>
                    form.setData(
                      'channels',
                      e.target.checked
                        ? [...form.data.channels, c]
                        : form.data.channels.filter((x) => x !== c),
                    )
                  }
                />
                {c === 'facebook' ? 'Facebook' : 'Instagram'}
              </label>
            ))}
          </fieldset>
          {form.errors.channels && <p className="text-danger-11 text-sm">{form.errors.channels}</p>}
          <div className="flex gap-2">
            <Button type="submit" size="sm" loading={form.processing}>
              {__('Save')}
            </Button>
            <Button type="button" size="sm" variant="ghost" onClick={() => setEditing(false)}>
              {__('Cancel')}
            </Button>
          </div>
        </form>
      ) : (
        <div className="flex gap-3">
          {post.image_url && (
            <img
              src={post.image_url}
              alt=""
              className="h-20 w-20 shrink-0 rounded-md object-cover"
            />
          )}
          <div className="grid gap-1">
            <p className="whitespace-pre-line">{post.caption}</p>
            {!post.image_url && post.image_idea && (
              <p className="text-fg-muted text-sm">
                {__('Photo idea:')} {post.image_idea}
              </p>
            )}
            {Object.entries(post.results)
              .filter(([, r]) => r.error)
              .map(([c, r]) => (
                <p key={c} className="text-danger-11 text-sm">
                  {c === 'facebook' ? 'Facebook' : 'Instagram'}: {r.error}
                </p>
              ))}
          </div>
        </div>
      )}
      {!editing && !locked && (
        <div className="flex flex-wrap gap-2">
          <Button size="sm" variant="secondary" onClick={() => setEditing(true)}>
            {__('Change')}
          </Button>
          {post.kind === 'post' &&
            (post.status === 'approved' ? (
              <Button
                size="sm"
                variant="ghost"
                onClick={() =>
                  router.post(`${base()}/posts/${post.id}/unapprove`, {}, { preserveScroll: true })
                }
              >
                {__('Hold it back')}
              </Button>
            ) : (
              <Button
                size="sm"
                onClick={() =>
                  router.post(`${base()}/posts/${post.id}/approve`, {}, { preserveScroll: true })
                }
              >
                {post.status === 'failed' ? __('Try again') : __('Approve')}
              </Button>
            ))}
          <Button
            size="sm"
            variant="ghost"
            onClick={() => router.delete(`${base()}/posts/${post.id}`, { preserveScroll: true })}
          >
            {__('Delete')}
          </Button>
        </div>
      )}
    </li>
  );
}

/** Customers → Social media (Sprint 33). */
const STATUS_TONE: Record<Post['status'], string> = {
  draft: 'bg-sunken text-fg-muted',
  approved: 'bg-accent text-accent-fg',
  published: 'bg-success-3 text-success-12',
  failed: 'bg-danger-3 text-danger-12',
};

/** The month, Monday first: each day with its posts (tap one to open it below) and any occasion. */
function MonthGrid({
  month,
  posts,
  occasions,
}: {
  month: string;
  posts: Post[];
  occasions: Record<string, string>;
}) {
  const [y, m] = month.split('-').map(Number);
  const first = new Date(Date.UTC(y ?? 2026, (m ?? 1) - 1, 1));
  const days = new Date(Date.UTC(y ?? 2026, m ?? 1, 0)).getUTCDate();
  const lead = (first.getUTCDay() + 6) % 7;
  const cells = [
    ...Array.from({ length: lead }, () => null),
    ...Array.from({ length: days }, (_, i) => i + 1),
  ];
  const byDay = (d: number) =>
    posts.filter((p) => {
      const at = new Date(p.at);
      return at.getFullYear() === y && at.getMonth() + 1 === m && at.getDate() === d;
    });
  return (
    <div
      className="overflow-x-auto"
      tabIndex={0}
      role="region"
      aria-label={__('The month at a glance')}
    >
      <div className="grid min-w-[42rem] grid-cols-7 gap-1 text-xs">
        {['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map((d) => (
          <div key={d} className="text-fg-muted px-1 py-1 font-medium">
            {__(d)}
          </div>
        ))}
        {cells.map((d, i) =>
          d === null ? (
            <div key={`x${i}`} />
          ) : (
            <div
              key={d}
              className="border-border bg-surface grid min-h-20 content-start gap-1 rounded-md border p-1"
            >
              <span className="font-medium tabular-nums">{d}</span>
              {occasions[String(d)] && (
                <span className="text-accent-fg truncate">{occasions[String(d)]}</span>
              )}
              {byDay(d).map((p) => (
                <a
                  key={p.id}
                  href={`#post-${p.id}`}
                  className={`truncate rounded px-1 py-0.5 ${STATUS_TONE[p.status]}`}
                >
                  {new Date(p.at).toLocaleTimeString('en-ZA', {
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false,
                  })}{' '}
                  {p.kind === 'reel' ? __('Reel') : __('Post')}
                </a>
              ))}
            </div>
          ),
        )}
      </div>
    </div>
  );
}

export default function Calendar(props: Props) {
  const {
    month,
    monthLabel,
    connected,
    available,
    choosePages,
    plan,
    tones,
    occasions,
    photos,
    posts,
  } = props;
  const p = useForm(plan);
  const [planning, setPlanning] = useState(false);
  const drafts = posts.filter((x) => x.status === 'draft' && x.kind === 'post').length;
  return (
    <AppShell title={__('Social media')}>
      <Head title={__('Social media')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('Social media')}
          description={__(
            'Tell WURK AI your tone and goals; it plans a month of posts from your services, photos and South Africa’s calendar. You check and approve; approved posts go out on time.',
          )}
        />

        {choosePages.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Which Page is your business?')}</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-2">
              {choosePages.map((pg) => (
                <Button
                  key={pg.id}
                  variant="secondary"
                  className="w-fit"
                  onClick={() => router.post(`${base()}/choose`, { page: pg.id })}
                >
                  {pg.name}
                  {pg.instagram ? ` · @${pg.instagram}` : ''}
                </Button>
              ))}
            </CardContent>
          </Card>
        )}

        <Card>
          <CardHeader>
            <CardTitle>{__('Facebook and Instagram')}</CardTitle>
            <CardDescription>
              {connected
                ? [connected.page, connected.instagram ? `@${connected.instagram}` : null]
                    .filter(Boolean)
                    .join(' · ')
                : available
                  ? __(
                      'Connect your business’s Facebook Page (and the Instagram account linked to it). WURK never sees your Facebook password.',
                    )
                  : __(
                      'Posting to Facebook and Instagram is being switched on. You can plan and approve posts now — they go out once it’s ready.',
                    )}
            </CardDescription>
          </CardHeader>
          <CardContent>
            {connected ? (
              <Button
                variant="ghost"
                size="sm"
                onClick={() => router.delete(base(), { preserveScroll: true })}
              >
                {__('Disconnect')}
              </Button>
            ) : (
              available && (
                <Button asChild>
                  <a href={`${base()}/connect`}>{__('Connect Facebook')}</a>
                </Button>
              )
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>{__('Your voice and goals')}</CardTitle>
          </CardHeader>
          <CardContent>
            <form
              className="grid gap-4"
              onSubmit={(e) => {
                e.preventDefault();
                p.put(`${base()}/plan`, { preserveScroll: true });
              }}
            >
              <Field label={__('Tone')}>
                <select
                  className="border-border bg-bg h-9 w-60 rounded-md border px-2 text-sm"
                  value={p.data.tone}
                  onChange={(e) => p.setData('tone', e.target.value)}
                >
                  {Object.entries(tones).map(([k, label]) => (
                    <option key={k} value={k}>
                      {label}
                    </option>
                  ))}
                </select>
              </Field>
              <Field
                label={__('Goals this month (optional)')}
                hint={__(
                  'e.g. fill Tuesdays, launch our new nail menu, more matric dance bookings',
                )}
              >
                <Input
                  value={p.data.goals}
                  maxLength={300}
                  onChange={(e) => p.setData('goals', e.target.value)}
                />
              </Field>
              <Field label={__('Posts a week')}>
                <Input
                  type="number"
                  min={1}
                  max={7}
                  className="w-24"
                  value={p.data.per_week}
                  onChange={(e) => p.setData('per_week', Number(e.target.value))}
                />
              </Field>
              <label className="flex items-center gap-2 text-sm">
                <Switch
                  checked={p.data.auto_approve}
                  onCheckedChange={(v) => p.setData('auto_approve', v)}
                />
                {__('Approve planned posts for me (once you trust them)')}
              </label>
              <Button type="submit" variant="secondary" className="w-fit" loading={p.processing}>
                {__('Save')}
              </Button>
            </form>
          </CardContent>
        </Card>

        <div className="flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-2">
            <Button
              variant="ghost"
              size="icon"
              aria-label={__('Previous month')}
              onClick={() => router.get(base(), { month: shift(month, -1) })}
            >
              <ChevronLeft />
            </Button>
            <h2 className="text-lg font-semibold">{monthLabel}</h2>
            <Button
              variant="ghost"
              size="icon"
              aria-label={__('Next month')}
              onClick={() => router.get(base(), { month: shift(month, 1) })}
            >
              <ChevronRight />
            </Button>
          </div>
          <div className="flex flex-wrap gap-2">
            <Button
              loading={planning}
              onClick={() => {
                setPlanning(true);
                router.post(
                  `${base()}/plan-month`,
                  { month },
                  { preserveScroll: true, onFinish: () => setPlanning(false) },
                );
              }}
            >
              {posts.length === 0 ? __('Plan this month') : __('Plan again (keeps approved posts)')}
            </Button>
            {drafts > 0 && (
              <Button
                variant="secondary"
                onClick={() =>
                  router.post(`${base()}/approve-month`, { month }, { preserveScroll: true })
                }
              >
                {__('Approve all :n drafts', { n: drafts })}
              </Button>
            )}
          </div>
        </div>
        {/* 125.3: the month as a calendar — what goes out when, and the days worth posting about. */}
        <MonthGrid month={month} posts={posts} occasions={occasions} />
        {Object.keys(occasions).length > 0 && (
          <p className="text-fg-muted text-sm">
            {__('This month:')}{' '}
            {Object.entries(occasions)
              .map(([d, o]) => `${d} — ${o}`)
              .join(' · ')}
          </p>
        )}
        {posts.length === 0 ? (
          <EmptyState
            icon={CalendarDays}
            title={__('Nothing planned for :month', { month: monthLabel })}
            description={__('Plan the month and WURK AI fills it in. Uses WURK Credits.')}
          />
        ) : (
          <ul className="grid gap-3">
            {posts.map((post) => (
              <PostCard key={post.id} post={post} photos={photos} />
            ))}
          </ul>
        )}
      </div>
    </AppShell>
  );
}
