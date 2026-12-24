import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { Checkbox } from '@/design-system/components/choice';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { PageHeader } from '@/design-system/components/feedback';
import { ShareBar } from '@/components/charts';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Member {
  id: string;
  identity_id: string;
  name: string;
  role: string;
  all_branches: boolean;
  branches: string[];
}
interface Role {
  key: string;
  name: string;
  branch_restricted: boolean;
}

const selectClass = 'h-9 rounded-md border border-border bg-bg px-2 text-sm';

function MemberRow({
  m,
  roles,
  branches,
  base,
  me,
  canManage,
  onError,
}: {
  m: Member;
  roles: Role[];
  branches: { id: string; name: string }[];
  base: string;
  me: string;
  canManage: boolean;
  onError: (e: string | null) => void;
}) {
  const restricted = roles.find((r) => r.key === m.role)?.branch_restricted ?? false;
  const [chosen, setChosen] = useState<string[]>(m.branches);
  const [all, setAll] = useState(m.all_branches && !restricted);
  const self = m.identity_id === me;
  const done = {
    preserveScroll: true,
    onError: (e: Record<string, string>) => onError(Object.values(e)[0] ?? null),
    onSuccess: () => onError(null),
  };
  const roleName = roles.find((r) => r.key === m.role)?.name ?? m.role;
  return (
    <li
      id={`member-${m.id}`}
      className="border-border target:bg-accent target:ring-primary grid scroll-mt-24 gap-3 rounded-lg border p-3 text-sm target:ring-2"
    >
      <div className="flex flex-wrap items-center justify-between gap-2">
        <span>
          <strong>{m.name}</strong> {self && <Badge tone="neutral">{__('You')}</Badge>}
        </span>
        {canManage && !self ? (
          <label className="flex items-center gap-2">
            {__('Role')}
            <select
              className={selectClass}
              value={m.role}
              onChange={(e) => router.put(`${base}/${m.id}/role`, { role: e.target.value }, done)}
            >
              {roles.map((r) => (
                <option key={r.key} value={r.key}>
                  {r.name}
                </option>
              ))}
            </select>
          </label>
        ) : (
          <span>{roleName}</span>
        )}
      </div>
      {branches.length > 1 && m.role !== 'owner' && (
        <fieldset className="grid gap-2" disabled={!canManage || self}>
          <legend className="font-medium">{__('Branches')}</legend>
          {!restricted && (
            <label className="flex items-center gap-2">
              <Checkbox checked={all} onCheckedChange={(on) => setAll(on === true)} />
              {__('All branches')}
            </label>
          )}
          {!all &&
            branches.map((b) => (
              <label key={b.id} className="flex items-center gap-2">
                <Checkbox
                  checked={chosen.includes(b.id)}
                  onCheckedChange={(on) =>
                    setChosen(on === true ? [...chosen, b.id] : chosen.filter((x) => x !== b.id))
                  }
                />
                {b.name}
              </label>
            ))}
          {canManage && !self && (
            <Button
              variant="secondary"
              size="sm"
              className="justify-self-start"
              aria-label={`Save branches for ${m.name}`}
              onClick={() =>
                router.put(`${base}/${m.id}/branches`, { all, branches: chosen }, done)
              }
            >
              {__('Save branches')}
            </Button>
          )}
        </fieldset>
      )}
      {canManage && !self && (
        <Button
          variant="ghost"
          size="sm"
          className="justify-self-start"
          // The name starts with the words on the button (WCAG 2.5.3), then says who.
          aria-label={`Remove from team: ${m.name}`}
          onClick={() => {
            if (window.confirm(`Remove ${m.name} from the team? Their past work stays on record.`))
              router.delete(`${base}/${m.id}`, done);
          }}
        >
          {__('Remove from team')}
        </Button>
      )}
    </li>
  );
}

