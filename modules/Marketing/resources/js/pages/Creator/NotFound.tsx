import { __ } from '@/i18n';
import { CreatorLayout } from '../../components/CreatorLayout';

/** Signed in, but this WURK ID has no influencer profile (Sprint 69). */
export default function CreatorNotFound({ contactUrl }: { contactUrl: string }) {
  return (
    <CreatorLayout title={__('No influencer profile yet')} signedIn>
      <p>
        {__(
          'We couldn’t find an influencer profile for this phone number or email. WURK sets up each profile — ask us to add you, using the number or email you signed in with.',
        )}
      </p>
      <a href={contactUrl} className="text-link underline">
        {__('Ask WURK to add me')}
      </a>
    </CreatorLayout>
  );
}
