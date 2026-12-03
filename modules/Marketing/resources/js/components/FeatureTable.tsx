import { Check, ChevronDown, Info, Minus } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import { cell, FEATURE_GROUPS, type FeatureRow } from '../features';
import type { SalePackage } from './PriceCards';
import { rand, vatInclusive } from './Site';

/**
 * The ⓘ next to a feature: what it does for the business. Opens on hover (a computer), on tap (a phone) and with Enter
 * or Space (a keyboard); Esc, a second tap or a tap elsewhere closes it. The tip is also the button's description for screen readers.
 */
function Tip({ text, label }: { text: string; label: string }) {
  const [open, setOpen] = useState(false);
  const id = useId();
  const box = useRef<HTMLSpanElement>(null);
  const mouse = useRef(false); // a mouse already opened it on hover: a click keeps it open

  useEffect(() => {
    if (!open) return;
    const close = (e: Event) => {
      if (
        e instanceof KeyboardEvent ? e.key === 'Escape' : !box.current?.contains(e.target as Node)
      )
        setOpen(false);
    };
    window.addEventListener('keydown', close);
    window.addEventListener('pointerdown', close);
    return () => {
      window.removeEventListener('keydown', close);
      window.removeEventListener('pointerdown', close);
    };
  }, [open]);
  return (
    <span
      ref={box}
      className="relative inline-flex align-middle"
      onPointerEnter={(e) => e.pointerType === 'mouse' && setOpen(true)}
      onPointerLeave={(e) => e.pointerType === 'mouse' && setOpen(false)}
    >
      <button
        type="button"
        aria-label={`What ${label} does for you`}
        aria-describedby={id}
        aria-expanded={open}
        onPointerDown={(e) => (mouse.current = e.pointerType === 'mouse')}
        onClick={() => setOpen((o) => (mouse.current ? true : !o))}
        className="grid size-8 place-items-center rounded-full text-[#8A84A3] hover:text-[#5A39D8] focus-visible:outline-2 focus-visible:outline-[#5A39D8]"
      >
        <Info aria-hidden className="size-4" />
      </button>
      <span
        id={id}
        role="tooltip"
        className={`absolute top-full left-0 z-30 mt-1 w-64 max-w-[calc(100vw-3rem)] rounded-xl bg-[#1A1433] px-3.5 py-2.5 text-[13px] leading-snug font-normal text-white shadow-lg md:left-1/2 md:-translate-x-1/2 ${open ? 'block' : 'hidden'}`}
      >
        {text}
      </span>
    </span>
  );
}

function Mark({ value }: { value: boolean | string }) {
  if (value === true)
    return <Check aria-label="Included" className="mx-auto size-5 text-[#1F9D55]" />;
  if (value === false)
    return <Minus aria-label="Not included" className="mx-auto size-4 text-[#C9C3D9]" />;
  return <span className="text-[14px] font-semibold text-[#1A1433]">{value}</span>;
}

/** "Grow+" or "Pro" beside a row the first package doesn't have, so the reasons to upgrade stand out. */
function from(row: FeatureRow, packages: SalePackage[]): string | null {
  const first = packages[0];
  if (!first || cell(row, first) !== false) return null;
  const i = packages.findIndex((p) => cell(row, p) !== false);
  if (i < 0) return null;
  return i === packages.length - 1 ? (packages[i]?.name ?? null) : `${packages[i]?.name}+`;
}

/**
 * Every feature, package by package (Sprint 67): groups open and close (the first is open); a closed group still shows
 * how many of its features each package has. On a phone, one package at a time, chosen with tabs.
 */
