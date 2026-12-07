/**
 * Easy edit (Sprint 80): the words on the page become tappable. Only fields marked `inline` are wrapped — the ones a
 * section shows purely as words (never in a link, an attribute or a comparison), so an element in their place is safe.
 */
import type { KeyboardEvent, MouseEvent } from 'react';
import { upgradeBlock } from '../site/SiteRenderer';
import { BLOCKS } from '../site/registry';
import type { ContentDocument, Field, StoredBlock } from '../site/types';
import type { Path } from './doc';

export interface TapTarget {
  blockId: string;
  path: Path;
  label: string;
  value: string;
  multiline: boolean;
  max?: number;
}

function TapText({ target, onTap }: { target: TapTarget; onTap: (t: TapTarget) => void }) {
  const open = (e: MouseEvent | KeyboardEvent) => {
    e.preventDefault();
    e.stopPropagation(); // words inside a button or link: edit them, don't follow
    onTap(target);
  };
  return (
    <span
      role="button"
      tabIndex={0}
      data-easy-text=""
      aria-label={
        target.value !== ''
          ? `Change ${target.label}: ${target.value.slice(0, 60)}`
          : `Add ${target.label}`
      }
      className="cursor-text rounded-sm outline-2 outline-offset-2 outline-[#6D4AFF]/60 outline-dashed hover:outline-[#6D4AFF] focus-visible:outline-[#6D4AFF] focus-visible:outline-solid"
      onClick={open}
      onKeyDown={(e) => {
        if (e.key === 'Enter' || e.key === ' ') open(e);
      }}
    >
      {target.value !== '' ? target.value : <span className="italic">+ {target.label}</span>}
    </span>
  );
}

function wrapFields(
  blockId: string,
  props: Record<string, unknown>,
  fields: Record<string, Field>,
  base: Path,
  onTap: (t: TapTarget) => void,
): Record<string, unknown> {
  const out: Record<string, unknown> = { ...props };
  for (const [key, f] of Object.entries(fields)) {
    const value = props[key];
    if (
      f.kind === 'text' &&
      f.inline === true &&
      (typeof value === 'string' || value === undefined)
    ) {
      const target: TapTarget = {
        blockId,
        path: [...base, key],
        label: f.label,
        value: value ?? '',
        multiline: f.multiline === true,
        max: f.max,
      };
      out[key] = <TapText key={target.path.join('.')} target={target} onTap={onTap} />;
    } else if (f.kind === 'list' && Array.isArray(value)) {
      out[key] = value.map((item, i) =>
        item !== null && typeof item === 'object'
          ? wrapFields(blockId, item as Record<string, unknown>, f.item, [...base, key, i], onTap)
          : item,
      );
    }
  }
  return out;
}

/** The page as drawn in Easy edit: the same sections, with their words tappable. */
export function tappable(doc: ContentDocument, onTap: (t: TapTarget) => void): ContentDocument {
  return {
    ...doc,
    blocks: doc.blocks.map((b): StoredBlock => {
      const def = BLOCKS[b.type];
      const props = upgradeBlock(b);
      if (!def || !props) return b;
      return {
        ...b,
        version: def.version, // already brought up to date
        props: wrapFields(b.id, props, def.fields as Record<string, Field>, [], onTap),
      };
    }),
  };
}
