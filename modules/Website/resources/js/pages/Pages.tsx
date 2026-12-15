import { Head, Link, router, useForm } from '@inertiajs/react';
import {
  ArrowDown,
  ListChecks,
  ArrowUp,
  CheckCircle2,
  Circle,
  FilePlus2,
  Home,
  MoreHorizontal,
  PencilLine,
  RotateCcw,
  Trash2,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Checkbox } from '@/design-system/components/choice';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardHeader,
  CardTitle,
  CardDescription,
} from '@/design-system/components/card';
import {
  Dialog,
  DialogContent,
  DialogFooter,
  Sheet,
  SheetContent,
} from '@/design-system/components/dialog';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/design-system/components/dropdown-menu';
import { Field } from '@/design-system/components/field';
import { Input, Textarea } from '@/design-system/components/input';
import { PageHeader } from '@/design-system/components/feedback';
import AppShell from '@/layouts/AppShell';
import { SiteCheck } from '../easy/SiteCheck';
import { __ } from '@/i18n';

interface PageRow {
  id: string;
  title: string;
  slug: string;
  is_home: boolean;
  published: boolean;
  updated_at: string | null;
  from_design?: boolean;
}

interface Props {
  pages: PageRow[];
  deleted: { id: string; title: string; deleted_at: string | null }[];
  canPublish: boolean;
  /** Absolute path of the pages endpoints, e.g. /glow-salon/website/pages */
  base: string;
  checklist?: {
    key: string;
    label: string;
    hint: string;
    done: boolean;
    href: string;
    confirm: boolean;
  }[];
  returns?: { template: string; days: number; page_id: string | null };
  design: {
    current: string | null;
    options: { key: string; name: string; description: string | null }[];
  } | null;
}

function AddPage({ base, onClose }: { base: string; onClose: () => void }) {
  const form = useForm({ title: '', slug: '' });
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.post(base, { preserveScroll: true, onSuccess: onClose });
  };
  return (
    <Dialog open onOpenChange={(o) => !o && onClose()}>
      <DialogContent
        title={__('Add a page')}
        description={__('Start empty; add sections in the editor.')}
      >
        <form onSubmit={submit} className="grid gap-4" noValidate>
          <Field label={__('Page title')} error={form.errors.title} required>
            <Input
              value={form.data.title}
              onChange={(e) => form.setData('title', e.target.value)}
              autoFocus
            />
          </Field>
          <Field
            label={__('Web address')}
            hint={__('Leave empty to use the title')}
            error={form.errors.slug}
          >
            <Input
              value={form.data.slug}
              onChange={(e) => form.setData('slug', e.target.value)}
              placeholder={__('services')}
            />
          </Field>
          <DialogFooter>
            <Button type="submit" loading={form.processing}>
              {__('Add page')}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}

function PageSettings({
  base,
  page,
  onClose,
}: {
  base: string;
  page: PageRow;
  onClose: () => void;
}) {
  const form = useForm({ title: page.title, slug: page.slug, seo_title: '', seo_description: '' });
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.put(`${base}/${page.id}`, { preserveScroll: true, onSuccess: onClose });
  };
  return (
    <Dialog open onOpenChange={(o) => !o && onClose()}>
      <DialogContent
        title={`${page.title} — settings`}
        description={__('Search engines show the SEO title and description.')}
      >
        <form onSubmit={submit} className="grid gap-4" noValidate>
          <Field label={__('Page title')} error={form.errors.title} required>
            <Input
              value={form.data.title}
              onChange={(e) => form.setData('title', e.target.value)}
            />
          </Field>
          <Field
            label={__('Web address')}
            hint={page.is_home ? 'The home page always lives at your main address' : undefined}
            error={form.errors.slug}
          >
            <Input
              value={form.data.slug}
              onChange={(e) => form.setData('slug', e.target.value)}
              disabled={page.is_home}
            />
          </Field>
          <Field
            label={__('SEO title')}
            hint={__('Up to 70 characters')}
            error={form.errors.seo_title}
          >
            <Input
              value={form.data.seo_title}
              onChange={(e) => form.setData('seo_title', e.target.value)}
              maxLength={70}
            />
          </Field>
          <Field
            label={__('SEO description')}
            hint={__('Up to 170 characters')}
            error={form.errors.seo_description}
          >
            <Textarea
              rows={3}
              value={form.data.seo_description}
              onChange={(e) => form.setData('seo_description', e.target.value)}
              maxLength={170}
            />
          </Field>
          <DialogFooter>
            <Button type="submit" loading={form.processing}>
              {__('Save')}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}

