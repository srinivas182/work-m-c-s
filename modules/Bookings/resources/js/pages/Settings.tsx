import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { Checkbox } from '@/design-system/components/choice';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { rand } from '@/lib/money';
import { CalendarClock } from 'lucide-react';
import { __, currencySymbol } from '@/i18n';

interface Service {
  id: string;
  name: string;
  description: string | null;
  duration_minutes: number;
  buffer_before_minutes: number;
  buffer_after_minutes: number;
  price_cents: number;
  deposit_type: 'none' | 'fixed' | 'percent' | 'full';
  deposit_when: 'always' | 'online';
  location_type: 'in_person' | 'online' | 'either';
  deposit_value: number;
  active: boolean;
  members: string[];
  branches?: { branch: string; price_cents: number | null }[]; // none = every branch
}
interface Props {
  services: Service[];
  team: { id: string; name: string }[];
  hours: {
    member_id: string;
    branch_id: string | null;
    weekday: number;
    starts: string;
    ends: string;
  }[];
  branches: { id: string; name: string }[];
  canSettings: boolean;
  timeOff: {
    id: string;
    member_id: string | null;
    starts_at: string;
    ends_at: string;
    reason: string | null;
  }[];
  timezone: string;
  cardPayments: string[];
  health: {
    on: boolean;
    consent: string;
    registrations: Record<string, { council: string; number: string }>;
  };
  policy: { hours: number; text: string; default: string };
  video: {
    links: { default: string | null; members: Record<string, string> };
    connection: {
      provider: 'google' | 'zoom' | 'fixed';
      account_label: string | null;
      fixed_url: string | null;
    } | null;
    available: { google: boolean; zoom: boolean };
  };
  messages: {
    channel: 'email' | 'sms' | 'whatsapp';
    remind_24h: boolean;
    remind_2h: boolean;
    available: { sms: boolean; whatsapp: boolean };
  };
}

const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
const base = () => window.location.pathname.replace(/\/settings$/, '');
const selectClass = 'h-10 w-full rounded-md border border-border bg-bg px-3 text-sm';

