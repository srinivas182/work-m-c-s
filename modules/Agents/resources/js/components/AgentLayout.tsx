import { Head, Link, router, usePage } from '@inertiajs/react';
import {
  Banknote,
  Building2,
  Home,
  Landmark,
  LogOut,
  Megaphone,
  MonitorSmartphone,
  PlusCircle,
  Trophy,
  UserPlus,
  Users,
  Wallet,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { __ } from '@/i18n';

// 134c: the Share & Earn hub — the everyday tabs first, then the tools.
const LINKS: [string, string, typeof Home][] = [
  ['/agent', 'Overview', Home],
  ['/agent/kit', 'Share', Megaphone],
  ['/agent/joined', 'Who joined', UserPlus],
  ['/agent/team', 'Network', Users],
  ['/agent/earnings', 'Earnings', Wallet],
  ['/agent/payouts', 'Payouts', Banknote],
  ['/agent/leaderboard', 'Leaderboard', Trophy],
  ['/agent/onboard', 'Set up a business', PlusCircle],
  ['/agent/businesses', 'My businesses', Building2],
  ['/agent/demo', 'Demo site', MonitorSmartphone],
  ['/agent/bank', 'Banking details', Landmark],
];

/**
 * The agent area's own layout (no business around it). 125.5: the same dark side menu as the back office on a laptop,
 * and one row of tabs that scrolls sideways on a phone — the 11 links used to wrap into four lines.
 */
export function AgentLayout({ title, children }: { title: string; children: ReactNode }) {
  const page = usePage();
  const status = (page.props.flash as { status?: string | null } | undefined)?.status;
  const path = page.url.split('?')[0] ?? '';
  const active = (href: string) => (href === '/agent' ? path === '/agent' : path.startsWith(href));
  return (
    <div className="bg-canvas text-fg flex min-h-screen">
      <Head title={`${title} — WURK Share & Earn`} />
      <aside
        data-sidebar="business"
        className="wurk-sidebar bg-sidebar border-border sticky top-0 hidden h-dvh w-60 shrink-0 flex-col border-r md:flex"
      >
        <div className="flex h-16 items-center gap-2.5 px-5">
          <span
            aria-hidden
            className="from-brand-8 to-brand-10 text-primary-fg grid size-8 place-items-center rounded-lg bg-gradient-to-br text-sm font-bold"
          >
            W
          </span>
          <span className="font-display text-lg font-bold">{__('Share & Earn')}</span>
        </div>
        <nav
          aria-label={__('Agent area')}
          className="flex flex-1 flex-col gap-0.5 overflow-y-auto px-3 py-4"
        >
          {LINKS.map(([href, label, Icon]) => (
            <Link
              key={href}
              href={href}
              aria-current={active(href) ? 'page' : undefined}
              className={`flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium ${active(href) ? 'bg-accent text-accent-fg' : 'text-fg-muted hover:bg-neutral-4 hover:text-fg'}`}
            >
              <Icon className="size-[1.125rem]" aria-hidden />
              {__(label)}
            </Link>
          ))}
        </nav>
        <div className="border-border border-t p-3">
          {/* 132: business owners are agents too — back to their back office. */}
          <a
            href="/"
            className="text-fg-muted hover:bg-neutral-4 hover:text-fg flex h-10 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium"
          >
            <Building2 className="size-[1.125rem]" aria-hidden />
            {__('Back to my business')}
          </a>
          <button
            type="button"
            onClick={() => router.post('/sign-out')}
            className="text-fg-muted hover:bg-neutral-4 hover:text-fg flex h-10 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium"
          >
            <LogOut className="size-[1.125rem]" aria-hidden />
            {__('Sign out')}
          </button>
        </div>
      </aside>
      <div className="flex min-w-0 flex-1 flex-col">
        <header className="border-border bg-surface flex items-center justify-between gap-2 border-b px-4 py-3 md:hidden">
          <span className="font-display font-bold">{__('Share & Earn')}</span>
          <button
            type="button"
            className="text-fg-muted text-sm underline"
            onClick={() => router.post('/sign-out')}
          >
            {__('Sign out')}
          </button>
        </header>
        <nav
          aria-label={__('Agent area')}
          className="border-border bg-surface overflow-x-auto border-b md:hidden"
        >
          <ul className="flex min-w-max gap-1 px-2">
            {LINKS.map(([href, label]) => (
              <li key={href}>
                <Link
                  href={href}
                  aria-current={active(href) ? 'page' : undefined}
                  className={`-mb-px inline-flex min-h-11 items-center border-b-2 px-3 text-sm font-medium whitespace-nowrap ${active(href) ? 'border-brand-9 text-fg' : 'text-fg-muted border-transparent'}`}
                >
                  {__(label)}
                </Link>
              </li>
            ))}
          </ul>
        </nav>
        <main className="mx-auto grid w-full max-w-5xl gap-6 px-4 py-8 sm:px-6 lg:px-10">
          <h1 className="font-display text-2xl font-semibold">{title}</h1>
          {status && (
            <p role="status" className="text-sm">
              {status}
            </p>
          )}
          {children}
        </main>
      </div>
    </div>
  );
}
