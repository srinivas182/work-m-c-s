import { useForm } from '@inertiajs/react';
import { Button } from '@/design-system/components/button';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { __ } from '@/i18n';
import { CreatorLayout } from '../../components/CreatorLayout';

/** Influencers sign in with the phone number or email WURK set up their profile with (Sprint 69). */
export default function CreatorSignIn({ sent }: { sent: string | null }) {
  const ask = useForm({ contact: '' });
  const verify = useForm({ code: '' });
  return (
    <CreatorLayout title={__('Sign in')}>
      <p className="text-fg-muted text-sm">
        {__(
          'For influencers in the WURK directory: complete your profile, answer businesses and see what you earn with each.',
        )}
      </p>
      {!sent ? (
        <form
          aria-label={__('Get a sign-in code')}
          className="grid gap-3"
          onSubmit={(e) => {
            e.preventDefault();
            ask.post('/creator/code');
          }}
        >
          <Field label={__('Phone number or email')} error={ask.errors.contact}>
            <Input
              autoComplete="username"
              value={ask.data.contact}
              onChange={(e) => ask.setData('contact', e.target.value)}
            />
          </Field>
          <Button type="submit" className="justify-self-start" loading={ask.processing}>
            {__('Send me a code')}
          </Button>
        </form>
      ) : (
        <form
          aria-label={__('Enter your code')}
          className="grid gap-3"
          onSubmit={(e) => {
            e.preventDefault();
            verify.post('/creator/verify');
          }}
        >
          <Field label={__('The code we sent to :to', { to: sent })} error={verify.errors.code}>
            <Input
              inputMode="numeric"
              autoComplete="one-time-code"
              value={verify.data.code}
              onChange={(e) => verify.setData('code', e.target.value)}
            />
          </Field>
          <Button type="submit" className="justify-self-start" loading={verify.processing}>
            {__('Sign in')}
          </Button>
        </form>
      )}
      <p className="text-fg-muted text-sm">
        {__('Not listed yet? Ask WURK to add you — a business can also suggest you.')}
      </p>
    </CreatorLayout>
  );
}