function ServiceForm({
  service,
  team,
  branches,
  onDone,
}: {
  service: Service | null;
  team: Props['team'];
  branches: Props['branches'];
  onDone: () => void;
}) {
  const [everywhere, setEverywhere] = useState((service?.branches ?? []).length === 0);
  const [offered, setOffered] = useState<Record<string, string>>(
    Object.fromEntries(
      (service?.branches ?? []).map((b) => [
        b.branch,
        b.price_cents === null ? '' : String(b.price_cents / 100),
      ]),
    ),
  );
  const form = useForm({
    name: service?.name ?? '',
    description: service?.description ?? '',
    duration_minutes: service?.duration_minutes ?? 60,
    buffer_before_minutes: service?.buffer_before_minutes ?? 0,
    buffer_after_minutes: service?.buffer_after_minutes ?? 0,
    price: service ? service.price_cents / 100 : 0,
    deposit_type: service?.deposit_type ?? 'none',
    deposit_when: service?.deposit_when ?? 'always',
    location_type: service?.location_type ?? 'in_person',
    deposit_value: service?.deposit_value ?? 0,
    active: service?.active ?? true,
    members: service?.members ?? team.map((m) => m.id),
  });
  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    form.transform(({ price, ...d }) => ({
      ...d,
      price_cents: Math.round(Number(price) * 100),
      ...(branches.length > 1
        ? {
            branches: everywhere
              ? []
              : Object.entries(offered).map(([branch, p]) => ({
                  branch,
                  price_cents: p === '' ? null : Math.round(Number(p) * 100),
                })),
          }
        : {}),
    }));
    const options = { preserveScroll: true, onSuccess: onDone };
    if (service) form.put(`${base()}/services/${service.id}`, options);
    else form.post(`${base()}/services`, options);
  };
  const minutes = (
    key: 'duration_minutes' | 'buffer_before_minutes' | 'buffer_after_minutes',
    label: string,
    hint?: string,
  ) => (
    <Field label={label} hint={hint} error={form.errors[key]}>
      <Input
        type="number"
        min={key === 'duration_minutes' ? 5 : 0}
        step={5}
        value={form.data[key]}
        onChange={(e) => form.setData(key, Number(e.target.value))}
      />
    </Field>
  );
  return (
    <form
      onSubmit={submit}
      className="border-border grid gap-4 rounded-lg border p-4"
      aria-label={service ? `Edit ${service.name}` : 'Add a service'}
    >
      <Field label={__('Name')} error={form.errors.name}>
        <Input
          value={form.data.name}
          maxLength={120}
          onChange={(e) => form.setData('name', e.target.value)}
        />
      </Field>
      <div className="grid gap-4 sm:grid-cols-3">
        {minutes('duration_minutes', 'Length (minutes)', 'In steps of 5.')}
        {minutes('buffer_before_minutes', 'Buffer before (minutes)', 'Preparation time.')}
        {minutes('buffer_after_minutes', 'Buffer after (minutes)', 'Clean-up time.')}
      </div>
      <div className="grid gap-4 sm:grid-cols-2">
        <Field
          label={__('Where')}
          error={(form.errors as Record<string, string | undefined>).location_type}
        >
          <select
            className={selectClass}
            value={form.data.location_type}
            onChange={(e) =>
              form.setData('location_type', e.target.value as Service['location_type'])
            }
          >
            <option value="in_person">{__('In person')}</option>
            <option value="online">{__('Online')}</option>
            <option value="either">{__('The client chooses')}</option>
          </select>
        </Field>
        <Field
          label={__('Deposit')}
          hint={__('Paid when booking online (once your bank is connected).')}
          error={form.errors.deposit_type}
        >
          <select
            className={selectClass}
            value={form.data.deposit_type}
            onChange={(e) =>
              form.setData('deposit_type', e.target.value as Service['deposit_type'])
            }
          >
            <option value="none">{__('No deposit')}</option>
            <option value="fixed">{__('A fixed amount')}</option>
            <option value="percent">{__('A percentage of the price')}</option>
            <option value="full">{__('The full price')}</option>
          </select>
        </Field>
        {form.data.location_type === 'either' && form.data.deposit_type !== 'none' && (
          <Field
            label={__('Charge it')}
            error={(form.errors as Record<string, string | undefined>).deposit_when}
          >
            <select
              className={selectClass}
              value={form.data.deposit_when}
              onChange={(e) =>
                form.setData('deposit_when', e.target.value as Service['deposit_when'])
              }
            >
              <option value="always">{__('Always')}</option>
              <option value="online">{__('Only for online appointments')}</option>
            </select>
          </Field>
        )}
        {form.data.deposit_type !== 'none' && form.data.deposit_type !== 'full' && (
          <Field
            label={
              form.data.deposit_type === 'percent'
                ? __('Deposit (%)')
                : __('Deposit (:currency)', { currency: currencySymbol() })
            }
            error={form.errors.deposit_value}
          >
            <Input
              type="number"
              min={0}
              step={form.data.deposit_type === 'percent' ? 1 : 0.01}
              value={
                form.data.deposit_type === 'percent'
                  ? form.data.deposit_value
                  : form.data.deposit_value / 100
              }
              onChange={(e) =>
                form.setData(
                  'deposit_value',
                  form.data.deposit_type === 'percent'
                    ? Number(e.target.value)
                    : Math.round(Number(e.target.value) * 100),
                )
              }
            />
          </Field>
        )}
      </div>
      <Field
        label={__('Price (:currency)', { currency: currencySymbol() })}
        hint={__('0 shows “Ask us”.')}
        error={(form.errors as Record<string, string | undefined>).price_cents}
      >
        <Input
          type="number"
          min={0}
          step="0.01"
          value={form.data.price}
          onChange={(e) => form.setData('price', Number(e.target.value))}
        />
      </Field>
      <fieldset className="grid gap-2">
        <legend className="mb-1 text-sm font-medium">{__('Who does it')}</legend>
        {team.map((m) => (
          <label key={m.id} className="flex items-center gap-2 text-sm">
            <Checkbox
              checked={form.data.members.includes(m.id)}
              onCheckedChange={(on) =>
                form.setData(
                  'members',
                  on ? [...form.data.members, m.id] : form.data.members.filter((id) => id !== m.id),
                )
              }
            />
            {m.name}
          </label>
        ))}
        {form.errors.members && <p className="text-danger-11 text-sm">{form.errors.members}</p>}
      </fieldset>
      {branches.length > 1 && (
        <fieldset className="grid gap-2">
          <legend className="mb-1 text-sm font-medium">{__('Offered at')}</legend>
          <label className="flex items-center gap-2 text-sm">
            <Checkbox checked={everywhere} onCheckedChange={(on) => setEverywhere(on === true)} />
            {__('Every branch (including new ones), at this price')}
          </label>
          {!everywhere &&
            branches.map((b) => (
              <div key={b.id} className="flex flex-wrap items-center gap-3 text-sm">
                <label className="flex items-center gap-2">
                  <Checkbox
                    checked={b.id in offered}
                    onCheckedChange={(on) =>
                      setOffered(
                        on === true
                          ? { ...offered, [b.id]: '' }
                          : Object.fromEntries(
                              Object.entries(offered).filter(([id]) => id !== b.id),
                            ),
                      )
                    }
                  />
                  {b.name}
                </label>
                {b.id in offered && (
                  <label className="flex items-center gap-2">
                    {__('Price here (R, optional)')}
                    <Input
                      type="number"
                      min={0}
                      step={0.01}
                      className="w-28"
                      value={offered[b.id]}
                      onChange={(e) => setOffered({ ...offered, [b.id]: e.target.value })}
                    />
                  </label>
                )}
              </div>
            ))}
        </fieldset>
      )}
      <div className="flex gap-2">
        <Button type="submit" loading={form.processing}>
          {__('Save service')}
        </Button>
        <Button type="button" variant="ghost" onClick={onDone}>
          {__('Cancel')}
        </Button>
        {service && (
          <Button
            type="button"
            variant="ghost"
            className="text-danger-11 ml-auto"
            onClick={() =>
              router.delete(`${base()}/services/${service.id}`, {
                preserveScroll: true,
                onSuccess: onDone,
              })
            }
          >
            {__('Delete service')}
          </Button>
        )}
      </div>
    </form>
  );
}

