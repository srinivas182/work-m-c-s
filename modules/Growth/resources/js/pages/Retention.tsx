import { Head, Link, router } from '@inertiajs/react';
import { CheckCircle2, Circle } from 'lucide-react';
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
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';

interface Tool {
  key: string;
  title: string;
  why: string;
  url: string | null;
  on: boolean;
  result: string | null;
  suggested: boolean;
  canEnable: boolean;
  step: string | null;
}

/**
 * "Bring customers back" (Sprint 121.1): every way WURK keeps customers coming, on one page — what's on, what it has
 * done, and what businesses like this one should switch on next.
 */
export default function Retention({ tools }: { tools: Tool[] }) {
  const on = tools.filter((t) => t.on).length;
  const ordered = [...tools].sort((a, b) => Number(b.suggested) - Number(a.suggested));
  const steps = tools.filter((t) => t.step !== null);
  const enable = (key: string) =>
    router.post(
      `${window.location.pathname.replace(/\/$/, '')}`,
      { key },
      { preserveScroll: true },
    );
  return (
    <AppShell title={__('Bring customers back')}>
      <Head title={__('Bring customers back')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('Bring customers back')}
          description={__(
            'It costs far less to keep a customer than to find a new one. Switch on what suits your business — each one works by itself once it’s on.',
          )}
        />
        {steps.length > 0 && (
          <Card aria-labelledby="journey">
            <CardHeader>
              <CardTitle id="journey">{__('After every visit')}</CardTitle>
              <CardDescription>
                {__(
                  'What each customer gets after they’ve been — by itself, once it’s on. Only customers who agreed get marketing messages.',
                )}
              </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4">
              <ol className="grid gap-3">
                {steps.map((t) => (
                  <li key={t.key} className="flex items-start gap-3">
                    {t.on ? (
                      <CheckCircle2
                        aria-hidden
                        className="text-success-11 mt-0.5 size-5 shrink-0"
                      />
                    ) : (
                      <Circle aria-hidden className="text-fg-muted mt-0.5 size-5 shrink-0" />
                    )}
                    <span className="grid gap-0.5">
                      <span className="font-medium">
                        {t.title} <span className="sr-only">{t.on ? __('(on)') : __('(off)')}</span>
                      </span>
                      <span className="text-fg-muted text-sm">{t.step}</span>
                    </span>
                  </li>
                ))}
              </ol>
              {steps.some((t) => t.canEnable) && (
                <Button className="w-fit" onClick={() => enable('journey')}>
                  {__('Switch on the whole journey')}
                </Button>
              )}
            </CardContent>
          </Card>
        )}
        <p className="text-fg-muted text-sm">
          {__(':on of :total are on', { on, total: tools.length })}
        </p>
        {ordered.map((t) => (
          <Card
            key={t.key}
            aria-labelledby={`tool-${t.key}`}
            className={t.suggested ? 'border-brand-7' : undefined}
          >
            <CardHeader>
              <div className="flex flex-wrap items-center gap-2">
                <CardTitle id={`tool-${t.key}`}>{t.title}</CardTitle>
                <Badge tone={t.on ? 'success' : 'neutral'}>{t.on ? __('On') : __('Off')}</Badge>
                {t.suggested && <Badge tone="warning">{__('Suggested for you')}</Badge>}
              </div>
              <CardDescription>{t.why}</CardDescription>
            </CardHeader>
            <CardContent className="flex flex-wrap items-center justify-between gap-3">
              <span className="text-sm font-medium">{t.result ?? ''}</span>
              <span className="flex flex-wrap gap-2">
                {t.canEnable && (
                  <Button size="sm" onClick={() => enable(t.key)}>
                    {__('Switch it on')}
                  </Button>
                )}
                {t.url && (
                  <Button size="sm" variant={t.on || t.canEnable ? 'secondary' : 'primary'} asChild>
                    <Link href={t.url}>
                      {t.on || t.canEnable ? __('Open') : __('Switch it on')}
                    </Link>
                  </Button>
                )}
              </span>
            </CardContent>
          </Card>
        ))}
      </div>
    </AppShell>
  );
}
