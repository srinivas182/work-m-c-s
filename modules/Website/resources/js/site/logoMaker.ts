/**
 * Sprint 139: the logo maker — for a business without a logo, six clean logos drawn from its name, colours and fonts.
 * Drawn on a canvas (so the brand's own web fonts are used) and saved as PNG: a wide logo and a square icon.
 * Original typographic marks only — initials, the name and simple shapes; never a picture of anything that exists.
 */

export type LogoStyle = 'wordmark' | 'monogram' | 'badge' | 'stacked' | 'underline' | 'pill';

export const LOGO_STYLES: LogoStyle[] = [
  'wordmark',
  'monogram',
  'badge',
  'stacked',
  'underline',
  'pill',
];

export interface LogoInput {
  name: string;
  primary: string;
  secondary: string | null;
  /** The CSS font-family list of the brand's display font. */
  font: string;
}

/** "Glow Hair Studio" → "GH"; "Mvelo" → "M"; ignores small words ("of", "the", "&"). */
export function initials(name: string): string {
  const skip = new Set(['the', 'of', 'and', '&', 'a', 'an', 'pty', 'ltd', '(pty)', 'cc']);
  const words = name
    .trim()
    .split(/\s+/)
    .filter((w) => w !== '' && !skip.has(w.toLowerCase()));
  const letters = words.slice(0, 2).map((w) => Array.from(w)[0] ?? '');
  return letters.join('').toUpperCase() || '•';
}

/** Black or white, whichever reads better on the colour (WCAG relative luminance). */
export function onColour(hex: string): string {
  const v = hex.replace('#', '');
  const rgb = [0, 2, 4]
    .map((i) => parseInt(v.slice(i, i + 2), 16) / 255)
    .map((c) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4));
  const [r = 0, g = 0, b = 0] = rgb;
  const l = 0.2126 * r + 0.7152 * g + 0.0722 * b;
  return 1.05 / (l + 0.05) >= (l + 0.05) / 0.05 ? '#FFFFFF' : '#111111';
}

/** The words fit the width: the largest size up to `max` that keeps the text within `width`. */
function fit(
  ctx: CanvasRenderingContext2D,
  text: string,
  font: string,
  weight: number,
  max: number,
  width: number,
): number {
  let size = max;
  for (; size > 12; size -= 2) {
    ctx.font = `${weight} ${size}px ${font}`;
    if (ctx.measureText(text).width <= width) break;
  }
  return size;
}

function roundRect(
  ctx: CanvasRenderingContext2D,
  x: number,
  y: number,
  w: number,
  h: number,
  r: number,
) {
  ctx.beginPath();
  ctx.moveTo(x + r, y);
  ctx.arcTo(x + w, y, x + w, y + h, r);
  ctx.arcTo(x + w, y + h, x, y + h, r);
  ctx.arcTo(x, y + h, x, y, r);
  ctx.arcTo(x, y, x + w, y, r);
  ctx.closePath();
}

