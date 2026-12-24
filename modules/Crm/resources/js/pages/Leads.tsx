import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Columns3 } from 'lucide-react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { Dialog, DialogContent, DialogFooter } from '@/design-system/components/dialog';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { RankBars } from '@/components/charts';
import { DataTable } from '@/components/page-kit/DataTable';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import AppShell from '@/layouts/AppShell';
import { rand } from '@/lib/money';
import { __, moneyShort } from '@/i18n';

type Stage = {
  id: string | null;
  name: string;
  kind: 'open' | 'won' | 'lost';
};
interface LeadRow {
  id: string;
  title: string;
  stage: string;
  contact: string;
  value_cents: number | null;
  assignee: string | null;
  source: string;
  follow_up: string | null;
  overdue: boolean;
}
const selectClass = 'border-border bg-bg h-9 rounded-md border px-2 text-sm';
/** Sprint 118.2: where a lead came from — every channel lands on this board. */
const SOURCE_LABEL: Record<string, string> = {
  chat: 'website chat',
  form: 'website form',
  quote: 'quote request',
  whatsapp: 'WhatsApp',
  call: 'phone call',
};

/**
 * Sprint 118.1: the suggested stages laid over the current ones — each keeps an existing stage of the same kind (and its
 * leads) where there is one, so nothing is lost; the owner still saves.
 */
function overlay(current: Stage[], suggested: { name: string; kind: Stage['kind'] }[]): Stage[] {
  const left = {
    open: current.filter((c) => c.kind === 'open'),
    won: current.filter((c) => c.kind === 'won'),
    lost: current.filter((c) => c.kind === 'lost'),
  };
  const used = suggested.map((s) => ({
    id: left[s.kind].shift()?.id ?? null,
    name: s.name,
    kind: s.kind,
  }));
  // Stages with no place in the suggestion stay at the end, so leads in them aren't stranded.
  return [...used, ...[...left.open, ...left.won, ...left.lost]];
}

function StagesEditor({
  stages,
  base,
  done,
  suggested = [],
}: {
  stages: Stage[];
  base: string;
  done: () => void;
  suggested?: { name: string; kind: Stage['kind'] }[];
}) {
  const [rows, setRows] = useState<Stage[]>(stages);
  const differs =
    suggested.length > 0 &&
    suggested.map((s) => s.name).join('|') !== rows.map((r) => r.name).join('|');
  const [error, setError] = useState<string | null>(null);
  const set = (i: number, patch: Partial<Stage>) =>
    setRows(rows.map((r, k) => (k === i ? { ...r, ...patch } : r)));
  return (
    <form
      aria-label={__('Edit stages')}
      className="grid gap-3"
      onSubmit={(e) => {
        e.preventDefault();
        router.put(
          `${base}/stages`,
          { stages: rows },
          {
            preserveScroll: true,
            onSuccess: done,
            onError: (er) => setError(Object.values(er)[0] ?? null),
          },
        );
      }}
    >
      {error && (
        <p role="alert" className="text-danger text-sm">
          {error}
        </p>
      )}
      {differs && (
        <div className="bg-brand-3 flex flex-wrap items-center justify-between gap-2 rounded-lg p-3 text-sm">
          <span>
            {__('Suggested for your kind of business:')}{' '}
            <strong>{suggested.map((s) => s.name).join(' → ')}</strong>
          </span>
          <Button
            type="button"
            size="sm"
            variant="secondary"
            onClick={() => setRows(overlay(rows, suggested))}
          >
            {__('Use these')}
          </Button>
        </div>
      )}
      {rows.map((r, i) => (
        <div key={i} className="flex flex-wrap items-center gap-2 text-sm">
          <label className="flex items-center gap-2">
            {__('Stage')} {i + 1}
            <input
              className={`${selectClass} w-40`}
              value={r.name}
              onChange={(e) => set(i, { name: e.target.value })}
            />
          </label>
          <label className="flex items-center gap-2">
            {__('Type')}
            <select
              className={selectClass}
              value={r.kind}
              onChange={(e) => set(i, { kind: e.target.value as Stage['kind'] })}
            >
              <option value="open">{__('Open')}</option>
              <option value="won">{__('Won')}</option>
              <option value="lost">{__('Lost')}</option>
            </select>
          </label>
          <Button
            type="button"
            size="sm"
            variant="ghost"
            aria-label={`Remove ${r.name || `stage ${i + 1}`}`}
            onClick={() => setRows(rows.filter((_, k) => k !== i))}
          >
            {__('Remove')}
          </Button>
        </div>
      ))}
      <div className="flex flex-wrap gap-2">
        <Button
          type="button"
          variant="secondary"
          size="sm"
          onClick={() => setRows([...rows, { id: null, name: '', kind: 'open' }])}
        >
          {__('Add a stage')}
        </Button>
        <Button type="submit" size="sm">
          {__('Save stages')}
        </Button>
      </div>
    </form>
  );
}

