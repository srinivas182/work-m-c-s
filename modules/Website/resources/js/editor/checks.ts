/**
 * "Before you publish" (Sprint 30b): things a new owner easily leaves behind from a design — writing tips still in
 * place of their own words, prices not set, photos without a description, no way to reach them, sample photos. Advice
 * only: publishing is never blocked.
 */
import { BLOCKS } from '../site/registry';
import type { StoredBlock } from '../site/types';

export interface PageCheck {
  kind: 'tip' | 'price' | 'alt' | 'contact' | 'photos' | 'unsafe';
  /** "fix" is worth doing before visitors see it; "idea" makes the page better; "block" stops it publishing (130). */
  level: 'fix' | 'idea' | 'block';
  message: string;
  /** The sections it's in, by their names in the editor. */
  where: string[];
}

/** Designs' writing tips start like this ("Tell people when you opened…"); form labels speak to "us" and are left alone. */
const TIP =
  /^(Tell|Describe|Mention|Explain|Write|Share|List|Say|Introduce|Show|Give|Replace|Add your|Add the)\b/;
const TIP_FIELDS = new Set(['text', 'intro', 'body', 'description', 'story', 'note']);

/**
 * Sprint 130: questions a website may never ask — the same rule as the server's PageSafety::SENSITIVE, shown here so
 * the owner knows before pressing Publish.
 */
export const SENSITIVE =
  /\b(pass ?words?|pass ?codes?|pin( number| code)?(?! location)|one[- ]time (pin|password|code)|otps?|verification codes?|security codes?|cvv|cvc|cvv2|card numbers?|credit card|debit card|card details|id numbers?|identity numbers?|passport numbers?|online banking|banking (login|password|details)|internet banking|seed phrase|recovery phrase|private key|login details|sign[- ]in details)\b/i;

const label = (type: string) => BLOCKS[type]?.label ?? type;

/** Every [key, value] in a block's props, items included. */
function* entries(value: unknown): Generator<[string, unknown, Record<string, unknown>]> {
  if (Array.isArray(value)) {
    for (const v of value) yield* entries(v);
  } else if (value && typeof value === 'object') {
    const o = value as Record<string, unknown>;
    for (const [k, v] of Object.entries(o)) {
      yield [k, v, o];
      if (typeof v === 'object') yield* entries(v);
    }
  }
}

export function pageChecks(blocks: StoredBlock[]): PageCheck[] {
  const tips = new Set<string>();
  const prices = { count: 0, where: new Set<string>() };
  const alts = { count: 0, where: new Set<string>() };
  const samples = { count: 0, where: new Set<string>() };
  const contact: string[] = [];
  const unsafe = new Set<string>();

  for (const b of blocks) {
    const name = label(b.type);
    for (const [key, value, owner] of entries(b.props)) {
      if (
        typeof value === 'string' &&
        TIP_FIELDS.has(key) &&
        TIP.test(value) &&
        !/\bus\b/.test(value)
      )
        tips.add(name);
      if (key === 'price' && value === 0 && 'name' in owner) {
        prices.count++;
        prices.where.add(name);
      }
      // Photos: { src, alt } in lists; image + imageAlt on a section.
      const src = key === 'src' ? value : key === 'image' ? value : null;
      if (typeof src === 'string' && src !== '') {
        const alt = key === 'src' ? owner.alt : owner.imageAlt;
        if (typeof alt !== 'string' || alt.trim() === '') {
          alts.count++;
          alts.where.add(name);
        }
        if (src.startsWith('/images/templates/')) {
          samples.count++;
          samples.where.add(name);
        }
      }
    }
    const props = b.props as Record<string, unknown>;
    const questions = [
      ...(Array.isArray(props.questions) ? props.questions : []).map((q) =>
        q && typeof q === 'object' ? (q as Record<string, unknown>).label : null,
      ),
      props.detailsLabel,
    ];
    if (questions.some((q) => typeof q === 'string' && SENSITIVE.test(q))) unsafe.add(name);
    if (b.type === 'Contact') {
      const p = b.props as Record<string, unknown>;
      if (!['phone', 'whatsapp', 'email'].some((k) => typeof p[k] === 'string' && p[k] !== ''))
        contact.push(name);
    }
  }

  const out: PageCheck[] = [];
  if (unsafe.size > 0)
    out.push({
      kind: 'unsafe',
      level: 'block',
      message:
        'A form asks for a password, PIN, one-time code, card details or an ID number. Websites on WURK can’t ask for these, so this page won’t publish until you change that question.',
      where: [...unsafe],
    });
  if (tips.size > 0)
    out.push({
      kind: 'tip',
      level: 'fix',
      message:
        'Some writing tips from the design are still there (like “Tell people…”). Swap them for your own words — or ask the AI writer.',
      where: [...tips],
    });
  if (contact.length > 0)
    out.push({
      kind: 'contact',
      level: 'fix',
      message: 'Add a phone, WhatsApp number or email so customers can reach you.',
      where: contact,
    });
  if (prices.count > 0)
    out.push({
      kind: 'price',
      level: 'idea',
      message:
        prices.count === 1
          ? 'One item has no price, so visitors see “ask us”. Fine if that’s on purpose.'
          : `${prices.count} items have no price, so visitors see “ask us”. Fine if that’s on purpose.`,
      where: [...prices.where],
    });
  if (alts.count > 0)
    out.push({
      kind: 'alt',
      level: 'idea',
      message: `${alts.count === 1 ? 'A photo has' : `${alts.count} photos have`} no description. Descriptions help people using screen readers, and Google.`,
      where: [...alts.where],
    });
  if (samples.count > 0)
    out.push({
      kind: 'photos',
      level: 'idea',
      message: `${samples.count === 1 ? 'A sample photo is' : `${samples.count} sample photos are`} still in use. Photos of your own work and team win more customers.`,
      where: [...samples.where],
    });

  return out;
}
