import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { Field } from '@/design-system/components/field';
import { Input, Textarea } from '@/design-system/components/input';
import { PageHeader } from '@/design-system/components/feedback';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/design-system/components/select';
import AppShell from '@/layouts/AppShell';
import { rand } from '@/lib/money';
import { __ } from '@/i18n';

interface Cash {
  id: string;
  method: 'cash' | 'eft';
  at: string;
  payer: string;
  receipt: string;
  status: 'awaiting_approval' | 'approved' | 'cancelled';
  total_cents: number | null;
  purpose: string | null;
}

interface Props {
  business: { id: string; name: string };
  subscription: { package: string; period: string; period_cents: number; status: string } | null;
  packs: { id: string; name: string; credits: number; price_cents: number }[];
  canRecord: boolean;
  cash: Cash[];
  /** The reference owners use on a bank transfer (their WURK handle). */
  reference: string;
  /** Whether WURK's bank details are saved in Payment methods → EFT, so owners can see them. */
  eftReady: boolean;
  /** The owner said they've paid by EFT (Sprint 90). */
  eftSent: { at: string; total_cents: number } | null;
}

function Approve({ businessId, item }: { businessId: string; item: Cash }) {
  const form = useForm({ code: '' });
  const base = `/businesses/${businessId}/cash/${item.id}`;
  return (
    <form
      onSubmit={(e) => {
        e.preventDefault();
        form.post(`${base}/approve`, { preserveScroll: true });
      }}
      className="flex flex-wrap items-end gap-3"
    >
      <Field label={__('Approval code')} error={form.errors.code} className="w-40">
        <Input
          value={form.data.code}
          onChange={(e) => form.setData('code', e.target.value)}
          inputMode="numeric"
          autoComplete="one-time-code"
        />
      </Field>
      <Button type="submit" loading={form.processing}>
        {__('Confirm payment')}
      </Button>
      <Button
        type="button"
        variant="ghost"
        onClick={() => router.post(`${base}/resend`, {}, { preserveScroll: true })}
      >
        {__('Send new code')}
      </Button>
      <Button
        type="button"
        variant="ghost"
        onClick={() => router.post(`${base}/cancel`, {}, { preserveScroll: true })}
      >
        {__('Cancel')}
      </Button>
    </form>
  );
}

