import { Link, router, usePage } from '@inertiajs/react';
import {
  ArrowLeft,
  Bell,
  ChevronDown,
  ChevronsLeft,
  LogOut,
  Menu,
  Monitor,
  Moon,
  MoreHorizontal,
  Search,
  Sun,
  User,
} from 'lucide-react';
import {
  lazy,
  Suspense,
  useEffect,
  useLayoutEffect,
  useRef,
  useState,
  type ReactNode,
} from 'react';
import { Avatar } from '@/design-system/components/avatar';
import { Button } from '@/design-system/components/button';
import { cn } from '@/design-system/lib/cn';
import { Dialog, DialogContent, Sheet, SheetContent } from '@/design-system/components/dialog';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/design-system/components/dropdown-menu';
import { Input } from '@/design-system/components/input';
import { Toaster, toast } from '@/design-system/components/toast';
import { Tooltip, TooltipProvider } from '@/design-system/components/tooltip';
import { useTheme } from '@/design-system/theme/use-theme';
import { type ThemePreference } from '@/design-system/theme/theme';
import { AskWurk } from '@/components/AskWurk';

const GlobalSearch = lazy(() => import('@/components/GlobalSearch')); // 99: loaded when search first opens
const IdeaNotices = lazy(() => import('@/components/IdeaNotices')); // 102: loaded only when there's a thank-you to show
import { HelpPanel } from '@/components/HelpPanel';
import { OfflineBar } from '@/components/OfflineBar';
import { GetStarted } from '@/components/GetStarted';
import { PageSkeleton, usePageLoading } from '@/components/PageLoading';
import { icon } from '@/design-system/icons';
import type { NavigationItem, SharedProps } from '@/types/global';
import { __ } from '@/i18n';

interface ShellUser {
  name: string;
  email: string;
}

interface AppShellProps {
  title: string;
  user?: ShellUser;
  children: ReactNode;
}

const SIDEBAR_KEY = 'wurk-sidebar-collapsed';
const SIDEBAR_SCROLL_KEY = 'wurk-sidebar-scroll';

function groupBySection(items: NavigationItem[]) {
  const groups = new Map<string, NavigationItem[]>();
  for (const item of items) {
    groups.set(item.section, [...(groups.get(item.section) ?? []), item]);
  }
  return [...groups.entries()];
}

function Logo({ compact = false, hq = false }: { compact?: boolean; hq?: boolean }) {
  return (
    <Link
      href="/"
      className="flex items-center gap-2.5 rounded-lg"
      aria-label={compact ? 'WURK home' : undefined}
    >
      <span
        aria-hidden
        className="from-brand-8 to-brand-10 font-display text-primary-fg grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br text-sm font-bold shadow-sm"
      >
        {__('W')}
      </span>
      {!compact && (
        <span className="font-display text-lg font-bold tracking-tight">{__('WURK')}</span>
      )}
      {/* 125.1: HQ wears its own colour and says so, so staff never mistake it for a business's back office. */}
      {!compact && hq && (
        <span className="text-fg-muted rounded border border-current px-1.5 py-0.5 text-[0.625rem] font-semibold tracking-wider uppercase">
          {__('HQ')}
        </span>
      )}
    </Link>
  );
}

const GROUPS_KEY = 'wurk-nav-groups-2'; // Sprint 99: groups start closed (the old key remembered them open)

/** Which menu groups are open (Sprint 67), remembered per browser; the group with the current page is always open. Closed until opened (99). */
function useOpenGroups(): [Record<string, boolean>, (section: string, open: boolean) => void] {
  const [open, setOpen] = useState<Record<string, boolean>>(() => {
    try {
      return JSON.parse(localStorage.getItem(GROUPS_KEY) ?? '{}') as Record<string, boolean>;
    } catch {
      return {};
    }
  });
  const set = (section: string, value: boolean) =>
    setOpen((o) => {
      const next = { ...o, [section]: value };
      try {
        localStorage.setItem(GROUPS_KEY, JSON.stringify(next));
      } catch {
        // storage blocked: the choice lasts for this page only
      }
      return next;
    });
  return [open, set];
}