function DesignCard({ base, design }: { base: string; design: NonNullable<Props['design']> }) {
  const others = design.options.filter((o) => o.key !== design.current);
  const current = design.options.find((o) => o.key === design.current);
  if (others.length === 0) return null;
  return (
    <Card>
      <CardHeader>
        <CardTitle>{__('Design')}</CardTitle>
      </CardHeader>
      <CardContent className="grid gap-3">
        <p className="text-fg-muted text-sm">
          {current ? (
            <>
              {__('You’re using')} <strong className="text-fg">{current.name}</strong>.{' '}
            </>
          ) : null}
          {__(
            'Switching keeps all your text, photos, prices and menus. Your live website only changes when you publish.',
          )}
        </p>
        {others.map((o) => (
          <div
            key={o.key}
            className="border-border flex flex-wrap items-center justify-between gap-3 rounded-xl border p-3"
          >
            <span>
              <span className="block font-medium">{o.name}</span>
              {o.description && <span className="text-fg-muted text-sm">{o.description}</span>}
            </span>
            <span className="flex gap-2">
              <Button variant="ghost" size="sm" asChild>
                <a href={`/templates/${o.key}/preview`} target="_blank" rel="noopener">
                  {__('Preview')}
                  <span className="sr-only">
                    {' '}
                    {o.name} {__('(opens in a new tab)')}
                  </span>
                </a>
              </Button>
              <Button
                aria-label={`Use this design: ${o.name}`}
                size="sm"
                variant="secondary"
                onClick={() =>
                  router.post(
                    `${base.replace(/\/pages$/, '')}/design`,
                    { template: o.key },
                    { preserveScroll: true },
                  )
                }
              >
                {__('Use this design')}
              </Button>
            </span>
          </div>
        ))}
      </CardContent>
    </Card>
  );
}

const OFFERS = [
  { key: 'refund', label: 'A refund' },
  { key: 'exchange', label: 'An exchange' },
  { key: 'credit', label: 'Store credit' },
] as const;

/** The returns policy, written from the country's consumer law and the owner's choices (Sprint 25.5). */
function ReturnsPolicyCard({
  base,
  returns,
}: {
  base: string;
  returns: NonNullable<Props['returns']>;
}) {
  const form = useForm<{ offers: string[]; confirmed: boolean }>({
    offers: ['refund', 'exchange'],
    confirmed: false,
  });
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.post(`${base.replace(/\/pages$/, '')}/returns-policy`, { preserveScroll: true });
  };
  return (
    <Card>
      <CardHeader>
        <CardTitle>{__('Returns policy')}</CardTitle>
        <CardDescription>
          {returns.template === 'za-cpa'
            ? __(
                'We write it for you, including your customers’ rights under the Consumer Protection Act. You check it and publish it.',
              )
            : __('We write it for you from your choices. You check it and publish it.')}
        </CardDescription>
      </CardHeader>
      <CardContent>
        <form className="grid gap-4" onSubmit={submit}>
          <p className="text-fg-muted text-sm">
            {returns.days > 0
              ? `${__('Your return window:')} ${returns.days} ${__('days (from Settings → How customers pay).')}`
              : __('You don’t take returns for a change of mind (Settings → How customers pay).')}
          </p>
          {returns.days > 0 && (
            <fieldset className="grid gap-2">
              <legend className="text-sm font-medium">{__('On a return, you offer')}</legend>
              {OFFERS.map((o) => (
                <label key={o.key} className="flex items-center gap-2 text-sm">
                  <Checkbox
                    checked={form.data.offers.includes(o.key)}
                    onCheckedChange={(on) =>
                      form.setData(
                        'offers',
                        on === true
                          ? [...form.data.offers, o.key]
                          : form.data.offers.filter((x) => x !== o.key),
                      )
                    }
                  />
                  {__(o.label)}
                </label>
              ))}
              {form.errors.offers && (
                <p role="alert" className="text-danger-11 text-sm">
                  {form.errors.offers}
                </p>
              )}
            </fieldset>
          )}
          <label className="flex items-start gap-2 text-sm">
            <Checkbox
              checked={form.data.confirmed}
              onCheckedChange={(on) => form.setData('confirmed', on === true)}
            />
            {__('I’ll read it before publishing. It’s a general template, not legal advice.')}
          </label>
          {form.errors.confirmed && (
            <p role="alert" className="text-danger-11 text-sm">
              {form.errors.confirmed}
            </p>
          )}
          <div>
            <Button type="submit" disabled={form.processing}>
              {returns.page_id ? __('Rewrite my returns policy') : __('Write my returns policy')}
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>
  );
}