function HoursEditor({
  member,
  hours,
  branch,
}: {
  member: Props['team'][number];
  hours: Props['hours'];
  branch: string | null;
}) {
  // Up to two stretches a day; the gap between them is a break.
  const initial = DAYS.map((_, d) =>
    hours
      .filter(
        (h) =>
          h.member_id === member.id &&
          h.weekday === d &&
          (branch === null || h.branch_id === branch),
      )
      .map((h) => ({ starts: h.starts, ends: h.ends })),
  );
  const [days, setDays] = useState(initial);
  const [saving, setSaving] = useState(false);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const set = (d: number, value: { starts: string; ends: string }[]) =>
    setDays(days.map((v, i) => (i === d ? value : v)));
  const save = () => {
    setSaving(true);
    router.put(
      `${base()}/hours/${member.id}`,
      {
        branch,
        hours: days.flatMap((stretches, weekday) => stretches.map((s) => ({ weekday, ...s }))),
      },
      {
        preserveScroll: true,
        onFinish: () => setSaving(false),
        onError: (e) => setErrors(e),
        onSuccess: () => setErrors({}),
      },
    );
  };
  return (
    <section aria-label={`${member.name}’s hours`} className="grid gap-3">
      <h3 className="font-medium">{member.name}</h3>
      {DAYS.map((day, d) => {
        const stretches = days[d] ?? [];
        return (
          <div key={day} className="grid gap-2 sm:grid-cols-[8rem_1fr] sm:items-center">
            <label className="flex items-center gap-2 text-sm">
              <Checkbox
                checked={stretches.length > 0}
                onCheckedChange={(on) => set(d, on ? [{ starts: '09:00', ends: '17:00' }] : [])}
              />
              {day}
            </label>
            <div className="flex flex-wrap items-center gap-2">
              {stretches.length === 0 && (
                <span className="text-fg-muted text-sm">{__('Not working')}</span>
              )}
              {stretches.map((s, i) => (
                <span key={i} className="flex items-center gap-1">
                  <Input
                    aria-label={`${day} start ${i + 1}`}
                    type="time"
                    step={300}
                    className="w-28"
                    value={s.starts}
                    onChange={(e) =>
                      set(
                        d,
                        stretches.map((x, j) => (j === i ? { ...x, starts: e.target.value } : x)),
                      )
                    }
                  />
                  <span aria-hidden>–</span>
                  <Input
                    aria-label={`${day} end ${i + 1}`}
                    type="time"
                    step={300}
                    className="w-28"
                    value={s.ends}
                    onChange={(e) =>
                      set(
                        d,
                        stretches.map((x, j) => (j === i ? { ...x, ends: e.target.value } : x)),
                      )
                    }
                  />
                  {i > 0 && (
                    // Sprint 111: a break added by mistake can be taken away again.
                    <Button
                      type="button"
                      size="icon"
                      variant="ghost"
                      aria-label={`Remove the break on ${day}`}
                      onClick={() =>
                        set(
                          d,
                          stretches.filter((_, j) => j !== i),
                        )
                      }
                    >
                      ×
                    </Button>
                  )}
                </span>
              ))}
              {stretches.length === 1 && (
                <Button
                  type="button"
                  size="sm"
                  variant="ghost"
                  aria-label={`Add a break on ${day}`}
                  onClick={() => set(d, [...stretches, { starts: '13:00', ends: '17:00' }])}
                >
                  {__('Add a break')}
                </Button>
              )}
            </div>
          </div>
        );
      })}
      {Object.values(errors).length > 0 && (
        <p role="alert" className="text-danger-11 text-sm">
          {Object.values(errors)[0]}
        </p>
      )}
      <Button type="button" className="justify-self-start" loading={saving} onClick={save}>
        {__('Save')} {member.name}
        {__('’s hours')}
      </Button>
    </section>
  );
}

