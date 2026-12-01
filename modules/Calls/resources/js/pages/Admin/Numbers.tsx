import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

function Row({ n }: { n: { number: string; business: string | null } }) {
  const [handle, setHandle] = useState(n.business ?? '');
  return (
    <li className="border-border flex flex-wrap items-end gap-3 rounded-lg border p-3">
      <span className="font-mono font-semibold">{n.number}</span>
      <Field label={__('Business address (handle)')}>
        <Input
          value={handle}
          placeholder="glow-salon"
          onChange={(e) => setHandle(e.target.value)}
        />
      </Field>
      <Button
        size="sm"
        variant="secondary"
        onClick={() =>
          router.put(
            `/call-numbers/${encodeURIComponent(n.number)}`,
            { business: handle },
            { preserveScroll: true },
          )
        }
      >
        {handle === '' ? __('Free it') : __('Assign')}
      </Button>
    </li>
  );
}

/** Admin → Call numbers (Sprint 35). */
export default function Numbers({
  numbers,
}: {
  numbers: { number: string; business: string | null }[];
}) {
  const form = useForm({ number: '+27', business: '' });
  return (
    <AppShell title={__('Call numbers')}>
      <Head title={__('Call numbers')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('Call numbers')}
          description={__(
            'Numbers bought from the voice provider (Admin → Connections → Africa’s Talking voice). Point each number’s voice callback at /webhooks/voice/{webhook token}, then give it to a business.',
          )}
        />
        <Card>
          <CardHeader>
            <CardTitle>{__('Add a number')}</CardTitle>
          </CardHeader>
          <CardContent>
            <form
              className="flex flex-wrap items-end gap-3"
              onSubmit={(e) => {
                e.preventDefault();
                form.post('/call-numbers', { preserveScroll: true, onSuccess: () => form.reset() });
              }}
            >
              <Field label={__('Number')} error={form.errors.number}>
                <Input
                  value={form.data.number}
                  onChange={(e) => form.setData('number', e.target.value.replace(/\s/g, ''))}
                />
              </Field>
              <Field label={__('For business (optional)')} error={form.errors.business}>
                <Input
                  value={form.data.business}
                  onChange={(e) => form.setData('business', e.target.value)}
                />
              </Field>
              <Button type="submit" loading={form.processing}>
                {__('Add')}
              </Button>
            </form>
          </CardContent>
        </Card>
        <ul className="grid gap-2">
          {numbers.map((n) => (
            <Row key={n.number} n={n} />
          ))}
        </ul>
      </div>
    </AppShell>
  );
}