/** A small red number for things waiting on someone (122.5). */
function Count({ n }: { n: number }) {
  return (
    <span className="bg-danger-9 grid h-5 min-w-5 place-items-center rounded-full px-1.5 text-[0.6875rem] leading-none font-semibold tracking-normal text-white normal-case">
      {n > 99 ? '99+' : n}
      <span className="sr-only">{__(' waiting')}</span>
    </span>
  );
}

function NavLinks({ items, collapsed = false }: { items: NavigationItem[]; collapsed?: boolean }) {
  const [openGroups, setGroup] = useOpenGroups();
  const groups = groupBySection(items);
  return (
    <nav aria-label={__('Main')} className={cn('flex flex-col', collapsed ? 'gap-6' : 'gap-1')}>
      {groups.map(([section, sectionItems]) => {
        const current = sectionItems.some((i) => i.active);
        // Sprint 99: every group starts closed, so the whole menu fits; opened ones stay open, and the one you're in is
        // always open. A group of one item with its own name (Dashboard) is just that link.
        const single = sectionItems.length === 1 && sectionItems[0]?.label === section;
        const isOpen = collapsed || current || single || (openGroups[section] ?? false);
        const id = `nav-${section.replace(/\W+/g, '-').toLowerCase()}`;
        const waiting = sectionItems.reduce((n, i) => n + (i.count ?? 0), 0);
        return (
          <div key={section}>
            {!collapsed && groups.length > 1 && !single && (
              <button
                type="button"
                aria-expanded={isOpen}
                aria-controls={id}
                disabled={current}
                onClick={() => setGroup(section, !isOpen)}
                className="text-fg-muted hover:text-fg flex h-9 w-full items-center justify-between rounded-lg px-3 text-xs font-semibold tracking-wide uppercase disabled:cursor-default"
              >
                <span className="flex items-center gap-2">
                  {section}
                  {!isOpen && waiting > 0 && <Count n={waiting} />}
                </span>
                <ChevronDown
                  aria-hidden
                  className={cn(
                    'size-3.5 transition',
                    isOpen ? '' : '-rotate-90',
                    current && 'opacity-0',
                  )}
                />
              </button>
            )}
            {isOpen && (
              <ul id={id} className="flex flex-col gap-0.5 pb-2">
                {sectionItems.map((item) => {
                  const Icon = icon(item.icon);
                  const link = (
                    <Link
                      href={item.href}
                      aria-current={item.active ? 'page' : undefined}
                      className={cn(
                        'group relative flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors',
                        item.active
                          ? 'bg-accent text-accent-fg'
                          : 'text-fg-muted hover:bg-neutral-4 hover:text-fg',
                        collapsed && 'justify-center px-0',
                      )}
                    >
                      <Icon className="size-[1.125rem] shrink-0" aria-hidden />
                      {collapsed && item.count ? (
                        <span
                          aria-hidden
                          className="bg-danger-9 absolute top-1.5 right-2 size-2 rounded-full"
                        />
                      ) : null}
                      {collapsed ? (
                        <span className="sr-only">
                          {item.label}
                          {item.count ? ` (${item.count})` : ''}
                        </span>
                      ) : (
                        <>
                          <span className="min-w-0 flex-1 truncate">{item.label}</span>
                          {item.count ? <Count n={item.count} /> : null}
                        </>
                      )}
                    </Link>
                  );
                  return (
                    <li key={item.href}>
                      {collapsed ? (
                        <Tooltip content={item.label} side="right">
                          {link}
                        </Tooltip>
                      ) : (
                        link
                      )}
                    </li>
                  );
                })}
              </ul>
            )}
          </div>
        );
      })}
    </nav>
  );
}

function ThemeMenu() {
  const { preference, setPreference } = useTheme();
  const options: { value: ThemePreference; label: string; Icon: typeof Sun }[] = [
    { value: 'light', label: 'Light', Icon: Sun },
    { value: 'dark', label: 'Dark', Icon: Moon },
    { value: 'system', label: 'System', Icon: Monitor },
  ];
  const Current = options.find((o) => o.value === preference)?.Icon ?? Monitor;

  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <Button variant="ghost" size="icon" aria-label={__('Change theme')}>
          <Current />
        </Button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end">
        <DropdownMenuLabel>{__('Appearance')}</DropdownMenuLabel>
        {options.map(({ value, label, Icon }) => (
          <DropdownMenuItem
            key={value}
            onSelect={() => setPreference(value)}
            className={cn(preference === value && 'font-semibold')}
          >
            <Icon /> {label}
          </DropdownMenuItem>
        ))}
      </DropdownMenuContent>
    </DropdownMenu>
  );
}