export default function TeamPage({
  members,
  roles,
  branches,
  pending,
  me,
  canManage,
}: {
  members: Member[];
  roles: Role[];
  branches: { id: string; name: string }[];
  pending: { id: string; email: string; role: string; expires_at: string }[];
  me: string;
  canManage: boolean;
}) {
  const base = window.location.pathname.replace(/\/$/, '');
  const [error, setError] = useState<string | null>(null);
  const invite = useForm({ email: '', role: 'staff', first_name: '', last_name: '' });
  // 126.3: the team at a glance, and a way to find someone once it grows.
  const [q, setQ] = useState('');
  const [role, setRole] = useState('');
  const byRole = roles
    .map((r) => ({
      key: r.key,
      label: r.name,
      value: members.filter((m) => m.role === r.key).length,
    }))
    .filter((r) => r.value > 0);
  const shown = members.filter(
    (m) =>
      (role === '' || m.role === role) &&
      (q.trim() === '' || m.name.toLowerCase().includes(q.trim().toLowerCase())),
  );
  return (
    <AppShell title={__('Team')}>
      <Head title={__('Team')} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          title={__('Team')}
          description={__(
            'Who works in your business, what they can do, and — with more than one branch — where.',
          )}
        />
        {error && (
          <p role="alert" className="text-danger text-sm">
            {error}
          </p>
        )}
        <KeyNumbers
          items={[
            { label: __('People'), value: String(members.length) },
            { label: __('Roles in use'), value: String(byRole.length) },
            ...(branches.length > 1
              ? [{ label: __('Branches'), value: String(branches.length) }]
              : []),
            {
              label: __('Invitations waiting'),
              value: String(pending.length),
              tone: pending.length > 0 ? ('warning' as const) : undefined,
            },
          ]}
        />
        {byRole.length > 1 && (
          <ShareBar
            title={__('Who does what')}
            points={byRole.map((r) => ({ label: r.label, value: r.value }))}
            format={(v) => String(v)}
          />
        )}
        {members.length > 6 && (
          <div className="flex flex-wrap items-center gap-2">
            <Input
              type="search"
              value={q}
              onChange={(e) => setQ(e.target.value)}
              placeholder={__('Find a team member')}
              aria-label={__('Find a team member')}
              className="sm:max-w-xs"
            />
            <div role="group" aria-label={__('Show')} className="flex flex-wrap gap-1.5">
              {[{ key: '', label: __('Everyone'), value: members.length }, ...byRole].map((r) => (
                <button
                  key={r.key || 'all'}
                  type="button"
                  aria-pressed={role === r.key}
                  onClick={() => setRole(r.key)}
                  className={`rounded-full border px-3 py-1.5 text-sm font-medium ${
                    role === r.key
                      ? 'border-brand-9 bg-brand-9 text-white'
                      : 'border-border bg-surface hover:border-border-strong'
                  }`}
                >
                  {r.label}{' '}
                  <span className={role === r.key ? undefined : 'text-fg-muted'}>{r.value}</span>
                </button>
              ))}
            </div>
          </div>
        )}
        <ul className="grid gap-3" aria-label={__('Team members')}>
          {shown.map((m) => (
            <MemberRow
              key={m.id}
              m={m}
              roles={roles}
              branches={branches}
              base={base}
              me={me}
              canManage={canManage}
              onError={setError}
            />
          ))}
        </ul>
        {pending.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Invitations waiting')}</CardTitle>
            </CardHeader>
            <CardContent>
              <ul className="grid gap-2 text-sm" aria-label={__('Invitations waiting')}>
                {pending.map((p) => (
                  <li key={p.id} className="flex flex-wrap items-center justify-between gap-2">
                    <span>
                      {p.email} · {roles.find((r) => r.key === p.role)?.name ?? p.role}
                    </span>
                    {canManage && (
                      <Button
                        variant="ghost"
                        size="sm"
                        aria-label={`Cancel the invitation to ${p.email}`}
                        onClick={() =>
                          router.delete(`${base}/invitations/${p.id}`, { preserveScroll: true })
                        }
                      >
                        {__('Cancel')}
                      </Button>
                    )}
                  </li>
                ))}
              </ul>
            </CardContent>
          </Card>
        )}
        {canManage && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Invite someone')}</CardTitle>
            </CardHeader>
            <CardContent>
              <form
                aria-label={__('Invite someone')}
                className="grid gap-3 sm:grid-cols-2"
                onSubmit={(e) => {
                  e.preventDefault();
                  invite.post(`${base}/invitations`, {
                    preserveScroll: true,
                    onSuccess: () => invite.reset(),
                  });
                }}
              >
                <Field label={__('Email')} error={invite.errors.email}>
                  <Input
                    type="email"
                    value={invite.data.email}
                    onChange={(e) => invite.setData('email', e.target.value)}
                  />
                </Field>
                <Field label={__('Role')} error={invite.errors.role}>
                  <select
                    className={`${selectClass} h-10 w-full`}
                    value={invite.data.role}
                    onChange={(e) => invite.setData('role', e.target.value)}
                  >
                    {roles.map((r) => (
                      <option key={r.key} value={r.key}>
                        {r.name}
                      </option>
                    ))}
                  </select>
                </Field>
                <Field label={__('First name (optional)')}>
                  <Input
                    value={invite.data.first_name}
                    onChange={(e) => invite.setData('first_name', e.target.value)}
                  />
                </Field>
                <Field label={__('Last name (optional)')}>
                  <Input
                    value={invite.data.last_name}
                    onChange={(e) => invite.setData('last_name', e.target.value)}
                  />
                </Field>
                <Button type="submit" className="justify-self-start" loading={invite.processing}>
                  {__('Send invitation')}
                </Button>
              </form>
            </CardContent>
          </Card>
        )}
      </div>
    </AppShell>
  );
}
