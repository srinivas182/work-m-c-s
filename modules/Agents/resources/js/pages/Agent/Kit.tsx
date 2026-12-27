import { useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Card, CardContent } from '@/design-system/components/card';
import { AgentLayout } from '../../components/AgentLayout';
import { __ } from '@/i18n';

interface Post {
  id: string;
  title: string;
  audience: 'businesses' | 'agents';
  caption: string;
  link: string;
  image: string | null;
  clicks: number;
  share: { whatsapp: string; facebook: string; linkedin: string; x: string };
}

/**
 * The agent's marketing kit: their link and QR code, their join link for growing a team, and (Sprint 132) ready-made
 * posts — tap to share on WhatsApp, Facebook, LinkedIn or X with their own link in it, or save the picture and copy the
 * words for Instagram. Each post shows how many clicks it brought in the last 30 days.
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
}) {
  const [copied, setCopied] = useState<string>('');
  const [audience, setAudience] = useState<'businesses' | 'agents'>('businesses');
  const copy = async (text: string, what: string) => {
    try {
      await navigator.clipboard.writeText(text);
      setCopied(what);
    } catch {
      setCopied('');
    }
  };
  const shown = posts.filter((p) => p.audience === audience);
  return (
    <AgentLayout title={__('Marketing kit')}>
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
              {__('Your link is already in every post.')}{' '}
              {clicks === 1
                ? __('1 click on your links in the last 30 days.')
                : __(':n clicks on your links in the last 30 days.', { n: clicks })}
            </p>
          </div>
          <div
            role="radiogroup"
            aria-label={__('Posts for')}
            className="bg-sunken flex rounded-lg p-1 text-sm"
          >
            {(
              [
                ['businesses', __('Find businesses')],
                ['agents', __('Grow your team')],
              ] as const
            ).map(([key, label]) => (
              <button
                key={key}
                type="button"
                role="radio"
                aria-checked={audience === key}
                onClick={() => setAudience(key)}
                className={`min-h-10 rounded-md px-3 font-medium ${audience === key ? 'bg-surface shadow-sm' : 'text-fg-muted'}`}
              >
                {label}
              </button>
            ))}
          </div>
        </div>
        {shown.length === 0 ? (
          <p className="text-fg-muted text-sm">
            {__('WURK hasn’t added posts here yet. Use your message above in the meantime.')}
          </p>
        ) : (
          <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            {shown.map((p) => (
              <li key={p.id}>
                <Card className="h-full overflow-hidden">
                  {p.image && (
                    <img
                      src={p.image}
                      alt=""
                      loading="lazy"
                      className="aspect-square w-full object-cover"
                    />
                  )}
                  <CardContent className="grid gap-3 pt-4 text-sm">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <h3 className="font-semibold">{p.title}</h3>
                      <Badge tone="neutral">
                        {p.clicks === 1 ? __('1 click') : __(':n clicks', { n: p.clicks })}
                      </Badge>
                    </div>
                    <p className="text-fg-muted line-clamp-4 whitespace-pre-line">{p.caption}</p>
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
                        onClick={() => copy(p.caption, `Words copied for “${p.title}”.`)}
                      >
                        {__('Copy words')}
                      </Button>
                      {p.image && (
                        <Button size="sm" variant="ghost" asChild>
                          <a href={p.image} download>
                            {__('Save picture (for Instagram)')}
                          </a>
                        </Button>
                      )}
                    </div>
                  </CardContent>
                </Card>
              </li>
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
