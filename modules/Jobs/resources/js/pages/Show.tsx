import { Head, Link, router, useForm } from '@inertiajs/react';
import { Camera, Clock, Copy, Mic, Send, Square, Trash2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { Checkbox } from '@/design-system/components/choice';
import { PageHeader } from '@/design-system/components/feedback';
import { Field, Label } from '@/design-system/components/field';
import { Input, Textarea } from '@/design-system/components/input';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/design-system/components/select';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';
import { onOutboxChange, outbox } from '@/offline';

interface Item {
  id: string;
  kind: string;
  description: string;
  quantity: number;
  unit: string;
  total: string;
  status: string;
}

interface Event {
  id: string;
  type: string;
  body: string | null;
  from_customer: boolean;
  customer_sees: boolean;
  by: string;
  at: string;
  photo: string | null;
}

interface Props {
  job: {
    id: string;
    label: string;
    subject: string;
    problem: string;
    kind: string;
    details: Record<string, string>;
    customer: { name: string; phone: string | null; email: string | null };
    stage: string;
    assigned_to: string | null;
    quote: string;
    invoiced: boolean;
    ready_by: string | null;
    source: string;
    link: string;
    due: string;
  };
  items: Item[];
  events: Event[];
  stages: { key: string; label: string; tell: boolean }[];
  team: { id: string; name: string }[];
  suggested: { id: string; name: string; open: number } | null;
  late: boolean;
  canManage: boolean;
}

const NOBODY = '_nobody';
const DETAIL_LABELS: Record<string, string> = {
  registration: 'Registration',
  mileage: 'Mileage',
  address: 'Address',
};
const opts = { preserveScroll: true };

/** The newest stage change for this job still waiting on the phone (no signal), if any. */
function queuedStage(base: string): string | null {
  if (typeof window === 'undefined') return null;
  const waiting = outbox().filter((q) => q.url === `${base}/stage` && !q.problem);
  const last = waiting[waiting.length - 1]?.data.stage;
  return typeof last === 'string' ? last : null;
}

/** A job card (Sprint 103): move it on, quote, assign, talk to the customer, invoice. Built for a phone in a workshop. */
export default function Show({
  job,
  items,
  events,
  stages,
  team,
  suggested,
  late,
  canManage,
}: Props) {
  const base = '/' + window.location.pathname.split('/')[1] + '/jobs/' + job.id;
  // Sprint 112: a stage changed with no signal waits on the phone — show it as the stage now, marked as waiting,
  // rather than looking as if the tap did nothing (it's sent, and the card refreshed, when the signal is back).
  const [waiting, setWaiting] = useState<string | null>(() => queuedStage(base));
  useEffect(() => onOutboxChange(() => setWaiting(queuedStage(base))), [base]);
  const shownStage = waiting ?? job.stage;
  const at = stages.findIndex((s) => s.key === shownStage);
  const next = stages[at + 1];
  const line = useForm({ kind: 'labour', description: '', quantity: '1', price: '' });
  const msg = useForm({ text: '', to_customer: true });
  const [copied, setCopied] = useState(false);
  const proposed = items.filter((i) => i.status === 'proposed');
  const camera = useRef<HTMLInputElement>(null);
  const [share, setShare] = useState(true);
  const [recording, setRecording] = useState<MediaRecorder | null>(null);
  const [voiceError, setVoiceError] = useState<string | null>(null);
  const canRecord =
    typeof window !== 'undefined' &&
    typeof window.MediaRecorder !== 'undefined' &&
    !!navigator.mediaDevices?.getUserMedia;

  const sendPhoto = (file: File | undefined) => {
    if (!file) return;
    router.post(`${base}/photos`, { photo: file, share }, { ...opts, forceFormData: true });
  };

  // Hold nothing: tap to start, tap again to stop; WURK AI writes it down (a note, or a message when "to the customer").
  const toggleVoice = async () => {
    setVoiceError(null);
    if (recording) {
      recording.stop();
      return;
    }
    try {
      const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
      const rec = new MediaRecorder(stream);
      const chunks: Blob[] = [];
      rec.addEventListener('dataavailable', (e) => chunks.push(e.data));
      rec.addEventListener('stop', () => {
        stream.getTracks().forEach((t) => t.stop());
        setRecording(null);
        const blob = new Blob(chunks, { type: rec.mimeType || 'audio/webm' });
        router.post(
          `${base}/voice`,
          {
            audio: new File([blob], 'note.webm', { type: blob.type }),
            to_customer: msg.data.to_customer,
          },
          { ...opts, forceFormData: true, onError: (e) => setVoiceError(e.audio ?? null) },
        );
      });
      rec.start();
      setRecording(rec);
    } catch {
      setVoiceError(__('Allow the microphone to record a voice note.'));
    }
  };

  return (
    <AppShell title={`${job.label} · ${job.subject}`}>
      <Head title={`${job.label} · ${job.subject}`} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          eyebrow={job.label}
          title={job.subject}
          description={`${job.customer.name}${job.customer.phone ? ' · ' + job.customer.phone : ''}`}
          actions={
            <Button
              variant="secondary"
              onClick={() => {
                void navigator.clipboard?.writeText(job.link).then(() => setCopied(true));
              }}
            >
              <Copy /> {copied ? __('Copied') : __('Copy the customer’s link')}
            </Button>
          }
        />

        <Card>
          <CardContent className="grid gap-4 pt-5">
            <div className="flex flex-wrap items-center gap-2">
              <span className="text-sm">{__('Now:')}</span>
              <Badge tone="brand">{stages[at]?.label ?? shownStage}</Badge>
              {waiting && (
                <Badge tone="warning">
                  {__('Saved on this phone — sends when there’s signal')}
                </Badge>
              )}
              {job.quote === 'sent' && (
                <Badge tone="info">{__('Quote waiting for the customer')}</Badge>
              )}
              {job.quote === 'approved' && <Badge tone="success">{__('Quote approved')}</Badge>}
              {job.quote === 'partly' && <Badge tone="warning">{__('Partly approved')}</Badge>}
              {job.quote === 'declined' && <Badge tone="danger">{__('Quote declined')}</Badge>}
            </div>
            {late && (
              <div className="bg-danger-3 text-danger-11 flex flex-wrap items-center gap-3 rounded-lg p-3 text-sm">
                <Clock className="size-4" aria-hidden />
                <span className="flex-1 font-medium">{__('This job is running late.')}</span>
                <Button
                  size="sm"
                  variant="secondary"
                  onClick={() => router.post(`${base}/late`, {}, opts)}
                >
                  {__('Tell the customer')}
                </Button>
              </div>
            )}
            {next && (
              <Button
                size="lg"
                className="w-full sm:w-auto"
                onClick={() => router.post(`${base}/stage`, { stage: next.key }, opts)}
              >
                {__('Move to: :stage', { stage: next.label })}
                {next.tell ? ` · ${__('customer is told')}` : ''}
              </Button>
            )}
            <div className="flex flex-wrap gap-2">
              {stages
                .filter((s) => s.key !== shownStage && s.key !== next?.key)
                .map((s) => (
                  <Button
                    key={s.key}
                    size="sm"
                    variant="secondary"
                    onClick={() => router.post(`${base}/stage`, { stage: s.key }, opts)}
                  >
                    {s.label}
                  </Button>
                ))}
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
              {canManage && (
                <Field
                  label={__('Who’s doing it')}
                  hint={
                    suggested
                      ? __('Suggested: :name, with :n open jobs.', {
                          name: suggested.name,
                          n: String(suggested.open),
                        })
                      : undefined
                  }
                >
                  {(control) => (
                    <Select
                      value={job.assigned_to ?? NOBODY}
                      onValueChange={(v) =>
                        router.post(
                          `${base}/assign`,
                          { assigned_to: v === NOBODY ? null : v },
                          opts,
                        )
                      }
                    >
                      <SelectTrigger {...control}>
                        <SelectValue />
                      </SelectTrigger>
                      <SelectContent>
                        <SelectItem value={NOBODY}>{__('Nobody yet')}</SelectItem>
                        {team.map((m) => (
                          <SelectItem key={m.id} value={m.id}>
                            {m.name}
                          </SelectItem>
                        ))}
                      </SelectContent>
                    </Select>
                  )}
                </Field>
              )}
              <Field
                label={__('Ready by')}
                hint={__('The customer is told when you set or change it.')}
              >
                <Input
                  type="datetime-local"
                  defaultValue={job.ready_by ?? ''}
                  onBlur={(e) => {
                    if (e.target.value !== (job.ready_by ?? ''))
                      router.post(`${base}/promise`, { ready_by: e.target.value || null }, opts);
                  }}
                />
              </Field>
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>{__('What needs doing')}</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-2">
            <p className="whitespace-pre-line">{job.problem}</p>
            {Object.entries(job.details).length > 0 && (
              <p className="text-fg-muted text-sm">
                {Object.entries(job.details)
                  .map(([k, v]) => `${__(DETAIL_LABELS[k] ?? k)}: ${v}`)
                  .join(' · ')}
              </p>
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>{__('Quote and work')}</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-4">
            {items.length > 0 && (
              <ul className="divide-border grid divide-y">
                {items.map((i) => (
                  <li key={i.id} className="flex items-center gap-3 py-2">
                    <span className="min-w-0 flex-1">
                      {i.description}
                      {i.quantity !== 1 && <span className="text-fg-muted"> × {i.quantity}</span>}
                      <span className="text-fg-muted block text-xs">
                        {__(i.kind)} · {i.unit}
                      </span>
                    </span>
                    {i.status === 'approved' && <Badge tone="success">{__('Approved')}</Badge>}
                    {i.status === 'declined' && <Badge tone="danger">{__('Not now')}</Badge>}
                    <span className="font-semibold">{i.total}</span>
                    {i.status === 'proposed' && !job.invoiced && (
                      <Button
                        size="icon"
                        variant="ghost"
                        aria-label={__('Remove :line', { line: i.description })}
                        onClick={() => router.delete(`${base}/items/${i.id}`, opts)}
                      >
                        <Trash2 />
                      </Button>
                    )}
                  </li>
                ))}
              </ul>
            )}
            {!job.invoiced && (
              <form
                className="grid gap-3 sm:grid-cols-[8rem_1fr_5rem_7rem_auto] sm:items-end"
                onSubmit={(e) => {
                  e.preventDefault();
                  line.post(`${base}/items`, {
                    ...opts,
                    onSuccess: () => line.reset('description', 'price'),
                  });
                }}
              >
                <Field label={__('Type')}>
                  {(control) => (
                    <Select value={line.data.kind} onValueChange={(v) => line.setData('kind', v)}>
                      <SelectTrigger {...control}>
                        <SelectValue />
                      </SelectTrigger>
                      <SelectContent>
                        <SelectItem value="labour">{__('Labour')}</SelectItem>
                        <SelectItem value="part">{__('Part')}</SelectItem>
                        <SelectItem value="other">{__('Other')}</SelectItem>
                      </SelectContent>
                    </Select>
                  )}
                </Field>
                <Field label={__('Description')} error={line.errors.description}>
                  <Input
                    value={line.data.description}
                    onChange={(e) => line.setData('description', e.target.value)}
                  />
                </Field>
                <Field label={__('Qty')} error={line.errors.quantity}>
                  <Input
                    inputMode="decimal"
                    value={line.data.quantity}
                    onChange={(e) => line.setData('quantity', e.target.value)}
                  />
                </Field>
                <Field label={__('Price each (R)')} error={line.errors.price}>
                  <Input
                    inputMode="decimal"
                    value={line.data.price}
                    onChange={(e) => line.setData('price', e.target.value)}
                  />
                </Field>
                <Button type="submit" variant="secondary" disabled={line.processing}>
                  {__('Add')}
                </Button>
              </form>
            )}
            <div className="flex flex-wrap gap-2">
              {proposed.length > 0 && (
                <Button onClick={() => router.post(`${base}/quote`, {}, opts)}>
                  <Send /> {__('Send quote to the customer')}
                </Button>
              )}
              {proposed.length > 0 && job.quote === 'sent' && (
                <Button
                  variant="secondary"
                  onClick={() =>
                    router.post(`${base}/decide`, { approved: proposed.map((i) => i.id) }, opts)
                  }
                >
                  {__('They approved by phone')}
                </Button>
              )}
              {canManage && !job.invoiced && items.some((i) => i.status !== 'declined') && (
                <Button
                  variant="secondary"
                  onClick={() => router.post(`${base}/invoice`, { send: true }, opts)}
                >
                  {__('Invoice and send')}
                </Button>
              )}
              {job.invoiced && <Badge tone="success">{__('Invoiced')}</Badge>}
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>{__('Conversation and history')}</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-4">
            <div className="flex flex-wrap items-center gap-2">
              <input
                ref={camera}
                type="file"
                accept="image/*"
                capture="environment"
                className="sr-only"
                tabIndex={-1}
                aria-hidden
                onChange={(e) => {
                  sendPhoto(e.target.files?.[0]);
                  e.target.value = '';
                }}
              />
              <Button type="button" variant="secondary" onClick={() => camera.current?.click()}>
                <Camera /> {__('Add a photo')}
              </Button>
              {canRecord && (
                <Button
                  type="button"
                  variant={recording ? 'danger' : 'secondary'}
                  aria-pressed={!!recording}
                  onClick={() => void toggleVoice()}
                >
                  {recording ? <Square /> : <Mic />}{' '}
                  {recording ? __('Stop and save') : __('Voice note')}
                </Button>
              )}
              <div className="flex items-center gap-2">
                <Checkbox
                  id="share-photo"
                  checked={share}
                  onCheckedChange={(v) => setShare(v === true)}
                />
                <Label htmlFor="share-photo" className="font-normal">
                  {__('Show photos to the customer')}
                </Label>
              </div>
            </div>
            {voiceError && (
              <p role="alert" className="text-danger-11 text-sm">
                {voiceError}
              </p>
            )}
            <form
              className="grid gap-3"
              onSubmit={(e) => {
                e.preventDefault();
                msg.post(`${base}/message`, { ...opts, onSuccess: () => msg.reset('text') });
              }}
            >
              <Field
                label={
                  msg.data.to_customer ? __('Message to the customer') : __('Note for the team')
                }
                error={msg.errors.text}
              >
                <Textarea
                  rows={2}
                  value={msg.data.text}
                  onChange={(e) => msg.setData('text', e.target.value)}
                />
              </Field>
              <div className="flex flex-wrap items-center gap-4">
                <div className="flex items-center gap-2">
                  <Checkbox
                    id="to-customer"
                    checked={msg.data.to_customer}
                    onCheckedChange={(v) => msg.setData('to_customer', v === true)}
                  />
                  <Label htmlFor="to-customer" className="font-normal">
                    {__('Send to the customer')}
                  </Label>
                </div>
                <Button type="submit" size="sm" disabled={msg.processing}>
                  {msg.data.to_customer ? __('Send') : __('Save note')}
                </Button>
              </div>
            </form>
            <ul className="grid gap-3">
              {[...events].reverse().map((e) => (
                <li
                  key={e.id}
                  className={
                    e.from_customer
                      ? 'bg-brand-3 rounded-lg p-3'
                      : 'bg-surface-sunken rounded-lg p-3'
                  }
                >
                  <p className="text-fg-muted text-xs">
                    {e.by} · {e.at}
                    {!e.customer_sees && ` · ${__('team only')}`}
                  </p>
                  {e.photo && (
                    <img
                      src={e.photo}
                      alt={e.body ?? __('Photo on :job', { job: job.label })}
                      className="mt-1 max-h-64 rounded-lg"
                      loading="lazy"
                    />
                  )}
                  {e.body && <p className="break-words whitespace-pre-line">{e.body}</p>}
                </li>
              ))}
            </ul>
          </CardContent>
        </Card>
        <p>
          <Link className="text-sm underline" href={base.replace(/\/[^/]+$/, '')}>
            {__('All jobs')}
          </Link>
        </p>
      </div>
    </AppShell>
  );
}
