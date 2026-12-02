import type { BlockDefinition } from '../types';
import { SectionTitle } from './shared';

export interface StatementProps extends Record<string, unknown> {
  /** Small line above, e.g. "Our promise". It is the section's heading for screen readers. */
  kicker: string;
  /** One or two sentences, set very large. */
  text: string;
  /** Who says it, e.g. "Thandi Mokoena, founder". */
  signature: string;
  linkLabel: string;
  linkHref: string;
}

/**
 * Signature (Sprint 43): one sentence that says what the business stands for, set large and centred — the pause
 * between the first screen and the details that luxury brands use instead of a grid of icons.
 */
export const Statement: BlockDefinition<StatementProps> = {
  type: 'Statement',
  version: 1,
  label: 'Statement',
  description:
    'One big sentence about what you stand for — the elegant pause after your first screen.',
  fields: {
    kicker: { kind: 'text', inline: true, label: 'Small line above', max: 48 },
    text: { kind: 'text', inline: true, label: 'Statement', multiline: true, max: 320 },
    signature: { kind: 'text', inline: true, label: 'Who says it (optional)', max: 80 },
    linkLabel: { kind: 'text', inline: true, label: 'Link (optional)', max: 30 },
    linkHref: { kind: 'link', label: 'Link goes to' },
  },
  isEmpty: (p) => p.text.trim() === '',
  defaults: {
    kicker: 'Our promise',
    text: 'Say in one or two sentences what makes an hour with you different.',
    signature: '',
    linkLabel: '',
    linkHref: '',
  },
  render: (p, site) => (
    <section className="px-5 sm:px-8">
      <div className="mx-auto max-w-4xl text-center">
        {p.kicker && (
          <SectionTitle className="s-kicker flex items-center justify-center gap-3 text-[var(--s-brand-text)]">
            <span aria-hidden className="h-px w-8 bg-current/60" />
            {p.kicker}
            <span aria-hidden className="h-px w-8 bg-current/60" />
          </SectionTitle>
        )}
        <p className="s-statement mt-8 text-balance">{p.text}</p>
        {p.signature && <p className="s-kicker mt-10 text-[var(--s-fg-muted)]">— {p.signature}</p>}
        {p.linkLabel && (
          <a
            href={site.editing ? undefined : p.linkHref}
            className="s-link-arrow s-btn mt-10 inline-flex min-h-12 items-center gap-3 font-semibold text-[var(--s-brand-text)]"
          >
            {p.linkLabel}
            <span aria-hidden className="s-arrow">
              →
            </span>
          </a>
        )}
      </div>
    </section>
  ),
};
