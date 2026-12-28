import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Card, CardContent } from '@/design-system/components/card';
import { AgentLayout } from '../../components/AgentLayout';
import { PostArt } from '../../components/PostArt';
import { type Design, postFile, type Size } from '../../lib/postArt';
import { __ } from '@/i18n';

type Tab =
  'agents' | 'business' | 'industry' | 'questions' | 'tips' | 'myths' | 'moments' | 'spotlight';

interface Post {
  id: string;
  key: string | null;
  title: string;
  audience: 'businesses' | 'agents';
  tab: Tab;
  group: string | null;
  industries: string[];
  caption: string;
  reply: string | null;
  link: string;
  image: string | null;
  design: Design | null;
  clicks: number;
  joined: number;
  share: { whatsapp: string; facebook: string; linkedin: string; x: string };
}

const TABS: [Tab, string][] = [
  ['agents', 'Agents'],
  ['business', 'For every business'],
  ['industry', 'By industry'],
  ['questions', 'Questions & polls'],
  ['tips', 'Free tips'],
  ['myths', 'Myth vs fact'],
  ['moments', 'Moments & seasons'],
  ['spotlight', 'Local spotlight'],
];

const ABOUT: Record<Tab, string> = {
  agents:
    'Hooks that show how agents help local businesses — they invite people to join your team.',
  business: 'Posts any business owner relates to. They bring businesses to WURK through your link.',
  industry: 'Posts for one kind of business. Pick a group or search for a trade.',
  questions:
    'Polls and questions people love to answer — every reply shows your post to more people.',
  tips: 'Free, useful tips owners save and share. You become the person who knows.',
  myths: 'Bust the myths that stop owners getting online.',
  moments: 'Paydays, holidays and seasons — share them when the moment comes.',
  spotlight:
    'Celebrate businesses that just went live. Only businesses whose owners said yes appear here.',
};

/**
 * Share (Sprint 132 marketing kit; 134b the post library): the agent's links and QR code, then ready-made posts in
 * eight tabs. Every picture is drawn with the agent's own link on it, every caption has their link in it, and each post
 * shows the reply it asks for and how many clicks and sign-ups it brought.
 */
