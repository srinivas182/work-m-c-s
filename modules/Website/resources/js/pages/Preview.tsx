import '../site/fonts';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, PencilLine } from 'lucide-react';
import { SiteRenderer } from '../site/SiteRenderer';
import type { Branding, ContentDocument, MenuItem } from '../site/types';
import { __ } from '@/i18n';

interface Props {
  mode: 'draft' | 'published';
  page: { title: string; slug: string; is_home: boolean; published: boolean };
  content: ContentDocument | null;
  branding: Branding;
  businessName: string;
  menus: { header: MenuItem[]; footer: MenuItem[] };
  pages: { title: string; slug: string; is_home: boolean }[];
  urls: { preview: string; pages: string; editor: string };
  /** Sprint 79: a change Ask WURK suggested — "Now" (what visitors see) and "After the change". */
  proposal?: {
    key: string;
    expired: boolean;
    changes: string[];
    pages: string[];
    /** Sprint 83: only the ideas the owner ticked. */
    only?: number[] | null;
  } | null;
}

export default function Preview({
  mode,
  page,
  content,
  branding,
  businessName,
  menus,
  pages,
  urls,
  proposal = null,
}: Props) {
  const to = (slug: string, m: Props['mode']) =>
    `${urls.preview}?${new URLSearchParams({ page: slug, ...(m === 'published' ? { mode: 'published' } : {}), ...(proposal ? { proposal: proposal.key } : {}), ...(proposal?.only ? { only: proposal.only.join(',') } : {}) })}`;
  if (proposal) {
    return (
      <>
        <Head title={`${__('Preview of the change')} — ${page.title}`} />
        <div className="sticky top-0 z-50 grid gap-2 bg-[#1B1640] px-4 py-3 text-sm text-white">
          <div className="flex flex-wrap items-center gap-3">
            <p className="font-semibold">
              {proposal.expired
                ? __(
                    'This suggestion has expired. Ask WURK again to see it with your website as it is now.',
                  )
                : __(
                    'Your website with the change — nothing is published until you tap Publish in Ask WURK.',
                  )}
            </p>
            {!proposal.expired && (
              <div
                role="group"
                aria-label={__('Compare')}
                className="inline-flex rounded-md bg-white/10 p-0.5"
              >
                {(['published', 'draft'] as const).map((m) => (
                  <a
                    key={m}
                    href={to(page.slug, m)}
                    aria-current={mode === m ? 'page' : undefined}
                    className={`rounded px-3 py-1.5 font-semibold ${mode === m ? 'bg-white text-[#1B1640]' : 'text-white/80 hover:text-white'}`}
                  >
                    {m === 'published' ? __('Now') : __('After the change')}
                  </a>
                ))}
              </div>
            )}
          </div>
          {!proposal.expired && proposal.pages.length > 1 && (
            <p className="text-white/80">
              {__('Pages that change:')}{' '}
              {proposal.pages.map((s, i) => (
                <a key={s} href={to(s, mode)} className="font-semibold text-white underline">
                  {i > 0 ? ', ' : ''}
                  {pages.find((p) => p.slug === s)?.title ?? s}
                </a>
              ))}
            </p>
          )}
        </div>
        {content ? (
          <SiteRenderer
            fill
            document={content}
            branding={branding}
            site={{ businessName, editing: false, logo: branding.logo, menus }}
          />
        ) : (
          <main className="grid min-h-[60vh] place-items-center p-8 text-center">
            <p className="text-lg font-semibold">
              {__('This page isn’t on your website yet — tap “After the change” to see it.')}
            </p>
          </main>
        )}
      </>
    );
  }
  return (
    <>
      <Head title={`Preview — ${page.title}`} />
      {/* Back-office bar: clearly not part of the site. */}
      <div className="sticky top-0 z-50 flex flex-wrap items-center gap-3 bg-[#1B1640] px-4 py-2.5 text-sm text-white">
        <Link
          href={urls.pages}
          className="inline-flex items-center gap-1 font-medium text-white/80 hover:text-white"
        >
          <ArrowLeft className="size-4" aria-hidden /> {__('Pages')}
        </Link>
        <label className="inline-flex items-center gap-2">
          <span className="text-white/70">{__('Page')}</span>
          <select
            className="rounded-md bg-white/10 px-2 py-1 text-white"
            value={page.slug}
            onChange={(e) => (window.location.href = to(e.target.value, mode))}
          >
            {pages.map((p) => (
              <option key={p.slug} value={p.slug} className="text-black">
                {p.title}
              </option>
            ))}
          </select>
        </label>
        <div
          role="group"
          aria-label={__('Version')}
          className="inline-flex rounded-md bg-white/10 p-0.5"
        >
          {(['draft', 'published'] as const).map((m) => (
            <a
              key={m}
              href={to(page.slug, m)}
              aria-current={mode === m ? 'page' : undefined}
              className={`rounded px-2.5 py-1 font-medium ${mode === m ? 'bg-white text-[#1B1640]' : 'text-white/80 hover:text-white'}`}
            >
              {m === 'draft' ? 'Latest changes' : 'Published'}
            </a>
          ))}
        </div>
        <Link
          href={urls.editor}
          className="ml-auto inline-flex items-center gap-1.5 rounded-md bg-white px-3 py-1.5 font-semibold text-[#1B1640]"
        >
          <PencilLine className="size-4" aria-hidden /> {__('Edit this page')}
        </Link>
      </div>
      {content ? (
        <SiteRenderer
          fill
          document={content}
          branding={branding}
          site={{ businessName, editing: false, logo: branding.logo, menus }}
        />
      ) : (
        <main className="grid min-h-[60vh] place-items-center p-8 text-center">
          <div>
            <p className="text-lg font-semibold">
              “{page.title}
              {__('” hasn’t been published yet.')}
            </p>
            <p className="text-fg-muted mt-2">
              {__('Visitors won’t see it until you publish it from the editor.')}
            </p>
            <a
              href={to(page.slug, 'draft')}
              className="text-primary mt-4 inline-block font-semibold underline-offset-4 hover:underline"
            >
              {__('See the latest changes')}
            </a>
          </div>
        </main>
      )}
    </>
  );
}
