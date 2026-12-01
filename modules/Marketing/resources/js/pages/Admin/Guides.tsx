import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { ArticleBody, articleBlocks } from '@/components/ArticleBody';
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
import { PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input, Textarea } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Guide {
  id: string;
  title: string;
  description: string;
  slug: string;
  status: 'draft' | 'published' | 'rejected';
  industry: string | null;
  topic: string;
  body: string;
  faq: { q: string; a: string }[];
  source: string;
  created_at: string | null;
  published_at: string | null;
}

interface Props {
  guides: Guide[];
  settings: { daily: number; auto_publish: boolean };
  next: { topic: string; industry: string }[];
  industries: { slug: string; name: string }[];
  publicBase: string;
}

const TONE = { draft: 'warning', published: 'success', rejected: 'neutral' } as const;

function GuideEditor({ guide, publicBase }: { guide: Guide; publicBase: string }) {
  const [open, setOpen] = useState(guide.status === 'draft');
  const [preview, setPreview] = useState(false);
  const form = useForm({
    title: guide.title,
    description: guide.description,
    body: guide.body,
    faq: guide.faq,
  });
  return (
    <Card>
      <CardHeader>
        <div className="flex flex-wrap items-center justify-between gap-2">
          <CardTitle className="text-base">{guide.title}</CardTitle>
          <Badge tone={TONE[guide.status]}>
            {guide.status === 'draft'
              ? __('Waiting for you')
              : guide.status === 'published'
                ? __('Published')
                : __('Rejected')}
          </Badge>
        </div>
        <CardDescription>
          {guide.topic}
          {guide.status === 'published' && (
            <>
              {' · '}
              <a
                className="text-link underline"
                href={publicBase + guide.slug}
                target="_blank"
                rel="noreferrer"
              >
                {__('See it live')}
              </a>
            </>
          )}
        </CardDescription>
      </CardHeader>
      <CardContent className="grid gap-4">
        {!open ? (
          <Button variant="ghost" size="sm" className="w-fit" onClick={() => setOpen(true)}>
            {__('Open')}
          </Button>
        ) : (
          <form
            className="grid gap-4"
            onSubmit={(e) => {
              e.preventDefault();
              form.put(`/guides/${guide.id}`, { preserveScroll: true });
            }}
          >
            <Field label={__('Title')} error={form.errors.title}>
              <Input
                value={form.data.title}
                maxLength={120}
                onChange={(e) => form.setData('title', e.target.value)}
              />
            </Field>
            <Field label={__('Search description')} error={form.errors.description}>
              <Input
                value={form.data.description}
                maxLength={170}
                onChange={(e) => form.setData('description', e.target.value)}
              />
            </Field>
            <div className="flex gap-2">
              <Button
                type="button"
                size="sm"
                variant={preview ? 'ghost' : 'secondary'}
                onClick={() => setPreview(false)}
              >
                {__('Edit')}
              </Button>
              <Button
                type="button"
                size="sm"
                variant={preview ? 'secondary' : 'ghost'}
                onClick={() => setPreview(true)}
              >
                {__('Preview')}
              </Button>
            </div>
            {preview ? (
              <div className="border-border rounded-lg border p-4">
                <ArticleBody
                  blocks={articleBlocks(form.data.body)}
                  headingClass="mt-6 text-lg font-bold"
                />
              </div>
            ) : (
              <Field
                label={__('Guide')}
                hint={__('“## ” starts a heading, a blank line a paragraph, “- ” a list item.')}
                error={form.errors.body}
              >
                <Textarea
                  rows={18}
                  value={form.data.body}
                  onChange={(e) => form.setData('body', e.target.value)}
                />
              </Field>
            )}
            {form.data.faq.map((f, i) => (
              <div key={i} className="grid gap-2 sm:grid-cols-2">
                <Input
                  aria-label={__('Question :n', { n: i + 1 })}
                  value={f.q}
                  onChange={(e) =>
                    form.setData(
                      'faq',
                      form.data.faq.map((x, j) => (j === i ? { ...x, q: e.target.value } : x)),
                    )
                  }
                />
                <Input
                  aria-label={__('Answer :n', { n: i + 1 })}
                  value={f.a}
                  onChange={(e) =>
                    form.setData(
                      'faq',
                      form.data.faq.map((x, j) => (j === i ? { ...x, a: e.target.value } : x)),
                    )
                  }
                />
              </div>
            ))}
            <div className="flex flex-wrap gap-2">
              <Button type="submit" variant="secondary" loading={form.processing}>
                {__('Save changes')}
              </Button>
              {guide.status !== 'published' && (
                <Button
                  type="button"
                  onClick={() =>
                    router.post(`/guides/${guide.id}/publish`, {}, { preserveScroll: true })
                  }
                >
                  {__('Publish')}
                </Button>
              )}
              {guide.status === 'draft' && (
                <Button
                  type="button"
                  variant="ghost"
                  onClick={() =>
                    router.post(`/guides/${guide.id}/reject`, {}, { preserveScroll: true })
                  }
                >
                  {__('Reject')}
                </Button>
              )}
            </div>
          </form>
        )}
      </CardContent>
    </Card>
  );
}

