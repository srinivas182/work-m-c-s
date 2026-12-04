import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { PageHeader } from '@/design-system/components/feedback';
import { Field } from '@/design-system/components/field';
import { Input, Textarea } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __, zar } from '@/i18n';
import { InfluencerAvatar } from '../../components/InfluencerAvatar';
import { NICHE_NAMES, PLATFORM_NAMES, followers, type PublicInfluencer } from '../../influencers';

type Found = PublicInfluencer & { id: string; asked: string | null };

interface Props {
  city: string;
  niche: string | null;
  niches: string[];
  influencers: Found[];
  requests: {
    id: string;
    influencer: string;
    status: string;
    rate_bp: number | null;
    new_customer_cents: number | null;
    at: string;
  }[];
  partnersUrl: string;
  /** Sprint 77: paid collaborations */
  collaborations?: Collab[];
  payMethods?: { key: string; name: string }[];
  feePercent?: number;
}

interface Collab {
  id: string;
  creator: string;
  title: string;
  deliverables: string;
  due_on: string;
  price_cents: number;
  counter_cents: number | null;
  counter_note: string | null;
  status: string;
  delivery: { url: string }[];
  delivery_note: string | null;
  changes_asked: string | null;
  link: string | null;
  results: { visitors: number; bookings: number; orders: number } | null;
  approve_by: string | null;
}

const COLLAB: Record<
  string,
  { label: string; tone: 'success' | 'warning' | 'neutral' | 'danger' | 'info' }
> = {
  proposed: { label: 'Waiting for them', tone: 'info' },
  countered: { label: 'They suggested a price', tone: 'warning' },
  accepted: { label: 'Accepted — pay to start', tone: 'warning' },
  funded: { label: 'Paid — they’re making it', tone: 'info' },
  delivered: { label: 'Delivered — check and approve', tone: 'warning' },
  approved: { label: 'Approved', tone: 'success' },
  paid_out: { label: 'Done', tone: 'success' },
  declined: { label: 'Declined', tone: 'neutral' },
  cancelled: { label: 'Called off', tone: 'neutral' },
  disputed: { label: 'WURK is looking at it', tone: 'danger' },
  refunded: { label: 'Refunded', tone: 'neutral' },
};

const STATUS: Record<
  string,
  { label: string; tone: 'success' | 'warning' | 'neutral' | 'danger' | 'info' }
> = {
  sent: { label: 'Waiting for them', tone: 'info' },
  accepted: { label: 'Promoting you', tone: 'success' },
  declined: { label: 'Declined', tone: 'neutral' },
  withdrawn: { label: 'Withdrawn', tone: 'neutral' },
  ended: { label: 'Ended', tone: 'neutral' },
};