/** From template to a site the owner is proud of — each step from the site's real state. */
function LaunchChecklist({
  steps,
  base,
}: {
  steps: NonNullable<Props['checklist']>;
  base: string;
}) {
  const done = steps.filter((s) => s.done).length;
  if (steps.length === 0) return null;
  if (done === steps.length) {
    return (
      <p
        role="status"
        className="bg-success-3 text-success-11 flex items-center gap-2 rounded-xl px-4 py-3 font-medium"
      >
        <CheckCircle2 className="size-5" aria-hidden />{' '}
        {__('Your website is launched. Keep it fresh — edit any page whenever you like.')}
      </p>
    );
  }
  const pct = Math.round((done / steps.length) * 100);
  return (
    <Card>
      <CardHeader>
        <CardTitle>{__('Launch your website')}</CardTitle>
        <CardDescription>
          {done} {__('of')} {steps.length} {__('done. Each step takes a few minutes.')}
        </CardDescription>
        <div
          role="progressbar"
          aria-label={__('Launch progress')}
          aria-valuenow={pct}
          aria-valuemin={0}
          aria-valuemax={100}
          className="bg-surface mt-2 h-2 overflow-hidden rounded-full"
        >
          <div className="bg-brand-9 h-full rounded-full" style={{ width: `${pct}%` }} />
        </div>
      </CardHeader>
      <CardContent>
        <ol className="grid gap-3" aria-label={__('Launch steps')}>
          {steps.map((s) => (
            <li key={s.key} className="flex items-start gap-3">
              {s.done ? (
                <CheckCircle2 className="text-success-9 mt-0.5 size-5 shrink-0" aria-hidden />
              ) : (
                <Circle className="text-fg-muted mt-0.5 size-5 shrink-0" aria-hidden />
              )}
              <div className="flex-1">
                <Link
                  href={s.href}
                  className={`font-medium underline-offset-4 hover:underline ${s.done ? 'text-fg-muted line-through' : ''}`}
                >
                  {s.label}
                  <span className="sr-only">{s.done ? ' (done)' : ' (to do)'}</span>
                </Link>
                {!s.done && <p className="text-fg-muted text-sm">{s.hint}</p>}
              </div>
              {s.confirm && !s.done && (
                <Button
                  size="sm"
                  variant="secondary"
                  aria-label={`Mark as done: ${s.label}`}
                  onClick={() =>
                    router.post(
                      `${base.replace(/\/pages$/, '')}/checklist/${s.key}`,
                      {},
                      { preserveScroll: true },
                    )
                  }
                >
                  {__('Mark as done')}
                </Button>
              )}
            </li>
          ))}
        </ol>
      </CardContent>
    </Card>
  );
}