function HealthCard({ health, team }: Pick<Props, 'health' | 'team'>) {
  const [editing, setEditing] = useState<string | null>(null);
  const reg = useForm({ council: 'HPCSA', number: '' });
  return (
    <Card id="health-practice" className="scroll-mt-24">
      <CardHeader>
        <CardTitle>{__('Health practice')}</CardTitle>
        <CardDescription>
          {__(
            'For doctors, therapists and other health professionals. When it’s on, online consultations show each practitioner’s registration number, and patients must agree to the video-consultation terms before booking.',
          )}
        </CardDescription>
      </CardHeader>
      <CardContent className="grid gap-4">
        <label className="flex items-center gap-2 text-sm font-medium">
          <Checkbox
            checked={health.on}
            onCheckedChange={(on) =>
              router.put(
                `${base()}/health`,
                { health_practice: on === true },
                { preserveScroll: true },
              )
            }
          />
          {__('We’re a health practice')}
        </label>
        {health.on && (
          <details className="border-border rounded-lg border p-3 text-sm">
            <summary className="cursor-pointer font-medium">
              {__('The terms patients agree to')}
            </summary>
            <p className="text-fg-muted mt-2">{health.consent}</p>
          </details>
        )}
        <ul className="grid gap-2" aria-label={__('Practitioner registrations')}>
          {team.map((m) => {
            const r = health.registrations[m.id];
            return (
              <li
                key={m.id}
                className="border-border flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3 text-sm"
              >
                <span>
                  <strong>{m.name}</strong> —{' '}
                  {r ? `${r.council} ${r.number}` : 'no registration number'}
                </span>
                <Button
                  variant="ghost"
                  size="sm"
                  aria-label={`${r ? 'Change' : 'Add'} registration for ${m.name}`}
                  onClick={() => {
                    setEditing(m.id);
                    reg.setData({ council: r?.council ?? 'HPCSA', number: r?.number ?? '' });
                  }}
                >
                  {r ? 'Change' : 'Add'}
                </Button>
                {editing === m.id && (
                  <form
                    aria-label={`Registration for ${m.name}`}
                    className="grid w-full gap-2 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
                    onSubmit={(e) => {
                      e.preventDefault();
                      reg.put(`${base()}/registrations/${m.id}`, {
                        preserveScroll: true,
                        onSuccess: () => setEditing(null),
                      });
                    }}
                  >
                    <Field label={__('Council')} error={reg.errors.council}>
                      <Input
                        value={reg.data.council}
                        maxLength={60}
                        onChange={(e) => reg.setData('council', e.target.value)}
                      />
                    </Field>
                    <Field label={__('Registration number')} error={reg.errors.number}>
                      <Input
                        value={reg.data.number}
                        maxLength={40}
                        onChange={(e) => reg.setData('number', e.target.value)}
                      />
                    </Field>
                    <Button type="submit" loading={reg.processing}>
                      {__('Save')}
                    </Button>
                  </form>
                )}
              </li>
            );
          })}
        </ul>
      </CardContent>
    </Card>
  );
}

