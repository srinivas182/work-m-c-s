import { ChevronDown, Menu, ShoppingBag } from 'lucide-react';
import type { BlockDefinition } from '../types';

export interface HeaderProps extends Record<string, unknown> {
  buttonLabel: string;
  buttonHref: string;
  sticky: boolean;
  /** Signature (Sprint 43): lies over a full-screen photo, in white, instead of sitting above it. */
  layout?: 'standard' | 'overlay';
  /** Sprint 43: on phones, the booking button stays at the bottom of the screen while visitors scroll. */
  mobileBar?: boolean;
}

/** Logo or name, menu, and one action. The phone menu is a native disclosure: works before any script loads. */
export const Header: BlockDefinition<HeaderProps> = {
  type: 'Header',
  version: 1,
  label: 'Header and menu',
  description: 'Your name or logo, your menu, and a booking button.',
  fields: {
    buttonLabel: { kind: 'text', inline: true, label: 'Button', max: 24 },
    buttonHref: { kind: 'link', label: 'Button link' },
    layout: {
      kind: 'select',
      label: 'Look',
      options: [
        { value: 'standard', label: 'Standard bar' },
        { value: 'overlay', label: 'Over the first photo (Signature)' },
      ],
    },
    mobileBar: {
      kind: 'select',
      label: 'On phones, keep the button at the bottom of the screen',
      options: [
        { value: true, label: 'Yes (recommended for bookings)' },
        { value: false, label: 'No' },
      ],
    },
    sticky: {
      kind: 'select',
      label: 'Stays at the top when scrolling',
      options: [
        { value: true, label: 'Yes' },
        { value: false, label: 'No' },
      ],
    },
  },
  defaults: {
    buttonLabel: 'Book now',
    buttonHref: '#book',
    sticky: true,
    layout: 'standard',
    mobileBar: false,
  },
  render: (p, site) => {
    const items = site.menus?.header ?? [];
    const href = (h: string) => (site.editing ? undefined : h);
    const brand = site.logo ? (
      <img
        src={site.logo}
        alt={site.businessName}
        className="h-9 w-auto max-w-[180px] object-contain"
      />
    ) : (
      // A long business name wraps rather than pushing the button and menu off a phone's screen.
      <span className="block font-[family-name:var(--s-font-display)] text-xl leading-tight font-bold tracking-tight [overflow-wrap:anywhere]">
        {site.businessName}
      </span>
    );
    // Over the photo only on live pages and previews; in the editor it stays a normal, clickable bar.
    const overlay = p.layout === 'overlay' && !site.editing;
    const bar = (
      <header
        data-overlay={overlay ? '' : undefined}
        className={
          overlay
            ? 's-header-overlay relative z-30 border-b border-white/20 px-5 text-white sm:px-8'
            : `z-30 border-b border-[var(--s-border)] bg-[var(--s-bg)]/90 px-5 backdrop-blur sm:px-8 ${p.sticky ? 'sticky top-0' : ''}`
        }
      >
        {/* Padding outside the column, like every section, so the logo and button line up with the content below. */}
        <div className="mx-auto flex max-w-6xl items-center justify-between gap-3 py-4 sm:gap-6">
          <a href={href('/')} className="min-w-0">
            {brand}
          </a>
          {/* The full menu from laptops up; tablets get the button with the menu, like phones, so the bar fits. */}
          {items.length > 0 && (
            <nav
              aria-label="Main"
              className="hidden items-center gap-7 text-[15px] font-medium lg:flex"
            >
              {items.map((i) =>
                i.children && i.children.length > 0 ? (
                  // Sub-items: a native disclosure — works without JavaScript and with a keyboard.
                  <details key={i.href + i.label} className="group/sub relative">
                    <summary className="flex cursor-pointer list-none items-center gap-1 text-[var(--s-fg-muted)] hover:text-[var(--s-fg)] [&::-webkit-details-marker]:hidden">
                      {i.label}
                      <ChevronDown
                        className="size-4 transition-transform group-open/sub:rotate-180"
                        aria-hidden
                      />
                    </summary>
                    <div className="absolute left-0 mt-3 grid w-56 gap-1 rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-bg)] p-2 shadow-lg">
                      {!i.href.startsWith('#') && (
                        <a
                          href={href(i.href)}
                          className="rounded-lg px-3 py-2.5 font-semibold hover:bg-[var(--s-surface)]"
                        >
                          {i.label}
                        </a>
                      )}
                      {i.children.map((c) => (
                        <a
                          key={c.href + c.label}
                          href={href(c.href)}
                          className="rounded-lg px-3 py-2.5 hover:bg-[var(--s-surface)]"
                        >
                          {c.label}
                        </a>
                      ))}
                    </div>
                  </details>
                ) : (
                  <a
                    key={i.href + i.label}
                    href={href(i.href)}
                    className="text-[var(--s-fg-muted)] hover:text-[var(--s-fg)]"
                  >
                    {i.label}
                  </a>
                ),
              )}
            </nav>
          )}
          <div className="flex shrink-0 items-center gap-2">
            {/* 123.1: once the business sells online, the cart is one tap away on every page, with how many are in it. */}
            {(site.products?.length ?? 0) > 0 && (
              <a
                href={href('/cart')}
                data-island="cart-count"
                aria-label="Cart"
                className="relative grid size-11 place-items-center rounded-[var(--s-radius)] border border-[var(--s-border)] hover:bg-[var(--s-surface)]"
              >
                <ShoppingBag className="size-5" aria-hidden />
                <span
                  data-count
                  hidden
                  className="absolute -top-1.5 -right-1.5 grid h-5 min-w-5 place-items-center rounded-full bg-[var(--s-brand)] px-1 text-[11px] leading-none font-bold text-[var(--s-on-brand)]"
                />
              </a>
            )}
            {p.buttonLabel && (
              <a
                href={href(p.buttonHref)}
                // With the phone dock showing the same button at the bottom, the bar keeps its room for the name.
                className={`s-btn min-h-11 items-center rounded-[var(--s-radius)] bg-[var(--s-brand)] px-5 text-sm font-semibold text-[var(--s-on-brand)] ${p.mobileBar && !site.editing ? 'hidden md:inline-flex' : 'inline-flex'}`}
              >
                {p.buttonLabel}
              </a>
            )}
            {items.length > 0 && (
              <details className="group relative lg:hidden">
                <summary
                  className="grid size-11 cursor-pointer list-none place-items-center rounded-[var(--s-radius)] border border-[var(--s-border)] [&::-webkit-details-marker]:hidden"
                  aria-label="Menu"
                >
                  <Menu className="size-5" aria-hidden />
                </summary>
                <nav
                  aria-label="Main"
                  className="absolute right-0 mt-2 grid w-56 gap-1 rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-bg)] p-2 shadow-lg"
                >
                  {items.map((i) => (
                    <div key={i.href + i.label} className="grid gap-1">
                      <a
                        href={href(i.href)}
                        className="rounded-lg px-3 py-2.5 font-medium hover:bg-[var(--s-surface)]"
                      >
                        {i.label}
                      </a>
                      {i.children?.map((c) => (
                        <a
                          key={c.href + c.label}
                          href={href(c.href)}
                          className="ml-3 rounded-lg border-l border-[var(--s-border)] px-3 py-2 text-[var(--s-fg-muted)] hover:bg-[var(--s-surface)]"
                        >
                          {c.label}
                        </a>
                      ))}
                    </div>
                  ))}
                </nav>
              </details>
            )}
          </div>
        </div>
      </header>
    );
    // Takes no room in the page, so the first section (a full-screen photo) starts under it.
    // Booking one tap away on phones, on live pages and previews (never in the editor, where it would cover sections).
    const dock =
      p.mobileBar && p.buttonLabel && !site.editing ? (
        <a
          href={p.buttonHref}
          className="s-btn s-dock fixed inset-x-4 bottom-4 z-40 inline-flex min-h-13 items-center justify-center rounded-[var(--s-radius)] bg-[var(--s-brand)] px-6 font-semibold text-[var(--s-on-brand)] shadow-xl shadow-black/25 md:hidden"
        >
          {p.buttonLabel}
        </a>
      ) : null;
    return (
      <>
        {overlay ? <div className="relative z-30 h-0">{bar}</div> : bar}
        {dock}
      </>
    );
  },
};
