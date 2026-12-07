import { CalendarClock, Eye, Pencil } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/design-system/components/button';
import { Checkbox } from '@/design-system/components/choice';
import { Input } from '@/design-system/components/input';
import { __ } from '@/i18n';

export interface Finish {
  mode?: 'now' | 'later' | 'draft';
  at?: string;
  only?: number[];
}

/**
 * Ask WURK (Sprints 79 and 83): a website change waiting for the owner. Ideas to tick (a page review), the preview of
 * exactly those, then Publish now, Later (a day and time), Edit first (a draft in Easy edit), Change something, or
 * Discard. Big, plain choices — most owners do this on a phone.
 */
export function WebsiteChoices({
  changes,
  preview,
  choosable,
  modes,
  onFinish,
  onChange,
  onDiscard,
}: {
  changes: string[];
  preview: string;
  choosable: number;
  modes: boolean;
  onFinish: (how: Finish) => void;
  onChange: () => void;
  onDiscard: () => void;
}) {
  const ideas = changes.slice(0, choosable);
  const [chosen, setChosen] = useState<number[]>(() => ideas.map((_, i) => i));
  const [later, setLater] = useState(false);
  // Tomorrow at 08:00, worked out once.
  const [at, setAt] = useState(() => {
    const t = new Date(Date.now() + 86400000);
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${t.getFullYear()}-${pad(t.getMonth() + 1)}-${pad(t.getDate())}T08:00`;
  });
  const only = choosable > 0 ? { only: chosen } : {};
  const href =
    choosable > 0 && chosen.length < ideas.length ? `${preview}&only=${chosen.join(',')}` : preview;
  const none = choosable > 0 && chosen.length === 0;

  return (
    <div className="grid gap-3">
      {choosable > 0 && (
        <fieldset className="grid gap-2">
          <legend className="mb-1 text-sm font-semibold">{__('Tick the ideas you want')}</legend>
          {ideas.map((idea, i) => (
            <label key={i} className="flex items-start gap-2">
              <Checkbox
                className="mt-0.5"
                checked={chosen.includes(i)}
                onCheckedChange={(on) =>
                  setChosen((c) =>
                    on === true ? [...c, i].sort((a, b) => a - b) : c.filter((x) => x !== i),
                  )
                }
              />
              <span>{idea}</span>
            </label>
          ))}
        </fieldset>
      )}
      {changes.length > choosable && choosable > 0 && (
        <ul className="list-disc pl-5">
          {changes.slice(choosable).map((c) => (
            <li key={c}>{c}</li>
          ))}
        </ul>
      )}
      <Button asChild variant="secondary">
        <a href={href} target="_blank" rel="noreferrer">
          <Eye /> {__('See the preview')}
        </a>
      </Button>
      {later ? (
        <form
          className="grid gap-2"
          onSubmit={(e) => {
            e.preventDefault();
            onFinish({ mode: 'later', at, ...only });
          }}
        >
          <label className="grid gap-1">
            <span className="text-sm font-semibold">{__('Goes live by itself on')}</span>
            <Input
              type="datetime-local"
              className="h-11"
              value={at}
              onChange={(e) => setAt(e.target.value)}
            />
          </label>
          <div className="flex flex-wrap gap-2">
            <Button type="submit" disabled={none}>
              {__('Publish then')}
            </Button>
            <Button type="button" variant="ghost" onClick={() => setLater(false)}>
              {__('Back')}
            </Button>
          </div>
        </form>
      ) : (
        <div className="flex flex-wrap gap-2">
          <Button disabled={none} onClick={() => onFinish({ mode: 'now', ...only })}>
            {__('Publish')}
          </Button>
          {modes && (
            <>
              <Button variant="secondary" disabled={none} onClick={() => setLater(true)}>
                <CalendarClock /> {__('Later')}
              </Button>
              <Button
                variant="secondary"
                disabled={none}
                onClick={() => onFinish({ mode: 'draft', ...only })}
              >
                <Pencil /> {__('Edit first')}
              </Button>
            </>
          )}
          <Button variant="secondary" onClick={onChange}>
            {__('Change something')}
          </Button>
          <Button variant="ghost" onClick={onDiscard}>
            {__('Discard')}
          </Button>
        </div>
      )}
      {none && <p className="text-fg-muted text-sm">{__('Tick at least one idea.')}</p>}
    </div>
  );
}