/** Draws one logo, wide (1200×400), on a transparent canvas. */
export function drawLogo(
  ctx: CanvasRenderingContext2D,
  style: LogoStyle,
  input: LogoInput,
  w = 1200,
  h = 400,
): void {
  const { name, primary, font } = input;
  const accent = input.secondary ?? primary;
  const mark = initials(name);
  ctx.clearRect(0, 0, w, h);
  ctx.textBaseline = 'middle';
  ctx.textAlign = 'left';
  const cy = h / 2;

  switch (style) {
    case 'wordmark': {
      fit(ctx, name, font, 700, 190, w - 80);
      ctx.fillStyle = primary;
      ctx.textAlign = 'center';
      ctx.fillText(name, w / 2, cy);
      break;
    }
    case 'monogram': {
      const r = 150;
      ctx.fillStyle = primary;
      ctx.beginPath();
      ctx.arc(40 + r, cy, r, 0, Math.PI * 2);
      ctx.fill();
      ctx.fillStyle = onColour(primary);
      ctx.textAlign = 'center';
      fit(ctx, mark, font, 700, 150, r * 1.4);
      ctx.fillText(mark, 40 + r, cy + 6);
      ctx.textAlign = 'left';
      ctx.fillStyle = primary;
      fit(ctx, name, font, 700, 120, w - (2 * r + 100));
      ctx.fillText(name, 2 * r + 80, cy);
      break;
    }
    case 'badge': {
      const s = 300;
      ctx.fillStyle = primary;
      roundRect(ctx, 40, cy - s / 2, s, s, 70);
      ctx.fill();
      ctx.fillStyle = onColour(primary);
      ctx.textAlign = 'center';
      fit(ctx, mark, font, 800, 170, s * 0.72);
      ctx.fillText(mark, 40 + s / 2, cy + 6);
      ctx.textAlign = 'left';
      ctx.fillStyle = '#111111';
      fit(ctx, name, font, 700, 110, w - (s + 120));
      ctx.fillText(name, s + 90, cy);
      break;
    }
    case 'stacked': {
      ctx.textAlign = 'center';
      const s = 170;
      ctx.fillStyle = accent;
      roundRect(ctx, w / 2 - s / 2, 20, s, s, s / 2);
      ctx.fill();
      ctx.fillStyle = onColour(accent);
      fit(ctx, mark, font, 800, 100, s * 0.7);
      ctx.fillText(mark, w / 2, 20 + s / 2 + 4);
      ctx.fillStyle = primary;
      fit(ctx, name, font, 700, 110, w - 80);
      ctx.fillText(name, w / 2, 20 + s + 100);
      break;
    }
    case 'underline': {
      ctx.fillStyle = primary;
      const size = fit(ctx, name, font, 700, 170, w - 120);
      ctx.fillText(name, 60, cy - 20);
      const tw = ctx.measureText(name).width;
      ctx.fillStyle = accent;
      roundRect(
        ctx,
        64,
        cy - 20 + size * 0.55,
        Math.min(tw * 0.45, 420),
        Math.max(14, size * 0.12),
        8,
      );
      ctx.fill();
      break;
    }
    case 'pill': {
      ctx.lineWidth = 16;
      ctx.strokeStyle = primary;
      roundRect(ctx, 30, cy - 130, w - 60, 260, 130);
      ctx.stroke();
      ctx.fillStyle = primary;
      ctx.textAlign = 'center';
      fit(ctx, name.toUpperCase(), font, 700, 120, w - 260);
      ctx.fillText(name.toUpperCase(), w / 2, cy + 4);
      break;
    }
  }
}

/** The square icon (browser tab, app, WhatsApp profile): the initials on the brand colour. */
export function drawIcon(ctx: CanvasRenderingContext2D, input: LogoInput, s = 512): void {
  ctx.clearRect(0, 0, s, s);
  ctx.fillStyle = input.primary;
  roundRect(ctx, 0, 0, s, s, s * 0.22);
  ctx.fill();
  ctx.fillStyle = onColour(input.primary);
  ctx.textAlign = 'center';
  ctx.textBaseline = 'middle';
  const mark = initials(input.name);
  fit(ctx, mark, input.font, 800, s * 0.56, s * 0.78);
  ctx.fillText(mark, s / 2, s / 2 + s * 0.02);
}

/**
 * The colours a logo is made of, most used first (Sprint 139: "Use your logo's colours"). Transparent, near-white and
 * near-black pixels are skipped; similar colours are grouped.
 */
export function logoColours(data: Uint8ClampedArray, max = 4): string[] {
  const buckets = new Map<string, { n: number; r: number; g: number; b: number }>();
  for (let i = 0; i < data.length; i += 4) {
    const r = data[i] ?? 0;
    const g = data[i + 1] ?? 0;
    const b = data[i + 2] ?? 0;
    const a = data[i + 3] ?? 0;
    if (a < 128) continue;
    const hi = Math.max(r, g, b);
    const lo = Math.min(r, g, b);
    if (lo > 235 || hi < 25) continue; // paper and ink
    const key = `${r >> 5},${g >> 5},${b >> 5}`;
    const x = buckets.get(key) ?? { n: 0, r: 0, g: 0, b: 0 };
    buckets.set(key, { n: x.n + 1, r: x.r + r, g: x.g + g, b: x.b + b });
  }
  const hex = (v: number) => Math.round(v).toString(16).padStart(2, '0');
  return [...buckets.values()]
    .sort((a, b) => b.n - a.n)
    .slice(0, max)
    .map((x) => `#${hex(x.r / x.n)}${hex(x.g / x.n)}${hex(x.b / x.n)}`.toUpperCase());
}
