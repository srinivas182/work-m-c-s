import { useForm } from '@inertiajs/react';
import { useState } from 'react';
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
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { __ } from '@/i18n';

export interface Journey {
  key: string;
  name: string;
  about: string;
  fits: boolean;
  on: boolean;
  channel: 'email' | 'sms';
  subject: string;
  body: string;
  days: number | null;
  reached: number;
  last: string | null;
}

/**
 * Sprint 119.3: ready-made journeys — switch one on and WURK sends it each morning to the customers it fits (only those
 * who agreed), each customer at most once in a while. Every run shows below as a campaign with its results.
 */
export default function Journeys({ journeys, base }: { journeys: Journey[]; base: string }) {
  const usable = journeys.filter((j) => j.fits);
  if (usable.length === 0) return null;
  return (
    <Card>
      <CardHeader>
        <CardTitle>{__('Automatic journeys')}</CardTitle>
        <CardDescription>
          {__(
            'Switch one on and WURK sends it by itself each morning to the customers it fits. You can change the words.',
          )}
        </CardDescription>
      </CardHeader>
      <CardContent className="divide-border grid divide-y">
        {usable.map((j) => (
          <JourneyRow key={j.key} j={j} base={base} />
        ))}
      </CardContent>
    </Card>
  );
}

function JourneyRow({ j, base }: { j: Journey; base: string }) {
  const [open, setOpen] = useState(false);
  const form = useForm({
    on: j.on,
    channel: j.channel,
    subject: j.subject,
    body: j.body,
    days: j.days,
  });
  const save = (on: boolean) => {
    form.transform((d) => ({ ...d, on }));
    form.put(`${base}/journeys/${j.key}`, {
      preserveScroll: true,
      onSuccess: () => setOpen(false),
    });
  };
  const id = `journey-${j.key}`;
  return (
    <div className="grid gap-3 py-4 first:pt-0 last:pb-0">
      <div className="flex flex-wrap items-center gap-3">
        <div className="min-w-0 flex-1">
          <label htmlFor={id} className="flex items-center gap-2 font-medium">
            {j.name} {j.on && <Badge tone="success">{__('On')}</Badge>}
          </label>
          <p className="text-fg-muted text-sm">{j.about}</p>
          {j.reached > 0 && (
            <p className="text-fg-muted text-xs">
              {__('Reached :n customers so far', { n: j.reached })}
              {j.last ? ` · ${__('last on')} ${j.last.slice(0, 10)}` : ''}
            </p>
          )}
        </div>
        <Button size="sm" variant="secondary" onClick={() => setOpen(!open)} aria-expanded={open}>
          {open ? __('Close') : __('Change the message')}
        </Button>
        <Switch
          id={id}
          checked={j.on}
          disabled={form.processing}
          onCheckedChange={(v) => save(v)}
          aria-label={`${j.name}: ${j.on ? __('on') : __('off')}`}
        />
      </div>
      {open && (
        <form
          className="grid gap-3 text-sm"
          aria-label={`${j.name}: ${__('message')}`}
          onSubmit={(e) => {
            e.preventDefault();
            save(j.on);
          }}
        >
          <Field label={__('Send by')}>
            <select
              className="border-border bg-bg h-10 w-full rounded-md border px-3"
              value={form.data.channel}
              onChange={(e) => form.setData('channel', e.target.value as 'email' | 'sms')}
            >
              <option value="email">{__('Email (free)')}</option>
              <option value="sms">{__('SMS (uses credits)')}</option>
            </select>
          </Field>
          {j.days !== null && (
            <Field label={__('After how many days away')} error={form.errors.days}>
              <Input
                type="number"
                min={14}
                max={730}
                className="w-32"
                value={form.data.days ?? ''}
                onChange={(e) =>
                  form.setData('days', e.target.value === '' ? null : Number(e.target.value))
                }
              />
            </Field>
          )}
          {form.data.channel === 'email' && (
            <Field label={__('Subject')} error={form.errors.subject}>
              <Input
                value={form.data.subject}
                onChange={(e) => form.setData('subject', e.target.value)}
              />
            </Field>
          )}
          <Field label={__('Message')} error={form.errors.body}>
            <textarea
              className="border-border bg-bg min-h-32 w-full rounded-md border p-3"
              value={form.data.body}
              maxLength={form.data.channel === 'sms' ? 300 : 10000}
              onChange={(e) => form.setData('body', e.target.value)}
            />
          </Field>
          <Button type="submit" size="sm" className="justify-self-start" loading={form.processing}>
            {__('Save message')}
          </Button>
        </form>
      )}
    </div>
  );
}
