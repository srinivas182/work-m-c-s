/**
 * Easy edit (Sprint 80): one section's settings as a plain form — big fields, prices in rand, photos from the phone's
 * camera or gallery, and lists you add a line to or take one from. Videos stay in the advanced editor.
 */
import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-react';
import { useId } from 'react';
import { PhotoPicker } from '../editor/PhotoPicker';
import type { Field } from '../site/types';
import { emptyItem, rand } from './doc';
import { Button } from '@/design-system/components/button';
import { fieldControlClasses, Input, Textarea } from '@/design-system/components/input';
import { __ } from '@/i18n';

type Values = Record<string, unknown>;

export function SectionForm({
  fields,
  value,
  onChange,
  photosUrl,
}: {
  fields: Record<string, Field>;
  value: Values;
  onChange: (next: Values) => void;
  photosUrl: string;
}) {
  return (
    <div className="grid gap-5">
      {Object.entries(fields).map(([key, f]) => (
        <One
          key={key}
          field={f}
          value={value[key]}
          photosUrl={photosUrl}
          onChange={(v) => onChange({ ...value, [key]: v })}
        />
      ))}
    </div>
  );
}

function swap<T>(list: T[], i: number, j: number): T[] {
  const next = [...list];
  const a = next[i];
  const b = next[j];
  if (a === undefined || b === undefined) return list;
  next[i] = b;
  next[j] = a;
  return next;
}

function One({
  field,
  value,
  onChange,
  photosUrl,
}: {
  field: Field;
  value: unknown;
  onChange: (next: unknown) => void;
  photosUrl: string;
}) {
  const id = useId();
  const label = (
    <label htmlFor={id} className="text-sm font-semibold">
      {__(field.label)}
    </label>
  );
  switch (field.kind) {
    case 'text':
      return (
        <div className="grid gap-1.5">
          {label}
          {field.multiline ? (
            <Textarea
              id={id}
              rows={4}
              maxLength={field.max}
              className="text-base"
              value={typeof value === 'string' ? value : ''}
              onChange={(e) => onChange(e.target.value)}
            />
          ) : (
            <Input
              id={id}
              maxLength={field.max}
              className="h-12 text-base"
              value={typeof value === 'string' ? value : ''}
              onChange={(e) => onChange(e.target.value)}
            />
          )}
        </div>
      );
    case 'link':
      return (
        <div className="grid gap-1.5">
          {label}
          <Input
            id={id}
            className="h-12 text-base"
            placeholder={__('/contact, #book, https://… or tel:+27…')}
            value={typeof value === 'string' ? value : ''}
            onChange={(e) => onChange(e.target.value.trim())}
          />
        </div>
      );
    case 'money':
      return (
        <div className="grid gap-1.5">
          {label}
          <div className="flex items-center gap-2">
            <span aria-hidden className="text-base font-semibold">
              R
            </span>
            <Input
              id={id}
              inputMode="decimal"
              className="h-12 text-base"
              placeholder={__('Empty = “Ask us”')}
              defaultValue={rand(value)}
              onChange={(e) =>
                onChange(
                  Math.max(0, Math.round(Number(e.target.value.replace(',', '.')) * 100) || 0),
                )
              }
            />
          </div>
        </div>
      );
    case 'select':
      return (
        <div className="grid gap-1.5">
          {label}
          <select
            id={id}
            className={`${fieldControlClasses} h-12 px-3 text-base`}
            value={String(value ?? '')}
            onChange={(e) =>
              onChange(field.options.find((o) => String(o.value) === e.target.value)?.value ?? '')
            }
          >
            {field.options.map((o) => (
              <option key={String(o.value)} value={String(o.value)}>
                {__(o.label)}
              </option>
            ))}
          </select>
        </div>
      );
    case 'image':
      return (
        <div className="grid gap-1.5">
          <span className="text-sm font-semibold">{__(field.label)}</span>
          <PhotoPicker
            max={1}
            withAlt={false}
            photosUrl={photosUrl}
            value={typeof value === 'string' && value !== '' ? [{ src: value, alt: '' }] : []}
            onChange={(next) => onChange(next[0]?.src ?? '')}
          />
        </div>
      );
    case 'video':
      return (
        <p className="text-fg-muted text-sm">
          {__(field.label)}: {__('change videos in the advanced editor.')}
        </p>
      );
    case 'list': {
      const items = Array.isArray(value) ? (value as Values[]) : [];
      return (
        <fieldset className="grid gap-3">
          <legend className="mb-1 text-sm font-semibold">{__(field.label)}</legend>
          {items.map((item, i) => (
            <div key={i} className="border-border grid gap-3 rounded-xl border p-3">
              {Object.entries(field.item).map(([key, f]) => (
                <One
                  key={key}
                  field={f}
                  value={item[key]}
                  photosUrl={photosUrl}
                  onChange={(v) =>
                    onChange(items.map((x, j) => (j === i ? { ...x, [key]: v } : x)))
                  }
                />
              ))}
              <div className="flex flex-wrap gap-2">
                <Button
                  type="button"
                  size="sm"
                  variant="ghost"
                  disabled={i === 0}
                  aria-label={__('Move up')}
                  onClick={() => onChange(swap(items, i, i - 1))}
                >
                  <ArrowUp />
                </Button>
                <Button
                  type="button"
                  size="sm"
                  variant="ghost"
                  disabled={i === items.length - 1}
                  aria-label={__('Move down')}
                  onClick={() => onChange(swap(items, i, i + 1))}
                >
                  <ArrowDown />
                </Button>
                <Button
                  type="button"
                  size="sm"
                  variant="ghost"
                  className="text-danger-11 ml-auto"
                  onClick={() => onChange(items.filter((_, j) => j !== i))}
                >
                  <Trash2 /> {__('Remove')}
                </Button>
              </div>
            </div>
          ))}
          {(field.max === undefined || items.length < field.max) && (
            <Button
              type="button"
              variant="secondary"
              className="w-fit"
              onClick={() => onChange([...items, emptyItem(field.item)])}
            >
              <Plus /> {__('Add one')}
            </Button>
          )}
        </fieldset>
      );
    }
  }
}
