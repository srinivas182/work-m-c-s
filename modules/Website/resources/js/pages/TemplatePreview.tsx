import '../site/fonts';
import { Head } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { dockAfterFirstScreen } from '@/site-dock';
import { SiteRenderer } from '../site/SiteRenderer';
import type { Branding, ContentDocument, MenuItem } from '../site/types';
import { __ } from '@/i18n';

interface Props {
  template: { key: string; name: string; category: string | null };
  page: { key: string; title: string };
  pages: { key: string; title: string }[];
  content: ContentDocument;
  branding: Branding;
  menus: { header: MenuItem[]; footer: MenuItem[] };
  previewBase: string;
  /** page slug → page key: links inside the design open the template's own pages */
  slugs?: Record<string, string>;
  /** where the preview's booking steps get sample services and times */
  bookApi?: string;
  businessName?: string | null; // signup's live preview (27.3)
  embed?: boolean; // framed in signup: no banner or page menu
}

const NO_SLUGS: Record<string, string> = {};

export default function TemplatePreview({
  template,
  page,
  pages,
  content,
  branding,
  menus,
  previewBase,
  slugs = NO_SLUGS, // Sprint 113 (H-05): HQ's draft preview sent none, and the page went blank
  bookApi = '',
  businessName = null,
  embed = false,
}: Props) {
  const root = useRef<HTMLDivElement>(null);
  const [notice, setNotice] = useState<string | null>(null);
  // As on a live site: the phone's booking button waits until the visitor scrolls past the first screen.
  useEffect(() => dockAfterFirstScreen(), []);
  useEffect(() => {
    const scope = root.current;
    if (!scope) return;
    rewriteLinks(scope, previewBase, slugs);
    void startPreviewIslands(scope, bookApi);
    // Forms (quote, enquiry, contact) answer as a preview instead of sending anything.
    const onSubmit = (e: SubmitEvent) => {
      const form = e.target as HTMLFormElement;
      if (form.closest('[data-island]')) return; // booking steps run against the sample times
      e.preventDefault();
      setNotice(
        __(
          'This is a preview, so nothing was sent. On your live site this reaches you straight away — by email, WhatsApp and in your WURK inbox.',
        ),
      );
    };
    const onClick = (e: MouseEvent) => {
      const a = (e.target as HTMLElement).closest<HTMLAnchorElement>('a[data-preview-elsewhere]');
      if (!a) return;
      e.preventDefault();
      setNotice(
        __('On your live site this opens your :page page.', {
          page: a.dataset.previewElsewhere ?? '',
        }),
      );
    };
    scope.addEventListener('submit', onSubmit);
    scope.addEventListener('click', onClick);
    return () => {
      scope.removeEventListener('submit', onSubmit);
      scope.removeEventListener('click', onClick);
    };
  }, [page.key, previewBase, slugs, bookApi]);
  return (
    <>
      <Head title={`${template.name} — template preview`} />
      {!embed && (
        // Phones: the bar scrolls away with the page, so the design gets the whole screen.
        <div className="z-50 flex flex-wrap items-center gap-3 bg-[#1B1640] px-4 py-2.5 text-sm text-white sm:sticky sm:top-0">
          <span className="font-semibold">{template.name}</span>
          {template.category && <span className="text-white/70">· {template.category}</span>}
          <label className="ml-auto inline-flex items-center gap-2">
            <span className="text-white/70">{__('Page')}</span>
            <select
              className="rounded-md bg-white/10 px-2 py-1 text-white"
              value={page.key}
              onChange={(e) => (window.location.href = `${previewBase}?page=${e.target.value}`)}
            >
              {pages.map((p) => (
                <option key={p.key} value={p.key} className="text-black">
                  {p.title}
                </option>
              ))}
            </select>
          </label>
          <span className="w-full text-xs text-white/70 sm:w-auto">
            {__('Sample content — your own details and branding replace it.')}
          </span>
        </div>
      )}
      <div ref={root}>
        <SiteRenderer
          fill
          document={content}
          branding={branding}
          site={{
            businessName: businessName ?? 'Your business',
            editing: false,
            logo: null,
            menus,
          }}
        />
      </div>
      {notice && (
        <div
          role="status"
          className="fixed inset-x-4 bottom-24 z-[60] mx-auto flex max-w-md items-start gap-3 rounded-2xl bg-[#1B1640] p-4 text-sm text-white shadow-2xl"
        >
          <p className="flex-1">{notice}</p>
          <button type="button" className="font-semibold underline" onClick={() => setNotice(null)}>
            {__('OK')}
          </button>
        </div>
      )}
    </>
  );
}

/**
 * Links inside the design point at the business's own pages (/booking, /quote, /contact). In the preview they open the
 * template's page of that name; a link to a page this template doesn't have explains where it goes on the live site.
 */
export function rewriteLinks(
  scope: HTMLElement,
  base: string,
  slugs: Record<string, string>,
): void {
  for (const a of scope.querySelectorAll<HTMLAnchorElement>('a[href^="/"]')) {
    const raw = a.getAttribute('href') ?? '';
    if (raw.startsWith('//') || raw.startsWith(base)) continue;
    const [path = '/', hash = ''] = raw.split('#');
    const slug = (path.split('?')[0] ?? '').replace(/^\/+|\/+$/g, '');
    const key = slug === '' ? null : slugs[slug];
    if (slug === '') a.setAttribute('href', `${base}${hash ? `#${hash}` : ''}`);
    else if (key)
      a.setAttribute('href', `${base}?page=${encodeURIComponent(key)}${hash ? `#${hash}` : ''}`);
    else a.dataset.previewElsewhere = slug.replace(/-/g, ' ');
  }
}

/** The islands that work in a preview: booking (on sample times), galleries, maps, videos, slideshows. */
const PREVIEW_ISLANDS = new Set([
  'booking',
  'savings', // 134a: the solar savings calculator
  'estimate', // 143: the instant estimate
  'lightbox',
  'before-after',
  'map',
  'hero-video',
  'video-play',
  'slideshow',
  'prefill',
  'product-filter',
]);

async function startPreviewIslands(scope: HTMLElement, bookApi: string): Promise<void> {
  (window as { __noAutoIslands?: boolean }).__noAutoIslands = true;
  const { startIsland } = await import('@/site-islands');
  for (const el of scope.querySelectorAll<HTMLElement>('[data-island]')) {
    if (!PREVIEW_ISLANDS.has(el.dataset.island ?? '') || el.dataset.previewStarted) continue;
    el.dataset.previewStarted = '1';
    if (el.dataset.island === 'booking') el.dataset.api = bookApi;
    startIsland(el);
  }
}
