import { X } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/design-system/components/button';
import { Dialog, DialogContent } from '@/design-system/components/dialog';
import { __ } from '@/i18n';

/** The 10 standard SUS statements (System Usability Scale), about WURK. */
const STATEMENTS = [
  'I think that I would like to use WURK often.',
  'I found WURK more complicated than it needs to be.',
  'I thought WURK was easy to use.',
  'I think I would need help from a technical person to use WURK.',
  'I found the different parts of WURK work well together.',
  'I thought there were too many things in WURK that work differently from each other.',
  'I imagine most people would learn to use WURK very quickly.',
  'I found WURK awkward to use.',
  'I felt very confident using WURK.',
  'I needed to learn a lot of things before I could get going with WURK.',
];
const SCALE = ['Strongly disagree', 'Disagree', 'Neutral', 'Agree', 'Strongly agree'];

function xsrf(): string {
  const m = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
  return m?.[1] ? decodeURIComponent(m[1]) : '';
}

/**
 * Sprint 127: offered once, after a business's first 14 days — ten statements, about two minutes. "Not now" asks again
 * in 30 days; once answered, never again.
 */
export default function SusSurvey({ url }: { url: string }) {
  const [shown, setShown] = useState(true);
  const [open, setOpen] = useState(false);
  const [answers, setAnswers] = useState<(number | null)[]>(Array(10).fill(null));
  const [sent, setSent] = useState(false);

  const send = (body: unknown) =>
    fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-XSRF-TOKEN': xsrf(),
      },
      body: JSON.stringify(body),
    }).catch(() => undefined);

  if (!shown) return null;
  const ready = answers.every((a) => a !== null);

  return (
    <>
      <section
        aria-label={__('Quick survey')}
        className="border-border bg-surface-raised fixed inset-x-3 top-16 z-40 rounded-2xl border p-4 shadow-lg md:inset-x-auto md:top-auto md:bottom-6 md:left-1/2 md:w-[22rem] md:-translate-x-1/2"
      >
        <button
          type="button"
          onClick={() => {
            void send({ later: true });
            setShown(false);
          }}
          className="text-fg-muted hover:text-fg absolute top-2 right-2 grid size-8 place-items-center rounded-lg"
          aria-label={__('Not now')}
        >
          <X className="size-4" aria-hidden />
        </button>
        <p className="pr-8 text-sm font-medium">{__('Two minutes: how easy is WURK for you?')}</p>
        <p className="text-fg-muted mt-1 text-sm">
          {__('Ten quick statements. Your answers help us decide what to make easier next.')}
        </p>
        <div className="mt-3 flex gap-2">
          <Button size="sm" onClick={() => setOpen(true)}>
            {__('Answer')}
          </Button>
          <Button
            size="sm"
            variant="ghost"
            onClick={() => {
              void send({ later: true });
              setShown(false);
            }}
          >
            {__('Not now')}
          </Button>
        </div>
      </section>
      <Dialog open={open} onOpenChange={setOpen}>
        <DialogContent
          title={__('How easy is WURK?')}
          description={__('How much do you agree with each statement? There are no wrong answers.')}
        >
          {sent ? (
            <p role="status" className="text-sm font-medium">
              {__('Thank you — we read every answer.')}
            </p>
          ) : (
            <form
              className="grid gap-5"
              onSubmit={(e) => {
                e.preventDefault();
                if (!ready) return;
                void send({ answers });
                setSent(true);
                setTimeout(() => setShown(false), 2000);
              }}
            >
              {STATEMENTS.map((s, i) => (
                <fieldset key={s} className="grid gap-2">
                  <legend className="mb-1 text-sm font-medium">
                    {i + 1}. {__(s)}
                  </legend>
                  <div className="grid grid-cols-5 gap-1">
                    {SCALE.map((label, j) => (
                      <label
                        key={label}
                        className="border-border has-[:checked]:border-brand-9 has-[:checked]:bg-brand-3 grid cursor-pointer place-items-center gap-1 rounded-lg border p-1.5 text-center text-[11px] leading-tight"
                      >
                        <input
                          type="radio"
                          name={`sus-${i}`}
                          value={j + 1}
                          checked={answers[i] === j + 1}
                          onChange={() => setAnswers((a) => a.map((x, k) => (k === i ? j + 1 : x)))}
                          className="accent-brand-9"
                        />
                        {__(label)}
                      </label>
                    ))}
                  </div>
                </fieldset>
              ))}
              <Button type="submit" disabled={!ready} className="justify-self-start">
                {ready ? __('Send my answers') : __('Answer all ten to send')}
              </Button>
            </form>
          )}
        </DialogContent>
      </Dialog>
    </>
  );
}
