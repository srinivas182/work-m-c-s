import { Head, router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Button } from '@/design-system/components/button';
import { __ } from '@/i18n';

/** The customer portal's own simple layout (not the business back office). */
export function PortalLayout({
  business,
  title,
  signedIn = false,
  children,
}: {
  business: string;
  title: string;
  signedIn?: boolean;
  children: ReactNode;
}) {
  const props = usePage().props;
  const status = (props.flash as { status?: string | null } | undefined)?.status;
  // 125.6: the business's own colour and logo across the top (plain grey before).
  const brand = props.brand as
    { logo: string | null; color: string; on: string } | null | undefined;
  return (
    <div className="bg-bg text-fg min-h-screen">
      <Head title={`${title} — ${business}`} />
      <header
        className="border-border flex items-center justify-between border-b px-4 py-3"
        style={brand ? { background: brand.color, color: brand.on } : undefined}
      >
        <a href="/" className="flex items-center gap-2.5 font-semibold">
          {brand?.logo && (
            <img
              src={brand.logo}
              alt=""
              className="h-8 w-auto max-w-32 rounded bg-white object-contain p-0.5"
            />
          )}
          {business}
        </a>
        {signedIn && (
          <Button
            size="sm"
            variant="ghost"
            style={brand ? { color: brand.on } : undefined}
            onClick={() => router.post('/account/sign-out')}
          >
            {__('Sign out')}
          </Button>
        )}
      </header>
      <main className="mx-auto grid max-w-xl gap-6 px-4 py-8">
        <h1 className="text-2xl font-semibold">{title}</h1>
        {status && (
          <p role="status" className="text-sm">
            {status}
          </p>
        )}
        {children}
      </main>
    </div>
  );
}
