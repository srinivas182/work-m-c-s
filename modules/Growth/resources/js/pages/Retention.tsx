import { Head, Link } from '@inertiajs/react';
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
}

/**
 * "Bring customers back" (Sprint 121.1): every way WURK keeps customers coming, on one page — what's on, what it has
 * done, and what businesses like this one should switch on next.
 */
export default function Retention({ tools }: { tools: Tool[] }) {
  const on = tools.filter((t) => t.on).length;
  const ordered = [...tools].sort((a, b) => Number(b.suggested) - Number(a.suggested));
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
              {t.url && (
                <Button size="sm" variant={t.on ? 'secondary' : 'primary'} asChild>
                  <Link href={t.url}>{t.on ? __('Open') : __('Switch it on')}</Link>
                </Button>
              )}
            </CardContent>
          </Card>
        ))}
      </div>
    </AppShell>
  );
}
