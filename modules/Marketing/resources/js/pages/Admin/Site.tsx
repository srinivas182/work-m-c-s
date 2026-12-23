import { Head, useForm } from '@inertiajs/react';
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
import { RankBars } from '@/components/charts';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Props {
  settings: {
    credit_text: string;
    credit_url: string;
    founding_limit: number;
    whatsapp: string | null;
    google_verification: string | null;
    bing_verification: string | null;
  };
  foundingLeft: number | null;
  indexnow: { on: boolean; key_url: string };
  links: { sitemap: string; robots: string; llms: string };
  headlines: { variant: string; views: number; signups: number; rate: number }[];
}

const HEADLINES: Record<string, string> = {
  a: 'A: “Run your salon from one app.”',
  b: 'B: “More customers for your salon.”',
};

/** Admin → Marketing site (Sprint 28): the developer credit, founding offer, WhatsApp number and search engines. */
export default function Site({ settings, foundingLeft, indexnow, links, headlines }: Props) {
  const form = useForm({
    credit_text: settings.credit_text,
    credit_url: settings.credit_url,
    founding_limit: settings.founding_limit,
    whatsapp: settings.whatsapp ?? '',
    google_verification: settings.google_verification ?? '',
    bing_verification: settings.bing_verification ?? '',
  });
  const leader = [...headlines]
    .filter((h) => h.rate > 0)
    .sort((x, y) => y.rate - x.rate)[0]?.variant;
  return (
    <AppShell title={__('Marketing site')}>
      <Head title={__('Marketing site')} />
      <div className="grid max-w-4xl gap-6">
        <PageHeader
          title={__('Marketing site')}
          description={__(
            'The credit at the foot of every page and business website, the founding offer, WURK’s WhatsApp number and search engines.',
          )}
        />
        {/* 126.4: how the site is doing, then the headline test, then the settings. */}
        <KeyNumbers
          items={[
            {
              label: __('Visits (30 days)'),
              value: String(headlines.reduce((a, h) => a + h.views, 0)),
            },
            {
              label: __('Sign-ups (30 days)'),
              value: String(headlines.reduce((a, h) => a + h.signups, 0)),
            },
            {
              label: __('Founding places left'),
              value: foundingLeft === null ? '—' : String(foundingLeft),
              hint: __('of :n', { n: settings.founding_limit }),
            },
            {
              label: __('Search engines verified'),
              value: `${[settings.google_verification, settings.bing_verification].filter(Boolean).length} / 2`,
              hint: indexnow.on ? __('IndexNow on') : __('IndexNow off'),
            },
          ]}
        />
        <Card>
          <CardHeader>
            <CardTitle>{__('Home page headline test (last 30 days)')}</CardTitle>
            <CardDescription>
              {__('Each visitor sees one headline; sign-ups count for the headline they saw.')}
            </CardDescription>
          </CardHeader>
          <CardContent className="grid gap-4">
            {headlines.some((h) => h.views > 0) && (
              <RankBars
                title={__('Sign-up rate by headline')}
                points={headlines.map((h) => ({
                  label: `${HEADLINES[h.variant] ?? h.variant}${h.variant === leader ? ` · ${__('leading')}` : ''}`,
                  value: h.rate,
                }))}
                format={(v) => `${v}%`}
              />
            )}
            <table className="w-full text-sm">
              <caption className="sr-only">{__('Home page headline test (last 30 days)')}</caption>
              <thead>
                <tr className="text-fg-muted text-left">
                  <th className="py-2 font-medium">{__('Headline')}</th>
                  <th className="py-2 font-medium">{__('Visits')}</th>
                  <th className="py-2 font-medium">{__('Sign-ups')}</th>
                  <th className="py-2 font-medium">{__('Rate')}</th>
                </tr>
              </thead>
              <tbody>
                {headlines.map((h) => (
                  <tr key={h.variant} className="border-border border-t">
                    <td className="py-2">{HEADLINES[h.variant] ?? h.variant}</td>
                    <td className="py-2">{h.views}</td>
                    <td className="py-2">{h.signups}</td>
                    <td className="py-2">{h.rate}%</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </CardContent>
        </Card>
        <form
          className="grid gap-6"
          onSubmit={(e) => {
            e.preventDefault();
            form.put('/site', { preserveScroll: true });
          }}
        >
          <Card>
            <CardHeader>
              <CardTitle>{__('Credit')}</CardTitle>
              <CardDescription>
                {__(
                  'Shown at the foot of the marketing site, Admin, every back office and every business website. Businesses can’t change or remove it. Leave the text empty to hide it.',
                )}
              </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4 sm:grid-cols-2">
              <Field label={__('Text')} error={form.errors.credit_text}>
                <Input
                  maxLength={80}
                  value={form.data.credit_text}
                  onChange={(e) => form.setData('credit_text', e.target.value)}
                />
              </Field>
              <Field
                label={__('Link')}
                hint={__('https:// address, or empty for no link')}
                error={form.errors.credit_url}
              >
                <Input
                  type="url"
                  maxLength={200}
                  value={form.data.credit_url}
                  onChange={(e) => form.setData('credit_url', e.target.value)}
                />
              </Field>
            </CardContent>
          </Card>
          <Card>
            <CardHeader>
              <CardTitle>{__('Founding offer and WhatsApp')}</CardTitle>
              <CardDescription>
                {__(
                  'The first businesses to sign up keep their price while they stay on their package. 0 hides the offer.',
                )}
                {foundingLeft !== null && ` ${foundingLeft} ${__('places left.')}`}
              </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4 sm:grid-cols-2">
              <Field label={__('Founding places')} error={form.errors.founding_limit}>
                <Input
                  type="number"
                  min={0}
                  max={100000}
                  value={form.data.founding_limit}
                  onChange={(e) => form.setData('founding_limit', Number(e.target.value))}
                />
              </Field>
              <Field
                label={__('WURK’s WhatsApp number')}
                hint={__('With the country code, e.g. +27 82 123 4567. Empty hides “WhatsApp us”.')}
                error={form.errors.whatsapp}
              >
                <Input
                  inputMode="tel"
                  value={form.data.whatsapp}
                  onChange={(e) => form.setData('whatsapp', e.target.value)}
                />
              </Field>
            </CardContent>
          </Card>
          <Card>
            <CardHeader>
              <CardTitle>{__('Search engines')}</CardTitle>
              <CardDescription>
                {__(
                  'Paste the code from Google Search Console’s or Bing Webmaster Tools’ “HTML tag” option to prove WURK owns the site.',
                )}
              </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4">
              <div className="grid gap-4 sm:grid-cols-2">
                <Field
                  label={__('Google verification code')}
                  error={form.errors.google_verification}
                >
                  <Input
                    value={form.data.google_verification}
                    onChange={(e) => form.setData('google_verification', e.target.value)}
                  />
                </Field>
                <Field label={__('Bing verification code')} error={form.errors.bing_verification}>
                  <Input
                    value={form.data.bing_verification}
                    onChange={(e) => form.setData('bing_verification', e.target.value)}
                  />
                </Field>
              </div>
              <ul className="text-fg-muted grid gap-1 text-sm">
                <li>
                  {__('Sitemap')}:{' '}
                  <a className="underline" href={links.sitemap}>
                    {links.sitemap}
                  </a>
                </li>
                <li>
                  {__('Robots')}:{' '}
                  <a className="underline" href={links.robots}>
                    {links.robots}
                  </a>
                </li>
                <li>
                  {__('For AI assistants')}:{' '}
                  <a className="underline" href={links.llms}>
                    {links.llms}
                  </a>
                </li>
                <li>
                  {indexnow.on
                    ? __(
                        'Search engines are told about new and changed pages straight away (IndexNow).',
                      )
                    : __(
                        'IndexNow is off on this server (test servers never ping search engines).',
                      )}
                </li>
              </ul>
            </CardContent>
          </Card>
          <div>
            <Button type="submit" disabled={form.processing}>
              {__('Save')}
            </Button>
          </div>
        </form>
      </div>
    </AppShell>
  );
}