/** Marketing → Influencers (Sprint 69): find local creators and ask them to promote the business. */
export default function TenantInfluencers(props: Props) {
  const [asking, setAsking] = useState<string | null>(null);
  const [hiring, setHiring] = useState<string | null>(null);
  const [suggest, setSuggest] = useState(false);
  const search = (city: string, niche: string | null) =>
    router.get(
      window.location.pathname,
      { city, ...(niche ? { niche } : {}) },
      { preserveState: true, preserveScroll: true },
    );
  return (
    <AppShell title={__('Influencers')}>
      <Head title={__('Influencers')} />
      <div className="grid gap-6">
        <PageHeader
          title={__('Influencers')}
          description={__(
            'Local creators approved by WURK. Ask one to promote you and choose what they earn — they’re paid only from sales they bring. Once they accept they’re one of your partners.',
          )}
          actions={
            <Link href={props.partnersUrl} className="text-link text-sm font-semibold underline">
              {__('Your partners')}
            </Link>
          }
        />
        {(props.collaborations ?? []).length > 0 && (
          <Collaborations items={props.collaborations ?? []} payMethods={props.payMethods ?? []} />
        )}
        {props.requests.length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle>{__('Your requests')}</CardTitle>
            </CardHeader>
            <CardContent>
              <ul className="grid gap-2 text-sm">
                {props.requests.map((r) => (
                  <li key={r.id} className="flex flex-wrap items-center justify-between gap-2">
                    <span>
                      <span className="font-medium">{r.influencer}</span>{' '}
                      <Badge tone={STATUS[r.status]?.tone ?? 'neutral'}>
                        {__(STATUS[r.status]?.label ?? r.status)}
                      </Badge>
                    </span>
                    {(r.status === 'sent' || r.status === 'accepted') && (
                      <Button
                        size="sm"
                        variant="ghost"
                        onClick={() =>
                          router.post(
                            `${window.location.pathname}/requests/${r.id}/withdraw`,
                            {},
                            { preserveScroll: true },
                          )
                        }
                      >
                        {r.status === 'sent' ? __('Withdraw') : __('End')}
                      </Button>
                    )}
                  </li>
                ))}
              </ul>
            </CardContent>
          </Card>
        )}
        <form
          className="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
          onSubmit={(e) => {
            e.preventDefault();
            const f = new FormData(e.currentTarget);
            search(String(f.get('city') ?? ''), (f.get('niche') as string) || null);
          }}
        >
          <Field label={__('Town')}>
            <Input name="city" defaultValue={props.city} placeholder={__('Anywhere')} />
          </Field>
          <label className="grid gap-2 text-sm font-medium">
            {__('Posts about')}
            <select
              name="niche"
              defaultValue={props.niche ?? ''}
              className="border-border bg-surface h-10 rounded-md border px-2"
            >
              <option value="">{__('Anything')}</option>
              {props.niches.map((n) => (
                <option key={n} value={n}>
                  {NICHE_NAMES[n] ?? n}
                </option>
              ))}
            </select>
          </label>
          <Button type="submit" variant="secondary">
            {__('Search')}
          </Button>
        </form>
        {props.influencers.length === 0 ? (
          <Card>
            <CardContent className="grid gap-3 pt-6">
              <p>
                {props.city
                  ? __('No influencers in :town yet.', { town: props.city })
                  : __('No influencers yet.')}
              </p>
              {props.city && (
                <Button
                  variant="secondary"
                  className="justify-self-start"
                  onClick={() => search('', props.niche)}
                >
                  {__('Show everywhere')}
                </Button>
              )}
            </CardContent>
          </Card>
        ) : (
          <ul className="grid gap-4 md:grid-cols-2">
            {props.influencers.map((i) => (
              <li
                key={i.id}
                className="border-border bg-surface grid content-start gap-3 rounded-xl border p-4"
              >
                <div className="flex items-center gap-3">
                  <InfluencerAvatar name={i.name} photo={i.photo} size="md" />
                  <div>
                    <p className="font-semibold">
                      {i.name}
                      {i.sample && (
                        <Badge className="ml-2" tone="warning">
                          {__('Sample')}
                        </Badge>
                      )}
                      {i.verified && (
                        <Badge className="ml-2" tone="success">
                          {__('Verified')}
                        </Badge>
                      )}
                    </p>
                    <p className="text-fg-muted text-sm">
                      {[i.suburb, i.city].filter(Boolean).join(', ')}
                    </p>
                  </div>
                </div>
                {i.bio && <p className="text-sm">{i.bio}</p>}
                <p className="text-sm">
                  <span className="font-semibold">{followers(i.followers)}</span> {__('followers')}{' '}
                  ·{' '}
                  {i.platforms
                    .map(
                      (p) =>
                        `${PLATFORM_NAMES[p.platform] ?? p.platform} ${followers(p.followers)}`,
                    )
                    .join(', ')}
                </p>
                <p className="flex flex-wrap gap-1">
                  {i.niches.map((n) => (
                    <Badge key={n}>{NICHE_NAMES[n] ?? n}</Badge>
                  ))}
                </p>
                {i.rates && <p className="text-fg-muted text-sm">{i.rates}</p>}
                {i.asked ? (
                  <Badge tone={STATUS[i.asked]?.tone ?? 'neutral'} className="justify-self-start">
                    {__(STATUS[i.asked]?.label ?? i.asked)}
                  </Badge>
                ) : asking === i.id ? (
                  <AskForm influencer={i} onDone={() => setAsking(null)} />
                ) : hiring === i.id ? null : (
                  <div className="flex flex-wrap gap-2">
                    <Button onClick={() => setAsking(i.id)}>{__('Ask them to promote you')}</Button>
                    <Button variant="secondary" onClick={() => setHiring(i.id)}>
                      {__('Pay for posts')}
                    </Button>
                  </div>
                )}
                {hiring === i.id && (
                  <HireForm
                    influencer={i}
                    feePercent={props.feePercent ?? 10}
                    onDone={() => setHiring(null)}
                  />
                )}
              </li>
            ))}
          </ul>
        )}
        <Card>
          <CardHeader>
            <CardTitle>{__('Know someone who isn’t listed?')}</CardTitle>
            <CardDescription>
              {__(
                'Suggest them: WURK checks their profile and invites them. Once approved, they show here.',
              )}
            </CardDescription>
          </CardHeader>
          <CardContent>
            {suggest ? (
              <SuggestForm onDone={() => setSuggest(false)} />
            ) : (
              <Button variant="secondary" onClick={() => setSuggest(true)}>
                {__('Suggest an influencer')}
              </Button>
            )}
          </CardContent>
        </Card>
      </div>
    </AppShell>
  );
}

