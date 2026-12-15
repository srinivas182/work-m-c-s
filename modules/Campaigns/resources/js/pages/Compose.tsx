import { Head, router, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Button } from '@/design-system/components/button';
import { Card, CardContent } from '@/design-system/components/card';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { PageHeader } from '@/design-system/components/feedback';
import { HelpTip } from '@/components/HelpTip';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Draft {
  name: string;
  channel: string;
  segment: string;
  subject: string;
  body: string;
}
/** Sprint 119.1: a filter for "Customers I choose" (had a service, bought a product, visits, spend…). */
interface Filter {
  key: string;
  label: string;
  options: { value: string; label: string }[] | null;
  unit: string;
}
type Rule = { key: string; value: string };

interface Estimate {
  recipients: number;
  credits: number;
  spendable: number | null;
  enough: boolean;
}

/** A new campaign: who, what, and what it will cost before anything is sent. */
export default function Compose({
  segments,
  branches,
  draft,
  filters = [],
  saved = [],
}: {
  segments: Record<string, string>;
  branches: { id: string; name: string }[];
  draft: Draft | null;
  filters?: Filter[];
  saved?: { id: string; name: string; rules: Rule[] }[];
}) {
  const [saveName, setSaveName] = useState('');
  const base = window.location.pathname.replace(/\/new$/, '');
  const form = useForm({
    name: draft?.name ?? '',
    channel: draft?.channel ?? 'email',
    segment: draft?.segment ?? 'all',
    branch_id: '',
    subject: draft?.subject ?? '',
    body: draft?.body ?? '',
    rules: [] as Rule[],
  });
  const custom = form.data.segment === 'custom';
  const rulesKey = JSON.stringify(form.data.rules);
  const setRule = (i: number, patch: Partial<Rule>) =>
    form.setData(
      'rules',
      form.data.rules.map((r, k) => (k === i ? { ...r, ...patch } : r)),
    );
  const addRule = () => {
    const f = filters[0];
    if (f)
      form.setData('rules', [
        ...form.data.rules,
        { key: f.key, value: f.options?.[0]?.value ?? '1' },
      ]);
  };
  const [estimate, setEstimate] = useState<Estimate | null>(null);
  useEffect(() => {
    if (form.data.segment === 'branch' && !form.data.branch_id) return;
    const rules = JSON.parse(rulesKey) as Rule[];
    if (form.data.segment === 'custom' && rules.length === 0) return; // nothing chosen yet
    const q = new URLSearchParams({
      channel: form.data.channel,
      segment: form.data.segment,
      branch_id: form.data.branch_id,
    });
    rules.forEach((r, i) => {
      q.append(`rules[${i}][key]`, r.key);
      q.append(`rules[${i}][value]`, r.value);
    });
    fetch(`${base}/estimate?${q}`, { headers: { Accept: 'application/json' } })
      .then((r) => (r.ok ? r.json() : null))
      .then(setEstimate)
      .catch(() => setEstimate(null));
  }, [base, form.data.channel, form.data.segment, form.data.branch_id, rulesKey]);
  const sms = form.data.channel === 'sms';
  return (
    <AppShell title={__('New campaign')}>
      <Head title={__('New campaign')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('New campaign')}
          description={__(
            'Only customers who agreed to hear from you receive it. {first_name} is replaced with each customer’s first name.',
          )}
        />
        <Card>
          <CardContent className="pt-6">
            <form
              aria-label={__('New campaign')}
              className="grid gap-3 text-sm"
              onSubmit={(e) => {
                e.preventDefault();
                form.post(`${base}/new`);
              }}
            >
              <Field label={__('Name (for you)')} error={form.errors.name}>
                <Input
                  value={form.data.name}
                  onChange={(e) => form.setData('name', e.target.value)}
                />
              </Field>
              <Field label={__('Send by')}>
                <select
                  className="border-border bg-bg h-10 w-full rounded-md border px-3"
                  value={form.data.channel}
                  onChange={(e) => form.setData('channel', e.target.value)}
                >
                  <option value="email">{__('Email (free)')}</option>
                  <option value="sms">{__('SMS (uses credits)')}</option>
                </select>
              </Field>
              <p className="text-fg-muted flex items-center gap-1">
                {__('Only customers who agreed to hear from you are included.')}{' '}
                <HelpTip>
                  {__(
                    'Customers agree when they tick “Send me offers” at checkout, when booking or on your forms. Anyone who opts out is removed straight away.',
                  )}
                </HelpTip>
              </p>
              <Field label={__('Who')} error={form.errors.segment}>
                <select
                  className="border-border bg-bg h-10 w-full rounded-md border px-3"
                  value={form.data.segment}
                  onChange={(e) => form.setData('segment', e.target.value)}
                >
                  {Object.entries(segments)
                    .filter(([k]) => k !== 'branch' || branches.length > 0)
                    .filter(([k]) => k !== 'custom' || filters.length > 0)
                    .map(([k, label]) => (
                      <option key={k} value={k}>
                        {label}
                      </option>
                    ))}
                </select>
              </Field>
              {custom && saved.length > 0 && (
                <div className="flex flex-wrap items-center gap-2">
                  <span className="text-fg-muted">{__('Saved:')}</span>
                  {saved.map((a) => (
                    <span key={a.id} className="inline-flex items-center gap-1">
                      <Button
                        type="button"
                        size="sm"
                        variant="secondary"
                        onClick={() => form.setData('rules', a.rules)}
                      >
                        {a.name}
                      </Button>
                      <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        aria-label={`${__('Remove saved audience')} ${a.name}`}
                        onClick={() =>
                          router.delete(`${base}/audiences/${a.id}`, {
                            preserveScroll: true,
                            preserveState: true,
                          })
                        }
                      >
                        ×
                      </Button>
                    </span>
                  ))}
                </div>
              )}
              {custom && (
                <fieldset className="border-border grid gap-2 rounded-lg border p-3">
                  <legend className="px-1 font-medium">{__('Customers who…')}</legend>
                  {form.data.rules.map((r, i) => {
                    const f = filters.find((x) => x.key === r.key);
                    return (
                      <div key={i} className="flex flex-wrap items-center gap-2">
                        {i > 0 && <span className="text-fg-muted">{__('and')}</span>}
                        <select
                          aria-label={`${__('Rule')} ${i + 1}`}
                          className="border-border bg-bg h-10 rounded-md border px-3"
                          value={r.key}
                          onChange={(e) => {
                            const nf = filters.find((x) => x.key === e.target.value);
                            setRule(i, {
                              key: e.target.value,
                              value: nf?.options?.[0]?.value ?? '1',
                            });
                          }}
                        >
                          {filters.map((x) => (
                            <option key={x.key} value={x.key}>
                              {x.label}
                            </option>
                          ))}
                        </select>
                        {f?.options ? (
                          <select
                            aria-label={`${f.label}: ${__('which')}`}
                            className="border-border bg-bg h-10 rounded-md border px-3"
                            value={r.value}
                            onChange={(e) => setRule(i, { value: e.target.value })}
                          >
                            {f.options.map((o) => (
                              <option key={o.value} value={o.value}>
                                {o.label}
                              </option>
                            ))}
                          </select>
                        ) : (
                          <span className="flex items-center gap-1">
                            {f?.unit === 'R' && <span>R</span>}
                            <Input
                              type="number"
                              min={0}
                              aria-label={`${f?.label ?? ''}: ${__('how many')}`}
                              className="w-28"
                              value={r.value}
                              onChange={(e) => setRule(i, { value: e.target.value })}
                            />
                            {f?.unit !== 'R' && <span>{f?.unit}</span>}
                          </span>
                        )}
                        <Button
                          type="button"
                          size="sm"
                          variant="ghost"
                          aria-label={`${__('Remove rule')} ${i + 1}`}
                          onClick={() =>
                            form.setData(
                              'rules',
                              form.data.rules.filter((_, k) => k !== i),
                            )
                          }
                        >
                          {__('Remove')}
                        </Button>
                      </div>
                    );
                  })}
                  {form.data.rules.length < 5 && (
                    <Button
                      type="button"
                      size="sm"
                      variant="secondary"
                      className="justify-self-start"
                      onClick={addRule}
                    >
                      {form.data.rules.length === 0 ? __('Add a rule') : __('Add another rule')}
                    </Button>
                  )}
                  {form.data.rules.length > 0 && (
                    <div className="flex flex-wrap items-end gap-2">
                      <Field label={__('Save these rules as (optional)')}>
                        <Input
                          value={saveName}
                          maxLength={80}
                          onChange={(e) => setSaveName(e.target.value)}
                        />
                      </Field>
                      <Button
                        type="button"
                        size="sm"
                        variant="secondary"
                        disabled={saveName.trim() === ''}
                        onClick={() =>
                          router.post(
                            `${base}/audiences`,
                            { name: saveName, rules: form.data.rules },
                            {
                              preserveScroll: true,
                              preserveState: true,
                              onSuccess: () => setSaveName(''),
                            },
                          )
                        }
                      >
                        {__('Save audience')}
                      </Button>
                    </div>
                  )}
                  {(form.errors as Record<string, string | undefined>).rules && (
                    <p role="alert" className="text-danger text-sm">
                      {(form.errors as Record<string, string | undefined>).rules}
                    </p>
                  )}
                </fieldset>
              )}
              {form.data.segment === 'branch' && (
                <Field label={__('Branch')} error={form.errors.branch_id}>
                  <select
                    className="border-border bg-bg h-10 w-full rounded-md border px-3"
                    value={form.data.branch_id}
                    onChange={(e) => form.setData('branch_id', e.target.value)}
                  >
                    <option value="">{__('Choose a branch')}</option>
                    {branches.map((b) => (
                      <option key={b.id} value={b.id}>
                        {b.name}
                      </option>
                    ))}
                  </select>
                </Field>
              )}
              {!sms && (
                <Field label={__('Subject')} error={form.errors.subject}>
                  <Input
                    value={form.data.subject}
                    onChange={(e) => form.setData('subject', e.target.value)}
                  />
                </Field>
              )}
              <Field
                label={sms ? `Message (${form.data.body.length}/300)` : 'Message'}
                error={form.errors.body}
              >
                <textarea
                  className="border-border bg-bg min-h-40 w-full rounded-md border p-3"
                  value={form.data.body}
                  onChange={(e) => form.setData('body', e.target.value)}
                />
              </Field>
              <p
                role="status"
                className={estimate && !estimate.enough ? 'text-danger' : 'text-fg-muted'}
              >
                {custom && form.data.rules.length === 0
                  ? __('Add a rule to see how many customers it reaches.')
                  : estimate === null
                    ? ''
                    : `${estimate.recipients} ${estimate.recipients === 1 ? 'customer' : 'customers'}${sms ? ` · about ${estimate.credits} credits${estimate.spendable !== null ? ` · you have ${estimate.spendable}` : ''}` : ''}${estimate.enough ? '' : ' — not enough credits'}`}
              </p>
              <Button type="submit" className="justify-self-start" loading={form.processing}>
                {__('Save and preview')}
              </Button>
            </form>
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}
