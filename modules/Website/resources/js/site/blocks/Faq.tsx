import type { BlockDefinition } from '../types';
import { EmptyHint, Heading, Section, SignatureHeading } from './shared';

export interface FaqProps extends Record<string, unknown> {
  heading: string;
  items: { question: string; answer: string }[];
  /** Signature (Sprint 43): heading and a “still wondering?” link on the left, the questions on the right. */
  layout?: 'list' | 'split';
  kicker?: string;
  intro?: string;
  linkLabel?: string;
  linkHref?: string;
}

/** Native disclosure: works without JavaScript and with keyboards and screen readers. Sprint 5 adds FAQ structured data. */
export const Faq: BlockDefinition<FaqProps> = {
  type: 'Faq',
  version: 1,
  label: 'Questions and answers',
  description: 'Answer the questions customers ask most.',
  fields: {
    heading: { kind: 'text', inline: true, label: 'Heading', max: 60 },
    items: {
      kind: 'list',
      label: 'Questions',
      max: 20,
      item: {
        question: { kind: 'text', label: 'Question', max: 140 },
        answer: { kind: 'text', inline: true, label: 'Answer', multiline: true, max: 800 },
      },
    },
    layout: {
      kind: 'select',
      label: 'Look',
      options: [
        { value: 'list', label: 'List' },
        { value: 'split', label: 'Heading beside the questions (Signature)' },
      ],
    },
    kicker: { kind: 'text', label: 'Small line above the heading', max: 48 },
    intro: { kind: 'text', label: 'Introduction', max: 200 },
    linkLabel: { kind: 'text', label: 'Link (e.g. “Ask us on WhatsApp”)', max: 40 },
    linkHref: { kind: 'link', label: 'Link goes to' },
  },
  isEmpty: (p) => p.items.length === 0,
  defaults: {
    heading: 'Questions',
    items: [],
    layout: 'list',
    kicker: '',
    intro: '',
    linkLabel: '',
    linkHref: '',
  },
  render: (p, site) =>
    p.layout === 'split' && p.items.length > 0 ? (
      <Section>
        <div className="grid gap-12 lg:grid-cols-[0.85fr_1.15fr] lg:gap-20">
          <div className="lg:sticky lg:top-24 lg:self-start">
            <SignatureHeading kicker={p.kicker} intro={p.intro}>
              {p.heading}
            </SignatureHeading>
            {p.linkLabel && (
              <a
                href={site.editing ? undefined : p.linkHref}
                className="s-link-arrow s-btn mt-8 inline-flex items-center gap-3 font-semibold text-[var(--s-brand-text)]"
              >
                {p.linkLabel}
                <span aria-hidden className="s-arrow">
                  →
                </span>
              </a>
            )}
          </div>
          <div className="divide-y divide-[var(--s-border)] border-y border-[var(--s-border)]">
            {p.items.map((q, i) => (
              <details key={i} className="group py-6">
                <summary className="s-faq-q flex min-h-11 cursor-pointer list-none items-center justify-between gap-6 [&::-webkit-details-marker]:hidden">
                  {q.question}
                  <span
                    aria-hidden
                    className="grid size-9 shrink-0 place-items-center rounded-full border border-[var(--s-border)] text-lg leading-none text-[var(--s-brand-text)] transition-transform group-open:rotate-45"
                  >
                    +
                  </span>
                </summary>
                <p className="mt-4 max-w-[60ch] leading-relaxed whitespace-pre-line text-[var(--s-fg-muted)]">
                  {q.answer}
                </p>
              </details>
            ))}
          </div>
        </div>
      </Section>
    ) : (
      <Section narrow>
        <Heading>{p.heading}</Heading>
        {p.items.length === 0 ? (
          <div className="mt-8">
            <EmptyHint editing={site.editing}>Add the questions customers ask most.</EmptyHint>
          </div>
        ) : (
          <div className="mt-8 divide-y divide-[var(--s-border)] border-y border-[var(--s-border)]">
            {p.items.map((q, i) => (
              <details key={i} className="group py-5">
                <summary className="flex min-h-11 cursor-pointer list-none items-center justify-between gap-6 text-lg font-semibold [&::-webkit-details-marker]:hidden">
                  {q.question}
                  <span
                    aria-hidden
                    className="text-2xl leading-none text-[var(--s-brand-text)] transition-transform group-open:rotate-45"
                  >
                    +
                  </span>
                </summary>
                <p className="mt-3 leading-relaxed whitespace-pre-line text-[var(--s-fg-muted)]">
                  {q.answer}
                </p>
              </details>
            ))}
          </div>
        )}
      </Section>
    ),
};
