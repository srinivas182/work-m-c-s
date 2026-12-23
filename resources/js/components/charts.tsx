import { useId, useRef, useState } from 'react';

/*
 * 125.1 — WURK's chart kit: small, dependency-free SVG charts every back-office page uses, so trends look the same
 * everywhere. Each one: sizes to its box (viewBox + width 100%), shows the value under the pointer or the keyboard
 * focus, prints the key values so a phone or a screenshot still reads, and gives screen readers a table.
 */

export interface Point {
  label: string;
  value: number;
}

const short = (n: number) =>
  Math.abs(n) >= 1_000_000
    ? `${Math.round(n / 100_000) / 10}M`
    : Math.abs(n) >= 10_000
      ? `${Math.round(n / 1000)}k`
      : Math.abs(n) >= 1000
        ? `${Math.round(n / 100) / 10}k`
        : String(Math.round(n * 10) / 10);

function ScreenReaderTable({
  title,
  points,
  format,
}: {
  title: string;
  points: Point[];
  format: (v: number) => string;
}) {
  // A table ignores a 1px width, so the hidden box around it keeps it from widening the page on phones (126.2).
  return (
    <div className="sr-only">
      <table>
        <caption>{title}</caption>
        <tbody>
          {points.map((p) => (
            <tr key={p.label}>
              <th scope="row">{p.label}</th>
              <td>{format(p.value)}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

/** Bars over time or categories, with the first, middle and last labels under them and the value on hover/focus. */
export function BarChart({
  title,
  points,
  format = short,
  height = 140,
  tone = 'primary',
}: {
  title: string;
  points: Point[];
  format?: (v: number) => string;
  height?: number;
  tone?: 'primary' | 'success' | 'warning' | 'danger';
}) {
  const [hover, setHover] = useState<number | null>(null);
  const W = 600;
  const H = height;
  const top = 16;
  const bottom = 22;
  const max = Math.max(1, ...points.map((p) => p.value));
  const n = Math.max(1, points.length);
  const slot = W / n;
  const bar = Math.max(2, Math.min(40, slot * 0.7));
  const labelAt = new Set([0, Math.floor((n - 1) / 2), n - 1]);
  const fill = tone === 'primary' ? 'var(--color-primary)' : `var(--color-${tone}-9)`;
  const shown = hover ?? null;
  return (
    <figure className="relative m-0" aria-label={title}>
      <svg
        viewBox={`0 0 ${W} ${H}`}
        className="block h-auto w-full"
        role="img"
        aria-label={title}
        preserveAspectRatio="none"
      >
        <line x1={0} x2={W} y1={H - bottom} y2={H - bottom} stroke="var(--color-border)" />
        {points.map((p, i) => {
          const h = ((H - top - bottom) * Math.max(0, p.value)) / max;
          const x = i * slot + (slot - bar) / 2;
          return (
            <g key={p.label} onMouseEnter={() => setHover(i)} onMouseLeave={() => setHover(null)}>
              <rect
                x={i * slot}
                y={top}
                width={slot}
                height={H - top - bottom}
                fill="transparent"
              />
              <rect
                x={x}
                y={H - bottom - Math.max(p.value > 0 ? 2 : 1, h)}
                width={bar}
                height={Math.max(p.value > 0 ? 2 : 1, h)}
                rx={Math.min(4, bar / 3)}
                fill={p.value > 0 ? fill : 'var(--color-border)'}
                opacity={shown === null || shown === i ? 1 : 0.45}
              />
            </g>
          );
        })}
      </svg>
      <div className="text-fg-muted flex justify-between text-xs" aria-hidden="true">
        {points.map((p, i) => (labelAt.has(i) ? <span key={p.label}>{p.label}</span> : null))}
      </div>
      {shown !== null && points[shown] && (
        <div
          className="bg-surface border-border pointer-events-none absolute top-0 rounded-md border px-2 py-1 text-xs shadow"
          style={{ left: `${Math.min(80, (shown / n) * 100)}%` }}
          aria-hidden="true"
        >
          {points[shown].label}: <strong>{format(points[shown].value)}</strong>
        </div>
      )}
      <ScreenReaderTable title={title} points={points} format={format} />
    </figure>
  );
}

/** A trend line with a soft area under it (for 7/30-day trends and monthly revenue), last value marked. */
export function TrendChart({
  title,
  points,
  format = short,
  height = 140,
}: {
  title: string;
  points: Point[];
  format?: (v: number) => string;
  height?: number;
}) {
  const gid = useId().replace(/:/g, '');
  const ref = useRef<SVGSVGElement>(null);
  const [hover, setHover] = useState<number | null>(null);
  const W = 600;
  const H = height;
  const top = 18;
  const bottom = 22;
  const max = Math.max(1, ...points.map((p) => p.value));
  const n = points.length;
  const x = (i: number) => (n <= 1 ? W / 2 : (i * W) / (n - 1));
  const y = (v: number) => H - bottom - ((H - top - bottom) * Math.max(0, v)) / max;
  const line = points
    .map((p, i) => `${i === 0 ? 'M' : 'L'}${x(i).toFixed(1)},${y(p.value).toFixed(1)}`)
    .join(' ');
  const area = n > 0 ? `${line} L${x(n - 1)},${H - bottom} L${x(0)},${H - bottom} Z` : '';
  const last = points[n - 1];
  const shown = hover ?? (n > 0 ? n - 1 : null);
  const onMove = (e: React.MouseEvent) => {
    const box = ref.current?.getBoundingClientRect();
    if (!box || n === 0) return;
    setHover(
      Math.max(0, Math.min(n - 1, Math.round(((e.clientX - box.left) / box.width) * (n - 1)))),
    );
  };
  return (
    <figure className="relative m-0" aria-label={title}>
      <svg
        ref={ref}
        viewBox={`0 0 ${W} ${H}`}
        className="block h-auto w-full"
        role="img"
        aria-label={title}
        preserveAspectRatio="none"
        onMouseMove={onMove}
        onMouseLeave={() => setHover(null)}
      >
        <defs>
          <linearGradient id={`g${gid}`} x1="0" x2="0" y1="0" y2="1">
            <stop offset="0%" stopColor="var(--color-primary)" stopOpacity="0.25" />
            <stop offset="100%" stopColor="var(--color-primary)" stopOpacity="0" />
          </linearGradient>
        </defs>
        <line x1={0} x2={W} y1={H - bottom} y2={H - bottom} stroke="var(--color-border)" />
        {n > 0 && <path d={area} fill={`url(#g${gid})`} />}
        {n > 0 && (
          <path
            d={line}
            fill="none"
            stroke="var(--color-primary)"
            strokeWidth={2.5}
            vectorEffect="non-scaling-stroke"
          />
        )}
        {shown !== null && points[shown] && (
          <circle
            cx={x(shown)}
            cy={y(points[shown].value)}
            r={4}
            fill="var(--color-primary)"
            vectorEffect="non-scaling-stroke"
          />
        )}
      </svg>
      <div className="text-fg-muted flex justify-between text-xs" aria-hidden="true">
        <span>{points[0]?.label}</span>
        <span>{last?.label}</span>
      </div>
      {shown !== null && points[shown] && (
        <div
          className="bg-surface border-border pointer-events-none absolute top-0 rounded-md border px-2 py-1 text-xs shadow"
          style={{ left: `${Math.min(75, n <= 1 ? 40 : (shown / (n - 1)) * 100)}%` }}
          aria-hidden="true"
        >
          {points[shown].label}: <strong>{format(points[shown].value)}</strong>
        </div>
      )}
      <ScreenReaderTable title={title} points={points} format={format} />
    </figure>
  );
}

/** A tiny line for a tile (no axis): the shape of the last days at a glance. */
export function Sparkline({ points, label }: { points: number[]; label: string }) {
  const W = 120;
  const H = 32;
  const max = Math.max(1, ...points);
  const n = points.length;
  const d = points
    .map(
      (v, i) =>
        `${i === 0 ? 'M' : 'L'}${n <= 1 ? W / 2 : ((i * W) / (n - 1)).toFixed(1)},${(H - 3 - ((H - 6) * Math.max(0, v)) / max).toFixed(1)}`,
    )
    .join(' ');
  return (
    <svg
      viewBox={`0 0 ${W} ${H}`}
      className="block h-8 w-full"
      role="img"
      aria-label={label}
      preserveAspectRatio="none"
    >
      {n > 0 && (
        <path
          d={d}
          fill="none"
          stroke="var(--color-primary)"
          strokeWidth={2}
          vectorEffect="non-scaling-stroke"
        />
      )}
    </svg>
  );
}

/** Ranked horizontal bars (top services, where customers come from, package mix): names stay readable on a phone. */
export function RankBars({
  title,
  points,
  format = short,
}: {
  title: string;
  points: Point[];
  format?: (v: number) => string;
}) {
  const max = Math.max(1, ...points.map((p) => p.value));
  return (
    <figure className="m-0 grid gap-2" aria-label={title}>
      <ul className="grid gap-2" aria-hidden="true">
        {points.map((p) => (
          <li key={p.label} className="grid gap-1">
            <div className="flex justify-between gap-2 text-sm">
              <span className="truncate">{p.label}</span>
              <span className="font-medium tabular-nums">{format(p.value)}</span>
            </div>
            <div className="bg-sunken h-2 overflow-hidden rounded-full">
              <div
                className="bg-primary h-full rounded-full"
                style={{ width: `${Math.max(2, (p.value / max) * 100)}%` }}
              />
            </div>
          </li>
        ))}
      </ul>
      <ScreenReaderTable title={title} points={points} format={format} />
    </figure>
  );
}

/** Shares of a whole (package mix, outcome of bookings): one stacked bar with a legend that prints the numbers. */
export function ShareBar({
  title,
  points,
  format = short,
  colors,
}: {
  title: string;
  points: Point[];
  format?: (v: number) => string;
  /** 126.2: colours that mean something (fine / low / out) instead of the default order. */
  colors?: string[];
}) {
  const total = points.reduce((a, p) => a + Math.max(0, p.value), 0);
  const tones = colors ?? [
    'var(--color-primary)',
    'var(--color-success-9)',
    'var(--color-warning-9)',
    'var(--color-danger-9)',
    'var(--color-fg-muted)',
  ];
  return (
    <figure className="m-0 grid gap-2" aria-label={title}>
      <div className="bg-sunken flex h-3 overflow-hidden rounded-full" aria-hidden="true">
        {total > 0 &&
          points.map((p, i) => (
            <div
              key={p.label}
              style={{
                width: `${(Math.max(0, p.value) / total) * 100}%`,
                background: tones[i % tones.length],
              }}
            />
          ))}
      </div>
      <ul className="flex flex-wrap gap-x-4 gap-y-1 text-xs" aria-hidden="true">
        {points.map((p, i) => (
          <li key={p.label} className="flex items-center gap-1">
            <span
              className="inline-block size-2.5 rounded-sm"
              style={{ background: tones[i % tones.length] }}
            />
            {p.label} <strong className="tabular-nums">{format(p.value)}</strong>
            {total > 0 && (
              <span className="text-fg-muted">({Math.round((p.value / total) * 100)}%)</span>
            )}
          </li>
        ))}
      </ul>
      <ScreenReaderTable title={title} points={points} format={format} />
    </figure>
  );
}

/** Two measures side by side per label (took and spent, month by month), with a legend that names them. */
export function PairBars({
  title,
  points,
  names,
  format = short,
  height = 150,
}: {
  title: string;
  points: { label: string; a: number; b: number }[];
  names: [string, string];
  format?: (v: number) => string;
  height?: number;
}) {
  const [hover, setHover] = useState<number | null>(null);
  const W = 600;
  const H = height;
  const top = 16;
  const bottom = 22;
  const max = Math.max(1, ...points.flatMap((p) => [p.a, p.b]));
  const n = Math.max(1, points.length);
  const slot = W / n;
  const bar = Math.max(3, Math.min(28, slot * 0.32));
  const h = (v: number) => Math.max(v > 0 ? 2 : 1, ((H - top - bottom) * Math.max(0, v)) / max);
  const colours = ['var(--color-primary)', 'var(--color-warning-9)'];
  const current = hover === null ? null : points[hover];
  return (
    <figure className="relative m-0" aria-label={title}>
      <svg
        viewBox={`0 0 ${W} ${H}`}
        className="block h-auto w-full"
        role="img"
        aria-label={title}
        preserveAspectRatio="none"
      >
        <line x1={0} x2={W} y1={H - bottom} y2={H - bottom} stroke="var(--color-border)" />
        {points.map((p, i) => {
          const x = i * slot + slot / 2;
          return (
            <g key={p.label} onMouseEnter={() => setHover(i)} onMouseLeave={() => setHover(null)}>
              <rect
                x={i * slot}
                y={top}
                width={slot}
                height={H - top - bottom}
                fill="transparent"
              />
              <rect
                x={x - bar - 1}
                y={H - bottom - h(p.a)}
                width={bar}
                height={h(p.a)}
                rx={3}
                fill={colours[0]}
              />
              <rect
                x={x + 1}
                y={H - bottom - h(p.b)}
                width={bar}
                height={h(p.b)}
                rx={3}
                fill={colours[1]}
              />
            </g>
          );
        })}
      </svg>
      <div className="text-fg-muted flex justify-around text-xs" aria-hidden="true">
        {points.map((p) => (
          <span key={p.label}>{p.label}</span>
        ))}
      </div>
      <ul className="mt-1 flex flex-wrap gap-4 text-xs" aria-hidden="true">
        {names.map((name, i) => (
          <li key={name} className="flex items-center gap-1">
            <span className="inline-block size-2.5 rounded-sm" style={{ background: colours[i] }} />
            {name}
          </li>
        ))}
      </ul>
      {current && hover !== null && (
        <div
          className="bg-surface border-border pointer-events-none absolute top-0 rounded-md border px-2 py-1 text-xs shadow"
          style={{ left: `${Math.min(70, (hover / n) * 100)}%` }}
          aria-hidden="true"
        >
          {current.label}: {names[0]} <strong>{format(current.a)}</strong> · {names[1]}{' '}
          <strong>{format(current.b)}</strong>
        </div>
      )}
      {/* 126.2: a table ignores a 1px width, so the hidden box around it keeps it from widening the page on phones. */}
      <div className="sr-only">
        <table>
          <caption>{title}</caption>
          <thead>
            <tr>
              <th scope="col">{title}</th>
              <th scope="col">{names[0]}</th>
              <th scope="col">{names[1]}</th>
            </tr>
          </thead>
          <tbody>
            {points.map((p) => (
              <tr key={p.label}>
                <th scope="row">{p.label}</th>
                <td>{format(p.a)}</td>
                <td>{format(p.b)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </figure>
  );
}