function VideoCard({ video, team }: Pick<Props, 'video' | 'team'>) {
  const form = useForm({
    default: video.links.default ?? '',
    members: Object.fromEntries(team.map((m) => [m.id, video.links.members[m.id] ?? ''])) as Record<
      string,
      string
    >,
  });
  const errors = form.errors as Record<string, string | undefined>;
  const c = video.connection;
  const name = { google: 'Google Meet', zoom: 'Zoom', fixed: 'Your meeting link' };
  const connectable = (['google', 'zoom'] as const).filter((p) => video.available[p]); // only if WURK enables account connections
  return (
    <Card id="meeting-links" className="scroll-mt-24">
      <CardHeader>
        <CardTitle>{__('Meeting links')}</CardTitle>
        <CardDescription>
          {__(
            'For online appointments and classes. Paste each person’s Google Meet or Zoom link — clients get the link of the person they booked with.',
          )}
        </CardDescription>
      </CardHeader>
      <CardContent className="grid gap-4">
        <p className="border-border rounded-lg border p-3 text-sm">
          <strong>{__('Tip:')}</strong>{' '}
          {__(
            'turn on the waiting room in Zoom, or let guests in from the lobby in Google Meet — then you decide who joins, even if a link is shared.',
          )}
        </p>
        <form
          aria-label={__('Meeting links')}
          className="grid gap-3"
          onSubmit={(e) => {
            e.preventDefault();
            form.transform((d) => ({
              default: d.default || null,
              members: Object.fromEntries(
                Object.entries(d.members).map(([k, v]) => [k, v || null]),
              ),
            }));
            form.put(`${base()}/video/links`, { preserveScroll: true });
          }}
        >
          {team.map((m) => (
            <Field key={m.id} label={`${m.name}’s link`} error={errors[`members.${m.id}`]}>
              <Input
                type="url"
                placeholder="https://"
                value={form.data.members[m.id] ?? ''}
                onChange={(e) =>
                  form.setData('members', { ...form.data.members, [m.id]: e.target.value })
                }
              />
            </Field>
          ))}
          <Field
            label={__('For the whole business (optional)')}
            hint={__('Used for anyone without their own link.')}
            error={errors.default}
          >
            <Input
              type="url"
              placeholder="https://"
              value={form.data.default}
              onChange={(e) => form.setData('default', e.target.value)}
            />
          </Field>
          {errors.members && <p className="text-danger text-sm">{errors.members}</p>}
          <Button
            type="submit"
            variant="secondary"
            className="justify-self-start"
            loading={form.processing}
          >
            {__('Save meeting links')}
          </Button>
        </form>
        {(connectable.length > 0 || (c && c.provider !== 'fixed')) && (
          <div className="border-border flex flex-wrap items-center gap-2 border-t pt-4 text-sm">
            {c && c.provider !== 'fixed' ? (
              <>
                <span>
                  <strong>{name[c.provider]}</strong>
                  {c.account_label ? ` — ${c.account_label}` : ''}{' '}
                  {__('is connected: each appointment gets its own private link.')}
                </span>
                <Button
                  variant="ghost"
                  size="sm"
                  onClick={() => router.delete(`${base()}/video`, { preserveScroll: true })}
                >
                  {__('Disconnect')}
                </Button>
              </>
            ) : (
              connectable.map((p) => (
                <a
                  key={p}
                  href={`${base()}/video/connect/${p}`}
                  className="border-border inline-flex h-10 items-center rounded-md border px-4 font-medium"
                >
                  {__('Or connect')} {name[p]}
                </a>
              ))
            )}
          </div>
        )}
      </CardContent>
    </Card>
  );
}

