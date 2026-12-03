import '../site/fonts';
import { Head } from '@inertiajs/react';
import { useEffect } from 'react';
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
  businessName: string | null; // signup's live preview (27.3)
  embed: boolean; // framed in signup: no banner or page menu
}

export default function TemplatePreview({
  template,
  page,
  pages,
  content,
  branding,
  menus,
  previewBase,
  businessName,
  embed,
}: Props) {
  // As on a live site: the phone's booking button waits until the visitor scrolls past the first screen.
  useEffect(() => dockAfterFirstScreen(), []);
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
      <SiteRenderer
        fill
        document={content}
        branding={branding}
        site={{ businessName: businessName ?? 'Your business', editing: false, logo: null, menus }}
      />
    </>
  );
}
