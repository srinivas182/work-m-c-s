import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Users } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { RankBars } from '@/components/charts';
import AppShell from '@/layouts/AppShell';
import { rand } from '@/lib/money';
import { __ } from '@/i18n';

interface Agent {
  id: string;
  name: string;
  code: string;
  status: 'active' | 'suspended' | 'pending';
  source: 'hq' | 'owner' | 'joined';
  joined: string | null;
  months: number | null;
  sponsor_id: string | null;
  sponsor: string | null;
  direct: number;
  team: number;
  businesses: number;
  link: string;
  commission: { pending: number; available: number; paid_out: number };
  owes_since: string | null;
  owes_flag: boolean;
}

/** Admin → Agents: the sponsor hierarchy. */
export default function Agents({
  agents,
  canManage,
  approveJoins,
  pending,
}: {
  agents: Agent[];
  canManage: boolean;
  approveJoins: boolean;
  pending: number;
}) {
  const errors = (usePage().props.errors ?? {}) as Record<string, string | undefined>;
  const add = useForm({ first_name: '', last_name: '', contact: '', sponsor_id: '', months: '' });
  return (
    <AppShell title={__('Agents')}>
      <Head title={__('Agents')} />
      <div className="grid max-w-5xl gap-6">
        <PageHeader
          title={__('Agents')}
          description={__(
            'People who sell WURK packages, in their sponsor hierarchy. Commission runs for life, or for a set number of months from each business’s start.',
          )}
        />
        {/* 132: people who joined from a join page, and whether they wait for approval. */}
        <Card>
          <CardContent className="grid gap-3 pt-6 text-sm">
            <p>
              {__('Anyone can join at')} <span className="font-mono">wurk.co.za/agents/join</span>
              {__(', or with an agent’s own join link. Every business owner is an agent too.')}
            </p>
            <p role="status">
              {pending === 0
                ? __('No one is waiting for approval.')
                : pending === 1
                  ? __('1 person is waiting for approval.')
                  : __(':n people are waiting for approval.', { n: pending })}
            </p>
            {canManage && (
              <label className="flex items-center gap-2">
                <input
                  type="checkbox"
                  className="size-4"
                  checked={approveJoins}
                  onChange={(e) =>
                    router.put(
                      '/agents-joining',
                      { approve: e.target.checked },
                      { preserveScroll: true },
                    )
                  }
                />
                {__('New agents wait for WURK’s approval before their link works')}
              </label>
            )}
          </CardContent>
        </Card>
        {errors.agent && (
          <p role="alert" className="text-danger text-sm">
            {errors.agent}
          </p>
        )}
        {canManage && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Add an agent')}</CardTitle>
            </CardHeader>
            <CardContent>
              <form
                aria-label={__('Add an agent')}
                className="grid gap-3 sm:grid-cols-2"
                onSubmit={(e) => {
                  e.preventDefault();
                  add.post('/agents', { preserveScroll: true, onSuccess: () => add.reset() });
                }}
              >
                <Field label={__('First name')} error={add.errors.first_name}>
                  <Input
                    value={add.data.first_name}
                    onChange={(e) => add.setData('first_name', e.target.value)}
                  />
                </Field>
                <Field label={__('Last name')} error={add.errors.last_name}>
                  <Input
                    value={add.data.last_name}
                    onChange={(e) => add.setData('last_name', e.target.value)}
                  />
                </Field>
                <Field
                  label={__('Phone number or email (they sign in with it)')}
                  error={add.errors.contact}
                >
                  <Input
                    value={add.data.contact}
                    onChange={(e) => add.setData('contact', e.target.value)}
                  />
                </Field>
                <SponsorSelect
                  agents={agents}
                  value={add.data.sponsor_id}
                  onChange={(v) => add.setData('sponsor_id', v)}
                />
                <Field
                  label={__('Commission for (months; empty = lifetime)')}
                  error={add.errors.months}
                >
                  <Input
                    type="number"
                    inputMode="numeric"
                    min="1"
                    value={add.data.months}
                    onChange={(e) => add.setData('months', e.target.value)}
                  />
                </Field>
                <Button
                  type="submit"
                  className="self-end justify-self-start"
                  loading={add.processing}
                >
                  {__('Add agent')}
                </Button>
              </form>
            </CardContent>
          </Card>
        )}
        {/* 125.4: the team at a glance — who brings businesses in, and what's owed. */}
        {agents.length > 0 && (
          <>
            <ul
              aria-label={__('Agents at a glance')}
              className="grid grid-cols-2 gap-3 lg:grid-cols-4"
            >
              {[
                [__('Agents'), String(agents.filter((a) => a.status === 'active').length)],
                [__('Businesses brought'), String(agents.reduce((n, a) => n + a.businesses, 0))],
                [
                  __('Commission to pay'),
                  rand(agents.reduce((n, a) => n + a.commission.available, 0)),
                ],
                [__('Paid out'), rand(agents.reduce((n, a) => n + a.commission.paid_out, 0))],
              ].map(([label, v]) => (
                <li
                  key={label}
                  className="border-border bg-surface grid gap-1 rounded-xl border p-4"
                >
                  <span className="text-fg-muted text-sm">{label}</span>
                  <span className="text-2xl font-semibold tabular-nums">{v}</span>
                </li>
              ))}
            </ul>
            <div className="grid gap-4 lg:grid-cols-2">
              <Card>
                <CardHeader>
                  <CardTitle>{__('Most businesses brought')}</CardTitle>
                </CardHeader>
                <CardContent>
                  <RankBars
                    title={__('Most businesses brought')}
                    points={[...agents]
                      .sort((x, y) => y.businesses - x.businesses)
                      .slice(0, 6)
                      .map((a) => ({ label: a.name, value: a.businesses }))}
                  />
                </CardContent>
              </Card>
              <Card>
                <CardHeader>
                  <CardTitle>{__('Most earned')}</CardTitle>
                </CardHeader>
                <CardContent>
                  <RankBars
                    title={__('Most earned')}
                    points={[...agents]
                      .map((a) => ({
                        label: a.name,
                        value:
                          a.commission.pending + a.commission.available + a.commission.paid_out,
                      }))
                      .sort((x, y) => y.value - x.value)
                      .slice(0, 6)}
                    format={rand}
                  />
                </CardContent>
              </Card>
            </div>
          </>
        )}
        {agents.length === 0 ? (
          <EmptyState
            icon={Users}
            title={__('No agents yet')}
            description={__('Add your first agent above.')}
          />
        ) : (
          <ul aria-label={__('Agents')} className="grid gap-3">
            {agents.map((a) => (
              <AgentRow key={a.id} a={a} agents={agents} canManage={canManage} />
            ))}
          </ul>
        )}
      </div>
    </AppShell>
  );
}