function MessagesCard({ messages }: Pick<Props, 'messages'>) {
  const form = useForm({
    channel: messages.channel,
    remind_24h: messages.remind_24h,
    remind_2h: messages.remind_2h,
  });
  const options: {
    value: Props['messages']['channel'];
    label: string;
    note: string;
    on: boolean;
  }[] = [
    { value: 'email', label: 'Email', note: 'Free.', on: true },
    {
      value: 'sms',
      label: 'SMS',
      note: 'Uses WURK Credits. If credits run out, messages go by email instead.',
      on: messages.available.sms,
    },
    {
      value: 'whatsapp',
      label: 'WhatsApp',
      note: 'Uses WURK Credits. If credits run out, messages go by email instead.',
      on: messages.available.whatsapp,
    },
  ];
  return (
    <Card id="reminders" className="scroll-mt-24">
      <CardHeader>
        <CardTitle>{__('Confirmations and reminders')}</CardTitle>
        <CardDescription>
          {__(
            'Customers get a confirmation, reminders, and a message if their booking moves or is cancelled — in WURK’s standard wording, with a link to change or cancel.',
          )}
        </CardDescription>
      </CardHeader>
      <CardContent>
        <form
          aria-label={__('Confirmations and reminders')}
          className="grid gap-4"
          onSubmit={(e) => {
            e.preventDefault();
            form.put(`${base()}/messages`, { preserveScroll: true });
          }}
        >
          <fieldset className="grid gap-2">
            <legend className="mb-1 text-sm font-medium">{__('Send messages by')}</legend>
            {options.map((o) => (
              <label
                key={o.value}
                className={`flex items-start gap-2 text-sm ${o.on ? '' : 'text-fg-muted'}`}
              >
                <input
                  type="radio"
                  name="channel"
                  className="mt-1"
                  value={o.value}
                  disabled={!o.on}
                  checked={form.data.channel === o.value}
                  onChange={() => form.setData('channel', o.value)}
                />
                <span>
                  <strong>{o.label}</strong> — {o.on ? o.note : 'not switched on yet.'}
                </span>
              </label>
            ))}
          </fieldset>
          <fieldset className="grid gap-2">
            <legend className="mb-1 text-sm font-medium">{__('Reminders')}</legend>
            <label className="flex items-center gap-2 text-sm">
              <Checkbox
                checked={form.data.remind_24h}
                onCheckedChange={(on) => form.setData('remind_24h', on === true)}
              />
              {__('24 hours before')}
            </label>
            <label className="flex items-center gap-2 text-sm">
              <Checkbox
                checked={form.data.remind_2h}
                onCheckedChange={(on) => form.setData('remind_2h', on === true)}
              />
              {__('2 hours before')}
            </label>
          </fieldset>
          <Button
            type="submit"
            variant="secondary"
            className="justify-self-start"
            loading={form.processing}
          >
            {__('Save message settings')}
          </Button>
        </form>
      </CardContent>
    </Card>
  );
}

function DepositsCard({ cardPayments, policy }: Pick<Props, 'cardPayments' | 'policy'>) {
  const rules = useForm({ hours: policy.hours, text: policy.text });
  return (
    <Card id="deposits" className="scroll-mt-24">
      <CardHeader>
        <CardTitle>{__('Deposits and cancellations')}</CardTitle>
        <CardDescription>
          {__(
            'Deposits are paid straight into your bank account through Paystack — WURK never holds your money. Set a deposit on each service.',
          )}
        </CardDescription>
      </CardHeader>
      <CardContent className="grid gap-6">
        {cardPayments.length > 0 ? (
          <p className="border-border rounded-lg border p-3">
            {__('Deposits are paid through your')}{' '}
            <strong>
              {cardPayments.map((p) => (p === 'yoco' ? 'Yoco' : 'PayFast')).join(' or ')}
            </strong>{' '}
            {__('account — straight to you.')}
          </p>
        ) : (
          <p className="text-fg-muted text-sm">
            {__('To take deposits, connect PayFast or Yoco under')}{' '}
            <a
              className="underline"
              href={`${window.location.pathname.split('/').slice(0, 2).join('/')}/settings/payments`}
            >
              {__('Settings → How customers pay')}
            </a>
            {__('. Bookings work without deposits in the meantime.')}
          </p>
        )}
        <form
          aria-label={__('Cancellation policy')}
          className="grid gap-4"
          onSubmit={(e) => {
            e.preventDefault();
            rules.put(`${base()}/policy`, { preserveScroll: true });
          }}
        >
          <Field
            label={__('Free cancellation until (hours before)')}
            hint={__(
              'Cancel in time: the deposit is refunded. Later, or a missed booking: it’s kept.',
            )}
            error={rules.errors.hours}
          >
            <Input
              type="number"
              min={0}
              max={168}
              className="w-32"
              value={rules.data.hours}
              onChange={(e) => rules.setData('hours', Number(e.target.value))}
            />
          </Field>
          <Field
            label={__('Policy wording (optional)')}
            hint={__('Shown to customers. Leave empty to use the standard wording.')}
            error={rules.errors.text}
          >
            <textarea
              className="border-border bg-bg min-h-24 w-full rounded-md border p-3 text-sm"
              placeholder={policy.default}
              maxLength={2000}
              value={rules.data.text}
              onChange={(e) => rules.setData('text', e.target.value)}
            />
          </Field>
          <Button
            type="submit"
            variant="secondary"
            className="justify-self-start"
            loading={rules.processing}
          >
            {__('Save policy')}
          </Button>
        </form>
      </CardContent>
    </Card>
  );
}

