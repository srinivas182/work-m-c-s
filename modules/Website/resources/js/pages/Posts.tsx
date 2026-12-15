import { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Newspaper } from 'lucide-react';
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
import { Input } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { SpeakButton } from '@/components/SpeakButton';
import { __ } from '@/i18n';

interface Props {
  posts: {
    id: string;
    title: string;
    slug: string;
    published: boolean;
    date: string | null;
    /** Sprint 81: goes live by itself then. */
    scheduled_at?: string | null;
  }[];
  settings: { weekly: boolean; auto_publish: boolean };
  ideas: string[];
  ideasError: string | null;
  /** Posts written by WURK AI are in the package (Sprint 67: Grow and Pro). */
  aiIncluded?: boolean;
}

const base = () => '/' + window.location.pathname.split('/')[1] + '/website';

/** Website → Blog posts (Sprint 32). */
export default function Posts({ posts, settings, ideas, ideasError, aiIncluded = true }: Props) {
  const write = useForm({ topic: '', notes: '' });
  const [spoken, setSpoken] = useState<string | null>(null);
  const s = useForm(settings);
  return (
    <AppShell title={__('Blog posts')}>
      <Head title={__('Blog posts')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('Blog posts')}
          description={__(
            'Helpful posts bring people to your website from Google and give customers a reason to come back. WURK AI writes a draft from what you sell; you check it, change anything and publish. Add a “Latest posts” section to any page to show them.',
          )}
        />
        {aiIncluded ? (
          <>
            <Card>
              <CardHeader>
                <CardTitle>{__('Write a post')}</CardTitle>
                <CardDescription>
                  {__('Uses WURK Credits. Nothing is published until you say so.')}
                </CardDescription>
              </CardHeader>
              <CardContent className="grid gap-3">
                <form
                  className="grid gap-3"
                  onSubmit={(e) => {
                    e.preventDefault();
                    write.post(`${base()}/posts`);
                  }}
                >
                  <Field label={__('What should it be about?')} error={write.errors.topic}>
                    <Input
                      value={write.data.topic}
                      placeholder={__('e.g. How to make your braids last longer')}
                      onChange={(e) => write.setData('topic', e.target.value)}
                    />
                  </Field>
                  {/* Sprint 121.4: say it in your own words — a voice note becomes the post's facts and voice. */}
                  <Field
                    label={__('In your own words (optional)')}
                    hint={__(
                      'Tap “Speak it” and talk for a minute: tips, prices, what customers ask. WURK turns it into a post that sounds like you.',
                    )}
                    error={(write.errors as Record<string, string | undefined>).notes}
                  >
                    <textarea
                      className="border-border bg-bg min-h-24 w-full rounded-md border p-3 text-sm"
                      maxLength={3000}
                      value={write.data.notes}
                      onChange={(e) => write.setData('notes', e.target.value)}
                    />
                  </Field>
                  <div>
                    <SpeakButton
                      label="Speak it"
                      onText={(text) => {
                        const notes =
                          `${write.data.notes}${write.data.notes ? ' ' : ''}${text}`.slice(0, 3000);
                        write.setData((d) => ({
                          ...d,
                          notes,
                          topic: d.topic || text.slice(0, 200),
                        }));
                      }}
                      onError={setSpoken}
                    />
                  </div>
                  <div className="flex flex-wrap gap-2">
                    <Button type="submit" loading={write.processing}>
                      {__('Write it')}
                    </Button>
                    {/* Sprint 81: say what it's about instead of typing. */}
                    <SpeakButton
                      label="Say what it’s about"
                      onText={(text) => write.setData('topic', text.slice(0, 200))}
                      onError={setSpoken}
                    />
                    <Button
                      type="button"
                      variant="secondary"
                      onClick={() =>
                        router.get(`${base()}/posts`, { ideas: 1 }, { preserveScroll: true })
                      }
                    >
                      {__('Suggest ideas')}
                    </Button>
                  </div>
                </form>
                {ideasError && <p className="text-warning-11 text-sm">{ideasError}</p>}
                {spoken && (
                  <p role="alert" className="text-warning-11 text-sm">
                    {spoken}
                  </p>
                )}
                {ideas.length > 0 && (
                  <ul className="grid gap-1 text-sm">
                    {ideas.map((idea) => (
                      <li key={idea}>
                        <button
                          type="button"
                          className="text-link text-left underline"
                          onClick={() => write.setData('topic', idea)}
                        >
                          {idea}
                        </button>
                      </li>
                    ))}
                  </ul>
                )}
              </CardContent>
            </Card>
            <Card>
              <CardHeader>
                <CardTitle>{__('A new post every week')}</CardTitle>
                <CardDescription>
                  {__(
                    'Every Monday WURK AI writes the next post for you to check. Once you trust them, let them publish themselves.',
                  )}
                </CardDescription>
              </CardHeader>
              <CardContent>
                <form
                  className="grid gap-3"
                  onSubmit={(e) => {
                    e.preventDefault();
                    s.put(`${base()}/posts/settings`, { preserveScroll: true });
                  }}
                >
                  <label className="flex items-center gap-2 text-sm">
                    <Switch
                      checked={s.data.weekly}
                      onCheckedChange={(v) => s.setData('weekly', v)}
                    />
                    {__('Write a post for me every week')}
                  </label>
                  <label className="flex items-center gap-2 text-sm">
                    <Switch
                      checked={s.data.auto_publish}
                      disabled={!s.data.weekly}
                      onCheckedChange={(v) => s.setData('auto_publish', v)}
                    />
                    {__('Publish them without asking me')}
                  </label>
                  <Button
                    type="submit"
                    variant="secondary"
                    className="w-fit"
                    loading={s.processing}
                  >
                    {__('Save')}
                  </Button>
                </form>
              </CardContent>
            </Card>
          </>
        ) : (
          <Card>
            <CardHeader>
              <CardTitle>{__('Posts written for you')}</CardTitle>
              <CardDescription>
                {__(
                  'With Grow or Pro, WURK AI writes a post from what you sell every week — you check it and publish. Fresh posts bring people to your website from Google.',
                )}
              </CardDescription>
            </CardHeader>
            <CardContent>
              <Button asChild variant="secondary" className="w-fit">
                <a href={`${base()}/settings/billing`}>{__('See packages')}</a>
              </Button>
            </CardContent>
          </Card>
        )}
        {posts.length === 0 ? (
          <EmptyState
            icon={Newspaper}
            title={__('No posts yet')}
            description={__('Your first post is one click away.')}
          />
        ) : (
          <ul className="grid gap-2">
            {posts.map((p) => (
              <li
                key={p.id}
                className="border-border flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3"
              >
                <span>
                  <a className="font-medium hover:underline" href={`${base()}/easy/${p.id}`}>
                    {p.title}
                  </a>
                  <span className="text-fg-muted block text-xs">/{p.slug}</span>
                </span>
                <Badge tone={p.published ? 'success' : p.scheduled_at ? 'info' : 'warning'}>
                  {p.published
                    ? __('Published')
                    : p.scheduled_at
                      ? __('Goes live :when', {
                          when: new Date(p.scheduled_at).toLocaleString(undefined, {
                            day: 'numeric',
                            month: 'short',
                            hour: '2-digit',
                            minute: '2-digit',
                          }),
                        })
                      : __('Draft — check and publish')}
                </Badge>
              </li>
            ))}
          </ul>
        )}
      </div>
    </AppShell>
  );
}
