import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { Checkbox, Switch } from '@/design-system/components/choice';
import { PageHeader } from '@/design-system/components/feedback';
import { Label } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Stage {
  key: string;
  label: string;
  tell: boolean;
}

/** Jobs → Job settings (Sprint 103): on or off, and the stages in the business's own words. */
export default function Settings({
  enabled,
  byDefault,
  stages,
}: {
  enabled: boolean;
  byDefault: boolean;
  stages: Stage[];
}) {
  const form = useForm({ enabled, stages });
  const base = '/' + window.location.pathname.split('/')[1] + '/jobs/settings';
  const set = (i: number, patch: Partial<Stage>) =>
    form.setData(
      'stages',
      form.data.stages.map((s, j) => (j === i ? { ...s, ...patch } : s)),
    );

  return (
    <AppShell title={__('Job settings')}>
      <Head title={__('Job settings')} />
      <div className="grid max-w-2xl gap-6">
        <PageHeader
          title={__('Job settings')}
          description={
            byDefault
              ? __('Jobs suit your kind of business, so they’re on unless you switch them off.')
              : __(
                  'Switch jobs on if you take on work that gets quoted and done over hours or days.',
                )
          }
        />
        <form
          className="grid gap-6"
          onSubmit={(e) => {
            e.preventDefault();
            form.put(base, { preserveScroll: true });
          }}
        >
          <Card>
            <CardContent className="flex items-center gap-3 pt-5">
              <Switch
                id="jobs-on"
                checked={form.data.enabled}
                onCheckedChange={(v) => form.setData('enabled', v)}
              />
              <Label htmlFor="jobs-on">{__('Use jobs in my business')}</Label>
            </CardContent>
          </Card>
          <Card>
            <CardHeader>
              <CardTitle>{__('Stages')}</CardTitle>
              <p className="text-fg-muted text-sm">
                {__(
                  'Name them the way your customers would. Ticked stages send the customer a message with their link.',
                )}
              </p>
            </CardHeader>
            <CardContent className="grid gap-3">
              {form.data.stages.map((s, i) => (
                <div key={s.key} className="grid grid-cols-[1fr_auto] items-center gap-3">
                  <Input
                    aria-label={__('Name of stage :n', { n: String(i + 1) })}
                    value={s.label}
                    maxLength={40}
                    onChange={(e) => set(i, { label: e.target.value })}
                  />
                  <div className="flex items-center gap-2">
                    <Checkbox
                      id={`tell-${s.key}`}
                      checked={s.tell}
                      onCheckedChange={(v) => set(i, { tell: v === true })}
                    />
                    <Label htmlFor={`tell-${s.key}`} className="font-normal">
                      {__('Tell the customer')}
                    </Label>
                  </div>
                </div>
              ))}
            </CardContent>
          </Card>
          <div>
            <Button type="submit" disabled={form.processing}>
              {__('Save')}
            </Button>
          </div>
        </form>
      </div>
    </AppShell>
  );
}