export default function Leads({
  pipeline,
  stages,
  leads,
  view,
  closed,
  canManage,
  suggested = [],
  afterWin = [],
  lostReasons = [],
  whyLost = [],
}: {
  pipeline: { id: string; name: string };
  stages: Stage[];
  leads: LeadRow[];
  view: 'board' | 'list';
  closed: boolean;
  canManage: boolean;
  suggested?: { name: string; kind: Stage['kind'] }[];
  afterWin?: { label: string; url: string }[];
  lostReasons?: { key: string; label: string }[];
  whyLost?: { label: string; count: number }[];
}) {
  const base = window.location.pathname.replace(/\/$/, '');
  const [editing, setEditing] = useState(false);
  const only = new URLSearchParams(window.location.search).get('only'); // 128.1: from a tapped number
  const worth = leads.reduce((a, l) => a + (l.value_cents ?? 0), 0);
  const overdue = leads.filter((l) => l.overdue).length;
  const unassigned = leads.filter((l) => !l.assignee).length;
  const stageWorth = (id: string | null) =>
    leads.filter((l) => l.stage === id).reduce((a, l) => a + (l.value_cents ?? 0), 0);
  const [dragging, setDragging] = useState<string | null>(null);
  const [over, setOver] = useState<string | null>(null);
  // Sprint 118.3: after a move to a won or lost stage, the next thing to do (book them in, or say why it was lost).
  const [after, setAfter] = useState<{ lead: LeadRow; kind: 'won' | 'lost' } | null>(null);
  const move = (lead: string, stage: string) => {
    const l = leads.find((x) => x.id === lead);
    const kind = stages.find((s) => s.id === stage)?.kind;
    router.post(
      `${base}/${lead}/move`,
      { stage },
      {
        preserveScroll: true,
        onSuccess: () => {
          if (l && (kind === 'won' || kind === 'lost')) setAfter({ lead: l, kind });
        },
      },
    );
  };
  // Sprint 118.1: the next open stage, for the one-tap button on phones (won/lost are chosen in the list).
  const nextOf = (l: LeadRow) => {
    const i = stages.findIndex((s) => s.id === l.stage);
    const next = stages.slice(i + 1).find((s) => s.kind !== 'lost');
    return i >= 0 && stages[i]?.kind === 'open' ? next : undefined;
  };
  const card = (l: LeadRow) => (
    <li
      key={l.id}
      draggable={canManage}
      onDragStart={(e) => {
        e.dataTransfer.setData('text/plain', l.id);
        e.dataTransfer.effectAllowed = 'move';
        setDragging(l.id);
      }}
      onDragEnd={() => {
        setDragging(null);
        setOver(null);
      }}
      className={`border-border bg-bg grid gap-1 rounded-md border p-3 text-sm ${canManage ? 'cursor-grab active:cursor-grabbing' : ''} ${dragging === l.id ? 'opacity-50' : ''}`}
    >
      <Link className="font-medium underline" href={`${base}/${l.id}`}>
        {l.title}
      </Link>
      <span>
        {l.contact}
        {SOURCE_LABEL[l.source] && (
          <span className="text-fg-muted">
            {' '}
            · {__('via')} {__(SOURCE_LABEL[l.source] ?? '')}
          </span>
        )}
      </span>
      <span className="text-fg-muted flex flex-wrap gap-2">
        {l.value_cents != null && <span>{rand(l.value_cents)}</span>}
        {l.assignee && <span>· {l.assignee}</span>}
        {l.follow_up && (
          <span>
            {__('· follow up')} {l.follow_up}
          </span>
        )}
      </span>
      {l.overdue && <Badge tone="warning">{__('Overdue')}</Badge>}
      {canManage && (
        <label className="flex items-center gap-2">
          <span className="sr-only">
            {__('Move')} {l.title} {__('to')}
          </span>
          <select
            className={selectClass}
            value={l.stage}
            onChange={(e) => move(l.id, e.target.value)}
          >
            {stages.map((s) => (
              <option key={s.id} value={s.id ?? ''}>
                {s.name}
              </option>
            ))}
          </select>
        </label>
      )}
      {canManage &&
        (() => {
          const next = nextOf(l);
          return next?.id ? (
            <Button
              size="sm"
              variant="secondary"
              className="justify-self-start"
              aria-label={`${__('Next stage for')} ${l.title}: ${next.name}`}
              onClick={() => move(l.id, next.id ?? '')}
            >
              → {next.name}
            </Button>
          ) : null;
        })()}
    </li>
  );
  return (
    <AppShell title={__('Leads')}>
      <Head title={__('Leads')} />
      <div className="grid gap-6">
        <PageHeader
          title={__('Leads')}
          description={`${pipeline.name} — follow up enquiries and quotes. Add a lead from a contact’s page.`}
          actions={
            <span className="flex gap-3 text-sm">
              <Link href={base} className={view === 'board' ? 'font-semibold' : 'underline'}>
                {__('Board')}
              </Link>
              <Link
                href={`${base}?view=list`}
                className={view === 'list' ? 'font-semibold' : 'underline'}
              >
                {__('List')}
              </Link>
              <Link
                href={closed ? `${base}?view=${view}` : `${base}?view=${view}&show=closed`}
                className="underline"
              >
                {closed ? 'Show open leads' : 'Show won and lost'}
              </Link>
              {canManage && (
                <button type="button" className="underline" onClick={() => setEditing(!editing)}>
                  {__('Edit stages')}
                </button>
              )}
            </span>
          }
        />
        {/* 126.2: the pipeline in numbers and one chart before the board. */}
        {leads.length > 0 && (
          <KeyNumbers
            items={[
              {
                label: closed ? __('Won and lost') : __('Open leads'),
                value: String(leads.length),
              },
              { label: __('Worth'), value: moneyShort(worth) },
              {
                label: __('Follow-ups overdue'),
                value: String(overdue),
                tone: overdue > 0 ? 'danger' : undefined,
                href: `${base}?view=list&only=overdue`,
                active: view === 'list' && only === 'overdue',
              },
              {
                label: __('Not assigned'),
                value: String(unassigned),
                tone: unassigned > 0 ? 'warning' : undefined,
                href: `${base}?view=list&only=unassigned`,
                active: view === 'list' && only === 'unassigned',
              },
            ]}
          />
        )}
        {(leads.length > 0 || whyLost.length > 0) && (
          <div className="grid gap-4 md:grid-cols-2">
            {leads.length > 0 && (
              <Card>
                <CardHeader>
                  <CardTitle>{__('Leads by stage')}</CardTitle>
                </CardHeader>
                <CardContent>
                  <RankBars
                    title={__('Leads by stage')}
                    points={stages
                      .map((st) => ({
                        label: st.name,
                        value: leads.filter((l) => l.stage === st.id).length,
                      }))
                      .filter((p) => p.value > 0)}
                    format={(v) => String(v)}
                  />
                </CardContent>
              </Card>
            )}
            {whyLost.length > 0 && (
              <Card>
                <CardHeader>
                  <CardTitle>{__('Why leads didn’t go ahead (last 90 days)')}</CardTitle>
                </CardHeader>
                <CardContent>
                  <RankBars
                    title={__('Why leads didn’t go ahead (last 90 days)')}
                    points={whyLost.map((w) => ({ label: w.label, value: w.count }))}
                    format={(v) => String(v)}
                  />
                </CardContent>
              </Card>
            )}
          </div>
        )}
        {after && (
          <AfterMove
            after={after}
            base={base}
            afterWin={afterWin}
            lostReasons={lostReasons}
            onClose={() => setAfter(null)}
          />
        )}
        {editing && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Stages')}</CardTitle>
            </CardHeader>
            <CardContent>
              <StagesEditor
                stages={stages}
                base={base}
                done={() => setEditing(false)}
                suggested={suggested}
              />
            </CardContent>
          </Card>
        )}
        {leads.length === 0 ? (
          <EmptyState
            icon={Columns3}
            title={__('No leads yet')}
            description={__(
              'Open a lead from a contact’s page; forms and the chatbot will add them too.',
            )}
          />
        ) : view === 'board' ? (
          <div
            tabIndex={0}
            className="grid gap-4 overflow-x-auto md:auto-cols-[minmax(14rem,1fr)] md:grid-flow-col"
          >
            {stages.map((s) => (
              <section
                key={s.id}
                aria-label={s.name}
                onDragOver={(e) => {
                  if (!dragging) return;
                  e.preventDefault(); // a lead may be dropped here (118.1)
                  setOver(s.id);
                }}
                onDragLeave={() => setOver((o) => (o === s.id ? null : o))}
                onDrop={(e) => {
                  e.preventDefault();
                  const id = e.dataTransfer.getData('text/plain') || dragging;
                  const lead = leads.find((x) => x.id === id);
                  setOver(null);
                  setDragging(null);
                  if (lead && s.id && lead.stage !== s.id) move(lead.id, s.id);
                }}
                className={`bg-surface grid content-start gap-2 rounded-lg p-3 ${over === s.id ? 'ring-brand-9 ring-2' : ''}`}
              >
                <h2 className="text-sm font-semibold">
                  {s.name}{' '}
                  <span className="text-fg-muted">
                    ({leads.filter((l) => l.stage === s.id).length})
                  </span>
                  {stageWorth(s.id) > 0 && (
                    <span className="text-fg-muted block text-xs font-normal">
                      {moneyShort(stageWorth(s.id))}
                    </span>
                  )}
                </h2>
                <ul className="grid gap-2">{leads.filter((l) => l.stage === s.id).map(card)}</ul>
              </section>
            ))}
          </div>
        ) : (
          <DataTable
            label={__('Leads')}
            rows={leads}
            rowKey={(l) => l.id}
            search={(l) => `${l.title} ${l.contact} ${l.assignee ?? ''}`}
            searchPlaceholder={__('Find a lead or contact')}
            key={only ?? ''}
            initialFilter={only}
            filters={[
              { key: 'overdue', label: __('Overdue'), test: (l) => l.overdue },
              { key: 'unassigned', label: __('Not assigned'), test: (l) => !l.assignee },
            ]}
            columns={[
              {
                key: 'title',
                header: __('Lead'),
                primary: true,
                sort: (l) => l.title,
                cell: (l) => (
                  <Link className="underline" href={`${base}/${l.id}`}>
                    {l.title}
                  </Link>
                ),
              },
              {
                key: 'contact',
                header: __('Contact'),
                sort: (l) => l.contact,
                cell: (l) => l.contact,
              },
              {
                key: 'stage',
                header: __('Stage'),
                sort: (l) => stages.findIndex((st) => st.id === l.stage),
                cell: (l) => stages.find((st) => st.id === l.stage)?.name,
              },
              {
                key: 'value',
                header: __('Value'),
                align: 'right',
                sort: (l) => l.value_cents,
                cell: (l) => (l.value_cents != null ? rand(l.value_cents) : '—'),
              },
              {
                key: 'assignee',
                header: __('Assigned to'),
                sort: (l) => l.assignee,
                cell: (l) => l.assignee ?? '—',
              },
              {
                key: 'follow',
                header: __('Follow up'),
                sort: (l) => l.follow_up,
                cell: (l) => (
                  <span className={l.overdue ? 'text-danger-11 font-medium' : undefined}>
                    {l.follow_up ?? '—'}
                  </span>
                ),
              },
            ]}
          />
        )}
      </div>
    </AppShell>
  );
}

