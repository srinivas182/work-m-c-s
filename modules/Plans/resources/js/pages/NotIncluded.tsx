import { Head, Link } from '@inertiajs/react';
import { Sparkles } from 'lucide-react';
import { Button } from '@/design-system/components/button';
import { EmptyState } from '@/design-system/components/feedback';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

/** A feature outside the business's package, with the way to get it (Sprint 107: change package in Billing). */
export default function NotIncluded({
  module,
  upgrade,
}: {
  module: string;
  upgrade: string | null;
}) {
  return (
    <AppShell title={module}>
      <Head title={module} />
      <EmptyState
        icon={Sparkles}
        title={`${module} isn’t in your package`}
        description={
          upgrade
            ? __(
                'Change to a package that includes it, or add just this feature. Upgrades start straight away.',
              )
            : __('Ask the business owner to change the package in Billing.')
        }
        action={
          upgrade ? (
            <Button asChild>
              <Link href={upgrade}>{__('See packages')}</Link>
            </Button>
          ) : undefined
        }
      />
    </AppShell>
  );
}
