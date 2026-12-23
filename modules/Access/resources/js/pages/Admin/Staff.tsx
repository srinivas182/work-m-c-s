import { Head, router, useForm } from '@inertiajs/react';
import { MailPlus, MoreHorizontal, ShieldCheck, ShieldOff, UserCog } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Avatar } from '@/design-system/components/avatar';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { Checkbox } from '@/design-system/components/choice';
import { Dialog, DialogContent, DialogFooter } from '@/design-system/components/dialog';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/design-system/components/dropdown-menu';
import { Field, Label } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { PageHeader } from '@/design-system/components/feedback';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/design-system/components/select';
import { DataTable } from '@/components/page-kit/DataTable';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Person {
  id: string;
  name: string;
  email: string | null;
  active: boolean;
  mfa: boolean;
  last_login: string | null;
  roles: string[];
}

interface Props {
  staff: Person[];
  pending: { id: string; email: string; role: string; expires_at: string }[];
  roles: { key: string; name: string }[];
}

function InviteCard({ roles }: Pick<Props, 'roles'>) {
  const form = useForm({ email: '', first_name: '', role: 'support' });
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.post('/staff/invitations', { preserveScroll: true, onSuccess: () => form.reset() });
  };
  return (
    <Card>
      <CardHeader>
        <CardTitle>{__('Invite a colleague')}</CardTitle>
        <CardDescription>
          {__('They’ll set up an authenticator app the first time they sign in.')}
        </CardDescription>
      </CardHeader>
      <CardContent>
        <form
          onSubmit={submit}
          className="grid grid-cols-1 items-end gap-4 sm:grid-cols-[2fr_1.2fr_1.2fr_auto]"
        >
          <Field label={__('Email')} error={form.errors.email} required>
            <Input
              type="email"
              value={form.data.email}
              onChange={(e) => form.setData('email', e.target.value)}
            />
          </Field>
          <Field label={__('First name')}>
            <Input
              value={form.data.first_name}
              onChange={(e) => form.setData('first_name', e.target.value)}
            />
          </Field>
          <Field label={__('Role')} error={form.errors.role}>
            {(control) => (
              <Select value={form.data.role} onValueChange={(v) => form.setData('role', v)}>
                <SelectTrigger {...control}>
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  {roles.map((r) => (
                    <SelectItem key={r.key} value={r.key}>
                      {r.name}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            )}
          </Field>
          <Button type="submit" loading={form.processing}>
            <MailPlus /> {__('Send invitation')}
          </Button>
        </form>
      </CardContent>
    </Card>
  );
}

function RolesDialog({
  person,
  roles,
  onClose,
}: {
  person: Person;
  roles: Props['roles'];
  onClose: () => void;
}) {
  const form = useForm({ roles: person.roles });
  const toggle = (key: string, on: boolean) =>
    form.setData(
      'roles',
      on ? [...form.data.roles, key] : form.data.roles.filter((r) => r !== key),
    );
  return (
    <Dialog open onOpenChange={(o) => !o && onClose()}>
      <DialogContent
        title={`Roles for ${person.name}`}
        description={__('Permissions come from roles. Changes take effect on their next click.')}
      >
        <form
          onSubmit={(e) => {
            e.preventDefault();
            form.put(`/staff/${person.id}/roles`, { preserveScroll: true, onSuccess: onClose });
          }}
        >
          <div className="grid gap-3">
            {roles.map((r) => (
              <div key={r.key} className="flex items-center gap-3">
                <Checkbox
                  id={`role-${r.key}`}
                  checked={form.data.roles.includes(r.key)}
                  onCheckedChange={(v) => toggle(r.key, v === true)}
                />
                <Label htmlFor={`role-${r.key}`}>{r.name}</Label>
              </div>
            ))}
          </div>
          {form.errors.roles && (
            <p className="text-danger-11 mt-3 text-sm" role="alert">
              {form.errors.roles}
            </p>
          )}
          <DialogFooter>
            <Button type="submit" loading={form.processing} disabled={form.data.roles.length === 0}>
              {__('Save roles')}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}

export default function Staff({ staff, pending, roles }: Props) {
  const [editing, setEditing] = useState<Person | null>(null);
  const name = (key: string) => roles.find((r) => r.key === key)?.name ?? key;

  return (
    <AppShell title={__('WURK staff')}>
      <Head title={__('WURK staff')} />
      <div className="grid gap-8">
        <PageHeader
          title={__('WURK staff')}
          description={__(
            'People who can sign in to the WURK admin. Everyone uses an authenticator app.',
          )}
        />
        <InviteCard roles={roles} />
        {/* 126.1: find anyone by name, email or role; filter to who still needs an authenticator. */}
        <DataTable
          label={__('WURK staff')}
          rows={staff}
          rowKey={(p) => p.id}
          search={(p) => `${p.name} ${p.email ?? ''} ${p.roles.map(name).join(' ')}`}
          searchPlaceholder={__('Find a person or role')}
          filters={[
            { key: 'nomfa', label: __('No authenticator yet'), test: (p) => !p.mfa },
            { key: 'never', label: __('Never signed in'), test: (p) => p.last_login === null },
            { key: 'off', label: __('Deactivated'), test: (p) => !p.active },
          ]}
          initialSort={{ key: 'name', dir: 'asc' }}
          columns={[
            {
              key: 'name',
              header: __('Person'),
              primary: true,
              sort: (p) => p.name,
              cell: (p) => (
                <div className={`flex items-center gap-3 ${p.active ? '' : 'opacity-60'}`}>
                  <Avatar name={p.name} size="sm" />
                  <span className="min-w-0">
                    <span className="block font-medium">{p.name}</span>
                    <span className="text-fg-muted block text-sm font-normal [overflow-wrap:anywhere]">
                      {p.email}
                    </span>
                  </span>
                </div>
              ),
            },
            {
              key: 'roles',
              header: __('Roles'),
              sort: (p) => p.roles.map(name).join(', '),
              cell: (p) => (
                <span className="flex flex-wrap gap-1.5">
                  {p.roles.map((r) => (
                    <Badge key={r} tone="brand">
                      {name(r)}
                    </Badge>
                  ))}
                  {!p.active && <Badge tone="danger">{__('Deactivated')}</Badge>}
                </span>
              ),
            },
            {
              key: 'mfa',
              header: __('Security'),
              sort: (p) => (p.mfa ? 1 : 0),
              cell: (p) =>
                p.mfa ? (
                  <Badge tone="success">
                    <ShieldCheck /> {__('Authenticator on')}
                  </Badge>
                ) : (
                  <Badge tone="warning">
                    <ShieldOff /> {__('Set up on first sign-in')}
                  </Badge>
                ),
            },
            {
              key: 'last',
              header: __('Last sign-in'),
              sort: (p) => p.last_login,
              cell: (p) => (
                <span className="text-fg-muted">
                  {p.last_login ? new Date(p.last_login).toLocaleString() : __('Never')}
                </span>
              ),
            },
          ]}
          actions={(p) => (
            <DropdownMenu>
              <DropdownMenuTrigger asChild>
                <Button variant="ghost" size="icon-sm" aria-label={`Actions for ${p.name}`}>
                  <MoreHorizontal />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end">
                <DropdownMenuItem onSelect={() => setEditing(p)}>
                  <UserCog /> {__('Change roles')}
                </DropdownMenuItem>
                {p.active ? (
                  <DropdownMenuItem
                    destructive
                    onSelect={() =>
                      router.post(`/staff/${p.id}/deactivate`, {}, { preserveScroll: true })
                    }
                  >
                    <ShieldOff /> {__('Deactivate')}
                  </DropdownMenuItem>
                ) : (
                  <DropdownMenuItem
                    onSelect={() =>
                      router.post(`/staff/${p.id}/reactivate`, {}, { preserveScroll: true })
                    }
                  >
                    <ShieldCheck /> {__('Reactivate')}
                  </DropdownMenuItem>
                )}
              </DropdownMenuContent>
            </DropdownMenu>
          )}
        />
        {pending.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Waiting to accept')}</CardTitle>
            </CardHeader>
            <CardContent>
              <ul className="divide-border divide-y">
                {pending.map((i) => (
                  <li key={i.id} className="flex items-center justify-between gap-3 py-3">
                    <span>
                      <span className="font-medium">{i.email}</span>{' '}
                      <span className="text-fg-muted">
                        · {name(i.role)} {__('· expires')}{' '}
                        {new Date(i.expires_at).toLocaleDateString()}
                      </span>
                    </span>
                    <Button
                      variant="ghost"
                      size="sm"
                      onClick={() =>
                        router.delete(`/staff/invitations/${i.id}`, { preserveScroll: true })
                      }
                    >
                      {__('Cancel')}
                    </Button>
                  </li>
                ))}
              </ul>
            </CardContent>
          </Card>
        )}
      </div>
      {editing && <RolesDialog person={editing} roles={roles} onClose={() => setEditing(null)} />}
    </AppShell>
  );
}
