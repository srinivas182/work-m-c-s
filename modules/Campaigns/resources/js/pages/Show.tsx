import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Button } from '@/design-system/components/button';
import { Card, CardContent } from '@/design-system/components/card';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { PageHeader } from '@/design-system/components/feedback';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Props {
  campaign: {
    id: string;
    name: string;
    channel: 'email' | 'sms';
    status: string;
    subject: string | null;
    body: string;
    scheduled_at: string | null;
    sent_at: string | null;
  };
  segment: string;
  estimate: {
    recipients: number;
    credits: number;
    spendable: number | null;
    enough: boolean;
  } | null;
}

/** A campaign: preview, test, then send now or schedule. */
export default function Show({ campaign: c, segment, estimate }: Props) {
  const errors = (usePage().props.errors ?? {}) as Record<string, string | undefined>;
  const schedule = useForm({ when: 'later', at: '' });
  const base = window.location.pathname;
  const open = c.status === 'draft' || c.status === 'scheduled';
  return (
    <AppShell title={c.name}>
      <Head title={c.name} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={c.name}
          description={`${c.channel === 'sms' ? 'SMS' : 'Email'} to: ${segment}`}
        />
        {errors.send && (
          <p role="alert" className="text-danger text-sm">
            {errors.send}
          </p>
        )}
        {c.status === 'review' && (
          // Sprint 130: a new business's first big campaign waits for WURK's check.
          <p role="status" className="bg-warning-3 text-warning-12 rounded-lg p-3 text-sm">
            {__(
              'Waiting for WURK’s check. This is your first big campaign, so WURK looks at it before it goes out — usually within a few working hours. It sends by itself once approved, and you’ll get a notification.',
            )}
          </p>
        )}
        <PhonePreview channel={c.channel} subject={c.subject} body={c.body} />
        <Card>
          <CardContent className="grid gap-2 pt-6 text-sm">
            {c.subject && (
              <p>
                <strong>{__('Subject:')}</strong> {c.subject}
              </p>
            )}
            <p className="whitespace-pre-wrap">{c.body}</p>
          </CardContent>
        </Card>
        {open && estimate && (
          <Card>
            <CardContent className="grid gap-3 pt-6 text-sm">
              <p className={estimate.enough ? '' : 'text-danger'}>
                {__('Goes to')} {estimate.recipients}{' '}
                {estimate.recipients === 1 ? 'customer' : 'customers'}
                {c.channel === 'sms'
                  ? ` · about ${estimate.credits} credits${estimate.spendable !== null ? ` · you have ${estimate.spendable}` : ''}`
                  : ' · free'}
                {estimate.enough ? '' : ' — not enough credits'}
              </p>
              {estimate.recipients === 0 && (
                // Sprint 110: why "Send" can't be pressed — only customers who agreed to hear from you get campaigns.
                <p className="bg-warning-3 text-warning-12 rounded-lg p-3">
                  {__(
                    'Nobody in this group can receive it yet. Campaigns only go to customers who agreed to hear from you (the “Send me news and offers” box on your forms and bookings, or ticked on their contact), and who have',
                  )}{' '}
                  {c.channel === 'sms' ? __('a phone number.') : __('an email address.')}
                </p>
              )}
              {c.status === 'scheduled' && (
                <p>
                  {__('Scheduled for')} {c.scheduled_at}.
                </p>
              )}
              <div className="flex flex-wrap gap-2">
                <Button
                  variant="secondary"
                  onClick={() => router.post(`${base}/test`, {}, { preserveScroll: true })}
                >
                  {__('Send me a test')}
                </Button>
                <Button
                  disabled={!estimate.enough || estimate.recipients === 0}
                  onClick={() => {
                    if (window.confirm(`Send to ${estimate.recipients} customers now?`))
                      router.post(`${base}/send`, { when: 'now' }, { preserveScroll: true });
                  }}
                >
                  {__('Send now')}
                </Button>
                {c.status === 'draft' && (
                  <Button
                    variant="ghost"
                    className="text-danger-11"
                    onClick={() => router.delete(base)}
                  >
                    {__('Delete draft')}
                  </Button>
                )}
              </div>
              <form
                aria-label={__('Schedule')}
                className="flex flex-wrap items-end gap-2"
                onSubmit={(e) => {
                  e.preventDefault();
                  schedule.post(`${base}/send`, { preserveScroll: true });
                }}
              >
                <Field label={__('Or send at')} error={schedule.errors.at}>
                  <Input
                    type="datetime-local"
                    value={schedule.data.at}
                    onChange={(e) => schedule.setData('at', e.target.value)}
                  />
                </Field>
                <Button type="submit" variant="secondary" loading={schedule.processing}>
                  {__('Schedule')}
                </Button>
              </form>
            </CardContent>
          </Card>
        )}
        {c.status === 'sent' && (
          <p className="text-sm">
            {__('Sent')} {c.sent_at}
            {__('. Results are on the Campaigns page.')}
          </p>
        )}
      </div>
    </AppShell>
  );
}

/** How a customer will see it (Sprint 15.6 — the agreed "phone preview"): {first_name} filled in, with the opt-out. */
function PhonePreview({
  channel,
  subject,
  body,
}: {
  channel: 'email' | 'sms';
  subject: string | null;
  body: string;
}) {
  const fill = (t: string) => t.replaceAll('{first_name}', 'Thandi');
  return (
    <figure
      aria-label={__('Phone preview')}
      className="mx-auto w-full max-w-[18rem] rounded-[2rem] border-8 border-neutral-800 bg-white p-3 text-sm text-neutral-900 shadow-sm"
    >
      {channel === 'sms' ? (
        <p className="w-fit max-w-[90%] rounded-2xl rounded-bl-sm bg-neutral-100 px-3 py-2 whitespace-pre-wrap">
          {fill(body)} {__('Stop: https://…/c/…/stop')}
        </p>
      ) : (
        <div className="grid gap-2">
          <p className="font-semibold">{fill(subject ?? '')}</p>
          <p className="whitespace-pre-wrap">{fill(body)}</p>
          <p className="text-xs text-neutral-500">
            {__('You’re getting this because you agreed to hear from us. Stop these messages.')}
          </p>
        </div>
      )}
      <figcaption className="mt-2 text-center text-xs text-neutral-500">
        {__('Preview, with a sample first name')}
      </figcaption>
    </figure>
  );
}
