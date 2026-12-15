import { Head, Link, router } from '@inertiajs/react';
import { ChevronDown, Download, Search, ShieldCheck } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/design-system/components/select';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/design-system/components/table';
import AppShell from '@/layouts/AppShell';
import { auditLabel } from '@/lib/audit-labels';
import { __ } from '@/i18n';

interface AuditRow {
  id: string;
  seq: number;
  at: string;
  actor: string;
  action: string;
  subject: string | null;
  details: Record<string, unknown> | null;
  ip: string | null;
}

interface Props {
  scope: string;
  filters: { action?: string; actor?: string; from?: string; to?: string };
  events: { data: AuditRow[]; total: number; next: string | null; prev: string | null };
}

const GROUPS = [
  { value: 'all', label: 'All activity' },
  { value: 'identity.', label: 'Sign-in & security' },
  { value: 'role.', label: 'Roles & team' },
  { value: 'member.', label: 'Branch access' },
  { value: 'tenant.', label: 'Businesses' },
  { value: 'platform_role.', label: 'WURK staff roles' },
];

const tone = (action: string) =>
  action.endsWith('failed') ||
  action.endsWith('revoked') ||
  action.endsWith('deleted') ||
  action.endsWith('disabled')
    ? 'warning'
    : action.startsWith('identity.signed') || action.endsWith('requested')
      ? 'neutral'
      : 'brand';

const formatter = new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'medium' });

function Details({ details }: { details: Record<string, unknown> | null }) {
  const [open, setOpen] = useState(false);
  if (!details || Object.keys(details).length === 0)
    return <span className="text-fg-muted">—</span>;
  return (
    <div>
      <button
        type="button"
        onClick={() => setOpen((o) => !o)}
        aria-expanded={open}
        className="text-accent-fg inline-flex cursor-pointer items-center gap-1 text-sm font-medium hover:underline"
      >
        {open ? 'Hide' : 'Show'} {__('details')}{' '}
        <ChevronDown
          className={`size-4 transition-transform ${open ? 'rotate-180' : ''}`}
          aria-hidden
        />
      </button>
      {open && (
        <pre className="bg-sunken mt-2 max-w-md overflow-x-auto rounded-lg p-3 font-mono text-xs whitespace-pre-wrap">
          {JSON.stringify(details, null, 2)}
        </pre>
      )}
    </div>
  );
}

export default function Index({ scope, filters, events }: Props) {
  const [form, setForm] = useState({
    action: filters.action ?? 'all',
    actor: filters.actor ?? '',
    from: filters.from ?? '',
    to: filters.to ?? '',
  });

  const run = (f: typeof form) => {
    const query = Object.fromEntries(
      Object.entries({ ...f, action: f.action === 'all' ? '' : f.action }).filter(
        ([, v]) => v !== '',
      ),
    );
    router.get(window.location.pathname, query, { preserveState: true, preserveScroll: true });
  };
  const apply = (e: FormEvent) => {
    e.preventDefault();
    run(form);
  };
  // Sprint 111: an activity or a date filters at once; the name filters on Enter or with the button.
  const choose = (patch: Partial<typeof form>) => {
    const next = { ...form, ...patch };
    setForm(next);
    run(next);
  };

  const exportUrl = `${window.location.pathname}?${new URLSearchParams({ ...Object.fromEntries(Object.entries(filters).filter(([, v]) => v)), format: 'csv' }).toString()}`;

  return (
    <AppShell title={scope === 'WURK platform' ? __('Audit log') : __('Who did what')}>
      <Head title={scope === 'WURK platform' ? __('Audit log') : __('Who did what')} />
      <div className="grid gap-8">
        <PageHeader
          eyebrow={scope}
          title={scope === 'WURK platform' ? __('Audit log') : __('Who did what')}
          description={
            scope === 'WURK platform'
              ? 'Every sign-in, business change and staff access change. Entries are chained together, so nothing can be edited or removed unnoticed.'
              : 'Every change to your team, roles and settings. Entries are chained together, so nothing can be edited or removed unnoticed.'
          }
          actions={
            <Button variant="secondary" asChild>
              <a href={exportUrl}>
                <Download /> {__('Export CSV')}
              </a>
            </Button>
          }
        />

        <form
          onSubmit={apply}
          className="border-border bg-surface grid grid-cols-1 items-end gap-4 rounded-2xl border p-5 shadow-xs sm:grid-cols-2 lg:grid-cols-[1.2fr_1.2fr_1fr_1fr_auto]"
        >
          <Field label={__('Activity')}>
            {(control) => (
              <Select value={form.action} onValueChange={(v) => choose({ action: v })}>
                <SelectTrigger {...control}>
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  {GROUPS.map((g) => (
                    <SelectItem key={g.value} value={g.value}>
                      {g.label}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            )}
          </Field>
          <Field label={__('Person')} hint={__('Type a name, then press Enter')}>
            <Input
              type="search"
              enterKeyHint="search"
              value={form.actor}
              onChange={(e) => setForm((f) => ({ ...f, actor: e.target.value }))}
              placeholder={__('Name, then Enter')}
            />
          </Field>
          <Field label={__('From')}>
            <Input
              type="date"
              value={form.from}
              onChange={(e) => choose({ from: e.target.value })}
            />
          </Field>
          <Field label={__('To')}>
            <Input type="date" value={form.to} onChange={(e) => choose({ to: e.target.value })} />
          </Field>
          <Button type="submit">
            <Search /> {__('Filter')}
          </Button>
        </form>

        {events.data.length === 0 ? (
          <EmptyState
            icon={ShieldCheck}
            title={__('No activity found')}
            description={__('Try a wider date range or a different activity type.')}
          />
        ) : (
          <div className="grid gap-4">
            <Table label={__('Audit events')}>
              <TableHeader>
                <TableRow>
                  <TableHead>{__('When')}</TableHead>
                  <TableHead>{__('Who')}</TableHead>
                  <TableHead>{__('What')}</TableHead>
                  <TableHead>{__('Details')}</TableHead>
                  <TableHead>{__('IP address')}</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {events.data.map((e) => (
                  <TableRow key={e.id} className="align-top">
                    <TableCell className="tabular-nums">
                      <span className="block">{formatter.format(new Date(e.at))}</span>
                      <span className="text-fg-muted text-xs">#{e.seq}</span>
                    </TableCell>
                    <TableCell className="font-medium">{e.actor}</TableCell>
                    <TableCell>
                      <Badge tone={tone(e.action)}>{auditLabel(e.action)}</Badge>
                    </TableCell>
                    <TableCell className="whitespace-normal">
                      <Details details={e.details} />
                    </TableCell>
                    <TableCell className="text-fg-muted font-mono text-xs">{e.ip ?? '—'}</TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
            <div className="text-fg-muted flex items-center justify-between text-sm">
              <span>
                {events.total.toLocaleString()} {events.total === 1 ? 'event' : 'events'}
              </span>
              <div className="flex gap-2">
                {events.prev && (
                  <Button variant="secondary" size="sm" asChild>
                    <Link href={events.prev} preserveScroll>
                      {__('Newer')}
                    </Link>
                  </Button>
                )}
                {events.next && (
                  <Button variant="secondary" size="sm" asChild>
                    <Link href={events.next} preserveScroll>
                      {__('Older')}
                    </Link>
                  </Button>
                )}
              </div>
            </div>
          </div>
        )}
      </div>
    </AppShell>
  );
}