export default function CashPayments({
  business,
  subscription,
  packs,
  canRecord,
  cash,
  reference,
  eftReady,
  eftSent,
}: Props) {
  const form = useForm({
    method: eftSent ? 'eft' : 'cash',
    purpose: 'subscription',
    pack_id: packs[0]?.id ?? '',
    payer_name: '',
    receipt_number: '',
    notes: '',
  });
  return (
    <AppShell title={`${business.name} — payments by hand`}>
      <Head title={`${business.name} — payments by hand`} />
      <div className="grid max-w-4xl gap-8">
        <Link
          href={`/businesses/${business.id}`}
          className="text-fg-muted hover:text-fg inline-flex w-fit items-center gap-1.5 text-sm font-medium"
        >
          <ArrowLeft className="size-4" aria-hidden /> {business.name}
        </Link>
        <PageHeader
          title={__('Cash and bank transfers')}
          eyebrow={business.name}
          description={__(
            'Record cash paid at a WURK office, or a bank transfer (EFT) that has reached WURK’s account. It counts only once another approver confirms it with the code we send them.',
          )}
        />
        {eftSent && (
          <p role="status" className="border-warning-6 bg-warning-3 rounded-2xl border p-4 text-sm">
            {`The owner said on ${new Date(eftSent.at).toLocaleString()} that they paid ${rand(eftSent.total_cents)} by EFT with reference “${reference}”. Check WURK’s bank account, then record it below.`}
          </p>
        )}
        {!eftReady && (
          <p className="bg-sunken text-fg-muted rounded-2xl p-4 text-sm">
            {__('Owners can’t see WURK’s bank details yet. Add them in')}{' '}
            <Link href="/payment-methods" className="font-semibold underline underline-offset-4">
              {__('Payment methods → EFT / bank transfer')}
            </Link>
            .
          </p>
        )}
        <Card>
          <CardHeader>
            <CardTitle>{__('Record a payment')}</CardTitle>
            <CardDescription>
              {subscription
                ? `${subscription.package}, ${subscription.period}: ${rand(subscription.period_cents)} excl. VAT.`
                : 'This business has no package yet.'}
            </CardDescription>
          </CardHeader>
          <CardContent>
            {!canRecord ? (
              <p role="alert" className="text-danger-11 text-sm">
                {__('Add an approver other than yourself in')}{' '}
                <Link href="/security" className="font-semibold underline underline-offset-4">
                  {__('Settings → Security')}
                </Link>{' '}
                {__('before recording a payment.')}
              </p>
            ) : (
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  form.post(`/businesses/${business.id}/cash`, {
                    preserveScroll: true,
                    onSuccess: () => form.reset('payer_name', 'receipt_number', 'notes'),
                  });
                }}
                className="grid gap-5 sm:grid-cols-2"
                noValidate
              >
                <Field label={__('How it was paid')} error={form.errors.method}>
                  {(control) => (
                    <Select
                      value={form.data.method}
                      onValueChange={(v) => form.setData('method', v)}
                    >
                      <SelectTrigger {...control}>
                        <SelectValue />
                      </SelectTrigger>
                      <SelectContent>
                        <SelectItem value="eft">{__('Bank transfer (EFT)')}</SelectItem>
                        <SelectItem value="cash">{__('Cash at a WURK office')}</SelectItem>
                      </SelectContent>
                    </Select>
                  )}
                </Field>
                <Field label={__('Paying for')} error={form.errors.purpose}>
                  {(control) => (
                    <Select
                      value={form.data.purpose}
                      onValueChange={(v) => form.setData('purpose', v)}
                    >
                      <SelectTrigger {...control}>
                        <SelectValue />
                      </SelectTrigger>
                      <SelectContent>
                        <SelectItem value="subscription">{__('Subscription')}</SelectItem>
                        {packs.length > 0 && (
                          <SelectItem value="credits">{__('WURK Credits')}</SelectItem>
                        )}
                      </SelectContent>
                    </Select>
                  )}
                </Field>
                {form.data.purpose === 'credits' && (
                  <Field label={__('Credit pack')} error={form.errors.pack_id}>
                    {(control) => (
                      <Select
                        value={form.data.pack_id}
                        onValueChange={(v) => form.setData('pack_id', v)}
                      >
                        <SelectTrigger {...control}>
                          <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                          {packs.map((p) => (
                            <SelectItem
                              key={p.id}
                              value={p.id}
                            >{`${p.name} — ${p.credits} credits, ${rand(p.price_cents)} excl. VAT`}</SelectItem>
                          ))}
                        </SelectContent>
                      </Select>
                    )}
                  </Field>
                )}
                <Field label={__('Paid by')} error={form.errors.payer_name} required>
                  <Input
                    value={form.data.payer_name}
                    onChange={(e) => form.setData('payer_name', e.target.value)}
                  />
                </Field>
                <Field
                  label={
                    form.data.method === 'eft'
                      ? __('Reference on the bank statement')
                      : __('Receipt book number')
                  }
                  error={form.errors.receipt_number}
                  required
                >
                  <Input
                    value={form.data.receipt_number}
                    onChange={(e) => form.setData('receipt_number', e.target.value)}
                  />
                </Field>
                <Field label={__('Notes')} error={form.errors.notes} className="sm:col-span-2">
                  <Textarea
                    rows={2}
                    value={form.data.notes}
                    onChange={(e) => form.setData('notes', e.target.value)}
                  />
                </Field>
                {(form.errors as Record<string, string>).cash && (
                  <p role="alert" className="text-danger-11 text-sm sm:col-span-2">
                    {(form.errors as Record<string, string>).cash}
                  </p>
                )}
                <Button type="submit" className="w-fit" loading={form.processing}>
                  {__('Record and send approval code')}
                </Button>
              </form>
            )}
          </CardContent>
        </Card>
        {cash.map((c) => (
          <Card key={c.id}>
            <CardContent className="grid gap-4 p-6">
              <div className="flex flex-wrap items-center justify-between gap-3">
                <p>
                  <span className="font-semibold">
                    {c.total_cents !== null ? rand(c.total_cents) : ''}
                  </span>{' '}
                  <span className="text-fg-muted">
                    · {c.purpose === 'credits' ? 'WURK Credits' : 'Subscription'} ·{' '}
                    {c.method === 'eft' ? __('EFT') : __('cash')} {__('· paid by')} {c.payer} ·{' '}
                    {c.method === 'eft' ? __('reference') : __('receipt')} {c.receipt} ·{' '}
                    {new Date(c.at).toLocaleString()}
                  </span>
                </p>
                <Badge
                  tone={
                    c.status === 'approved'
                      ? 'success'
                      : c.status === 'cancelled'
                        ? 'neutral'
                        : 'warning'
                  }
                >
                  {c.status === 'awaiting_approval'
                    ? 'Waiting for approval'
                    : c.status === 'approved'
                      ? 'Confirmed'
                      : 'Cancelled'}
                </Badge>
              </div>
              {c.status === 'awaiting_approval' && <Approve businessId={business.id} item={c} />}
            </CardContent>
          </Card>
        ))}
      </div>
    </AppShell>
  );
}
