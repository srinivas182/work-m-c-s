/**
 * Easy edit (Sprint 80): small, pure helpers over WURK's page format — read and change a setting by its path, add,
 * move and remove sections, and an empty line for a list. The page is always kept as plain data; tappable words are
 * added only when it is drawn (see TapText).
 */
import { upgradeBlock } from '../site/SiteRenderer';
import { BLOCKS } from '../site/registry';
import type { ContentDocument, Field, StoredBlock } from '../site/types';

export type Path = (string | number)[];

/** Sections an owner can add from Easy edit: everything except the header and footer every page already has. */
export const ADDABLE = Object.keys(BLOCKS).filter(
  (t) => !['Header', 'Footer', 'ProductDetail', 'Checkout'].includes(t),
);

export function getAt(value: unknown, path: Path): unknown {
  let v = value;
  for (const seg of path) {
    if (v === null || typeof v !== 'object') return undefined;
    v = (v as Record<string | number, unknown>)[seg];
  }
  return v;
}

/** A copy of `value` with the setting at `path` replaced (lists and objects copied on the way, never changed). */
export function setAt<T>(value: T, path: Path, next: unknown): T {
  if (path.length === 0) return next as T;
  const [head, ...rest] = path;
  if (Array.isArray(value)) {
    const copy = [...(value as unknown[])];
    copy[head as number] = setAt(copy[head as number], rest, next);
    return copy as T;
  }
  const obj = (value ?? {}) as Record<string, unknown>;
  return { ...obj, [head as string]: setAt(obj[head as string], rest, next) } as T;
}

/** One setting changed — on the section brought up to date first, so the path means what Easy edit showed. */
export function setProp(
  doc: ContentDocument,
  blockId: string,
  path: Path,
  next: unknown,
): ContentDocument {
  return {
    ...doc,
    blocks: doc.blocks.map((b) =>
      b.id === blockId
        ? {
            ...b,
            version: BLOCKS[b.type]?.version ?? b.version,
            props: setAt(upgradeBlock(b) ?? b.props, path, next),
          }
        : b,
    ),
  };
}

/** A section's settings replaced by a whole form's worth (already brought up to date, so at the current version). */
export function replaceProps(
  doc: ContentDocument,
  blockId: string,
  props: Record<string, unknown>,
): ContentDocument {
  return {
    ...doc,
    blocks: doc.blocks.map((b) =>
      b.id === blockId ? { ...b, props, version: BLOCKS[b.type]?.version ?? b.version } : b,
    ),
  };
}

/** Header and footer stay put; other sections move past each other. */
export function moveBlock(doc: ContentDocument, blockId: string, by: -1 | 1): ContentDocument {
  const blocks = [...doc.blocks];
  const i = blocks.findIndex((b) => b.id === blockId);
  const j = i + by;
  const fixed = (b?: StoredBlock) => !b || b.type === 'Header' || b.type === 'Footer';
  if (i < 0 || fixed(blocks[i]) || fixed(blocks[j])) return doc;
  [blocks[i], blocks[j]] = [blocks[j] as StoredBlock, blocks[i] as StoredBlock];
  return { ...doc, blocks };
}

export function canMove(doc: ContentDocument, blockId: string, by: -1 | 1): boolean {
  return moveBlock(doc, blockId, by) !== doc;
}

export function removeBlock(doc: ContentDocument, blockId: string): ContentDocument {
  return {
    ...doc,
    blocks: doc.blocks.filter(
      (b) => b.id !== blockId || b.type === 'Header' || b.type === 'Footer',
    ),
  };
}

/** A new section of `type` after `afterId` (null: just before the footer); its own defaults fill it in. */
export function addBlock(
  doc: ContentDocument,
  type: string,
  afterId: string | null,
  id = `${type.toLowerCase()}-${Math.random().toString(36).slice(2, 12)}`,
): { doc: ContentDocument; id: string } {
  const def = BLOCKS[type];
  if (!def) return { doc, id: '' };
  const block: StoredBlock = { id, type, version: def.version, props: {} };
  const blocks = [...doc.blocks];
  let at = afterId === null ? -1 : blocks.findIndex((b) => b.id === afterId) + 1;
  if (at <= 0) {
    const footer = blocks.findIndex((b) => b.type === 'Footer');
    at = footer < 0 ? blocks.length : footer;
  }
  blocks.splice(at, 0, block);
  return { doc: { ...doc, blocks }, id };
}

/** An empty line for a list, from its fields (words empty, prices 0 = "ask us", the first option chosen). */
export function emptyItem(item: Record<string, Field>): Record<string, unknown> {
  return Object.fromEntries(
    Object.entries(item).map(([k, f]) => {
      switch (f.kind) {
        case 'money':
          return [k, 0];
        case 'select':
          return [k, f.options[0]?.value ?? ''];
        case 'list':
          return [k, []];
        case 'video':
          return [k, { src: '', poster: '' }];
        default:
          return [k, ''];
      }
    }),
  );
}

/** The section's name as owners know it, with its heading when it has one. */
export function sectionName(block: StoredBlock): string {
  const label = BLOCKS[block.type]?.label ?? block.type;
  const heading = block.props.heading ?? block.props.title;
  return typeof heading === 'string' && heading.trim() !== ''
    ? `${label}: ${heading.trim()}`
    : label;
}

/** Rand from cents, for the price fields ("350" or "350.50"). */
export function rand(cents: unknown): string {
  return typeof cents === 'number' && cents > 0
    ? (cents / 100).toFixed(cents % 100 === 0 ? 0 : 2)
    : '';
}