function AskForm({ influencer, onDone }: { influencer: Found; onDone: () => void }) {
  const form = useForm({
    message: __(
      'Hi :name, we’d love you to promote :business to your followers. You’ll earn from every sale you bring.',
      { name: influencer.name.split(' ')[0] ?? influencer.name, business: __('our business') },
    ),
    percent: '10',
    new_customer: '',
  });
  return (
    <form
      className="grid gap-3"
      onSubmit={(e) => {
        e.preventDefault();
        form.post(`${window.location.pathname}/${influencer.id}/ask`, {
          preserveScroll: true,
          onSuccess: onDone,
        });
      }}
    >
      <Field label={__('Your message')} error={form.errors.message}>
        <Textarea
          rows={3}
          value={form.data.message}
          onChange={(e) => form.setData('message', e.target.value)}
        />
      </Field>
      <div className="grid gap-3 sm:grid-cols-2">
        <Field label={__('% of each sale they bring')} error={form.errors.percent}>
          <Input
            inputMode="decimal"
            value={form.data.percent}
            onChange={(e) => form.setData('percent', e.target.value)}
          />
        </Field>
        <Field label={__('Plus, per new customer (R, optional)')} error={form.errors.new_customer}>
          <Input
            inputMode="decimal"
            value={form.data.new_customer}
            onChange={(e) => form.setData('new_customer', e.target.value)}
          />
        </Field>
      </div>
      {form.data.new_customer && Number(form.data.new_customer) > 0 && (
        <p className="text-fg-muted text-sm">
          {__('They also get :r the first time each new customer buys.', {
            r: zar(Math.round(Number(form.data.new_customer) * 100)),
          })}
        </p>
      )}
      <div className="flex gap-2">
        <Button type="submit" loading={form.processing}>
          {__('Send request')}
        </Button>
        <Button type="button" variant="ghost" onClick={onDone}>
          {__('Cancel')}
        </Button>
      </div>
    </form>
  );
}

function SuggestForm({ onDone }: { onDone: () => void }) {
  const form = useForm({ name: '', contact: '', links: '', note: '' });
  return (
    <form
      className="grid gap-3"
      onSubmit={(e) => {
        e.preventDefault();
        form.post(`${window.location.pathname}/nominate`, {
          preserveScroll: true,
          onSuccess: onDone,
        });
      }}
    >
      <div className="grid gap-3 sm:grid-cols-2">
        <Field label={__('Their name')} error={form.errors.name}>
          <Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
        </Field>
        <Field label={__('Their phone or email')} error={form.errors.contact}>
          <Input
            value={form.data.contact}
            onChange={(e) => form.setData('contact', e.target.value)}
          />
        </Field>
      </div>
      <Field label={__('Links to their profiles')} error={form.errors.links}>
        <Input value={form.data.links} onChange={(e) => form.setData('links', e.target.value)} />
      </Field>
      <Field label={__('Anything else')} error={form.errors.note}>
        <Input value={form.data.note} onChange={(e) => form.setData('note', e.target.value)} />
      </Field>
      <Button type="submit" className="justify-self-start" loading={form.processing}>
        {__('Send suggestion')}
      </Button>
    </form>
  );
}

