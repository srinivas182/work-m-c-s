import { Head, router, useForm } from '@inertiajs/react';
import { ImageIcon } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input, Textarea } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Post {
  id: string;
  title: string;
  caption: string;
  audience: 'businesses' | 'agents';
  published: boolean;
  image: string | null;
  clicks: number;
}

/** Admin → Agent posts (Sprint 132): ready-made posts every agent can share with their own link in them. */
export default function Posts({ posts }: { posts: Post[] }) {
  const add = useForm<{
    title: string;
    caption: string;
    audience: 'businesses' | 'agents';
    published: boolean;
    image: File | null;
  }>({
    title: '',
    caption: '',
    audience: 'businesses',
    published: true,
    image: null,
  });
  return (
    <AppShell title={__('Agent posts')}>
      <Head title={__('Agent posts')} />
      <div className="grid max-w-5xl gap-6">
        <PageHeader
          title={__('Agent posts')}
          description={__(
            'Ready-made posts agents share in one tap on WhatsApp, Facebook, LinkedIn or X. Write {link} where the agent’s own link should go (or leave it out and it’s added at the end). Use WURK’s own pictures — no other brands’ logos.',
          )}
        />
        <Card>
          <CardHeader>
            <CardTitle>{__('Add a post')}</CardTitle>
          </CardHeader>
          <CardContent>
            <form
              aria-label={__('Add a post')}
              className="grid gap-4 sm:grid-cols-2"
              onSubmit={(e) => {
                e.preventDefault();
                add.post('/agents/posts', {
                  preserveScroll: true,
                  forceFormData: true,
                  onSuccess: () => add.reset(),
                });
              }}
            >
              <Field label={__('Title (agents see it)')} error={add.errors.title} required>
                <Input
                  value={add.data.title}
                  onChange={(e) => add.setData('title', e.target.value)}
                />
              </Field>
              <Field label={__('For')} error={add.errors.audience}>
                <select
                  className="border-border bg-bg h-10 w-full rounded-md border px-3"
                  value={add.data.audience}
                  onChange={(e) => add.setData('audience', e.target.value as Post['audience'])}
                >
                  <option value="businesses">{__('Finding businesses (links to WURK)')}</option>
                  <option value="agents">{__('Growing a team (links to joining)')}</option>
                </select>
              </Field>
              <div className="sm:col-span-2">
                <Field
                  label={__('Words')}
                  hint={__('Write {link} where their link goes.')}
                  error={add.errors.caption}
                  required
                >
                  <Textarea
                    rows={4}
                    value={add.data.caption}
                    onChange={(e) => add.setData('caption', e.target.value)}
                  />
                </Field>
              </div>
              <Field
                label={__('Picture (square, at least 600 × 600)')}
                error={add.errors.image}
                required
              >
                <input
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  className="text-sm"
                  onChange={(e) => add.setData('image', e.target.files?.[0] ?? null)}
                />
              </Field>
              <label className="flex items-center gap-2 self-end text-sm">
                <input
                  type="checkbox"
                  className="size-4"
                  checked={add.data.published}
                  onChange={(e) => add.setData('published', e.target.checked)}
                />
                {__('Agents can share it now')}
              </label>
              <Button type="submit" className="justify-self-start" loading={add.processing}>
                {__('Add post')}
              </Button>
            </form>
          </CardContent>
        </Card>
        {posts.length === 0 ? (
          <EmptyState
            icon={ImageIcon}
            title={__('No posts yet')}
            description={__('Posts you add appear in every agent’s marketing kit.')}
          />
        ) : (
          <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {posts.map((p) => (
              <PostCard key={p.id} p={p} />
            ))}
          </ul>
        )}
      </div>
    </AppShell>
  );
}

function PostCard({ p }: { p: Post }) {
  const [editing, setEditing] = useState(false);
  const form = useForm({
    title: p.title,
    caption: p.caption,
    audience: p.audience,
    published: p.published,
  });
  return (
    <li>
      <Card className="h-full overflow-hidden">
        {p.image && <img src={p.image} alt="" className="aspect-square w-full object-cover" />}
        <CardContent className="grid gap-2 pt-4 text-sm">
          <div className="flex flex-wrap items-center gap-2">
            <h2 className="font-semibold">{p.title}</h2>
            <Badge tone={p.published ? 'success' : 'neutral'}>
              {p.published ? __('Live') : __('Draft')}
            </Badge>
            <Badge tone="neutral">{p.audience === 'agents' ? __('Team') : __('Businesses')}</Badge>
          </div>
          <p className="text-fg-muted">
            {p.clicks === 1
              ? __('1 click in 30 days')
              : __(':n clicks in 30 days', { n: p.clicks })}
          </p>
          {editing ? (
            <form
              aria-label={`${__('Change')} ${p.title}`}
              className="grid gap-2"
              onSubmit={(e) => {
                e.preventDefault();
                form.post(`/agents/posts/${p.id}`, {
                  preserveScroll: true,
                  onSuccess: () => setEditing(false),
                });
              }}
            >
              <Field label={__('Title')} error={form.errors.title}>
                <Input
                  value={form.data.title}
                  onChange={(e) => form.setData('title', e.target.value)}
                />
              </Field>
              <Field label={__('Words')} error={form.errors.caption}>
                <Textarea
                  rows={4}
                  value={form.data.caption}
                  onChange={(e) => form.setData('caption', e.target.value)}
                />
              </Field>
              <label className="flex items-center gap-2">
                <input
                  type="checkbox"
                  className="size-4"
                  checked={form.data.published}
                  onChange={(e) => form.setData('published', e.target.checked)}
                />
                {__('Live')}
              </label>
              <Button
                size="sm"
                type="submit"
                className="justify-self-start"
                loading={form.processing}
              >
                {__('Save')}
              </Button>
            </form>
          ) : (
            <p className="line-clamp-3 whitespace-pre-line">{p.caption}</p>
          )}
          <div className="flex flex-wrap gap-2">
            <Button size="sm" variant="ghost" onClick={() => setEditing((v) => !v)}>
              {editing ? __('Cancel') : `${__('Edit')}: ${p.title}`}
            </Button>
            <Button
              size="sm"
              variant="ghost"
              onClick={() => router.delete(`/agents/posts/${p.id}`, { preserveScroll: true })}
            >
              {`${__('Delete')}: ${p.title}`}
            </Button>
          </div>
        </CardContent>
      </Card>
    </li>
  );
}