export default function AgentKit({
  link,
  code,
  message,
  whatsapp,
  recruit,
  invite,
  inviteWhatsapp,
  posts,
  clicks,
  status,
  groups,
  words,
  mine,
}: {
  link: string;
  code: string;
  message: string;
  whatsapp: string;
  recruit: string;
  invite: string;
  inviteWhatsapp: string;
  posts: Post[];
  clicks: number;
  status: 'active' | 'suspended' | 'pending';
  groups: { key: string; label: string }[];
  words: Record<string, string>;
  mine: { id: string; name: string; allowed: boolean }[];
  site: string;
}) {
  const wanted =
    typeof window === 'undefined' ? null : new URLSearchParams(window.location.search).get('post');
  const first = posts.find((p) => p.id === wanted)?.tab ?? 'agents';
  const [tab, setTab] = useState<Tab>(first);
  const [group, setGroup] = useState<string>('');
  const [query, setQuery] = useState('');
  const [size, setSize] = useState<Size>('square');
  const [copied, setCopied] = useState<string>('');

  const copy = async (text: string, what: string) => {
    try {
      await navigator.clipboard.writeText(text);
      setCopied(what);
    } catch {
      setCopied('');
    }
  };

  useEffect(() => {
    if (wanted) document.getElementById(`post-${wanted}`)?.scrollIntoView({ block: 'center' });
  }, [wanted]);

  const counts = useMemo(() => {
    const c: Record<string, number> = {};
    for (const p of posts) c[p.tab] = (c[p.tab] ?? 0) + 1;
    return c;
  }, [posts]);

  const q = query.trim().toLowerCase();
  const shown = posts.filter((p) => {
    if (p.tab !== tab) return false;
    if (tab === 'industry' && group && p.group !== group) return false;
    if (!q) return true;
    const hay = [
      p.title,
      p.caption,
      groups.find((g) => g.key === p.group)?.label ?? '',
      ...p.industries.map((i) => words[i] ?? ''),
    ]
      .join(' ')
      .toLowerCase();
    return q.split(/\s+/).every((w) => hay.includes(w));
  });

  return (
    <AgentLayout title={__('Share')}>
      {status === 'pending' && (
        <p role="status" className="bg-warning-3 text-warning-12 rounded-lg p-3 text-sm">
          {__('Your links start working once WURK approves you — usually within one working day.')}
        </p>
      )}
      <div className="grid gap-4 md:grid-cols-2">
        <Card>
          <CardContent className="grid gap-3 pt-6 text-sm">
            <p className="font-medium">{__('Your link for businesses')}</p>
            <p>
              {__('Code')} <span className="font-mono">{code}</span> ·{' '}
              <span className="font-mono break-all">{link}</span>
            </p>
            <p className="bg-surface rounded-md p-3">{message}</p>
            <div className="flex flex-wrap gap-2">
              <Button size="sm" asChild>
                <a href={whatsapp} target="_blank" rel="noopener noreferrer">
                  {__('Share on WhatsApp')}
                </a>
              </Button>
              <Button size="sm" variant="secondary" onClick={() => copy(link, 'Link copied.')}>
                {__('Copy link')}
              </Button>
              <Button
                size="sm"
                variant="secondary"
                onClick={() => copy(message, 'Message copied.')}
              >
                {__('Copy message')}
              </Button>
              <Button size="sm" variant="secondary" asChild>
                <a href="/agent/qr.svg" download>
                  {__('Download QR code')}
                </a>
              </Button>
            </div>
          </CardContent>
        </Card>
        <Card>
          <CardContent className="grid gap-3 pt-6 text-sm">
            <p className="font-medium">{__('Your link to grow your team')}</p>
            <p className="font-mono break-all">{recruit}</p>
            <p className="bg-surface rounded-md p-3">{invite}</p>
            <div className="flex flex-wrap gap-2">
              <Button size="sm" asChild>
                <a href={inviteWhatsapp} target="_blank" rel="noopener noreferrer">
                  {__('Invite on WhatsApp')}
                </a>
              </Button>
              <Button
                size="sm"
                variant="secondary"
                onClick={() => copy(recruit, 'Join link copied.')}
              >
                {__('Copy join link')}
              </Button>
            </div>
            <p className="text-fg-muted">
              {__(
                'Everyone who joins with it goes into your team. You earn when the businesses they bring pay for WURK.',
              )}
            </p>
          </CardContent>
        </Card>
      </div>

      <section aria-labelledby="posts-heading" className="grid gap-4">
        <div className="flex flex-wrap items-end justify-between gap-3">
          <div>
            <h2 id="posts-heading" className="text-lg font-semibold">
              {__('Posts to share')}
            </h2>
            <p className="text-fg-muted text-sm">
              {__('Your link is on every picture and in every caption.')}{' '}
              {clicks === 1
                ? __('1 click on your links in the last 30 days.')
                : __(':n clicks on your links in the last 30 days.', { n: clicks })}
            </p>
          </div>
          <div
            role="radiogroup"
            aria-label={__('Picture size')}
            className="bg-sunken flex rounded-lg p-1 text-sm"
          >
            {(
              [
                ['square', __('Feed (square)')],
                ['tall', __('Status & Stories')],
              ] as const
            ).map(([key, label]) => (
              <button
                key={key}
                type="button"
                role="radio"
                aria-checked={size === key}
                onClick={() => setSize(key)}
                className={`min-h-10 rounded-md px-3 font-medium ${size === key ? 'bg-surface shadow-sm' : 'text-fg-muted'}`}
              >
                {label}
              </button>
            ))}
          </div>
        </div>

        <div
          role="tablist"
          aria-label={__('Post categories')}
          className="-mx-1 flex gap-1 overflow-x-auto px-1 pb-1"
        >
          {TABS.map(([key, label]) => (
            <button
              key={key}
              type="button"
              role="tab"
              aria-selected={tab === key}
              onClick={() => {
                setTab(key);
                setGroup('');
              }}
              className={`inline-flex min-h-10 shrink-0 items-center gap-2 rounded-full border px-4 text-sm font-medium whitespace-nowrap ${tab === key ? 'border-primary bg-primary text-primary-fg' : 'border-border text-fg-muted hover:text-fg'}`}
            >
              {__(label)}
              <span
                className={`rounded-full px-1.5 text-xs ${tab === key ? 'bg-primary-fg text-primary' : 'bg-neutral-4'}`}
              >
                {counts[key] ?? 0}
              </span>
            </button>
          ))}
        </div>
        <p className="text-fg-muted text-sm">{__(ABOUT[tab])}</p>

        {tab !== 'spotlight' && (
          <div className="grid gap-3">
            <label className="relative block max-w-md">
              <span className="sr-only">{__('Search posts')}</span>
              <Search
                aria-hidden
                className="text-fg-muted absolute top-1/2 left-3 size-4 -translate-y-1/2"
              />
              <input
                type="search"
                value={query}
                onChange={(e) => setQuery(e.target.value)}
                placeholder={
                  tab === 'industry'
                    ? __('Search a trade — braids, tyres, solar, tutor…')
                    : __('Search posts')
                }
                className="border-border bg-bg h-11 w-full rounded-lg border pr-3 pl-9 text-sm"
              />
            </label>
            {tab === 'industry' && (
              <div
                role="group"
                aria-label={__('Industry groups')}
                tabIndex={0}
                className="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 sm:flex-wrap"
              >
                {[{ key: '', label: __('All industries') }, ...groups].map((g) => (
                  <button
                    key={g.key || 'all'}
                    type="button"
                    aria-pressed={group === g.key}
                    onClick={() => setGroup(g.key)}
                    className={`min-h-9 shrink-0 rounded-full border px-3 text-sm whitespace-nowrap ${group === g.key ? 'border-brand-9 bg-brand-3 text-fg font-medium' : 'border-border text-fg-muted'}`}
                  >
                    {__(g.label)}
                  </button>
                ))}
              </div>
            )}
          </div>
        )}

        {tab === 'spotlight' && mine.length > 0 && (
          <Card>
            <CardContent className="grid gap-3 pt-6 text-sm">
              <p className="font-medium">{__('Your business in Local spotlight')}</p>
              <p className="text-fg-muted">
                {__(
                  'Say yes and agents can celebrate your business with a ready-made post that links to your website. You can say no again any time.',
                )}
              </p>
              <ul className="grid gap-2">
                {mine.map((b) => (
                  <li key={b.id} className="flex flex-wrap items-center justify-between gap-2">
                    <span className="font-medium">{b.name}</span>
                    <label className="inline-flex min-h-10 items-center gap-2">
                      <input
                        type="checkbox"
                        className="size-5"
                        checked={b.allowed}
                        onChange={(e) =>
                          router.post(
                            '/agent/spotlight',
                            { tenant: b.id, allowed: e.target.checked },
                            { preserveScroll: true },
                          )
                        }
                      />
                      {__('Show my business')}
                    </label>
                  </li>
                ))}
              </ul>
            </CardContent>
          </Card>
        )}

        {shown.length === 0 ? (
          <p className="text-fg-muted text-sm">
            {tab === 'spotlight'
              ? __(
                  'No businesses here yet. When a business you brought goes live and its owner says yes, it appears here.',
                )
              : q || group
                ? __('No posts match. Try another word or group.')
                : __('WURK hasn’t added posts here yet. Use your message above in the meantime.')}
          </p>
        ) : (
          <ul
            className={`grid gap-4 ${size === 'tall' ? 'grid-cols-2 lg:grid-cols-3 xl:grid-cols-4' : 'sm:grid-cols-2 xl:grid-cols-3'}`}
          >
            {shown.map((p) => (
              <PostCard key={p.id} p={p} size={size} highlight={p.id === wanted} onCopy={copy} />
            ))}
          </ul>
        )}
      </section>
      <p role="status" className="text-sm">
        {copied}
      </p>
    </AgentLayout>
  );
}