/** Sprint 77: a paid brief to a creator — what to make, by when, for how much. */
function HireForm({
  influencer,
  feePercent,
  onDone,
}: {
  influencer: Found;
  feePercent: number;
  onDone: () => void;
}) {
  const [due] = useState(() => new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10)); // once: render stays pure
  const form = useForm({ title: '', deliverables: '', brief: '', due_on: due, price: '' });
  return (
    <form
      className="border-border grid gap-3 rounded-lg border p-3"
      onSubmit={(e) => {
        e.preventDefault();
        form.post(`${window.location.pathname}/${influencer.id}/collaborate`, {
          preserveScroll: true,
          onSuccess: onDone,
        });
      }}
    >
      <p className="text-sm">
        {__(
          'Pay :name a fixed price for posts. You pay WURK once they accept; WURK holds the money and pays them when you approve the posts.',
          { name: influencer.name.split(' ')[0] ?? influencer.name },
        )}
      </p>
      <Field label={__('Name it')} error={form.errors.title}>
        <Input
          value={form.data.title}
          maxLength={120}
          placeholder={__('e.g. December specials')}
          onChange={(e) => form.setData('title', e.target.value)}
        />
      </Field>
      <Field label={__('What should they make?')} error={form.errors.deliverables}>
        <Input
          value={form.data.deliverables}
          maxLength={600}
          placeholder={__('e.g. 1 Instagram reel and 2 TikTok videos')}
          onChange={(e) => form.setData('deliverables', e.target.value)}
        />
      </Field>
      <Field label={__('The brief')} error={form.errors.brief}>
        <Textarea
          rows={4}
          maxLength={2000}
          value={form.data.brief}
          placeholder={__(
            'What you sell, who you want to reach, what to say or show, and anything to avoid.',
          )}
          onChange={(e) => form.setData('brief', e.target.value)}
        />
      </Field>
      <div className="grid gap-3 sm:grid-cols-2">
        <Field label={__('Ready by')} error={form.errors.due_on}>
          <Input
            type="date"
            value={form.data.due_on}
            onChange={(e) => form.setData('due_on', e.target.value)}
          />
        </Field>
        <Field label={__('Price (R)')} error={form.errors.price}>
          <Input
            inputMode="decimal"
            value={form.data.price}
            placeholder="1500"
            onChange={(e) => form.setData('price', e.target.value)}
          />
        </Field>
      </div>
      {influencer.rates && (
        <p className="text-fg-muted text-sm">
          {__('Their rates:')} {influencer.rates}
        </p>
      )}
      <p className="text-fg-muted text-sm">
        {__('WURK keeps :p% of the price for running it safely; the rest goes to them.', {
          p: String(feePercent),
        })}
      </p>
      <div className="flex gap-2">
        <Button type="submit" loading={form.processing}>
          {__('Send the brief')}
        </Button>
        <Button type="button" variant="ghost" onClick={onDone}>
          {__('Cancel')}
        </Button>
      </div>
    </form>
  );
}