function SearchButton() {
  const [open, setOpen] = useState(false);
  const searchUrl = usePage<{ search?: string | null }>().props.search ?? null;

  useEffect(() => {
    const onKey = (e: KeyboardEvent) => {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        setOpen(true);
      }
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, []);

  return (
    <>
      <button
        type="button"
        onClick={() => setOpen(true)}
        className="border-border bg-surface text-fg-muted hover:border-border-strong hidden h-10 w-72 cursor-pointer items-center gap-2.5 rounded-lg border px-3 text-sm shadow-xs transition-colors lg:flex"
      >
        <Search className="size-4" aria-hidden />
        <span className="flex-1 text-left">{__('Search…')}</span>
        <kbd className="border-border bg-neutral-2 rounded-md border px-1.5 py-0.5 font-sans text-xs">
          ⌘K
        </kbd>
      </button>
      <Button
        variant="ghost"
        size="icon"
        className="lg:hidden"
        aria-label={__('Search')}
        onClick={() => setOpen(true)}
      >
        <Search />
      </Button>
      <Dialog open={open} onOpenChange={setOpen}>
        <DialogContent
          title={__('Search')}
          description={__('Find screens, people and records by name or number.')}
        >
          {searchUrl ? (
            <Suspense fallback={null}>
              <GlobalSearch url={searchUrl} done={() => setOpen(false)} />
            </Suspense>
          ) : (
            <Input
              autoFocus
              placeholder={__('Type to search…')}
              aria-label={__('Search')}
              disabled
            />
          )}
        </DialogContent>
      </Dialog>
    </>
  );
}

/** The business a person last worked in ("/glow-salon"), for pages outside any business (Account & security). */
const LAST_BUSINESS_KEY = 'wurk-last-business';
function lastBusiness(): string | null {
  try {
    return window.localStorage.getItem(LAST_BUSINESS_KEY);
  } catch {
    return null;
  }
}

/**
 * Sprint 111: the bell opens a panel (it did nothing): news for the business, and where to choose what reaches your
 * phone. In a business's back office only.
 */
function NotificationsMenu({ base }: { base: string | null }) {
  if (!base) return null;
  return (
    <DropdownMenu>
      <Tooltip content={__('Notifications')}>
        <DropdownMenuTrigger asChild>
          <Button variant="ghost" size="icon" aria-label={__('Notifications')}>
            <Bell />
          </Button>
        </DropdownMenuTrigger>
      </Tooltip>
      <DropdownMenuContent align="end" className="w-72">
        <DropdownMenuLabel>{__('Notifications')}</DropdownMenuLabel>
        <p className="text-fg-muted px-2 pb-2 text-sm">{__('No new notifications.')}</p>
        <DropdownMenuSeparator />
        <DropdownMenuItem asChild>
          <Link href={`${base}/settings/features`}>{__('What’s new in WURK')}</Link>
        </DropdownMenuItem>
        <DropdownMenuItem asChild>
          <Link href={`${base}/settings/notifications`}>{__('Notifications on my phone')}</Link>
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  );
}

function UserMenu({ user }: { user: ShellUser }) {
  const back = typeof window === 'undefined' ? null : lastBusiness();
  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <button
          type="button"
          className="focus-visible:outline-ring cursor-pointer rounded-full focus-visible:outline-2 focus-visible:outline-offset-2"
          aria-label={__('Account menu')}
        >
          <Avatar name={user.name} size="sm" />
        </button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end" className="w-60">
        <DropdownMenuLabel>
          <span className="text-fg block text-sm font-semibold">{user.name}</span>
          <span className="block truncate font-normal">{user.email}</span>
        </DropdownMenuLabel>
        <DropdownMenuSeparator />
        {back && (
          <DropdownMenuItem asChild>
            <Link href={back}>
              <ArrowLeft /> {__('Back to your business')}
            </Link>
          </DropdownMenuItem>
        )}
        <DropdownMenuItem asChild>
          <Link href="/account/security">
            <User /> Account &amp; security
          </Link>
        </DropdownMenuItem>
        <DropdownMenuSeparator />
        <DropdownMenuItem destructive onSelect={() => router.post('/sign-out')}>
          <LogOut /> {__('Sign out')}
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  );
}