function SponsorSelect({
  agents,
  value,
  onChange,
  except,
}: {
  agents: Agent[];
  value: string;
  onChange: (v: string) => void;
  except?: string;
}) {
  return (
    <Field label={__('Sponsor (the agent above them)')}>
      <select
        className="border-border bg-bg h-10 w-full rounded-md border px-3 text-sm"
        value={value}
        onChange={(e) => onChange(e.target.value)}
      >
        <option value="">{__('No sponsor (top of a team)')}</option>
        {agents
          .filter((x) => x.id !== except)
          .map((x) => (
            <option key={x.id} value={x.id}>
              {x.name} ({x.code})
            </option>
          ))}
      </select>
    </Field>
  );
}

function AgentRow({ a, agents, canManage }: { a: Agent; agents: Agent[]; canManage: boolean }) {
  const [editing, setEditing] = useState(false);
  const [form, setForm] = useState({
    sponsor_id: a.sponsor_id ?? '',
    status: a.status,
    months: a.months === null ? '' : String(a.months),
  });
  return (
    <li
      id={`agent-${a.id}`}
      className="border-border target:bg-accent target:ring-primary grid scroll-mt-24 gap-2 rounded-lg border p-4 text-sm target:ring-2"
    >
      <div className="flex flex-wrap items-center gap-2">
        <strong>{a.name}</strong>
        <span className="font-mono">{a.code}</span>
        {a.status === 'suspended' && <Badge tone="warning">{__('Suspended')}</Badge>}
        {a.status === 'pending' && <Badge tone="warning">{__('Waiting for approval')}</Badge>}
        {a.source === 'owner' && <Badge tone="neutral">{__('Business owner')}</Badge>}
        {a.source === 'joined' && <Badge tone="neutral">{__('Joined online')}</Badge>}
        {canManage && a.status === 'pending' && (
          <Button
            size="sm"
            onClick={() => router.post(`/agents/${a.id}/approve`, {}, { preserveScroll: true })}
          >
            {__('Approve')}: {a.name}
          </Button>
        )}
        {a.owes_since && (
          <Badge tone={a.owes_flag ? 'danger' : 'warning'}>
            {a.owes_flag
              ? `Owes WURK for 90+ days (since ${a.owes_since})`
              : `Owes WURK since ${a.owes_since}`}
          </Badge>
        )}
      </div>
      <p className="text-fg-muted">
        {a.sponsor ? `Sponsor: ${a.sponsor}` : 'No sponsor'} · {a.direct} {__('direct ·')} {a.team}{' '}
        {__('in their team ·')} {a.businesses === 1 ? '1 business' : `${a.businesses} businesses`}{' '}
        {__('· commission')} {a.months === null ? 'for life' : `for ${a.months} months`}
      </p>
      <p>
        {__('Commission:')} {rand(a.commission.available)} {__('available ·')}{' '}
        {rand(a.commission.pending)} {__('pending ·')} {rand(a.commission.paid_out)}{' '}
        {__('paid out')}
      </p>
      <p className="break-all">
        <span className="font-mono">{a.link}</span> ·{' '}
        <a className="underline" href={`/agents/${a.id}/qr.svg`} download>
          {__('QR code')}
        </a>
      </p>
      {canManage &&
        (editing ? (
          <form
            aria-label={`Change ${a.name}`}
            className="grid gap-3 sm:grid-cols-3"
            onSubmit={(e) => {
              e.preventDefault();
              router.put(`/agents/${a.id}`, form, {
                preserveScroll: true,
                onSuccess: () => setEditing(false),
              });
            }}
          >
            <SponsorSelect
              agents={agents}
              value={form.sponsor_id}
              onChange={(v) => setForm({ ...form, sponsor_id: v })}
              except={a.id}
            />
            <Field label={__('Status')}>
              <select
                className="border-border bg-bg h-10 w-full rounded-md border px-3"
                value={form.status}
                onChange={(e) => setForm({ ...form, status: e.target.value as Agent['status'] })}
              >
                <option value="active">{__('Active')}</option>
                <option value="suspended">{__('Suspended')}</option>
                {a.status === 'pending' && (
                  <option value="pending">{__('Waiting for approval')}</option>
                )}
              </select>
            </Field>
            <Field label={__('Commission for (months; empty = lifetime)')}>
              <Input
                type="number"
                inputMode="numeric"
                min="1"
                value={form.months}
                onChange={(e) => setForm({ ...form, months: e.target.value })}
              />
            </Field>
            <Button size="sm" type="submit" className="justify-self-start">
              {__('Save')}
            </Button>
          </form>
        ) : (
          <Button
            size="sm"
            variant="ghost"
            className="justify-self-start"
            onClick={() => setEditing(true)}
            aria-label={`${__('Edit sponsor, status or commission')}: ${a.name}`}
          >
            {__('Edit sponsor, status or commission')}
          </Button>
        ))}
    </li>
  );
}