export default function Pages({ pages, deleted, base, design, returns, checklist = [] }: Props) {
  const [adding, setAdding] = useState(false);
  const [editing, setEditing] = useState<PageRow | null>(null);
  const [checking, setChecking] = useState(false);
  const site = base.replace(/\/pages$/, '');
  const easy = `${site}/easy`;
  const move = (index: number, delta: number) => {
    const order = pages.map((p) => p.id);
    const [moved] = order.splice(index, 1);
    if (moved === undefined) return;
    order.splice(index + delta, 0, moved);
    router.put(`${base}/order`, { order }, { preserveScroll: true });
  };

  return (
    <AppShell title={__('Website')}>
      <Head title={__('Website')} />
      <div className="grid max-w-4xl gap-8">
        <PageHeader
          title={__('Website pages')}
          description={__('Add pages, choose your home page and put them in order.')}
          actions={
            <div className="flex flex-wrap gap-2">
              <Button variant="secondary" asChild>
                <a href={`${base.replace(/\/pages$/, '')}/preview`}>{__('Preview site')}</a>
              </Button>
              {pages.some((p) => !p.published) && (
                <Button
                  variant="secondary"
                  onClick={() => router.post(`${base}/publish-all`, {}, { preserveScroll: true })}
                >
                  {__('Publish all pages')}
                </Button>
              )}
              <Button onClick={() => setAdding(true)}>
                <FilePlus2 />
                {__('Add page')}
              </Button>
            </div>
          }
        />
        <LaunchChecklist steps={checklist} base={base} />
        {pages.some((p) => p.from_design) && (
          // Sprint 121.3: pages that came with the design and were never changed — the services on them may not be yours.
          <section
            aria-labelledby="from-design"
            className="border-warning-7 bg-warning-2 grid gap-2 rounded-lg border p-4 text-sm"
          >
            <h2 id="from-design" className="font-semibold">
              {__('Pages you might not need')}
            </h2>
            <p>
              {__(
                'These came with your design and haven’t been changed. If you don’t offer what they describe, delete them so customers aren’t misled — or open one and make it yours.',
              )}
            </p>
            <ul className="flex flex-wrap gap-2">
              {pages
                .filter((p) => p.from_design)
                .map((p) => (
                  <li
                    key={p.id}
                    className="border-border bg-surface inline-flex items-center gap-1 rounded-full border py-1 pr-1 pl-3"
                  >
                    <Link href={`${base}/${p.id}/edit`} className="underline">
                      {p.title}
                    </Link>
                    <Button
                      size="sm"
                      variant="ghost"
                      aria-label={`${__('Delete')} ${p.title}`}
                      onClick={() => router.delete(`${base}/${p.id}`, { preserveScroll: true })}
                    >
                      {__('Delete')}
                    </Button>
                  </li>
                ))}
            </ul>
          </section>
        )}
        {/* 80: what stops the website working, with a fix for each. */}
        <Card>
          <CardContent className="flex flex-wrap items-center justify-between gap-3 p-4">
            <p className="text-sm">
              <span className="font-semibold">{__('Check my site')}</span>{' '}
              <span className="text-fg-muted">
                {__('Find what’s missing — and let WURK fix it for you.')}
              </span>
            </p>
            <Button variant="secondary" onClick={() => setChecking(true)}>
              <ListChecks /> {__('Check my site')}
            </Button>
          </CardContent>
        </Card>
        <Sheet open={checking} onOpenChange={setChecking}>
          <SheetContent title={__('Check my site')} className="w-[min(32rem,100vw)]">
            {checking && <SiteCheck url={`${site}/check`} onAsk={() => setChecking(false)} />}
          </SheetContent>
        </Sheet>
        <Card>
          <CardContent className="p-0">
            <ul className="divide-border divide-y" aria-label={__('Pages')}>
              {pages.map((p, i) => (
                <li
                  key={p.id}
                  className="flex flex-wrap items-center justify-between gap-3 px-5 py-4"
                >
                  <div className="min-w-0">
                    <p className="flex items-center gap-2 font-medium">
                      {p.is_home && (
                        <Home className="text-primary size-4" aria-label={__('Home page')} />
                      )}
                      {p.title}
                    </p>
                    <p className="text-fg-muted truncate text-sm">/{p.is_home ? '' : p.slug}</p>
                  </div>
                  <div className="flex items-center gap-1">
                    {/* 80: Easy edit first (tap the words on the page); the full editor as "Advanced". */}
                    <Button size="sm" asChild>
                      <a href={`${easy}/${p.id}`} aria-label={`Edit ${p.title}`}>
                        <PencilLine /> {__('Edit')}
                      </a>
                    </Button>
                    <Button size="sm" variant="ghost" asChild>
                      <Link
                        href={`${base}/${p.id}/edit`}
                        aria-label={`Edit ${p.title} in the advanced editor`}
                      >
                        {__('Advanced')}
                      </Link>
                    </Button>
                    <Badge tone={p.published ? 'success' : 'neutral'} dot>
                      {p.published ? 'Published' : 'Draft'}
                    </Badge>
                    <Button
                      variant="ghost"
                      size="icon-sm"
                      aria-label={`Move ${p.title} up`}
                      disabled={i === 0}
                      onClick={() => move(i, -1)}
                    >
                      <ArrowUp />
                    </Button>
                    <Button
                      variant="ghost"
                      size="icon-sm"
                      aria-label={`Move ${p.title} down`}
                      disabled={i === pages.length - 1}
                      onClick={() => move(i, 1)}
                    >
                      <ArrowDown />
                    </Button>
                    <DropdownMenu>
                      <DropdownMenuTrigger asChild>
                        <Button
                          variant="ghost"
                          size="icon-sm"
                          aria-label={`More actions for ${p.title}`}
                        >
                          <MoreHorizontal />
                        </Button>
                      </DropdownMenuTrigger>
                      <DropdownMenuContent align="end">
                        <DropdownMenuItem onSelect={() => setEditing(p)}>
                          {__('Settings')}
                        </DropdownMenuItem>
                        {!p.is_home && (
                          <DropdownMenuItem
                            onSelect={() =>
                              router.post(`${base}/${p.id}/home`, {}, { preserveScroll: true })
                            }
                          >
                            <Home /> {__('Make home page')}
                          </DropdownMenuItem>
                        )}
                        {!p.is_home && (
                          <DropdownMenuItem
                            destructive
                            onSelect={() =>
                              router.delete(`${base}/${p.id}`, { preserveScroll: true })
                            }
                          >
                            <Trash2 /> {__('Delete')}
                          </DropdownMenuItem>
                        )}
                      </DropdownMenuContent>
                    </DropdownMenu>
                  </div>
                </li>
              ))}
            </ul>
          </CardContent>
        </Card>
        {returns && <ReturnsPolicyCard base={base} returns={returns} />}
        {design && <DesignCard base={base} design={design} />}
        {deleted.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Recently deleted')}</CardTitle>
            </CardHeader>
            <CardContent>
              <ul className="divide-border divide-y">
                {deleted.map((d) => (
                  <li key={d.id} className="flex items-center justify-between gap-3 py-3">
                    <span>
                      {d.title}{' '}
                      <span className="text-fg-muted text-sm">
                        {__('· deleted')}{' '}
                        {d.deleted_at ? new Date(d.deleted_at).toLocaleDateString() : ''}
                      </span>
                    </span>
                    <Button
                      size="sm"
                      variant="secondary"
                      onClick={() =>
                        router.post(`${base}/${d.id}/restore`, {}, { preserveScroll: true })
                      }
                    >
                      <RotateCcw /> {__('Restore')}
                    </Button>
                  </li>
                ))}
              </ul>
            </CardContent>
          </Card>
        )}
      </div>
      {adding && <AddPage base={base} onClose={() => setAdding(false)} />}
      {editing && <PageSettings base={base} page={editing} onClose={() => setEditing(null)} />}
    </AppShell>
  );
}
