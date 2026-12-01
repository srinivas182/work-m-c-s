import { useEffect, useState } from 'react';
import { Button } from '@/design-system/components/button';
import { rand } from '@/lib/money';
import { __ } from '@/i18n';

/** A QR at the counter (Sprint 40) — what ChargesController returns. */
export interface Charge {
  id: string;
  reference: string;
  provider: string;
  amount_cents: number;
  status: 'pending' | 'paid' | 'cancelled';
  qr: string;
  confirms: boolean;
}

const tenantBase = () => '/' + window.location.pathname.split('/')[1] + '/counter/charges';

const post = async (url: string, body: object = {}) => {
  const token =
    (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content ?? '';
  return fetch(url, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': token,
    },
    body: JSON.stringify(body),
  });
};

/** Starts a QR for the amount; returns the charge, or the message to show. */
export async function startCharge(
  provider: string,
  amount: string,
  branchId?: string,
): Promise<Charge | string> {
  const r = await post(tenantBase(), { provider, amount, branch_id: branchId || null });
  const body = (await r.json().catch(() => ({}))) as Charge & {
    message?: string;
    errors?: Record<string, string[]>;
  };
  if (!r.ok)
    return (
      Object.values(body.errors ?? {})[0]?.[0] ??
      body.message ??
      __('The QR code couldn’t be made.')
    );
  return body;
}

/**
 * The code on screen for the customer to scan. Asks every few seconds whether it's paid (when the provider can say);
 * otherwise staff confirm it from the customer's phone. Calls onPaid once.
 */
export default function CounterQr({
  charge,
  onPaid,
  onCancel,
}: {
  charge: Charge;
  onPaid: (charge: Charge) => void;
  onCancel: () => void;
}) {
  const [status, setStatus] = useState(charge.status);
  useEffect(() => {
    if (!charge.confirms || status !== 'pending') return;
    let stop = false;
    const ask = async () => {
      if (stop) return;
      const r = await fetch(`${tenantBase()}/${charge.id}`, {
        headers: { Accept: 'application/json' },
      }).catch(() => null);
      const s = ((await r?.json().catch(() => null)) as { status?: Charge['status'] } | null)
        ?.status;
      if (s && s !== 'pending') {
        setStatus(s);
        if (s === 'paid') onPaid({ ...charge, status: s });
        return;
      }
      window.setTimeout(() => void ask(), 3000);
    };
    const first = window.setTimeout(() => void ask(), 3000);
    return () => {
      stop = true;
      window.clearTimeout(first);
    };
  }, [charge, status, onPaid]);
  const name = charge.provider === 'zapper' ? 'Zapper' : 'SnapScan';
  return (
    <div className="border-border grid justify-items-center gap-3 rounded-lg border p-4 text-center">
      <p className="text-lg font-semibold">
        {__('Scan with :app to pay :amount', { app: name, amount: rand(charge.amount_cents) })}
      </p>
      <img
        src={charge.qr}
        alt={__('QR code to pay :amount', { amount: rand(charge.amount_cents) })}
        className="size-64 bg-white p-2"
      />
      <p className="text-fg-muted text-sm">
        {__('Reference')} <span className="font-mono">{charge.reference}</span>
      </p>
      {status === 'paid' ? (
        <p role="status" className="text-success-11 font-semibold">
          {__('Paid')}
        </p>
      ) : charge.confirms ? (
        <p role="status" className="text-fg-muted text-sm">
          {__('Waiting for :app to confirm the payment…', { app: name })}
        </p>
      ) : (
        <Button
          onClick={async () => {
            const r = await post(`${tenantBase()}/${charge.id}/confirm`);
            if (r.ok) {
              setStatus('paid');
              onPaid({ ...charge, status: 'paid' });
            }
          }}
        >
          {__('I’ve seen it paid on their phone')}
        </Button>
      )}
      {status === 'pending' && (
        <Button
          variant="ghost"
          size="sm"
          onClick={() => {
            void post(`${tenantBase()}/${charge.id}/cancel`);
            onCancel();
          }}
        >
          {__('Cancel')}
        </Button>
      )}
    </div>
  );
}
