import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/design-system/components/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/design-system/components/card';
import { __ } from '@/i18n';

interface Check {
  token: string;
  count: number;
  skipped: number;
  consent: number;
  columns: Record<string, string>;
  examples: { name: string; phone: string | null; email: string | null }[];
}

const COLUMN: Record<string, string> = {
  name: 'Name',
  first: 'First name',
  last: 'Last name',
  phone: 'Mobile',
  email: 'Email',
  birthday: 'Birthday',
  consent: 'Agreed to marketing',
};

/**
 * Sprint 122.2: bring your customers from Excel, Fresha, Booksy… — choose the CSV, see what WURK understood, then add
 * them. Nobody is doubled; marketing consent comes across only where the file says yes.
 */
export default function ImportCustomers({ base }: { base: string }) {
  const [open, setOpen] = useState(false);
  const [busy, setBusy] = useState(false);
  const [check, setCheck] = useState<Check | null>(null);
  const [error, setError] = useState<string | null>(null);
  const close = () => {
    setCheck(null);
    setOpen(false);
  };
  const upload = async (file: File) => {
    setBusy(true);
    setError(null);
    setCheck(null);
    const body = new FormData();
    body.append('file', file);
    try {
      const token = decodeURIComponent(
        document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/)?.[1] ?? '',
      );
      const res = await fetch(`${base}/import`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': token },
        body,
      });
      const data = (await res.json().catch(() => ({}))) as Check & {
        message?: string;
        errors?: Record<string, string[]>;
      };
      if (!res.ok) {
        setError(
          data.message ??
            Object.values(data.errors ?? {})[0]?.[0] ??
            __('That file couldn’t be read.'),
        );
        return;
      }
      setCheck(data);
    } catch {
      setError(__('No connection — that didn’t go through. Check your signal and try again.'));
    } finally {
      setBusy(false);
    }
  };
  if (!open) {
    return (
      <Button
        variant="secondary"
        size="sm"
        className="justify-self-start"
        onClick={() => setOpen(true)}
      >
        {__('Bring your customers (Excel, Fresha, Booksy…)')}
      </Button>
    );
  }
  return (
    <Card>
      <CardHeader>
        <CardTitle>{__('Bring your customers')}</CardTitle>
        <CardDescription>
          {__(
            'Export your client list as CSV (in Excel: File → Save as → CSV). The first row should name the columns — Name, Mobile, Email.',
          )}
        </CardDescription>
      </CardHeader>
      <CardContent className="grid gap-3 text-sm">
        <label className="grid gap-1 font-medium">
          {__('Choose the CSV file')}
          <input
            type="file"
            accept=".csv,text/csv"
            disabled={busy}
            onChange={(e) => {
              const f = e.target.files?.[0];
              if (f) void upload(f);
            }}
          />
        </label>
        {busy && <p role="status">{__('Reading the file…')}</p>}
        {error && (
          <p role="alert" className="text-danger">
            {error}
          </p>
        )}
        {check && (
          <div className="grid gap-2" role="status">
            <p>
              <strong>{__(':n customers found.', { n: check.count })}</strong>{' '}
              {check.skipped > 0 &&
                __(':n rows had no phone or email and will be left out.', { n: check.skipped })}
            </p>
            <p className="text-fg-muted">
              {__('Recognised:')}{' '}
              {Object.entries(check.columns)
                .map(([k, v]) => `${__(COLUMN[k] ?? k)} (“${v}”)`)
                .join(', ')}
            </p>
            <p className="text-fg-muted">
              {check.consent > 0
                ? __(':n said yes to marketing in the file — they can get your campaigns.', {
                    n: check.consent,
                  })
                : __(
                    'The file doesn’t say anyone agreed to marketing, so campaigns won’t go to them until they say yes (share your Stay in touch link).',
                  )}
            </p>
            <ul className="text-fg-muted list-disc pl-5">
              {check.examples.map((x, i) => (
                <li key={i}>{[x.name, x.phone, x.email].filter(Boolean).join(' · ')}</li>
              ))}
            </ul>
            <div className="flex flex-wrap gap-2">
              <Button
                onClick={() =>
                  router.post(
                    `${base}/import/confirm`,
                    { token: check.token },
                    { onSuccess: close },
                  )
                }
              >
                {__('Add :n customers', { n: check.count })}
              </Button>
              <Button variant="ghost" onClick={close}>
                {__('Cancel')}
              </Button>
            </div>
          </div>
        )}
      </CardContent>
    </Card>
  );
}
