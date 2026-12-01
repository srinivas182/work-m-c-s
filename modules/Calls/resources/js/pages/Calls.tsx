import { Head, router, useForm } from '@inertiajs/react';
import { PhoneMissed } from 'lucide-react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { Switch } from '@/design-system/components/choice';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Textarea } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Props {
  number: string | null;
  codes: { no_answer: string; busy: string; unreachable: string; cancel: string } | null;
  settings: { follow_up: boolean; voicemail: boolean; greeting: string };
  calls: {
    id: string;
    caller: string | null;
    at: string;
    seconds: number | null;
    followed_up: string | null;
    summary: string | null;
    transcript: string | null;
    recording: boolean;
    handled: boolean;
  }[];
}

const base = () => '/' + window.location.pathname.split('/')[1] + '/calls';
const VIA: Record<string, string> = {
  whatsapp: 'Sent a WhatsApp',
  sms: 'Sent an SMS',
  none: 'No message sent',
};

/** Customers → Missed calls (Sprint 35). */
export default function Calls({ number, codes, settings, calls }: Props) {
  const form = useForm(settings);
  return (
    <AppShell title={__('Missed calls')}>
      <Head title={__('Missed calls')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('Missed calls')}
          description={__(
            'When you can’t answer, the call rings through to your WURK number. The caller gets a WhatsApp with your booking link straight away — where WURK AI can answer and book around the clock — and can leave a voice message, which you get as text.',
          )}
        />
        <Card>
          <CardHeader>
            <CardTitle>
              {number ? __('Your WURK number: :n', { n: number }) : __('Your WURK number')}
            </CardTitle>
            <CardDescription>
              {number
                ? __(
                    'Dial these codes once on your business phone (they work on Vodacom, MTN, Cell C and Telkom):',
                  )
                : __(
                    'WURK is setting up your number. You’ll see it here, with the codes to forward your calls.',
                  )}
            </CardDescription>
          </CardHeader>
          {codes && (
            <CardContent>
              <dl className="grid gap-2 text-sm sm:grid-cols-2">
                {[
                  [__('When I don’t answer'), codes.no_answer],
                  [__('When I’m on another call'), codes.busy],
                  [__('When my phone is off or has no signal'), codes.unreachable],
                  [__('To undo all of them'), codes.cancel],
                ].map(([label, code]) => (
                  <div key={code} className="bg-sunken rounded-lg p-3">
                    <dt className="text-fg-muted">{label}</dt>
                    <dd className="font-mono text-base font-semibold">{code}</dd>
                  </div>
                ))}
              </dl>
            </CardContent>
          )}
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>{__('What callers get')}</CardTitle>
          </CardHeader>
          <CardContent>
            <form
              className="grid gap-4"
              onSubmit={(e) => {
                e.preventDefault();
                form.put(base(), { preserveScroll: true });
              }}
            >
              <Field label={__('What they hear')} error={form.errors.greeting}>
                <Textarea
                  rows={3}
                  maxLength={300}
                  value={form.data.greeting}
                  onChange={(e) => form.setData('greeting', e.target.value)}
                />
              </Field>
              <label className="flex items-center gap-2 text-sm">
                <Switch
                  checked={form.data.follow_up}
                  onCheckedChange={(v) => form.setData('follow_up', v)}
                />
                {__('Send them a WhatsApp (or SMS) with my booking link')}
              </label>
              <label className="flex items-center gap-2 text-sm">
                <Switch
                  checked={form.data.voicemail}
                  onCheckedChange={(v) => form.setData('voicemail', v)}
                />
                {__('Let them leave a voice message (I get it as text)')}
              </label>
              <Button type="submit" variant="secondary" className="w-fit" loading={form.processing}>
                {__('Save')}
              </Button>
            </form>
          </CardContent>
        </Card>
        {calls.length === 0 ? (
          <EmptyState
            icon={PhoneMissed}
            title={__('No missed calls yet')}
            description={__('Calls that ring through show here.')}
          />
        ) : (
          <ul className="grid gap-3">
            {calls.map((c) => (
              <li key={c.id} className="border-border grid gap-2 rounded-lg border p-4">
                <div className="flex flex-wrap items-center gap-2">
                  <strong>{c.caller ?? __('Unknown number')}</strong>
                  <span className="text-fg-muted text-sm">{new Date(c.at).toLocaleString()}</span>
                  {c.followed_up && (
                    <Badge tone="neutral">{__(VIA[c.followed_up] ?? c.followed_up)}</Badge>
                  )}
                  {c.handled && <Badge tone="success">{__('Done')}</Badge>}
                </div>
                {c.summary && <p className="font-medium">{c.summary}</p>}
                {c.transcript && (
                  <p className="text-fg-muted text-sm whitespace-pre-line">“{c.transcript}”</p>
                )}
                {!c.handled && (
                  <div className="flex flex-wrap gap-2">
                    {c.caller && (
                      <Button asChild size="sm" variant="secondary">
                        <a href={`https://wa.me/${c.caller.replace(/\D/g, '')}`}>
                          {__('WhatsApp them')}
                        </a>
                      </Button>
                    )}
                    {c.caller && (
                      <Button asChild size="sm" variant="ghost">
                        <a href={`tel:${c.caller}`}>{__('Call back')}</a>
                      </Button>
                    )}
                    <Button
                      size="sm"
                      variant="ghost"
                      onClick={() =>
                        router.post(`${base()}/${c.id}/handled`, {}, { preserveScroll: true })
                      }
                    >
                      {__('Mark as done')}
                    </Button>
                  </div>
                )}
              </li>
            ))}
          </ul>
        )}
      </div>
    </AppShell>
  );
}