/**
 * The sections whose pages carry tabs to each other (Sprint 116.3: everything for selling in one place). 125.3: every
 * working section of a business does the same, so the next page is one tap away on a phone too.
 */
const TABBED_SECTIONS = [
  'Shop',
  'Bookings',
  'Jobs',
  'Sell',
  'Customers',
  'Partners',
  'Marketing',
  'Money',
  'Team',
  'Reports',
  'Website',
  'Messages',
];

/**
 * Sprint 116.3: on a page of a tabbed section (Shop), its pages as tabs across the top — Orders, Products, Stock,
 * Coupons, Delivery, Shop settings — so everything for selling is one tap away, on phones too.
 */
function SectionTabs({ items, collapsed }: { items: NavigationItem[]; collapsed: boolean }) {
  const current = items.find((i) => i.active);
  if (!current || !TABBED_SECTIONS.some((s) => __(s) === current.section)) return null;
  const tabs = items.filter((i) => i.section === current.section);
  if (tabs.length < 2) return null;
  return (
    // 129: where the menu already lists the section (laptops, menu open) the tabs would repeat it — so they show on
    // phones, and on a laptop only while the menu is folded to icons.
    <nav
      data-app-chrome
      aria-label={current.section}
      className={`-mx-4 mb-6 overflow-x-auto px-4 sm:mx-0 sm:px-0 ${collapsed ? '' : 'md:hidden'}`}
    >
      <ul className="border-border flex min-w-max gap-1 border-b">
        {tabs.map((t) => (
          <li key={t.href}>
            <Link
              href={t.href}
              aria-current={t.active ? 'page' : undefined}
              className={`-mb-px inline-flex min-h-11 items-center border-b-2 px-3 text-sm font-medium whitespace-nowrap ${t.active ? 'border-brand-9 text-fg' : 'text-fg-muted hover:text-fg border-transparent'}`}
            >
              {t.label}
            </Link>
          </li>
        ))}
      </ul>
    </nav>
  );
}

/** Mobile bottom navigation: first four items plus "More". */
function BottomNav({ items, onMore }: { items: NavigationItem[]; onMore: () => void }) {
  const primary = items.slice(0, 4);
  return (
    <nav
      data-app-chrome
      aria-label={__('Quick')}
      className="border-border bg-surface/90 fixed inset-x-0 bottom-0 z-40 border-t pb-[env(safe-area-inset-bottom)] backdrop-blur-lg md:hidden"
    >
      <ul className="grid grid-cols-5">
        {primary.map((item) => {
          const Icon = icon(item.icon);
          return (
            <li key={item.href}>
              <Link
                href={item.href}
                aria-current={item.active ? 'page' : undefined}
                className={cn(
                  'flex h-16 flex-col items-center justify-center gap-1 text-[0.6875rem] font-medium',
                  item.active ? 'text-accent-fg' : 'text-fg-muted',
                )}
              >
                <Icon className="size-5" aria-hidden />
                <span className="max-w-full truncate px-1">{item.label}</span>
              </Link>
            </li>
          );
        })}
        <li className="col-start-5">
          <button
            type="button"
            onClick={onMore}
            className="text-fg-muted flex h-16 w-full cursor-pointer flex-col items-center justify-center gap-1 text-[0.6875rem] font-medium"
          >
            <MoreHorizontal className="size-5" aria-hidden />
            {__('More')}
          </button>
        </li>
      </ul>
    </nav>
  );
}