export default function Settings({
  services,
  team,
  hours,
  branches,
  canSettings,
  timeOff,
  timezone,
  cardPayments,
  health,
  policy,
  messages,
  video,
}: Props) {
  const [hoursBranch, setHoursBranch] = useState<string | null>(branches[0]?.id ?? null);
  const [editing, setEditing] = useState<Service | 'new' | null>(
    services.length === 0 ? 'new' : null,
  );
  const off = useForm({ member_id: '', starts_at: '', ends_at: '', reason: '' });
  const who = (id: string | null) =>
    id === null ? 'Everyone' : (team.find((m) => m.id === id)?.name ?? 'A team member');
  const when = (iso: string) =>
    new Date(iso).toLocaleString('en-ZA', {
      timeZone: timezone,
      dateStyle: 'medium',
      timeStyle: 'short',
    });

  return (
    <AppShell title={__('Booking settings')}>
      <Head title={__('Booking settings')} />
      <div className="grid max-w-4xl gap-8">
        <PageHeader
          title={__('Booking settings')}
          description={`What customers can book, who does it and when. Times are in ${timezone}.`}
        />
        {/* 125.3: a long page — jump straight to the part you need. */}
        <nav aria-label={__('On this page')} className="flex flex-wrap gap-2 text-sm">
          {[
            ['services', __('Services')],
            ['deposits', __('Deposits and cancellations')],
            ['reminders', __('Confirmations and reminders')],
            ['team-hours', __('Team hours')],
            ['time-off', __('Time off')],
          ].map(([id, label]) => (
            <a
              key={id}
              href={`#${id}`}
              className="border-border bg-surface hover:border-border-strong rounded-full border px-3 py-1.5 font-medium"
            >
              {label}
            </a>
          ))}
        </nav>

        <Card id="services" className="scroll-mt-24">
          <CardHeader>
            <CardTitle>{__('Services')}</CardTitle>
            <CardDescription>{__('What customers can book online.')}</CardDescription>
          </CardHeader>
          <CardContent className="grid gap-4">
            {services.length === 0 && editing !== 'new' && (
              <EmptyState
                icon={CalendarClock}
                title={__('No services yet')}
                description={__('Add your first bookable service.')}
              />
            )}
            {cardPayments.length === 0 && services.some((s) => s.deposit_type !== 'none') && (
              // Sprint 107: a deposit set with no way to take it is easy to miss — customers book without paying.
              <p role="status" className="bg-warning-3 text-warning-12 rounded-lg p-3 text-sm">
                {__(
                  'Deposits aren’t being taken yet: customers book without paying because no card payments are connected.',
                )}{' '}
                <a
                  className="font-medium underline"
                  href={`${window.location.pathname.split('/').slice(0, 2).join('/')}/settings/payments`}
                >
                  {__('Connect card payments')}
                </a>
              </p>
            )}
            <ul className="grid gap-2">
              {services.map((s) =>
                editing !== 'new' && editing?.id === s.id ? (
                  <li key={s.id}>
                    <ServiceForm
                      service={s}
                      team={team}
                      branches={branches}
                      onDone={() => setEditing(null)}
                    />
                  </li>
                ) : (
                  <li
                    key={s.id}
                    className="border-border flex items-center justify-between gap-3 rounded-lg border p-3"
                  >
                    <div>
                      <p className="font-medium">{s.name}</p>
                      <p className="text-fg-muted text-sm">
                        {s.duration_minutes} {__('min')}
                        {s.buffer_after_minutes
                          ? ` + ${s.buffer_after_minutes} min after`
                          : ''} · {s.price_cents ? rand(s.price_cents) : 'Ask us'} ·{' '}
                        {s.members.map((id) => who(id)).join(', ')}
                      </p>
                    </div>
                    {canSettings && (
                      <Button
                        size="sm"
                        variant="secondary"
                        aria-label={`Edit ${s.name}`}
                        onClick={() => setEditing(s)}
                      >
                        {__('Edit')}
                      </Button>
                    )}
                  </li>
                ),
              )}
            </ul>
            {editing === 'new' ? (
              <ServiceForm
                service={null}
                team={team}
                branches={branches}
                onDone={() => setEditing(null)}
              />
            ) : (
              canSettings && (
                <Button
                  variant="secondary"
                  className="justify-self-start"
                  onClick={() => setEditing('new')}
                >
                  {__('Add a service')}
                </Button>
              )
            )}
          </CardContent>
        </Card>

        {canSettings && (
          <>
            <DepositsCard cardPayments={cardPayments} policy={policy} />
            <MessagesCard messages={messages} />
            <VideoCard video={video} team={team} />
            <HealthCard health={health} team={team} />
          </>
        )}

        <Card id="team-hours" className="scroll-mt-24">
          <CardHeader>
            <CardTitle>{__('Team hours')}</CardTitle>
            <CardDescription>
              {__('When each person can be booked. Add a second stretch for a lunch break.')}
            </CardDescription>
          </CardHeader>
          <CardContent className="grid gap-8">
            {branches.length > 1 && (
              <label className="flex items-center gap-2 text-sm font-medium">
                {__('Hours at')}
                <select
                  className="border-border bg-bg h-10 rounded-md border px-3"
                  value={hoursBranch ?? ''}
                  onChange={(e) => setHoursBranch(e.target.value)}
                >
                  {branches.map((b) => (
                    <option key={b.id} value={b.id}>
                      {b.name}
                    </option>
                  ))}
                </select>
              </label>
            )}
            {team.map((m) => (
              <HoursEditor
                key={`${m.id}-${hoursBranch ?? 'all'}`}
                member={m}
                hours={hours}
                branch={branches.length > 1 ? hoursBranch : null}
              />
            ))}
          </CardContent>
        </Card>

        <Card id="time-off" className="scroll-mt-24">
          <CardHeader>
            <CardTitle>{__('Time off')}</CardTitle>
            <CardDescription>
              {__('Holidays, leave and public holidays. Nobody can book these times.')}
            </CardDescription>
          </CardHeader>
          <CardContent className="grid gap-4">
            {timeOff.length > 0 && (
              <ul className="grid gap-2">
                {timeOff.map((t) => (
                  <li
                    key={t.id}
                    className="border-border flex items-center justify-between gap-3 rounded-lg border p-3 text-sm"
                  >
                    <span>
                      <strong>{who(t.member_id)}</strong> · {when(t.starts_at)} – {when(t.ends_at)}
                      {t.reason ? ` · ${t.reason}` : ''}
                    </span>
                    <Button
                      size="sm"
                      variant="ghost"
                      aria-label={`Remove time off: ${who(t.member_id)} ${when(t.starts_at)}`}
                      onClick={() =>
                        router.delete(`${base()}/time-off/${t.id}`, { preserveScroll: true })
                      }
                    >
                      {__('Remove')}
                    </Button>
                  </li>
                ))}
              </ul>
            )}
            <form
              aria-label={__('Add time off')}
              className="grid gap-4 sm:grid-cols-2"
              onSubmit={(e) => {
                e.preventDefault();
                off.transform((d) => ({
                  ...d,
                  member_id: d.member_id === '' ? null : d.member_id,
                }));
                off.post(`${base()}/time-off`, {
                  preserveScroll: true,
                  onSuccess: () => off.reset(),
                });
              }}
            >
              <Field label={__('Who')} error={off.errors.member_id}>
                <select
                  className={selectClass}
                  value={off.data.member_id}
                  onChange={(e) => off.setData('member_id', e.target.value)}
                >
                  <option value="">{__('Everyone (the business is closed)')}</option>
                  {team.map((m) => (
                    <option key={m.id} value={m.id}>
                      {m.name}
                    </option>
                  ))}
                </select>
              </Field>
              <Field label={__('Reason (optional)')} error={off.errors.reason}>
                <Input
                  value={off.data.reason}
                  maxLength={120}
                  onChange={(e) => off.setData('reason', e.target.value)}
                />
              </Field>
              <Field label={__('From')} error={off.errors.starts_at}>
                <Input
                  type="datetime-local"
                  step={300}
                  value={off.data.starts_at}
                  onChange={(e) => off.setData('starts_at', e.target.value)}
                />
              </Field>
              <Field label={__('Until')} error={off.errors.ends_at}>
                <Input
                  type="datetime-local"
                  step={300}
                  value={off.data.ends_at}
                  onChange={(e) => off.setData('ends_at', e.target.value)}
                />
              </Field>
              <Button type="submit" className="justify-self-start" loading={off.processing}>
                {__('Add time off')}
              </Button>
            </form>
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}
