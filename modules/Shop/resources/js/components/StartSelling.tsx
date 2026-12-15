import { router } from '@inertiajs/react';
import { CircleCheck, Circle, ExternalLink } from 'lucide-react';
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

export interface Selling {
  products: number;
  paid: boolean;
  website: boolean;
  shop_url: string | null;
  payments_url: string | null;
}

/**
 * "Start selling online" (Sprint 116.1): three steps, each with one button — a product, a way to get paid, the Shop
 * page on the website. Once all three are done it shrinks to one line with the shop's address.
 */
export default function StartSelling({
  selling,
  startUrl,
  onAddProduct,
}: {
  selling: Selling;
  startUrl: string;
  onAddProduct: () => void;
}) {
  const [busy, setBusy] = useState(false);
  const steps = [
    {
      key: 'product',
      done: selling.products > 0,
      title: __('Add your first product'),
      why: __('A photo, a price and how many you have. Save it as “On sale” to show it.'),
      action: (
        <Button size="sm" onClick={onAddProduct}>
          {__('Add my first product')}
        </Button>
      ),
    },
    {
      key: 'paid',
      done: selling.paid,
      title: __('Choose how customers pay you'),
      why: __(
        'Your bank details for EFT are enough to start. Card payments (Yoco, Paystack) can come later.',
      ),
      action: selling.payments_url ? (
        <Button size="sm" variant={selling.products > 0 ? 'primary' : 'secondary'} asChild>
          <a href={selling.payments_url}>{__('Set up payments')}</a>
        </Button>
      ) : null,
    },
    ...(selling.website
      ? [
          {
            key: 'page',
            done: selling.shop_url !== null,
            title: __('Put a Shop page on your website'),
            why: __(
              'All your products on one page, in your website’s menu — kept up to date by itself.',
            ),
            action: (
              <Button
                size="sm"
                variant="secondary"
                disabled={busy}
                onClick={() =>
                  router.post(
                    startUrl,
                    {},
                    {
                      preserveScroll: true,
                      onStart: () => setBusy(true),
                      onFinish: () => setBusy(false),
                    },
                  )
                }
              >
                {__('Make my Shop page')}
              </Button>
            ),
          },
        ]
      : []),
  ];
  const done = steps.filter((s) => s.done).length;

  if (done === steps.length) {
    return selling.shop_url ? (
      <p className="text-fg-muted flex flex-wrap items-center gap-2 text-sm">
        <CircleCheck aria-hidden className="text-success-11 size-4" />
        {__('You’re selling online.')}{' '}
        <a
          href={selling.shop_url}
          target="_blank"
          rel="noreferrer"
          className="text-fg inline-flex items-center gap-1 font-medium underline"
        >
          {__('See your Shop page')}
          <ExternalLink aria-hidden className="size-3.5" />
        </a>
      </p>
    ) : null;
  }

  return (
    <Card aria-labelledby="start-selling" className="border-brand-7">
      <CardHeader>
        <CardTitle id="start-selling">{__('Start selling online')}</CardTitle>
        <CardDescription>
          {__(
            ':done of :total done. Customers order on your website and pay you directly — WURK takes nothing from your sales.',
            {
              done,
              total: steps.length,
            },
          )}
        </CardDescription>
      </CardHeader>
      <CardContent>
        <ol className="divide-border grid divide-y">
          {steps.map((s) => (
            <li key={s.key} className="flex flex-wrap items-center gap-3 py-3 first:pt-0 last:pb-0">
              {s.done ? (
                <CircleCheck aria-label={__('Done')} className="text-success-11 size-5 shrink-0" />
              ) : (
                <Circle aria-label={__('To do')} className="text-fg-muted size-5 shrink-0" />
              )}
              <div className="min-w-0 flex-1">
                <p className={s.done ? 'text-fg-muted font-medium line-through' : 'font-medium'}>
                  {s.title}
                </p>
                {!s.done && <p className="text-fg-muted text-sm">{s.why}</p>}
                {s.key === 'page' && s.done && selling.shop_url && (
                  <a
                    href={selling.shop_url}
                    target="_blank"
                    rel="noreferrer"
                    className="text-sm underline"
                  >
                    {selling.shop_url.replace(/^https?:\/\//, '')}
                  </a>
                )}
              </div>
              {!s.done && s.action}
            </li>
          ))}
        </ol>
      </CardContent>
    </Card>
  );
}