export default function AppShell({ title, user: userProp, children }: AppShellProps) {
  const { navigation, auth, flash, banner, app } = usePage<SharedProps>().props;
  const hq = app?.surface === 'admin';
  const user = userProp ?? auth.user ?? undefined;
  const loading = usePageLoading();

  useEffect(() => {
    // 128.4: a removal says so with an Undo (10 seconds) instead of asking "Are you sure?" first.
    const undo = flash.undo?.url;
    if (flash.status)
      toast.success(
        flash.status,
        undo
          ? {
              duration: 10000,
              action: {
                label: __('Undo'),
                onClick: () => router.post(undo, {}, { preserveScroll: true }),
              },
            }
          : undefined,
      );
    if (flash.warning) toast.warning(flash.warning);
  }, [flash.status, flash.warning, flash.undo?.url]);
  const { resolved } = useTheme();
  const [mobileOpen, setMobileOpen] = useState(false);
  const [collapsed, setCollapsed] = useState(() => {
    try {
      return window.localStorage.getItem(SIDEBAR_KEY) === '1';
    } catch {
      return false;
    }
  });

  const toggleCollapsed = () => {
    setCollapsed((value) => {
      try {
        window.localStorage.setItem(SIDEBAR_KEY, value ? '0' : '1');
      } catch {
        // ignore unavailable storage
      }
      return !value;
    });
  };

  // Sprint 111: remember the business being worked in, for the way back from Account & security.
  const firstSegment = navigation[0]?.href.split('/')[1] ?? '';
  const businessBase = firstSegment !== '' ? `/${firstSegment}` : null; // HQ's menu starts at "/": no business
  const [back] = useState<string | null>(() =>
    typeof window === 'undefined' ? null : lastBusiness(),
  );
  useEffect(() => {
    try {
      if (businessBase) window.localStorage.setItem(LAST_BUSINESS_KEY, businessBase);
    } catch {
      // private mode
    }
  }, [businessBase]);
  // Sprint 111: the menu keeps its place from page to page, and the open page's item is always in view.
  const sideScroll = useRef<HTMLDivElement>(null);
  useLayoutEffect(() => {
    const el = sideScroll.current;
    if (!el) return;
    try {
      el.scrollTop = Number(sessionStorage.getItem(SIDEBAR_SCROLL_KEY) ?? 0);
    } catch {
      // private mode
    }
    el.querySelector<HTMLElement>('[aria-current="page"]')?.scrollIntoView?.({ block: 'nearest' });
  }, []);

  return (
    <TooltipProvider delayDuration={300}>
      <a
        href="#main"
        className="bg-surface sr-only z-50 rounded-lg px-4 py-2 focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
      >
        {__('Skip to content')}
      </a>
      <div className="flex min-h-dvh">
        <aside
          data-sidebar={hq ? 'hq' : 'business'}
          className={cn(
            'wurk-sidebar border-border bg-sidebar sticky top-0 hidden h-dvh shrink-0 flex-col border-r transition-[width] duration-300 ease-[var(--ease-out-expo)] md:flex',
            collapsed ? 'w-[4.5rem]' : 'w-64',
          )}
        >
          <div className={cn('flex h-16 items-center px-5', collapsed && 'justify-center px-0')}>
            <Logo compact={collapsed} hq={hq} />
          </div>
          <div
            ref={sideScroll}
            onScroll={(e) => {
              try {
                sessionStorage.setItem(SIDEBAR_SCROLL_KEY, String(e.currentTarget.scrollTop));
              } catch {
                // private mode: the menu just starts at the top
              }
            }}
            className={cn('flex-1 overflow-y-auto px-3 py-4', collapsed && 'px-2')}
          >
            <NavLinks items={navigation} collapsed={collapsed} />
            {navigation.length === 0 && back && (
              // Sprint 111: Account & security had an empty menu and no way back.
              <Link
                href={back}
                className="text-fg-muted hover:bg-neutral-4 hover:text-fg flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium"
              >
                <ArrowLeft className="size-[1.125rem]" aria-hidden />
                {!collapsed && __('Back to your business')}
              </Link>
            )}
          </div>
          <div className={cn('border-border border-t p-3', collapsed && 'flex justify-center')}>
            <Button
              variant="ghost"
              size={collapsed ? 'icon' : 'sm'}
              onClick={toggleCollapsed}
              aria-label={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}
              aria-expanded={!collapsed}
              className={cn(!collapsed && 'text-fg-muted w-full justify-start')}
            >
              <ChevronsLeft className={cn('transition-transform', collapsed && 'rotate-180')} />
              {!collapsed && 'Collapse'}
            </Button>
          </div>
        </aside>

        <div className="flex min-w-0 flex-1 flex-col">
          <header
            data-app-chrome
            className="border-border bg-canvas/80 sticky top-0 z-30 flex h-16 items-center gap-3 border-b px-4 backdrop-blur-lg sm:px-6"
          >
            <Button
              variant="ghost"
              size="icon"
              className="md:hidden"
              aria-label={__('Open menu')}
              onClick={() => setMobileOpen(true)}
            >
              <Menu />
            </Button>
            {/* Phones: the page's own heading sits just below, and the bar's icons leave no room for the title —
                it showed as one cut-off letter. Shown again where it fits. */}
            <p className="font-display hidden min-w-0 truncate text-base font-semibold sm:block md:hidden">
              {title}
            </p>
            {/* The wide search box from laptops up; phones and tablets (sidebar open) get the icon, so the bar fits. */}
            <div className="hidden lg:block">
              <SearchButton />
            </div>
            <div className="ml-auto flex items-center gap-1">
              <div className="lg:hidden">
                <SearchButton />
              </div>
              <AskWurk />
              <IdeaThanks />
              <HelpPanel />
              <NotificationsMenu base={businessBase} />
              <ThemeMenu />
              {user && (
                <div className="ml-2">
                  <UserMenu user={user} />
                </div>
              )}
            </div>
          </header>

          {banner && (
            <div
              role="alert"
              className={`flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm sm:px-6 lg:px-10 ${banner.tone === 'danger' ? 'bg-danger-3 text-danger-12' : banner.tone === 'warning' ? 'bg-warning-3 text-warning-12' : 'bg-accent-3 text-fg'}`}
            >
              <span className="font-medium">{banner.message}</span>
              {banner.action && (
                <Link
                  href={banner.action.href}
                  className="bg-surface text-fg hover:bg-surface-raised rounded-lg px-3 py-1.5 font-semibold shadow-xs"
                >
                  {banner.action.label}
                </Link>
              )}
            </div>
          )}
          <OfflineBar />
          <main id="main" className="flex-1 px-4 pt-6 pb-28 sm:px-6 md:pb-10 lg:px-10 lg:pt-10">
            <div className="mx-auto w-full max-w-7xl">
              <SectionTabs items={navigation} collapsed={collapsed} />
              {/* 128.4: the next page's shape while it opens; this page stays mounted underneath. */}
              {loading && <PageSkeleton />}
              <div className={loading ? 'hidden' : 'contents'}>
                <GetStarted />
                {children}
              </div>
            </div>
          </main>
        </div>
      </div>

      <BottomNav items={navigation} onMore={() => setMobileOpen(true)} />

      <Sheet open={mobileOpen} onOpenChange={setMobileOpen}>
        <SheetContent
          side="left"
          title={__('Menu')}
          hideTitle
          className="wurk-sidebar bg-sidebar"
          data-sidebar={hq ? 'hq' : 'business'}
        >
          <div className="px-5 pt-5 pb-6">
            <Logo hq={hq} />
          </div>
          <div className="px-3 pb-6">
            <NavLinks items={navigation} />
          </div>
        </SheetContent>
      </Sheet>

      <Toaster theme={resolved} />
      <UxQuestion />
    </TooltipProvider>
  );
}