/** Sprint 77: the business's paid collaborations, each with the one thing to do next. */
function Collaborations({
  items,
  payMethods,
}: {
  items: Collab[];
  payMethods: { key: string; name: string }[];
}) {
  const [writing, setWriting] = useState<{ id: string; kind: 'changes' | 'problem' } | null>(null);
  const [text, setText] = useState('');
  const base = window.location.pathname;
  const post = (id: string, action: string, data: Record<string, string> = {}) =>
    router.post(`${base}/collaborations/${id}/${action}`, data, { preserveScroll: true });
  return (
    <Card id="collaborations" className="scroll-mt-20">
      <CardHeader>
        <CardTitle>{__('Paid collaborations')}</CardTitle>
        <CardDescription>
          {__(
            'WURK holds your payment until you approve the posts. Questions or a problem? Tell WURK from here.',
          )}
        </CardDescription>
      </CardHeader>
      <CardContent>
        <ul className="divide-border grid divide-y">
          {items.map((c) => (
            <li key={c.id} className="grid gap-2 py-4 text-sm">
              <div className="flex flex-wrap items-center gap-2">
                <span className="font-semibold">{c.title}</span>
                <span className="text-fg-muted">
                  · {c.creator} · {zar(c.price_cents)} · {__('by :date', { date: c.due_on })}
                </span>
                <Badge tone={COLLAB[c.status]?.tone ?? 'neutral'}>
                  {__(COLLAB[c.status]?.label ?? c.status)}
                </Badge>
              </div>
              <p className="text-fg-muted">{c.deliverables}</p>
              {c.status === 'countered' && c.counter_cents !== null && (
                <div className="flex flex-wrap items-center gap-2">
                  <span>
                    {__('They’d do it for :r.', { r: zar(c.counter_cents) })} {c.counter_note}
                  </span>
                  <Button size="sm" onClick={() => post(c.id, 'take-counter')}>
                    {__('Agree to :r', { r: zar(c.counter_cents) })}
                  </Button>
                  <Button size="sm" variant="ghost" onClick={() => post(c.id, 'cancel')}>
                    {__('No thanks')}
                  </Button>
                </div>
              )}
              {c.status === 'accepted' && (
                <div className="flex flex-wrap gap-2">
                  {payMethods.length === 0 ? (
                    <span className="text-fg-muted">
                      {__('Online payment isn’t switched on yet — WURK will contact you to pay.')}
                    </span>
                  ) : (
                    payMethods.map((m) => (
                      <Button
                        key={m.key}
                        size="sm"
                        onClick={() => post(c.id, 'pay', { provider: m.key })}
                      >
                        {__('Pay :r with :m', { r: zar(c.price_cents), m: m.name })}
                      </Button>
                    ))
                  )}
                  <Button size="sm" variant="ghost" onClick={() => post(c.id, 'cancel')}>
                    {__('Call it off')}
                  </Button>
                </div>
              )}
              {c.status === 'proposed' && (
                <Button
                  size="sm"
                  variant="ghost"
                  className="justify-self-start"
                  onClick={() => post(c.id, 'cancel')}
                >
                  {__('Call it off')}
                </Button>
              )}
              {c.delivery.length > 0 && (
                <div>
                  <p className="font-medium">{__('Their posts')}</p>
                  <ul className="mt-1 grid gap-1">
                    {c.delivery.map((d) => (
                      <li key={d.url}>
                        <a
                          href={d.url}
                          target="_blank"
                          rel="noopener noreferrer"
                          className="text-link break-all underline"
                        >
                          {d.url}
                        </a>
                      </li>
                    ))}
                  </ul>
                  {c.delivery_note && <p className="text-fg-muted mt-1">{c.delivery_note}</p>}
                </div>
              )}
              {c.status === 'delivered' && (
                <div className="flex flex-wrap gap-2">
                  <Button size="sm" onClick={() => post(c.id, 'approve')}>
                    {__('Approve and pay them')}
                  </Button>
                  {!c.changes_asked && (
                    <Button
                      size="sm"
                      variant="secondary"
                      onClick={() => setWriting({ id: c.id, kind: 'changes' })}
                    >
                      {__('Ask for changes')}
                    </Button>
                  )}
                  <Button
                    size="sm"
                    variant="ghost"
                    onClick={() => setWriting({ id: c.id, kind: 'problem' })}
                  >
                    {__('Tell WURK about a problem')}
                  </Button>
                  {c.approve_by && (
                    <span className="text-fg-muted basis-full">
                      {__('If you don’t answer, it’s approved for you on :date.', {
                        date: c.approve_by,
                      })}
                    </span>
                  )}
                </div>
              )}
              {c.status === 'funded' && (
                <Button
                  size="sm"
                  variant="ghost"
                  className="justify-self-start"
                  onClick={() => setWriting({ id: c.id, kind: 'problem' })}
                >
                  {__('Tell WURK about a problem')}
                </Button>
              )}
              {writing?.id === c.id && (
                <form
                  className="grid gap-2"
                  onSubmit={(e) => {
                    e.preventDefault();
                    post(c.id, writing.kind, { what: text });
                    setWriting(null);
                    setText('');
                  }}
                >
                  <Field
                    label={
                      writing.kind === 'changes'
                        ? __('What should they change?')
                        : __('What went wrong?')
                    }
                  >
                    <Textarea
                      rows={3}
                      value={text}
                      maxLength={600}
                      onChange={(e) => setText(e.target.value)}
                    />
                  </Field>
                  <div className="flex gap-2">
                    <Button type="submit" size="sm">
                      {__('Send')}
                    </Button>
                    <Button
                      type="button"
                      size="sm"
                      variant="ghost"
                      onClick={() => setWriting(null)}
                    >
                      {__('Cancel')}
                    </Button>
                  </div>
                </form>
              )}
              {c.results && ['funded', 'delivered', 'approved', 'paid_out'].includes(c.status) && (
                <p className="text-fg-muted">
                  {__('From their link: :v visitors, :b bookings, :o orders.', {
                    v: String(c.results.visitors),
                    b: String(c.results.bookings),
                    o: String(c.results.orders),
                  })}
                </p>
              )}
            </li>
          ))}
        </ul>
      </CardContent>
    </Card>
  );
}
