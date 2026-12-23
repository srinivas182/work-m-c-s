import { Head, router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Button } from '@/design-system/components/button';
import { __ } from '@/i18n';

/** My WURK's own simple layout (not a business's, not the back office). */
export function MyWurkLayout({
  title,
  signedIn = false,
  children,
}: {
  title: string;
  signedIn?: boolean;
  children: ReactNode;
}) {
  const status = (usePage().props.flash as { status?: string | null } | undefined)?.status;
  return (
    // 126.5: WURK's own look — a dark band with the mark, the page on a card — rather than a plain white page.
    <div className="bg-canvas text-fg min-h-screen">
      <Head title={`${title} — My WURK`} />
      <header className="flex items-center justify-between bg-[#1d1530] px-4 py-3 text-white">
        <span className="flex items-center gap-2 font-semibold">
          <span
            aria-hidden="true"
            className="grid size-7 place-items-center rounded-lg bg-[#5b3fd6] text-sm font-bold"
          >
            W
          </span>
          {__('My WURK')}
        </span>
        {signedIn && (
          <Button
            size="sm"
            variant="ghost"
            className="text-white hover:bg-white/10"
            onClick={() => router.post('/sign-out')}
          >
            {__('Sign out')}
          </Button>
        )}
      </header>
      <main className="mx-auto grid max-w-xl gap-6 px-4 py-8">
        <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
        {status && (
          <p role="status" className="border-success-6 bg-success-3 rounded-lg border p-3 text-sm">
            {status}
          </p>
        )}
        <div className="border-border bg-surface grid gap-5 rounded-2xl border p-5 shadow-xs">
          {children}
        </div>
      </main>
    </div>
  );
}
