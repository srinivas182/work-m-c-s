import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/design-system/components/button';
import { Card, CardContent } from '@/design-system/components/card';
import { PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input, Textarea } from '@/design-system/components/input';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/design-system/components/select';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

const NOBODY = '_nobody';

/** Jobs → New job (Sprint 103): a walk-in, a phone call or a WhatsApp, as a job card in under a minute. */
export default function Create({
  team,
  suggested,
}: {
  team: { id: string; name: string }[];
  suggested: { id: string; name: string; open: number } | null;
}) {
  const form = useForm({
    customer_name: '',
    customer_phone: '',
    customer_email: '',
    kind: 'bring_in',
    subject: '',
    registration: '',
    mileage: '',
    address: '',
    problem: '',
    source: 'walk_in',
    assigned_to: suggested?.id ?? '',
    ready_by: '',
  });
  const base = '/' + window.location.pathname.split('/')[1] + '/jobs';
  const onSite = form.data.kind === 'on_site';

  return (
    <AppShell title={__('New job')}>
      <Head title={__('New job')} />
      <div className="grid max-w-2xl gap-6">
        <PageHeader
          title={__('New job')}
          description={__(
            'The customer gets a link to follow the job, approve the quote and message you.',
          )}
        />
        <Card>
          <CardContent className="pt-5">
            <form
              className="grid gap-5"
              onSubmit={(e) => {
                e.preventDefault();
                form.post(base);
              }}
            >
              <div className="grid gap-4 sm:grid-cols-2">
                <Field label={__('Customer’s name')} error={form.errors.customer_name} required>
                  <Input
                    value={form.data.customer_name}
                    onChange={(e) => form.setData('customer_name', e.target.value)}
                    autoComplete="off"
                  />
                </Field>
                <Field
                  label={__('Mobile number')}
                  hint={__('Updates go here (WhatsApp or SMS).')}
                  error={form.errors.customer_phone}
                >
                  <Input
                    type="tel"
                    value={form.data.customer_phone}
                    onChange={(e) => form.setData('customer_phone', e.target.value)}
                  />
                </Field>
                <Field label={__('Email (optional)')} error={form.errors.customer_email}>
                  <Input
                    type="email"
                    value={form.data.customer_email}
                    onChange={(e) => form.setData('customer_email', e.target.value)}
                  />
                </Field>
                <Field label={__('Where’s the work?')}>
                  {(control) => (
                    <Select value={form.data.kind} onValueChange={(v) => form.setData('kind', v)}>
                      <SelectTrigger {...control}>
                        <SelectValue />
                      </SelectTrigger>
                      <SelectContent>
                        <SelectItem value="bring_in">{__('They bring it in')}</SelectItem>
                        <SelectItem value="on_site">{__('At their place')}</SelectItem>
                      </SelectContent>
                    </Select>
                  )}
                </Field>
              </div>
              <Field
                label={__('What’s it on?')}
                hint={onSite ? __('e.g. Geyser, 12 Oak Street') : __('e.g. VW Polo 2016')}
                error={form.errors.subject}
                required
              >
                <Input
                  value={form.data.subject}
                  onChange={(e) => form.setData('subject', e.target.value)}
                />
              </Field>
              {onSite ? (
                <Field label={__('Address')} error={form.errors.address}>
                  <Input
                    value={form.data.address}
                    onChange={(e) => form.setData('address', e.target.value)}
                  />
                </Field>
              ) : (
                <div className="grid gap-4 sm:grid-cols-2">
                  <Field label={__('Registration (if a vehicle)')} error={form.errors.registration}>
                    <Input
                      value={form.data.registration}
                      onChange={(e) => form.setData('registration', e.target.value)}
                    />
                  </Field>
                  <Field label={__('Mileage (if a vehicle)')} error={form.errors.mileage}>
                    <Input
                      inputMode="numeric"
                      value={form.data.mileage}
                      onChange={(e) => form.setData('mileage', e.target.value)}
                    />
                  </Field>
                </div>
              )}
              <Field label={__('What needs doing?')} error={form.errors.problem} required>
                <Textarea
                  rows={4}
                  value={form.data.problem}
                  onChange={(e) => form.setData('problem', e.target.value)}
                />
              </Field>
              <div className="grid gap-4 sm:grid-cols-2">
                <Field
                  label={__('Who’s doing it?')}
                  hint={
                    suggested
                      ? __('Suggested: :name, with :n open jobs.', {
                          name: suggested.name,
                          n: String(suggested.open),
                        })
                      : undefined
                  }
                >
                  {(control) => (
                    <Select
                      value={form.data.assigned_to || NOBODY}
                      onValueChange={(v) => form.setData('assigned_to', v === NOBODY ? '' : v)}
                    >
                      <SelectTrigger {...control}>
                        <SelectValue />
                      </SelectTrigger>
                      <SelectContent>
                        <SelectItem value={NOBODY}>{__('Decide later')}</SelectItem>
                        {team.map((m) => (
                          <SelectItem key={m.id} value={m.id}>
                            {m.name}
                          </SelectItem>
                        ))}
                      </SelectContent>
                    </Select>
                  )}
                </Field>
                <Field label={__('Ready by (optional)')} error={form.errors.ready_by}>
                  <Input
                    type="datetime-local"
                    value={form.data.ready_by}
                    onChange={(e) => form.setData('ready_by', e.target.value)}
                  />
                </Field>
              </div>
              <div>
                <Button type="submit" disabled={form.processing}>
                  {__('Create job')}
                </Button>
              </div>
            </form>
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}
