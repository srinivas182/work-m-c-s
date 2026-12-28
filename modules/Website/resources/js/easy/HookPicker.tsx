/**
 * Sprint 137: "Pick a hook" — tested headlines for the business's industry, one tap to use — and "Test two
 * headlines": half the visitors see each, and the one that brings more enquiries goes live by itself.
 */
import { FlaskConical, Sparkles } from 'lucide-react';
import { useState } from 'react';
import { firstError, request } from '../editor/http';
import { Button } from '@/design-system/components/button';
import { __ } from '@/i18n';

export interface Hook {
  angle: string;
  heading: string;
  text: string;
  primaryLabel: string;
}

export interface Words {
  heading: string;
  text: string;
  primaryLabel: string;
}

export interface HeadlineTestCard {
  id: string;
  block: string;
  status: 'running' | 'won_a' | 'won_b' | 'no_winner' | 'stopped';
  a: Words;
  b: Words;
  views: { a: number; b: number };
  leads: { a: number; b: number };
  rate: { a: number; b: number };
  startedAt: string;
  endedAt: string | null;
  applied: boolean;
  decidesAfter: string;
  minViews: number;
}

const ANGLES: Record<string, string> = {
  outcome: 'Result',
  speed: 'Speed',
  guarantee: 'Guarantee',
  price: 'Price',
  local: 'Local',
  urgency: 'Act now',
  trust: 'Trust',
};

const STATUS: Record<HeadlineTestCard['status'], string> = {
  running: 'Testing now',
  won_a: 'Your first headline won',
  won_b: 'Your new headline won',
  no_winner: 'No clear winner — your first headline stays',
  stopped: 'Stopped',
};

export function HookPicker({
  url,
  blockId,
  canTest,
  testHint,
  onUse,
}: {
  url: string;
  blockId: string;
  /** Home page, published with nothing waiting, and allowed to publish. */
  canTest: boolean;
  testHint: string | null;
  onUse: (words: Words) => void;
}) {
  const [open, setOpen] = useState(false);
  const [hooks, setHooks] = useState<Hook[] | null>(null);
  const [test, setTest] = useState<HeadlineTestCard | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function load() {
    setOpen((o) => !o);
    if (hooks !== null) return;
    const res = await request<{ hooks: Hook[]; test: HeadlineTestCard | null }>('GET', url);
    if (res.status === 200) {
      setHooks(res.data.hooks);
      setTest(res.data.test);
    } else {
      setError(__('Couldn’t load the hooks. Try again.'));
    }
  }

  async function post(to: string, body: unknown) {
    setBusy(true);
    setError(null);
    const res = await request<{ test: HeadlineTestCard }>('POST', to, body);
    setBusy(false);
    if (res.status === 200) setTest(res.data.test);
    else setError(firstError(res.data) ?? __('Something went wrong. Try again.'));
  }

  const running = test?.status === 'running' && test.block === blockId;

  return (
    <div className="border-border bg-surface-2 grid gap-3 rounded-2xl border p-4">
      <div className="flex flex-wrap items-center gap-2">
        <Button type="button" variant="secondary" onClick={() => void load()} aria-expanded={open}>
          <Sparkles /> {__('Pick a hook')}
        </Button>
        <p className="text-fg-muted text-sm">
          {__('Headlines that make visitors act, written for your kind of business.')}
        </p>
      </div>

      {test && test.block === blockId && (
        <TestCard test={test} url={url} busy={busy} onPost={post} />
      )}
      {test && test.block === blockId && test.status === 'won_b' && !test.applied && (
        <Button type="button" size="sm" className="w-fit" onClick={() => onUse(test.b)}>
          {__('Use the winning words')}
        </Button>
      )}

      {open && hooks && (
        <ul className="grid gap-2" aria-label={__('Hooks')}>
          {hooks.map((h, i) => (
            <li key={i} className="border-border bg-surface grid gap-2 rounded-xl border p-3">
              <span className="bg-primary/10 text-primary w-fit rounded-full px-2 py-0.5 text-xs font-semibold">
                {__(ANGLES[h.angle] ?? h.angle)}
              </span>
              <p className="font-semibold">{h.heading}</p>
              <p className="text-fg-muted text-sm">{h.text}</p>
              <div className="flex flex-wrap gap-2">
                <Button type="button" size="sm" onClick={() => onUse(h)}>
                  {__('Use this')}
                </Button>
                {canTest && !running && (
                  <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    disabled={busy}
                    onClick={() => void post(url, { block: blockId, ...h })}
                  >
                    <FlaskConical /> {__('Test against my headline')}
                  </Button>
                )}
              </div>
            </li>
          ))}
        </ul>
      )}
      {open && hooks && !canTest && testHint && <p className="text-fg-muted text-sm">{testHint}</p>}
      {error && (
        <p role="alert" className="text-danger-11 text-sm">
          {error}
        </p>
      )}
    </div>
  );
}

function TestCard({
  test,
  url,
  busy,
  onPost,
}: {
  test: HeadlineTestCard;
  url: string;
  busy: boolean;
  onPost: (to: string, body: unknown) => Promise<void>;
}) {
  const running = test.status === 'running';
  const rows: ['a' | 'b', string][] = [
    ['a', __('Your headline')],
    ['b', __('New headline')],
  ];
  return (
    <section
      aria-label={__('Headline test')}
      className="border-primary/40 bg-surface grid gap-3 rounded-xl border p-3"
    >
      <p className="text-sm font-semibold">{__(STATUS[test.status])}</p>
      <table className="w-full text-left text-sm">
        <thead className="text-fg-muted text-xs">
          <tr>
            <th className="py-1 font-medium">{__('Version')}</th>
            <th className="py-1 font-medium">{__('Visitors')}</th>
            <th className="py-1 font-medium">{__('Enquiries')}</th>
            <th className="py-1 font-medium">{__('Rate')}</th>
          </tr>
        </thead>
        <tbody>
          {rows.map(([v, label]) => (
            <tr key={v} className="border-border border-t align-top">
              <td className="py-1.5 pr-2">
                <span className="block text-xs font-semibold">{label}</span>
                <span className="text-fg-muted line-clamp-2">{test[v].heading}</span>
              </td>
              <td className="py-1.5 tabular-nums">{test.views[v]}</td>
              <td className="py-1.5 tabular-nums">{test.leads[v]}</td>
              <td className="py-1.5 tabular-nums">{test.rate[v]}%</td>
            </tr>
          ))}
        </tbody>
      </table>
      {running && (
        <>
          <p className="text-fg-muted text-xs">
            {__('We pick the winner by ourselves after :date, once each version has :n visitors.', {
              date: new Date(test.decidesAfter).toLocaleDateString(),
              n: String(test.minViews),
            })}
          </p>
          <div className="flex flex-wrap gap-2">
            <Button
              type="button"
              size="sm"
              variant="secondary"
              disabled={busy}
              onClick={() => void onPost(`${url}/${test.id}/keep`, { version: 'b' })}
            >
              {__('Use the new one now')}
            </Button>
            <Button
              type="button"
              size="sm"
              variant="ghost"
              disabled={busy}
              onClick={() => void onPost(`${url}/${test.id}/stop`, {})}
            >
              {__('Stop the test')}
            </Button>
          </div>
        </>
      )}
      {test.status === 'won_b' && !test.applied && (
        <p className="text-fg-muted text-xs">
          {__('You have changes waiting on this page, so publish them with the winning words.')}
        </p>
      )}
    </section>
  );
}
