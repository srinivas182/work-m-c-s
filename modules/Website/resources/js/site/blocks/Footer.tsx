import { ShieldCheck } from 'lucide-react';
import type { BlockDefinition } from '../types';

export interface FooterProps extends Record<string, unknown> {
  text: string;
  /** Signature (Sprint 43): a dark footer that ends with the business's name, very large. */
  layout?: 'simple' | 'signature';
  /** Signature footer (Sprint 43): how to reach the business, the first thing a visitor scrolls down for. */
  address?: string;
  phone?: string;
  whatsapp?: string;
  email?: string;
  instagram?: string;
  hours?: string;
}

export const Footer: BlockDefinition<FooterProps> = {
  type: 'Footer',
  version: 1,
  label: 'Footer',
  description: 'Your name, a line about you, and your footer menu.',
  fields: {
    text: { kind: 'text', inline: true, label: 'A line about your business', max: 200 },
    layout: {
      kind: 'select',
      label: 'Look',
      options: [
        { value: 'simple', label: 'Simple' },
        { value: 'signature', label: 'Dark, with your name large (Signature)' },
      ],
    },
    address: { kind: 'text', label: 'Address', max: 160 },
    phone: { kind: 'text', label: 'Phone', max: 30 },
    whatsapp: { kind: 'text', label: 'WhatsApp number', max: 30 },
    email: { kind: 'text', label: 'Email', max: 120 },
    instagram: { kind: 'text', label: 'Instagram name (without @)', max: 60 },
    hours: { kind: 'text', label: 'Opening hours, in a line', multiline: true, max: 160 },
  },
  defaults: {
    text: '',
    layout: 'simple',
    address: '',
    phone: '',
    whatsapp: '',
    email: '',
    instagram: '',
    hours: '',
  },
  render: (p, site) => {
    const items = site.menus?.footer ?? [];
    const badge = site.badge?.verified && (
      <a
        href={site.editing ? undefined : site.badge.url}
        className="mt-6 inline-flex items-center gap-2 rounded-full border border-current/30 px-3 py-1 text-sm font-semibold"
        rel="noopener"
      >
        <ShieldCheck aria-hidden className="size-4" />
        {site.badge.registered ? 'Verified by WURK · Registered business' : 'Verified by WURK'}
      </a>
    );
    if (p.layout === 'signature') {
      return (
        <footer className="s-footer-signature overflow-hidden px-5 pt-20 pb-28 sm:px-8 md:pb-8">
          <div className="mx-auto grid max-w-6xl gap-12 md:grid-cols-[1.3fr_1fr_1fr]">
            <div>
              {p.text && <p className="s-lede max-w-md">{p.text}</p>}
              {badge}
            </div>
            {(p.address || p.phone || p.whatsapp || p.email || p.instagram || p.hours) && (
              <address className="grid content-start gap-5 not-italic">
                {p.address && (
                  <div>
                    <p className="s-kicker">Visit</p>
                    <p className="mt-2 leading-relaxed">{p.address}</p>
                  </div>
                )}
                {(p.phone || p.whatsapp || p.email || p.instagram) && (
                  <div>
                    <p className="s-kicker">Contact</p>
                    <ul className="mt-2 grid gap-1">
                      {p.phone && (
                        <li>
                          <a
                            href={
                              site.editing ? undefined : `tel:${p.phone.replace(/[^+\d]/g, '')}`
                            }
                            className="hover:underline"
                          >
                            {p.phone}
                          </a>
                        </li>
                      )}
                      {p.whatsapp && (
                        <li>
                          <a
                            href={
                              site.editing
                                ? undefined
                                : `https://wa.me/${p.whatsapp.replace(/\D/g, '').replace(/^0/, '27')}`
                            }
                            className="hover:underline"
                            rel="noopener"
                          >
                            WhatsApp {p.whatsapp}
                          </a>
                        </li>
                      )}
                      {p.email && (
                        <li>
                          <a
                            href={site.editing ? undefined : `mailto:${p.email}`}
                            className="hover:underline"
                          >
                            {p.email}
                          </a>
                        </li>
                      )}
                      {p.instagram && (
                        <li>
                          <a
                            href={
                              site.editing
                                ? undefined
                                : `https://instagram.com/${p.instagram.replace(/^@/, '')}`
                            }
                            className="hover:underline"
                            rel="noopener"
                          >
                            Instagram @{p.instagram.replace(/^@/, '')}
                          </a>
                        </li>
                      )}
                    </ul>
                  </div>
                )}
                {p.hours && (
                  <div>
                    <p className="s-kicker">Hours</p>
                    <p className="mt-2 leading-relaxed whitespace-pre-line">{p.hours}</p>
                  </div>
                )}
              </address>
            )}
            {items.length > 0 && (
              <nav aria-label="Footer" className="grid content-start gap-3 sm:grid-cols-2">
                {items.map((i) => (
                  <a
                    key={i.href + i.label}
                    href={site.editing ? undefined : i.href}
                    className="s-kicker hover:underline"
                  >
                    {i.label}
                  </a>
                ))}
              </nav>
            )}
          </div>
          <p aria-hidden className="s-wordmark mx-auto mt-20 max-w-6xl">
            {site.businessName}
          </p>
          <p className="mx-auto mt-6 flex max-w-6xl justify-between border-t border-current/20 pt-6 text-sm">
            <span>
              © {new Date().getFullYear()} {site.businessName}
            </span>
          </p>
        </footer>
      );
    }
    return (
      <footer className="border-t border-[var(--s-border)] px-5 py-12 sm:px-8">
        <div className="mx-auto grid max-w-6xl gap-8 md:grid-cols-[2fr_1fr]">
          <div>
            <p className="font-[family-name:var(--s-font-display)] text-lg font-bold">
              {site.businessName}
            </p>
            {p.text && <p className="mt-2 max-w-md text-[var(--s-fg-muted)]">{p.text}</p>}
            {site.badge?.verified && (
              <a
                href={site.editing ? undefined : site.badge.url}
                className="mt-4 inline-flex items-center gap-2 rounded-full border border-[var(--s-border)] px-3 py-1 text-sm font-semibold"
                rel="noopener"
              >
                <ShieldCheck aria-hidden className="size-4" />
                {site.badge.registered
                  ? 'Verified by WURK · Registered business'
                  : 'Verified by WURK'}
              </a>
            )}
          </div>
          {items.length > 0 && (
            <nav aria-label="Footer" className="grid content-start gap-2">
              {items.map((i) => (
                <a
                  key={i.href + i.label}
                  href={site.editing ? undefined : i.href}
                  className="text-[var(--s-fg-muted)] hover:text-[var(--s-fg)]"
                >
                  {i.label}
                </a>
              ))}
            </nav>
          )}
        </div>
        <p className="mx-auto mt-10 max-w-6xl text-sm text-[var(--s-fg-muted)]">
          © {new Date().getFullYear()} {site.businessName}
        </p>
      </footer>
    );
  },
};
