import { Head, router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Button } from '@/design-system/components/button';
import { __ } from '@/i18n';

/** The influencer's back office layout at my.wurkafrica.com/creator (Sprint 69). */
export function CreatorLayout({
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
    <div className="bg-bg text-fg min-h-screen">
      <Head title={`${title} — WURK for creators`} />
      <header className="border-border flex items-center justify-between gap-3 border-b px-4 py-3">
        <span className="font-semibold">{__('WURK for creators')}</span>
        {signedIn && (
          <span className="flex items-center gap-2">
            <a href="/" className="text-link text-sm underline">
              {__('My WURK')}
            </a>
            <Button size="sm" variant="ghost" onClick={() => router.post('/sign-out')}>
              {__('Sign out')}
            </Button>
          </span>
        )}
      </header>
      <main className="mx-auto grid max-w-3xl gap-6 px-4 py-8">
        <h1 className="text-2xl font-semibold">{title}</h1>
        {status && (
          <p role="status" className="bg-brand-3 rounded-md px-3 py-2 text-sm">
            {status}
          </p>
        )}
        {children}
      </main>
    </div>
  );
}
