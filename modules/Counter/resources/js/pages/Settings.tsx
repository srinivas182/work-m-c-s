import { Head, useForm } from '@inertiajs/react';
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
import { Input } from '@/design-system/components/input';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Props {
  settings: {
    snapscan_code: string | null;
    has_snapscan_key: boolean;
    zapper_merchant_id: number | null;
    zapper_site_id: number | null;
    has_zapper_token: boolean;
    tap_partner: string | null;
  };
  ready: string[];
  partners: Record<string, string>;
}

/** Settings → QR pay at the counter (Sprint 40). */
export default function CounterSettings({ settings, ready, partners }: Props) {
  const form = useForm({
    snapscan_code: settings.snapscan_code ?? '',
    snapscan_key: '',
    zapper_merchant_id: settings.zapper_merchant_id ? String(settings.zapper_merchant_id) : '',
    zapper_site_id: settings.zapper_site_id ? String(settings.zapper_site_id) : '',
    zapper_token: '',
    tap_partner: settings.tap_partner ?? '',
  });
  const on = (p: string) =>
    ready.includes(p) ? (
      <Badge tone="success">{__('Ready')}</Badge>
    ) : (
      <Badge>{__('Not set up')}</Badge>
    );
  return (
    <AppShell title={__('QR pay at the counter')}>
      <Head title={__('QR pay at the counter')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('QR pay at the counter')}
          description={__(
            'Show a QR code for the exact amount when you record a sale; the customer scans it with SnapScan or Zapper and it’s confirmed for you. The money goes straight into your own account — WURK takes nothing from your sales.',
          )}
        />
        <form
          className="grid gap-6"
          onSubmit={(e) => {
            e.preventDefault();
            form.transform((d) => ({
              ...d,
              snapscan_code: d.snapscan_code || null,
              zapper_merchant_id: d.zapper_merchant_id || null,
              zapper_site_id: d.zapper_site_id || null,
              tap_partner: d.tap_partner || null,
            }));
            form.put(window.location.pathname, {
              preserveScroll: true,
              onSuccess: () => form.setData({ ...form.data, snapscan_key: '', zapper_token: '' }),
            });
          }}
        >
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center gap-2">SnapScan {on('snapscan')}</CardTitle>
              <CardDescription>
                {__(
                  'Your SnapCode is on your SnapScan sticker (pos.snapscan.io/qr/…). Add your Merchant API key (from SnapScan) so payments are confirmed automatically; without it, staff confirm from the customer’s phone.',
                )}
              </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-3 sm:grid-cols-2">
              <Field label={__('SnapCode')} error={form.errors.snapscan_code}>
                <Input
                  value={form.data.snapscan_code}
                  onChange={(e) => form.setData('snapscan_code', e.target.value.trim())}
                />
              </Field>
              <Field
                label={__('Merchant API key')}
                hint={
                  settings.has_snapscan_key
                    ? __('Saved. Leave blank to keep it, or type - to remove it.')
                    : undefined
                }
                error={form.errors.snapscan_key}
              >
                <Input
                  type="password"
                  autoComplete="off"
                  value={form.data.snapscan_key}
                  onChange={(e) => form.setData('snapscan_key', e.target.value)}
                />
              </Field>
            </CardContent>
          </Card>
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center gap-2">Zapper {on('zapper')}</CardTitle>
              <CardDescription>
                {__(
                  'Ask Zapper for an integration token for your merchant and site; payments are then confirmed automatically.',
                )}
              </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-3 sm:grid-cols-3">
              <Field label={__('Merchant ID')} error={form.errors.zapper_merchant_id}>
                <Input
                  inputMode="numeric"
                  value={form.data.zapper_merchant_id}
                  onChange={(e) =>
                    form.setData('zapper_merchant_id', e.target.value.replace(/\D/g, ''))
                  }
                />
              </Field>
              <Field label={__('Site ID')} error={form.errors.zapper_site_id}>
                <Input
                  inputMode="numeric"
                  value={form.data.zapper_site_id}
                  onChange={(e) =>
                    form.setData('zapper_site_id', e.target.value.replace(/\D/g, ''))
                  }
                />
              </Field>
              <Field
                label={__('Integration token')}
                hint={
                  settings.has_zapper_token
                    ? __('Saved. Leave blank to keep it, or type - to remove it.')
                    : undefined
                }
                error={form.errors.zapper_token}
              >
                <Input
                  type="password"
                  autoComplete="off"
                  value={form.data.zapper_token}
                  onChange={(e) => form.setData('zapper_token', e.target.value)}
                />
              </Field>
            </CardContent>
          </Card>
          <Card>
            <CardHeader>
              <CardTitle>{__('Tap to pay on your phone')}</CardTitle>
              <CardDescription>
                {__(
                  'If you take cards by tapping them on your Android phone with your card provider’s app, choose it here. WURK reminds staff to use it when a customer pays by card, and the sale counts as a card payment in your cash-up.',
                )}
              </CardDescription>
            </CardHeader>
            <CardContent>
              <select
                aria-label={__('Card app')}
                className="border-border bg-bg h-9 w-60 rounded-md border px-2 text-sm"
                value={form.data.tap_partner}
                onChange={(e) => form.setData('tap_partner', e.target.value)}
              >
                <option value="">{__('None')}</option>
                {Object.entries(partners).map(([k, l]) => (
                  <option key={k} value={k}>
                    {l}
                  </option>
                ))}
              </select>
            </CardContent>
          </Card>
          <Button type="submit" className="w-fit" loading={form.processing}>
            {__('Save')}
          </Button>
        </form>
      </div>
    </AppShell>
  );
}