/** Admin → Guides (Sprint 32). */
export default function Guides({ guides, settings, next, industries, publicBase }: Props) {
  const s = useForm(settings);
  const w = useForm({ topic: '', industry: '' });
  const drafts = guides.filter((g) => g.status === 'draft').length;
  return (
    <AppShell title={__('Guides')}>
      <Head title={__('Guides')} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          title={__('Guides')}
          description={__(
            'WURK AI writes guides for owners on wurk.co.za/guides. Check each one — facts, tone, anything WURK doesn’t do — then publish. Search engines are told straight away.',
          )}
        />
        <Card>
          <CardHeader>
            <CardTitle>{__('Every day')}</CardTitle>
            <CardDescription>
              {__('Next up: :topics', {
                topics:
                  next
                    .map((n) => n.topic)
                    .slice(0, 3)
                    .join(' · ') || __('every topic is written'),
              })}
            </CardDescription>
          </CardHeader>
          <CardContent>
            <form
              className="flex flex-wrap items-end gap-4"
              onSubmit={(e) => {
                e.preventDefault();
                s.put('/guides/settings', { preserveScroll: true });
              }}
            >
              <Field label={__('Drafts a day')}>
                <Input
                  type="number"
                  min={0}
                  max={5}
                  className="w-24"
                  value={s.data.daily}
                  onChange={(e) => s.setData('daily', Number(e.target.value))}
                />
              </Field>
              <label className="flex items-center gap-2 text-sm">
                <Switch
                  checked={s.data.auto_publish}
                  onCheckedChange={(v) => s.setData('auto_publish', v)}
                />
                {__('Publish without checking (once you trust the drafts)')}
              </label>
              <Button type="submit" variant="secondary" loading={s.processing}>
                {__('Save')}
              </Button>
            </form>
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>{__('Write one now')}</CardTitle>
          </CardHeader>
          <CardContent>
            <form
              className="grid gap-3"
              onSubmit={(e) => {
                e.preventDefault();
                w.post('/guides', { preserveScroll: true, onSuccess: () => w.reset() });
              }}
            >
              <Field label={__('Topic')} error={w.errors.topic}>
                <Input
                  value={w.data.topic}
                  placeholder={__('e.g. How to register a spaza shop with the municipality')}
                  onChange={(e) => w.setData('topic', e.target.value)}
                />
              </Field>
              <Field label={__('For which trade? (optional)')}>
                <select
                  className="border-border bg-bg h-9 rounded-md border px-2 text-sm"
                  value={w.data.industry}
                  onChange={(e) => w.setData('industry', e.target.value)}
                >
                  <option value="">{__('Every business')}</option>
                  {industries.map((i) => (
                    <option key={i.slug} value={i.slug}>
                      {i.name}
                    </option>
                  ))}
                </select>
              </Field>
              <Button type="submit" className="w-fit" loading={w.processing}>
                {__('Write a draft')}
              </Button>
            </form>
          </CardContent>
        </Card>
        <h2 className="text-lg font-semibold">
          {drafts === 0 ? __('Nothing waiting') : __(':n waiting for you', { n: drafts })}
        </h2>
        {guides.map((g) => (
          <GuideEditor key={g.id} guide={g} publicBase={publicBase} />
        ))}
      </div>
    </AppShell>
  );
}
