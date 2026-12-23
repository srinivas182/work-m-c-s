import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Users } from 'lucide-react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';
import ImportCustomers from '../components/ImportCustomers';

interface Row {
  id: string;
  name: string;
  phone: string | null;
  email: string | null;
  tags: string[];
  last_seen: string | null;
}

export default function Contacts({
  contacts,
  pages,
  q,
  tag,
  canManage,
  stats,
}: {
  stats?: { total: number; new_month: number; seen_30: number; agreed: number };
  contacts: Row[];
  pages: { current: number; last: number; total: number };
  q: string;
  tag: string;
  canManage: boolean;
}) {
  const base = window.location.pathname.replace(/\/$/, '');
  const [search, setSearch] = useState(q);
  const go = (params: Record<string, string | number>) =>
    router.get(base, Object.fromEntries(Object.entries(params).filter(([, v]) => v !== '')), {
      preserveState: true,
      preserveScroll: true,
    });
  return (
    <AppShell title={__('Customers')}>
      <Head title={__('Customers')} />
      <div className="grid max-w-5xl gap-6">
        <PageHeader
          title={__('Customers')}
          description={`Everyone who has booked, bought or taken a class — one row per person (${pages.total}).`}
          actions={
            canManage ? (
              <a className="text-sm underline" href={`${base}/export`}>
                {__('Export')}
              </a>
            ) : undefined
          }
        />
        {/* 125.2: the customer book at a glance. */}
        {stats && (
          <ul
            aria-label={__('Your customers at a glance')}
            className="grid grid-cols-2 gap-3 lg:grid-cols-4"
          >
            {[
              [__('Customers'), stats.total],
              [__('New this month'), stats.new_month],
              [__('Seen in the last 30 days'), stats.seen_30],
              [__('Agreed to hear from you'), stats.agreed],
            ].map(([label, n]) => (
              <li
                key={String(label)}
                className="border-border bg-surface grid gap-1 rounded-xl border p-4"
              >
                <span className="text-fg-muted text-sm">{label}</span>
                <span className="text-2xl font-semibold tabular-nums">{n}</span>
              </li>
            ))}
          </ul>
        )}
        {canManage && <ImportCustomers base={base} />}
        <form
          role="search"
          aria-label={__('Search contacts')}
          className="flex flex-wrap items-end gap-3"
          onSubmit={(e) => {
            e.preventDefault();
            go({ q: search, tag });
          }}
        >
          <Field label={__('Name, phone or email')}>
            <Input value={search} onChange={(e) => setSearch(e.target.value)} />
          </Field>
          <Button type="submit" variant="secondary">
            {__('Search')}
          </Button>
          {(q || tag) && (
            <Button type="button" variant="ghost" onClick={() => go({})}>
              {__('Clear')}
            </Button>
          )}
        </form>
        {tag && (
          <p className="text-sm">
            {__('Tagged')} <Badge tone="neutral">{tag}</Badge>
          </p>
        )}
        {contacts.length === 0 ? (
          <EmptyState
            icon={Users}
            title={q || tag ? 'No one matches' : 'No contacts yet'}
            description={
              q || tag
                ? 'Try another name, number or email.'
                : 'People appear here when they book, buy or take a class.'
            }
          />
        ) : (
          <>
            {/* 125.3: on phones a card per customer — the table squashed name, phone and email together. */}
            <ul aria-label={__('Contacts')} className="grid gap-2 md:hidden">
              {contacts.map((c) => (
                <li key={c.id} className="border-border bg-surface rounded-xl border p-3">
                  <Link className="font-medium underline" href={`${base}/${c.id}`}>
                    {c.name}
                  </Link>
                  <p className="text-fg-muted text-sm break-all">
                    {[c.phone, c.email].filter(Boolean).join(' · ') || '—'}
                  </p>
                  <p className="text-fg-muted text-xs">
                    {__('Last seen')}: {c.last_seen ?? '—'}
                    {c.tags.length > 0 && ` · ${c.tags.join(', ')}`}
                  </p>
                </li>
              ))}
            </ul>
            <div tabIndex={0} className="hidden overflow-x-auto md:block">
              <table className="w-full text-left text-sm">
                <caption className="sr-only">{__('Contacts')}</caption>
                <thead>
                  <tr className="border-border border-b">
                    <th scope="col" className="py-2">
                      {__('Name')}
                    </th>
                    <th scope="col" className="py-2">
                      {__('Phone')}
                    </th>
                    <th scope="col" className="py-2">
                      {__('Email')}
                    </th>
                    <th scope="col" className="py-2">
                      {__('Tags')}
                    </th>
                    <th scope="col" className="py-2">
                      {__('Last seen')}
                    </th>
                  </tr>
                </thead>
                <tbody>
                  {contacts.map((c) => (
                    <tr key={c.id} className="border-border border-b">
                      <td className="py-2">
                        <Link className="underline" href={`${base}/${c.id}`}>
                          {c.name}
                        </Link>
                      </td>
                      <td className="py-2">{c.phone ?? '—'}</td>
                      <td className="py-2">{c.email ?? '—'}</td>
                      <td className="py-2">
                        <span className="flex flex-wrap gap-1">
                          {c.tags.map((t) => (
                            <button
                              key={t}
                              type="button"
                              className="underline"
                              onClick={() => go({ q, tag: t })}
                              aria-label={`Show contacts tagged ${t}`}
                            >
                              {t}
                            </button>
                          ))}
                        </span>
                      </td>
                      <td className="py-2">{c.last_seen ?? '—'}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </>
        )}
        {pages.last > 1 && (
          <nav aria-label={__('Pages')} className="flex items-center gap-3 text-sm">
            {pages.current > 1 && (
              <button
                type="button"
                className="underline"
                onClick={() => go({ q, tag, page: pages.current - 1 })}
              >
                {__('← Previous')}
              </button>
            )}
            <span>
              {__('Page')} {pages.current} {__('of')} {pages.last}
            </span>
            {pages.current < pages.last && (
              <button
                type="button"
                className="underline"
                onClick={() => go({ q, tag, page: pages.current + 1 })}
              >
                {__('Next →')}
              </button>
            )}
          </nav>
        )}
      </div>
    </AppShell>
  );
}
