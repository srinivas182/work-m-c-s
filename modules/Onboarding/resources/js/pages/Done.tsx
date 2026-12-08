import { Head } from '@inertiajs/react';
import { ArrowRight, Check, Copy, ExternalLink, PartyPopper } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/design-system/components/button';
import { __ } from '@/i18n';

interface Props {
  business: string;
  site: string;
  /** {site}/admin: the one address owners need to remember. */
  shortcut: string;
  backOffice: string;
  /** A design was chosen, so the website is live now (not a claimed demo). */
  designed: boolean;
  trialEnds: string | null;
  /** No free trial: the first period is paid before anything else. */
  payFirst: string | null;
  steps: { title: string; text: string; href: string }[];
}

const day = (iso: string) =>
  new Date(iso).toLocaleDateString('en-ZA', { day: 'numeric', month: 'long', year: 'numeric' });

/** Sprint 97: the page after "Create my business" — the website is live; here's where everything is. */
export default function Done({
  business,
  site,
  shortcut,
  backOffice,
  designed,
  trialEnds,
  payFirst,
  steps,
}: Props) {
  const [copied, setCopied] = useState(false);
  const host = site.replace(/^https?:\/\//, '');
  return (
    // Light only, like the rest of sign-up (the marketing design is light-only).
    <div data-theme="light" className="min-h-dvh bg-[#FFFBF5] px-5 py-10 text-[#1A1433] sm:px-10">
      <Head title={`${business} is live`} />
      <main className="mx-auto grid max-w-2xl gap-8">
        <div className="grid gap-3 text-center">
          <span className="bg-primary/10 text-primary mx-auto grid size-14 place-items-center rounded-full">
            <PartyPopper className="size-7" aria-hidden />
          </span>
          <h1 className="font-display text-3xl font-extrabold tracking-[-0.02em] sm:text-4xl">
            {designed ? `${business} is live!` : `Welcome to WURK, ${business}!`}
          </h1>
          <p className="text-[#1A1433]/75">
            {designed
              ? __(
                  'Your website is already on the internet. Share it, then make it yours whenever you’re ready.',
                )
              : __('Your business is set up. Your back office is ready for you.')}
            {trialEnds && ` Your free trial runs until ${day(trialEnds)} — no card needed.`}
          </p>
        </div>

        {payFirst && (
          <div
            role="status"
            className="rounded-2xl border border-[#E8DCCB] bg-white p-5 text-center"
          >
            <p className="font-semibold">{__('One step left: pay for your first month')}</p>
            <p className="mt-1 text-sm text-[#1A1433]/75">
              {__(
                'Your free trial was used before, so the first month is paid now. Everything stays exactly as set up.',
              )}
            </p>
            <Button asChild className="mt-3">
              <a href={payFirst}>{__('Pay and keep going')}</a>
            </Button>
          </div>
        )}

        <section
          aria-label={__('Your addresses')}
          className="grid gap-3 rounded-2xl border border-[#E8DCCB] bg-white p-5"
        >
          <div className="grid gap-1">
            <p className="text-sm font-medium text-[#1A1433]/70">
              {__('Your website — for customers')}
            </p>
            <div className="flex flex-wrap items-center gap-2">
              <a
                href={site}
                target="_blank"
                rel="noopener noreferrer"
                className="text-primary font-display text-lg font-bold break-all underline-offset-4 hover:underline"
              >
                {host}
              </a>
              <Button
                type="button"
                size="sm"
                variant="ghost"
                onClick={() =>
                  void navigator.clipboard?.writeText(site).then(() => setCopied(true))
                }
              >
                {copied ? <Check aria-hidden /> : <Copy aria-hidden />}{' '}
                {copied ? __('Copied') : __('Copy')}
              </Button>
            </div>
          </div>
          <div className="grid gap-1 border-t border-[#E8DCCB] pt-3">
            <p className="text-sm font-medium text-[#1A1433]/70">
              {__('Your back office — for you and your team')}
            </p>
            <p className="text-sm">
              {__('Remember just your website: add')} <strong>/admin</strong> {__('to get here.')}
            </p>
            <p>
              <code className="rounded bg-[#FFFBF5] px-1.5 py-0.5 text-sm [overflow-wrap:anywhere]">
                {shortcut.replace(/^https?:\/\//, '')}
              </code>
            </p>
          </div>
          <div className="flex flex-wrap gap-3 pt-1">
            {designed && (
              <Button asChild variant="secondary">
                <a href={site} target="_blank" rel="noopener noreferrer">
                  <ExternalLink aria-hidden /> {__('See my website')}
                </a>
              </Button>
            )}
            {!payFirst && (
              <Button asChild>
                <a href={backOffice}>
                  {__('Go to my back office')} <ArrowRight aria-hidden />
                </a>
              </Button>
            )}
          </div>
        </section>

        {!payFirst && (
          <section aria-labelledby="first-steps" className="grid gap-3">
            <h2 id="first-steps" className="font-display text-xl font-bold">
              {__('Your first steps (a few minutes each)')}
            </h2>
            <ol className="grid gap-3">
              {steps.map((s, i) => (
                <li key={s.title}>
                  <a
                    href={s.href}
                    className="hover:border-primary flex gap-4 rounded-2xl border border-[#E8DCCB] bg-white p-4 transition"
                  >
                    <span className="bg-primary/10 text-primary grid size-8 shrink-0 place-items-center rounded-full text-sm font-bold">
                      {i + 1}
                    </span>
                    <span className="grid gap-0.5">
                      <span className="font-semibold">{s.title}</span>
                      <span className="text-sm text-[#1A1433]/75">{s.text}</span>
                    </span>
                  </a>
                </li>
              ))}
            </ol>
          </section>
        )}
      </main>
    </div>
  );
}