function PostCard({
  p,
  size,
  highlight,
  onCopy,
}: {
  p: Post;
  size: Size;
  highlight: boolean;
  onCopy: (text: string, what: string) => void;
}) {
  const [open, setOpen] = useState(false);
  const [busy, setBusy] = useState(false);
  const canShareFiles =
    typeof navigator !== 'undefined' && typeof navigator.canShare === 'function';
  const name = `wurk-${p.key ?? p.id}`;

  const save = async () => {
    if (!p.design) return;
    setBusy(true);
    const file = await postFile(p.design, p.link, size, name);
    setBusy(false);
    if (!file) return;
    const url = URL.createObjectURL(file);
    const a = document.createElement('a');
    a.href = url;
    a.download = file.name;
    a.click();
    setTimeout(() => URL.revokeObjectURL(url), 2000);
  };

  // Phones: share the picture and words straight to Instagram, WhatsApp status, TikTok…
  const shareFile = async () => {
    if (!p.design) return;
    setBusy(true);
    const file = await postFile(p.design, p.link, size, name);
    setBusy(false);
    if (!file || !navigator.canShare?.({ files: [file] })) {
      void save();
      return;
    }
    onCopy(p.caption, __('Words copied — paste them as your caption.'));
    try {
      await navigator.share({ files: [file], text: p.caption });
    } catch {
      /* they closed the share sheet */
    }
  };

  return (
    <li id={`post-${p.id}`}>
      <Card className={`h-full overflow-hidden ${highlight ? 'ring-brand-9 ring-2' : ''}`}>
        {p.design ? (
          <PostArt design={p.design} link={p.link} size={size} />
        ) : (
          p.image && (
            <img
              src={p.image}
              alt=""
              loading="lazy"
              className="aspect-square w-full object-cover"
            />
          )
        )}
        <CardContent className="grid gap-3 pt-4 text-sm">
          <div className="flex flex-wrap items-center gap-2">
            {p.reply && <Badge tone="info">💬 {p.reply}</Badge>}
            <Badge tone="neutral">
              {p.clicks === 1 ? __('1 click') : __(':n clicks', { n: p.clicks })}
            </Badge>
            {p.joined > 0 && (
              <Badge tone="success">
                {p.joined === 1 ? __('1 joined') : __(':n joined', { n: p.joined })}
              </Badge>
            )}
          </div>
          <h3 className="sr-only">{p.title}</h3>
          <p className={`text-fg-muted whitespace-pre-line ${open ? '' : 'line-clamp-3'}`}>
            {p.caption}
          </p>
          <button
            type="button"
            className="text-fg-muted justify-self-start text-xs underline"
            onClick={() => setOpen((v) => !v)}
          >
            {open ? __('Show less') : __('Show all the words')}
          </button>
          <div className="flex flex-wrap gap-2" aria-label={`${__('Share')}: ${p.title}`}>
            <Button size="sm" asChild>
              <a href={p.share.whatsapp} target="_blank" rel="noopener noreferrer">
                WhatsApp
              </a>
            </Button>
            <Button size="sm" variant="secondary" asChild>
              <a href={p.share.facebook} target="_blank" rel="noopener noreferrer">
                Facebook
              </a>
            </Button>
            <Button size="sm" variant="secondary" asChild>
              <a href={p.share.linkedin} target="_blank" rel="noopener noreferrer">
                LinkedIn
              </a>
            </Button>
            <Button size="sm" variant="secondary" asChild>
              <a href={p.share.x} target="_blank" rel="noopener noreferrer">
                X
              </a>
            </Button>
          </div>
          <div className="flex flex-wrap gap-2">
            <Button
              size="sm"
              variant="ghost"
              onClick={() => onCopy(p.caption, `Words copied for “${p.title}”.`)}
            >
              {__('Copy words')}
            </Button>
            {p.design ? (
              <>
                <Button size="sm" variant="ghost" onClick={save} loading={busy}>
                  {size === 'tall' ? __('Save picture (status)') : __('Save picture')}
                </Button>
                {canShareFiles && (
                  <Button size="sm" variant="ghost" onClick={shareFile} disabled={busy}>
                    {__('Share picture (Instagram, status)')}
                  </Button>
                )}
              </>
            ) : (
              p.image && (
                <Button size="sm" variant="ghost" asChild>
                  <a href={p.image} download>
                    {__('Save picture (for Instagram)')}
                  </a>
                </Button>
              )
            )}
          </div>
        </CardContent>
      </Card>
    </li>
  );
}