/**
 * Sprint 118.3: what happens after a lead is won (book them in, open a job) or lost (why — so the owner sees patterns,
 * e.g. "price" three times this month).
 */
function AfterMove({
  after,
  base,
  afterWin,
  lostReasons,
  onClose,
}: {
  after: { lead: LeadRow; kind: 'won' | 'lost' };
  base: string;
  afterWin: { label: string; url: string }[];
  lostReasons: { key: string; label: string }[];
  onClose: () => void;
}) {
  const [reason, setReason] = useState('');
  const [detail, setDetail] = useState('');
  const won = after.kind === 'won';
  return (
    <Dialog open onOpenChange={(o) => !o && onClose()}>
      <DialogContent
        title={won ? __('Won — well done!') : __('Why didn’t it go ahead?')}
        description={
          won
            ? `${after.lead.title} · ${after.lead.contact}`
            : __('One tap — over time you’ll see why leads don’t go ahead.')
        }
      >
        {won ? (
          <DialogFooter>
            {afterWin.map((a) => (
              <Button key={a.url} asChild>
                <Link href={a.url}>{a.label}</Link>
              </Button>
            ))}
            <Button variant="secondary" onClick={onClose}>
              {__('Done')}
            </Button>
          </DialogFooter>
        ) : (
          <form
            className="grid gap-3"
            onSubmit={(e) => {
              e.preventDefault();
              if (!reason) return;
              router.post(
                `${base}/${after.lead.id}/lost-reason`,
                { reason, detail: detail || null },
                { preserveScroll: true, onSuccess: onClose },
              );
            }}
          >
            <fieldset className="grid gap-2">
              <legend className="sr-only">{__('Reason')}</legend>
              {lostReasons.map((r) => (
                <label key={r.key} className="flex items-center gap-2 text-sm">
                  <input
                    type="radio"
                    name="reason"
                    value={r.key}
                    checked={reason === r.key}
                    onChange={() => setReason(r.key)}
                  />
                  {r.label}
                </label>
              ))}
            </fieldset>
            <label className="grid gap-1 text-sm">
              {__('Anything to add (optional)')}
              <input
                className="border-border bg-bg h-10 rounded-md border px-3"
                maxLength={300}
                value={detail}
                onChange={(e) => setDetail(e.target.value)}
              />
            </label>
            <DialogFooter>
              <Button type="submit" disabled={!reason}>
                {__('Save')}
              </Button>
              <Button type="button" variant="secondary" onClick={onClose}>
                {__('Skip')}
              </Button>
            </DialogFooter>
          </form>
        )}
      </DialogContent>
    </Dialog>
  );
}