export function FeatureTable({
  packages,
  signupUrl,
}: {
  packages: SalePackage[];
  signupUrl: string;
}) {
  const [open, setOpen] = useState<Record<string, boolean>>({
    [FEATURE_GROUPS[0]?.key ?? '']: true,
  });
  const popular = packages.find((p) => p.key === 'grow')?.key ?? packages[1]?.key;
  const [mine, setMine] = useState(popular ?? packages[0]?.key ?? '');
  if (packages.length === 0) return null;
  const all = FEATURE_GROUPS.every((g) => open[g.key]);
  const shown = (p: SalePackage) => (p.key === mine ? '' : 'hidden md:table-cell');

  return (
    <section aria-labelledby="compare" className="mx-auto mt-20 max-w-6xl px-5 sm:px-8">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h2 id="compare" className="font-display text-3xl font-extrabold tracking-[-0.02em]">
            Everything in each package
          </h2>
          <p className="mt-2 text-[#4D4766]">Tap ⓘ to see what a feature does for your business.</p>
        </div>
        <button
          type="button"
          onClick={() => setOpen(Object.fromEntries(FEATURE_GROUPS.map((g) => [g.key, !all])))}
          className="min-h-11 text-[15px] font-semibold text-[#5A39D8] underline underline-offset-4"
        >
          {all ? 'Close all' : 'Open all'}
        </button>
      </div>

      {/* Phones: one package at a time. */}
      <div
        role="tablist"
        aria-label="Package"
        className="mt-6 grid auto-cols-fr grid-flow-col gap-1 rounded-full bg-white p-1 ring-1 ring-[#ECE5D8] md:hidden"
      >
        {packages.map((p) => (
          <button
            key={p.key}
            type="button"
            role="tab"
            aria-selected={mine === p.key}
            onClick={() => setMine(p.key)}
            className={`min-h-11 rounded-full text-sm font-semibold ${mine === p.key ? 'bg-[#1A1433] text-white' : 'text-[#4D4766]'}`}
          >
            {p.name}
          </button>
        ))}
      </div>

      {/* Phones: the chosen package's price and button, full width, in place of the narrow column heading. */}
      {packages
        .filter((p) => p.key === mine)
        .map((p) => (
          <div
            key={p.key}
            className="sticky top-0 z-10 mt-3 flex items-center justify-between gap-3 rounded-2xl bg-white px-4 py-3 shadow-sm ring-1 ring-[#ECE5D8] md:hidden"
          >
            <p>
              <span className="font-display block text-lg leading-tight font-bold">
                {p.name}
                {p.key === popular && (
                  <span className="ml-2 rounded-full bg-[#FFB020] px-2 py-0.5 align-middle text-[11px] font-bold text-[#1A1433]">
                    Most popular
                  </span>
                )}
              </span>
              <span className="text-[13px] text-[#4D4766]">
                {rand(vatInclusive(p.monthly_cents))} / month, VAT included
              </span>
            </p>
            <a
              href={`${signupUrl}?package=${p.key}`}
              className={`inline-flex min-h-11 shrink-0 items-center rounded-full px-5 text-sm font-semibold text-white ${p.key === popular ? 'bg-[#6D4AFF]' : 'bg-[#1A1433]'}`}
            >
              Start free
            </a>
          </div>
        ))}

      <table className="mt-2 w-full border-separate border-spacing-0 text-left md:mt-8">
        <caption className="sr-only">What each package includes</caption>
        <thead className="sticky top-0 z-10 hidden md:table-header-group">
          <tr>
            <th scope="col" className="w-3/4 bg-[#FFFBF5] py-3 md:w-1/2">
              <span className="sr-only">Feature</span>
            </th>
            {packages.map((p) => (
              <th
                key={p.key}
                scope="col"
                className={`bg-[#FFFBF5] px-2 py-3 text-center align-bottom ${shown(p)}`}
              >
                {p.key === popular && (
                  <span className="mb-1 inline-block rounded-full bg-[#FFB020] px-2 py-0.5 text-[11px] font-bold text-[#1A1433]">
                    Most popular
                  </span>
                )}
                <span className="font-display block text-lg font-bold">{p.name}</span>
                <span className="block text-[13px] text-[#4D4766]">
                  {rand(vatInclusive(p.monthly_cents))} / month
                </span>
                <a
                  href={`${signupUrl}?package=${p.key}`}
                  className={`mt-2 inline-flex min-h-10 items-center rounded-full px-4 text-[13px] font-semibold text-white ${p.key === popular ? 'bg-[#6D4AFF] hover:bg-[#5A39D8]' : 'bg-[#1A1433] hover:bg-black'}`}
                >
                  Start free
                </a>
              </th>
            ))}
          </tr>
        </thead>
        {FEATURE_GROUPS.map((g) => {
          const isOpen = Boolean(open[g.key]);
          return (
            <tbody key={g.key}>
              <tr>
                <th scope="rowgroup" colSpan={1} className="border-t border-[#ECE5D8] py-0">
                  <button
                    type="button"
                    aria-expanded={isOpen}
                    aria-controls={isOpen ? `rows-${g.key}` : undefined}
                    onClick={() => setOpen((o) => ({ ...o, [g.key]: !isOpen }))}
                    className="flex min-h-14 w-full items-center gap-2 text-left"
                  >
                    <ChevronDown
                      aria-hidden
                      className={`size-5 shrink-0 text-[#5A39D8] transition ${isOpen ? '' : '-rotate-90'}`}
                    />
                    <span className="font-display text-lg font-bold">{g.name}</span>
                    <span className="text-sm font-normal text-[#8A84A3]">
                      {g.rows.length} features
                    </span>
                  </button>
                </th>
                {packages.map((p) => {
                  const has = g.rows.filter((r) => cell(r, p) !== false).length;
                  return (
                    <td
                      key={p.key}
                      className={`border-t border-[#ECE5D8] text-center text-sm text-[#4D4766] ${shown(p)}`}
                    >
                      {!isOpen && (
                        <span
                          className={has === g.rows.length ? 'font-semibold text-[#1F9D55]' : ''}
                        >
                          {has === g.rows.length ? 'All' : `${has} of ${g.rows.length}`}
                        </span>
                      )}
                    </td>
                  );
                })}
              </tr>
              {isOpen &&
                g.rows.map((r, i) => {
                  const tag = from(r, packages);
                  return (
                    <tr
                      key={r.label}
                      id={i === 0 ? `rows-${g.key}` : undefined}
                      className="even:bg-white/60"
                    >
                      <th
                        scope="row"
                        className="py-2 pr-2 pl-7 text-[15px] font-normal text-[#1A1433]"
                      >
                        <span className="inline-flex flex-wrap items-center gap-x-1.5">
                          {r.label}
                          {tag && (
                            <span className="rounded-full bg-[#EFEAFF] px-2 py-0.5 text-[11px] font-bold text-[#3B23A6]">
                              {tag}
                            </span>
                          )}
                          <Tip text={r.tip} label={r.label} />
                        </span>
                      </th>
                      {packages.map((p) => (
                        <td key={p.key} className={`px-2 text-center ${shown(p)}`}>
                          <Mark value={cell(r, p)} />
                        </td>
                      ))}
                    </tr>
                  );
                })}
            </tbody>
          );
        })}
      </table>
    </section>
  );
}