const TaskRating = lazy(() => import('@/components/ux/TaskRating'));
const SusSurvey = lazy(() => import('@/components/ux/SusSurvey'));

/** Sprint 127: "Was that easy?" after a key task, or the SUS survey once — one question at a time, loaded only then. */
function UxQuestion() {
  const { props } = usePage<{
    ux?: {
      task?: {
        id: string;
        label: string;
        ask: boolean;
        next?: { label: string; href: string } | null;
      } | null;
      sus?: boolean;
      sus_url?: string;
    } | null;
  }>();
  const ux = props.ux;
  if (ux?.task?.ask || ux?.task?.next) {
    return (
      <Suspense fallback={null}>
        <TaskRating key={ux.task.id} task={ux.task} />
      </Suspense>
    );
  }
  if (ux?.sus && ux.sus_url) {
    return (
      <Suspense fallback={null}>
        <SusSurvey url={ux.sus_url} />
      </Suspense>
    );
  }
  return null;
}

/** Sprint 102: the thank-you pop-ups for owners' ideas, when this person has one to see. */
function IdeaThanks() {
  const { props } = usePage<{ notices?: { items: unknown[] } | null }>();
  if (!props.notices?.items?.length) return null;
  return (
    <Suspense fallback={null}>
      <IdeaNotices />
    </Suspense>
  );
}
