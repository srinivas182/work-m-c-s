import { useId } from 'react';
import type { BlockDefinition } from '../types';
import { Heading, Section } from './shared';

const input =
  'w-full rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-bg)] px-4 py-3 text-base';

/**
 * Sprint 129: never a dead end. Until online booking loads (or when the business hasn't set up bookable times yet),
 * visitors can still ask for a time — a short request that reaches the business's Enquiries and Leads, like any form
 * on the site. The booking island replaces it as soon as there are times to choose.
 */
export function AskForATime({
  action,
  label = 'Ask for a time',
  question = 'When suits you?',
  placeholder = 'e.g. Tuesday after 5pm',
  form = 'enquiry',
  hidden = false,
}: {
  action: string;
  label?: string;
  question?: string;
  placeholder?: string;
  form?: string;
  /** Shown by the booking island only when there are no times to book (or booking can't load). */
  hidden?: boolean;
}) {
  const id = useId();
  return (
    <form
      method="post"
      action={action}
      className="mt-5 grid gap-4"
      aria-label={label}
      data-booking-ask={hidden ? '' : undefined}
      hidden={hidden}
    >
      <div className="grid gap-4 sm:grid-cols-2">
        <label className="grid gap-1.5" htmlFor={`${id}-name`}>
          <span className="font-medium">Your full name</span>
          <input
            id={`${id}-name`}
            name="name"
            required
            maxLength={80}
            autoComplete="name"
            className={input}
          />
        </label>
        <label className="grid gap-1.5" htmlFor={`${id}-phone`}>
          <span className="font-medium">Mobile or WhatsApp number</span>
          <input
            id={`${id}-phone`}
            name="phone"
            type="tel"
            required
            maxLength={20}
            autoComplete="tel"
            className={input}
          />
        </label>
      </div>
      <label className="grid gap-1.5" htmlFor={`${id}-message`}>
        <span className="font-medium">{question}</span>
        <input
          id={`${id}-message`}
          name="message"
          required
          maxLength={300}
          placeholder={placeholder}
          className={input}
        />
      </label>
      <input type="hidden" name="form" value={form} />
      {label === 'Ask for a time' && <input type="hidden" name="intent" value="booking" />}
      <input type="hidden" name="lead" value="1" />
      <div aria-hidden className="absolute -left-[9999px]">
        <label>
          Leave this empty <input name="website" tabIndex={-1} autoComplete="off" />
        </label>
      </div>
      <label className="flex items-start gap-3 text-sm" htmlFor={`${id}-consent`}>
        <input
          id={`${id}-consent`}
          name="consent"
          type="checkbox"
          value="1"
          required
          className="mt-1 size-5 accent-[var(--s-brand)]"
        />
        <span>I agree that this business may contact me about this.</span>
      </label>
      <button
        type="submit"
        className="s-btn inline-flex min-h-12 items-center justify-self-start rounded-[var(--s-radius)] bg-[var(--s-brand)] px-6 font-semibold text-[var(--s-on-brand)]"
      >
        {label}
      </button>
    </form>
  );
}

export interface BookOnlineProps extends Record<string, unknown> {
  heading: string;
  intro: string;
  fallbackText: string;
  fallbackLabel: string;
  fallbackHref: string;
  mode: 'appointments' | 'tables' | 'classes';
}

/**
 * Online booking. The page carries a plain fallback (“call or message us to book”) that works
 * without JavaScript; on the live site a small island replaces it with the booking steps, using
 * the business's own booking API (/book). Static preview in the editor.
 */
export const BookOnline: BlockDefinition<BookOnlineProps> = {
  type: 'BookOnline',
  version: 1,
  label: 'Book online',
  description:
    'Customers choose a service and a free time, and book. Set services and hours in Booking settings.',
  fields: {
    mode: {
      kind: 'select',
      label: 'What can customers book?',
      options: [
        { value: 'appointments', label: 'Appointments (services and times)' },
        { value: 'tables', label: 'Tables (restaurants)' },
        { value: 'classes', label: 'Classes (group sessions)' },
      ],
    },
    heading: { kind: 'text', inline: true, label: 'Heading', max: 60 },
    intro: { kind: 'text', inline: true, label: 'Introduction', max: 200 },
    fallbackText: { kind: 'text', label: 'If online booking can’t load', max: 120 },
    fallbackLabel: { kind: 'text', label: 'Link text', max: 40 },
    fallbackHref: { kind: 'link', label: 'Link goes to' },
  },
  defaults: {
    heading: 'Book online',
    intro: 'Choose a service and a time that suits you.',
    fallbackText: 'Online booking isn’t open yet — ask for a time below, or',
    fallbackLabel: 'contact us',
    fallbackHref: '#contact',
    mode: 'appointments',
  },
  render: (p, site) => (
    <Section id="book">
      <Heading intro={p.intro}>{p.heading}</Heading>
      {site.editing ? (
        <ol
          aria-label="Booking steps (preview)"
          className="grid gap-2 rounded-[var(--s-radius)] border border-dashed border-[var(--s-border)] p-6 text-[var(--s-fg-muted)]"
        >
          <li>1. Choose a service</li>
          <li>2. Pick a day and a free time</li>
          <li>3. Add your details and book</li>
          <li className="text-sm">
            Online booking works on your live site, using your Booking settings.
          </li>
        </ol>
      ) : (
        <div
          data-island="booking"
          data-api="/book"
          data-mode={p.mode}
          className="rounded-[var(--s-radius)] border border-[var(--s-border)] p-6"
        >
          <p data-booking-fallback>
            {p.fallbackText}{' '}
            <a
              href={p.fallbackHref}
              className="font-semibold text-[var(--s-brand-text)] underline underline-offset-4"
            >
              {p.fallbackLabel}
            </a>
          </p>
          {site.formAction && p.mode === 'appointments' && (
            <AskForATime action={site.formAction} hidden />
          )}
        </div>
      )}
    </Section>
  ),
};
