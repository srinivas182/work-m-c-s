/**
 * Sprint 134b: draws a Share & Earn post picture on a canvas, with the agent's own link printed on it — so a post saved
 * for Instagram or a WhatsApp status still carries their link. One design, two sizes: square (feed) and tall (status /
 * Stories, 1080 × 1920, with room for the app's own buttons at the top and bottom).
 */

export type Layout = 'photo' | 'poll' | 'ask' | 'list' | 'myth' | 'stat' | 'spotlight';
export type Theme = 'orange' | 'violet' | 'green' | 'ink' | 'cream' | 'blue' | 'yellow' | 'rose';

export interface Design {
  layout: Layout;
  theme: Theme;
  kicker?: string;
  headline?: string;
  sub?: string;
  photo?: string;
  items?: string[];
  myth?: string;
  fact?: string;
  big?: string;
  site?: string;
}

export type Size = 'square' | 'tall';

interface Palette {
  bg: string;
  bg2: string;
  fg: string;
  hl: string; // the highlighted words, on the theme colour
  onPhoto: string; // the highlighted words, on a dark photo
  muted: string;
  dark: boolean;
}

export const PALETTES: Record<Theme, Palette> = {
  orange: {
    bg: '#FF5A36',
    bg2: '#FF7A55',
    fg: '#FFFFFF',
    hl: '#FFE14D',
    onPhoto: '#FF8A65',
    muted: 'rgba(255,255,255,.86)',
    dark: true,
  },
  violet: {
    bg: '#6236E8',
    bg2: '#8B5CF6',
    fg: '#FFFFFF',
    hl: '#FFD84D',
    onPhoto: '#C9B2FF',
    muted: 'rgba(255,255,255,.86)',
    dark: true,
  },
  green: {
    bg: '#0E3B2C',
    bg2: '#165A43',
    fg: '#FFFFFF',
    hl: '#FFC93C',
    onPhoto: '#7EE2A8',
    muted: 'rgba(255,255,255,.82)',
    dark: true,
  },
  ink: {
    bg: '#111111',
    bg2: '#262626',
    fg: '#FFFFFF',
    hl: '#FF5A36',
    onPhoto: '#FF7A55',
    muted: 'rgba(255,255,255,.78)',
    dark: true,
  },
  cream: {
    bg: '#F6F1E7',
    bg2: '#EADFCB',
    fg: '#141414',
    hl: '#E8461F',
    onPhoto: '#FFD23F',
    muted: '#4A4A4A',
    dark: false,
  },
  blue: {
    bg: '#1C4ED8',
    bg2: '#3B6CF0',
    fg: '#FFFFFF',
    hl: '#9BE7FF',
    onPhoto: '#8CB8FF',
    muted: 'rgba(255,255,255,.86)',
    dark: true,
  },
  yellow: {
    bg: '#FFC93C',
    bg2: '#FFD966',
    fg: '#141414',
    hl: '#C2241A',
    onPhoto: '#FFD23F',
    muted: '#3A3A3A',
    dark: false,
  },
  rose: {
    bg: '#E23D6E',
    bg2: '#F06292',
    fg: '#FFFFFF',
    hl: '#FFE082',
    onPhoto: '#FF9EBB',
    muted: 'rgba(255,255,255,.88)',
    dark: true,
  },
};

const DISPLAY =
  '"Bricolage Grotesque Variable", "Plus Jakarta Sans Variable", system-ui, sans-serif';
const BODY = '"Inter Variable", system-ui, sans-serif';
const W = 1080;
const M = 76; // side margin

export interface Token {
  text: string;
  hl: boolean;
}

/** "Help the salon [while she sleeps.]" → words, with the bracketed ones marked to be highlighted. */
export function parseHeadline(text: string): Token[] {
  const out: Token[] = [];
  let hl = false;
  for (const part of text.split(/(\[|\])/)) {
    if (part === '[') hl = true;
    else if (part === ']') hl = false;
    else for (const w of part.split(/\s+/).filter(Boolean)) out.push({ text: w, hl });
  }
  return out;
}

export const plain = (text: string) => text.replace(/[[\]]/g, '');

/** Breaks words into lines no wider than `max`, measured with `measure`. */
export function wrap(tokens: Token[], max: number, measure: (s: string) => number): Token[][] {
  const lines: Token[][] = [];
  let line: Token[] = [];
  for (const t of tokens) {
    const next = [...line, t];
    if (line.length > 0 && measure(next.map((x) => x.text).join(' ')) > max) {
      lines.push(line);
      line = [t];
    } else line = next;
  }
  if (line.length) lines.push(line);
  return lines;
}

/** What the link chip shows: wurk.co.za/a/CODE (no https://, no tracking). */
export function shortLink(link: string): string {
  return link
    .replace(/^https?:\/\//, '')
    .replace(/\?.*$/, '')
    .replace(/\/$/, '');
}

const images = new Map<string, Promise<HTMLImageElement | null>>();
function image(src: string): Promise<HTMLImageElement | null> {
  let p = images.get(src);
  if (!p) {
    p = new Promise((resolve) => {
      const img = new Image();
      img.decoding = 'async';
      img.onload = () => resolve(img);
      img.onerror = () => resolve(null);
      img.src = src;
    });
    images.set(src, p);
  }
  return p;
}

let fontsReady: Promise<unknown> | null = null;
function fonts(): Promise<unknown> {
  if (!fontsReady) {
    const f = typeof document !== 'undefined' ? document.fonts : undefined;
    fontsReady = f
      ? Promise.all([
          f.load(`800 80px ${DISPLAY}`),
          f.load(`500 40px ${BODY}`),
          f.load(`700 40px ${BODY}`),
        ]).catch(() => null)
      : Promise.resolve();
  }
  return fontsReady;
}

type Ctx = CanvasRenderingContext2D;

function rr(ctx: Ctx, x: number, y: number, w: number, h: number, r: number) {
  ctx.beginPath();
  ctx.moveTo(x + r, y);
  ctx.arcTo(x + w, y, x + w, y + h, r);
  ctx.arcTo(x + w, y + h, x, y + h, r);
  ctx.arcTo(x, y + h, x, y, r);
  ctx.arcTo(x, y, x + w, y, r);
  ctx.closePath();
}

/** Fits a headline into a box: the largest size (down to `min`) that fits in `maxLines` and `maxH`. */
function fit(
  ctx: Ctx,
  text: string,
  width: number,
  maxH: number,
  start: number,
  min: number,
  maxLines: number,
) {
  const tokens = parseHeadline(text);
  for (let size = start; size >= min; size -= 4) {
    ctx.font = `800 ${size}px ${DISPLAY}`;
    const lines = wrap(tokens, width, (s) => ctx.measureText(s).width);
    const lh = size * 1.02;
    if (lines.length <= maxLines && lines.length * lh <= maxH)
      return { size, lines, lh, height: lines.length * lh };
  }
  ctx.font = `800 ${min}px ${DISPLAY}`;
  const lines = wrap(tokens, width, (s) => ctx.measureText(s).width);
  return { size: min, lines, lh: min * 1.02, height: lines.length * min * 1.02 };
}

function drawLines(
  ctx: Ctx,
  f: ReturnType<typeof fit>,
  x: number,
  y: number,
  fg: string,
  hl: string,
) {
  ctx.font = `800 ${f.size}px ${DISPLAY}`;
  ctx.textBaseline = 'alphabetic';
  ctx.textAlign = 'left';
  const space = ctx.measureText(' ').width;
  f.lines.forEach((line, i) => {
    let cx = x;
    const by = y + f.lh * (i + 1) - f.size * 0.2;
    for (const t of line) {
      ctx.fillStyle = t.hl ? hl : fg;
      ctx.fillText(t.text, cx, by);
      cx += ctx.measureText(t.text).width + space;
    }
  });
}

/** Plain text wrapped in a box; returns its height. */
function para(
  ctx: Ctx,
  text: string,
  x: number,
  y: number,
  width: number,
  size: number,
  color: string,
  weight = 500,
  maxLines = 3,
): number {
  ctx.font = `${weight} ${size}px ${BODY}`;
  const lines = wrap(parseHeadline(plain(text)), width, (s) => ctx.measureText(s).width).slice(
    0,
    maxLines,
  );
  ctx.fillStyle = color;
  ctx.textAlign = 'left';
  ctx.textBaseline = 'alphabetic';
  const lh = size * 1.38;
  lines.forEach((l, i) =>
    ctx.fillText(l.map((t) => t.text).join(' '), x, y + lh * (i + 1) - size * 0.3),
  );
  return lines.length * lh;
}

function paraHeight(
  ctx: Ctx,
  text: string,
  width: number,
  size: number,
  weight = 500,
  maxLines = 3,
): number {
  ctx.font = `${weight} ${size}px ${BODY}`;
  return (
    Math.min(
      maxLines,
      wrap(parseHeadline(plain(text)), width, (s) => ctx.measureText(s).width).length,
    ) *
    size *
    1.38
  );
}

function pill(
  ctx: Ctx,
  text: string,
  x: number,
  y: number,
  fill: string,
  color: string,
  stroke?: string,
) {
  ctx.font = `700 26px ${BODY}`;
  const label = text.toUpperCase();
  ctx.letterSpacing = '3px';
  const w = ctx.measureText(label).width + 48;
  rr(ctx, x, y, w, 56, 28);
  ctx.fillStyle = fill;
  ctx.fill();
  if (stroke) {
    ctx.strokeStyle = stroke;
    ctx.lineWidth = 2;
    ctx.stroke();
  }
  ctx.fillStyle = color;
  ctx.textBaseline = 'middle';
  ctx.fillText(label, x + 24, y + 29);
  ctx.letterSpacing = '0px';
  ctx.textBaseline = 'alphabetic';
}

function footer(ctx: Ctx, y: number, link: string, light: boolean, mark: string) {
  // WURK mark
  rr(ctx, M, y + 22, 40, 40, 9);
  ctx.fillStyle = mark;
  ctx.fill();
  ctx.font = `800 40px ${DISPLAY}`;
  ctx.fillStyle = light ? '#141414' : '#FFFFFF';
  ctx.textBaseline = 'middle';
  ctx.fillText('WURK', M + 54, y + 44);
  // the agent's link
  ctx.font = `700 30px ${BODY}`;
  const label = shortLink(link);
  const w = ctx.measureText(label).width + 52;
  rr(ctx, W - M - w, y + 10, w, 66, 33);
  ctx.fillStyle = light ? '#141414' : '#FFFFFF';
  ctx.fill();
  ctx.fillStyle = light ? '#FFFFFF' : '#141414';
  ctx.fillText(label, W - M - w + 26, y + 44);
  ctx.textBaseline = 'alphabetic';
}

function cover(
  ctx: Ctx,
  img: HTMLImageElement,
  x: number,
  y: number,
  w: number,
  h: number,
  focusY = 0.35,
) {
  const s = Math.max(w / img.naturalWidth, h / img.naturalHeight);
  const sw = w / s;
  const sh = h / s;
  const sx = (img.naturalWidth - sw) / 2;
  const sy = Math.max(0, Math.min(img.naturalHeight - sh, (img.naturalHeight - sh) * focusY));
  ctx.drawImage(img, sx, sy, sw, sh, x, y, w, h);
}

function background(ctx: Ctx, p: Palette, H: number) {
  ctx.fillStyle = p.bg;
  ctx.fillRect(0, 0, W, H);
  ctx.fillStyle = p.bg2;
  ctx.globalAlpha = 0.55;
  ctx.beginPath();
  ctx.arc(W - 40, 120, 330, 0, Math.PI * 2);
  ctx.fill();
  ctx.globalAlpha = 0.35;
  ctx.beginPath();
  ctx.arc(-60, H - 160, 240, 0, Math.PI * 2);
  ctx.fill();
  ctx.globalAlpha = 1;
}

/** Draws the post. `scale` draws a smaller copy (previews) of the same picture. */
export async function drawPost(
  canvas: HTMLCanvasElement,
  d: Design,
  link: string,
  size: Size = 'square',
  scale = 1,
): Promise<boolean> {
  const H = size === 'tall' ? 1920 : 1080;
  canvas.width = Math.round(W * scale);
  canvas.height = Math.round(H * scale);
  const ctx = canvas.getContext('2d');
  if (!ctx) return false;
  await fonts();
  const photo = d.photo ? await image(`/images/share/${d.photo}.jpg`) : null;
  ctx.setTransform(scale, 0, 0, scale, 0, 0);
  const p = PALETTES[d.theme] ?? PALETTES.orange;
  const top = size === 'tall' ? 210 : M; // tall: clear of the status app's own buttons
  const footY = size === 'tall' ? H - 300 : H - 140;
  const inner = W - M * 2;
  const mark =
    d.theme === 'orange' || d.theme === 'ink'
      ? d.theme === 'orange'
        ? '#FFFFFF'
        : '#FF5A36'
      : '#FF5A36';

  if (d.layout === 'photo') {
    ctx.fillStyle = '#111';
    ctx.fillRect(0, 0, W, H);
    if (photo) cover(ctx, photo, 0, 0, W, H, size === 'tall' ? 0.3 : 0.25);
    const g = ctx.createLinearGradient(0, 0, 0, H);
    g.addColorStop(0, 'rgba(0,0,0,.42)');
    g.addColorStop(0.22, 'rgba(0,0,0,.08)');
    g.addColorStop(0.42, 'rgba(0,0,0,.22)');
    g.addColorStop(0.62, 'rgba(0,0,0,.72)');
    g.addColorStop(1, 'rgba(0,0,0,.94)');
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, W, H);
    if (d.kicker)
      pill(ctx, d.kicker, M, top, 'rgba(255,255,255,.16)', '#FFFFFF', 'rgba(255,255,255,.35)');
    const subH = d.sub ? paraHeight(ctx, d.sub, inner, 36) : 0;
    const f = fit(
      ctx,
      d.headline ?? '',
      inner,
      size === 'tall' ? 640 : 420,
      size === 'tall' ? 112 : 92,
      56,
      5,
    );
    const bottom = footY - 44;
    const y = bottom - subH - (d.sub ? 30 : 0) - f.height;
    drawLines(ctx, f, M, y, '#FFFFFF', p.onPhoto);
    if (d.sub) para(ctx, d.sub, M, y + f.height + 30, inner, 36, 'rgba(255,255,255,.9)');
    footer(ctx, footY, link, false, '#FF5A36');
    return true;
  }

  background(ctx, p, H);
  if (d.layout !== 'myth' && d.kicker) {
    pill(
      ctx,
      d.kicker,
      M,
      top,
      p.dark ? 'rgba(255,255,255,.16)' : 'rgba(0,0,0,.07)',
      p.fg,
      p.dark ? 'rgba(255,255,255,.3)' : undefined,
    );
  }
  const start = top + 104;
  const room = footY - 40 - start;

  if (d.layout === 'poll') {
    const items = d.items ?? [];
    const rowH = size === 'tall' ? 128 : 104;
    const gap = size === 'tall' ? 26 : 20;
    const listH = items.length * rowH + (items.length - 1) * gap;
    const f = fit(
      ctx,
      d.headline ?? '',
      inner,
      room - listH - 48,
      size === 'tall' ? 118 : 96,
      52,
      4,
    );
    const y = start + Math.max(0, (room - listH - 48 - f.height) / 2);
    drawLines(ctx, f, M, y, p.fg, p.hl);
    let ry = y + f.height + 48;
    items.forEach((it, i) => {
      rr(ctx, M, ry, inner, rowH, 26);
      ctx.fillStyle = p.dark ? '#FFFFFF' : '#141414';
      ctx.fill();
      ctx.beginPath();
      ctx.arc(M + 34 + 22, ry + rowH / 2, 26, 0, Math.PI * 2);
      ctx.fillStyle = p.dark ? '#141414' : '#FFFFFF';
      ctx.fill();
      ctx.fillStyle = p.dark ? '#FFFFFF' : '#141414';
      ctx.font = `800 28px ${BODY}`;
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText(String(i + 1), M + 56, ry + rowH / 2 + 1);
      ctx.textAlign = 'left';
      ctx.fillStyle = p.dark ? '#141414' : '#FFFFFF';
      ctx.font = `600 ${size === 'tall' ? 40 : 36}px ${BODY}`;
      ctx.fillText(it, M + 108, ry + rowH / 2 + 1);
      ctx.textBaseline = 'alphabetic';
      ry += rowH + gap;
    });
  } else if (d.layout === 'ask' || d.layout === 'stat') {
    // The big number (or quote mark), the headline and the line under it, centred as one block.
    let bs = 0;
    if (d.layout === 'stat' && d.big) {
      bs = size === 'tall' ? 300 : 230;
      ctx.font = `800 ${bs}px ${DISPLAY}`;
      while (ctx.measureText(d.big).width > inner && bs > 120) {
        bs -= 10;
        ctx.font = `800 ${bs}px ${DISPLAY}`;
      }
    }
    const bigH = d.layout === 'stat' && d.big ? bs * 0.95 + 24 : 160;
    const subH = d.sub ? paraHeight(ctx, d.sub, inner, 38) + 30 : 0;
    const f = fit(
      ctx,
      d.headline ?? '',
      inner,
      room - bigH - subH,
      size === 'tall' ? 112 : 88,
      52,
      5,
    );
    let y = start + Math.max(0, (room - bigH - f.height - subH) / 2);
    ctx.fillStyle = p.hl;
    if (d.layout === 'stat' && d.big) {
      ctx.font = `800 ${bs}px ${DISPLAY}`;
      ctx.letterSpacing = '-6px';
      ctx.fillText(d.big, M - 6, y + bs * 0.82);
      ctx.letterSpacing = '0px';
    } else {
      ctx.font = `800 260px ${DISPLAY}`;
      ctx.fillText('“', M - 10, y + 200);
    }
    y += bigH;
    drawLines(ctx, f, M, y, p.fg, p.hl);
    if (d.sub) para(ctx, d.sub, M, y + f.height + 30, inner, 38, p.muted);
  } else if (d.layout === 'list') {
    let y = start;
    if (photo) {
      const ph = size === 'tall' ? 760 : 400;
      cover(ctx, photo, 0, 0, W, ph, 0.4);
      const g = ctx.createLinearGradient(0, 0, 0, ph);
      g.addColorStop(0, 'rgba(0,0,0,.35)');
      g.addColorStop(0.55, 'rgba(0,0,0,0)');
      g.addColorStop(1, p.bg);
      ctx.fillStyle = g;
      ctx.fillRect(0, 0, W, ph);
      if (d.kicker)
        pill(ctx, d.kicker, M, top, 'rgba(0,0,0,.35)', '#FFFFFF', 'rgba(255,255,255,.4)');
      y = ph - (size === 'tall' ? 60 : 70);
    }
    const items = d.items ?? [];
    const isz = size === 'tall' ? 46 : 42;
    const rows = items.map((it) => paraHeight(ctx, it, inner - 96, isz, 600, 2));
    const listH = rows.reduce((a, b) => a + b + 26, 0);
    const f = fit(
      ctx,
      d.headline ?? '',
      inner,
      footY - 40 - y - listH - 40,
      size === 'tall' ? 110 : 96,
      48,
      3,
    );
    if (!photo) y += (footY - 40 - y - listH - 40 - f.height) / 2;
    drawLines(ctx, f, M, y, p.fg, p.hl);
    let ry = y + f.height + 40;
    items.forEach((it, i) => {
      rr(ctx, M, ry + 2, 56, 56, 14);
      ctx.fillStyle = p.hl;
      ctx.fill();
      ctx.fillStyle = p.dark ? '#141414' : '#FFFFFF';
      ctx.font = `800 30px ${BODY}`;
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText(String(i + 1), M + 28, ry + 31);
      ctx.textAlign = 'left';
      ctx.textBaseline = 'alphabetic';
      para(ctx, it, M + 84, ry + 4, inner - 96, isz, p.fg, 600, 2);
      ry += (rows[i] ?? 0) + 26;
    });
  } else if (d.layout === 'myth') {
    if (d.kicker)
      pill(ctx, d.kicker, M, top, p.dark ? 'rgba(255,255,255,.16)' : 'rgba(0,0,0,.07)', p.fg);
    const tsz = size === 'tall' ? 68 : 58;
    const cardPad = 40;
    const mythText = d.myth ?? '';
    const factText = d.fact ?? '';
    const tw = inner - cardPad * 2;
    ctx.font = `800 ${tsz}px ${DISPLAY}`;
    const mLines = wrap(parseHeadline(mythText), tw, (s) => ctx.measureText(s).width);
    const fLines = wrap(parseHeadline(factText), tw, (s) => ctx.measureText(s).width);
    const lh = tsz * 1.1;
    const mH = 96 + mLines.length * lh + cardPad;
    const fH = 96 + fLines.length * lh + cardPad;
    const subH = d.sub ? paraHeight(ctx, d.sub, inner, 34) + 34 : 0;
    let y = start;
    y += Math.max(0, (footY - 40 - start - mH - fH - 36 - subH) / 2);
    const card = (
      cy: number,
      h: number,
      fill: string,
      label: string,
      badge: string,
      lines: Token[][],
      color: string,
      strike: boolean,
    ) => {
      rr(ctx, M, cy, inner, h, 34);
      ctx.fillStyle = fill;
      ctx.fill();
      if (fill === '#FFFFFF') {
        ctx.strokeStyle = 'rgba(0,0,0,.1)';
        ctx.lineWidth = 2;
        ctx.stroke();
      }
      ctx.beginPath();
      ctx.arc(M + cardPad + 22, cy + cardPad + 22, 22, 0, Math.PI * 2);
      ctx.fillStyle = badge;
      ctx.fill();
      ctx.strokeStyle = '#FFFFFF';
      ctx.lineWidth = 5;
      ctx.lineCap = 'round';
      ctx.beginPath();
      const bx = M + cardPad + 22;
      const by = cy + cardPad + 22;
      if (strike) {
        ctx.moveTo(bx - 8, by - 8);
        ctx.lineTo(bx + 8, by + 8);
        ctx.moveTo(bx + 8, by - 8);
        ctx.lineTo(bx - 8, by + 8);
      } else {
        ctx.moveTo(bx - 9, by);
        ctx.lineTo(bx - 3, by + 7);
        ctx.lineTo(bx + 10, by - 7);
      }
      ctx.stroke();
      ctx.font = `800 26px ${BODY}`;
      ctx.letterSpacing = '3px';
      ctx.fillStyle = strike ? '#D93025' : '#2BB673';
      ctx.textBaseline = 'middle';
      ctx.fillText(label, M + cardPad + 60, cy + cardPad + 23);
      ctx.letterSpacing = '0px';
      ctx.textBaseline = 'alphabetic';
      ctx.font = `800 ${tsz}px ${DISPLAY}`;
      lines.forEach((l, i) => {
        const text = l.map((t) => t.text).join(' ');
        const ty = cy + 96 + lh * (i + 1) - tsz * 0.22;
        ctx.fillStyle = color;
        ctx.fillText(text, M + cardPad, ty);
        if (strike) {
          ctx.fillRect(M + cardPad, ty - tsz * 0.32, ctx.measureText(text).width, 5);
        }
      });
    };
    card(y, mH, '#FFFFFF', 'MYTH', '#D93025', mLines, '#6B6B6B', true);
    y += mH + 28;
    card(
      y,
      fH,
      p.dark ? '#FFFFFF' : '#141414',
      'FACT',
      '#2BB673',
      fLines,
      p.dark ? '#141414' : '#FFFFFF',
      false,
    );
    y += fH + 34;
    if (d.sub) para(ctx, d.sub, M, y, inner, 36, p.muted);
  } else if (d.layout === 'spotlight') {
    const tall = size === 'tall';
    const textW = tall ? inner : 520;
    const f = fit(ctx, d.headline ?? '', textW, tall ? 420 : 520, tall ? 110 : 84, 50, 5);
    drawLines(ctx, f, M, start, p.fg, p.hl);
    let sy = start + f.height + 28;
    if (d.sub) sy += para(ctx, d.sub, M, sy, textW, 34, p.muted);
    // a phone with the business's name on it
    const pw = tall ? 600 : 380;
    const phh = pw * 1.95;
    const px = tall ? (W - pw) / 2 : W - M - pw + 20;
    const py = tall ? sy + 60 : start - 30;
    const maxPh = footY - 30 - py;
    const scaleP = Math.min(1, maxPh / phh);
    ctx.save();
    ctx.translate(px + (pw * (1 - scaleP)) / 2, py);
    ctx.scale(scaleP, scaleP);
    ctx.rotate(tall ? 0 : 0.06);
    rr(ctx, 0, 0, pw, phh, 56);
    ctx.fillStyle = '#121212';
    ctx.fill();
    rr(ctx, 16, 16, pw - 32, phh - 32, 42);
    ctx.fillStyle = '#FBF8F3';
    ctx.fill();
    ctx.fillStyle = '#E9E2D6';
    rr(ctx, 16, 16, pw - 32, 120, 42);
    ctx.fill();
    ctx.fillStyle = '#141414';
    ctx.font = `800 ${Math.round(pw / 11)}px ${DISPLAY}`;
    const name = plain(d.headline ?? '').replace(/^Just launched:\s*/i, '');
    const nl = wrap(parseHeadline(name), pw - 80, (s) => ctx.measureText(s).width).slice(0, 3);
    nl.forEach((l, i) => ctx.fillText(l.map((t) => t.text).join(' '), 40, 210 + i * (pw / 10)));
    let ly = 210 + nl.length * (pw / 10) + 20;
    ctx.fillStyle = '#D8D0C2';
    for (const w of [0.8, 0.66, 0.74]) {
      rr(ctx, 40, ly, (pw - 80) * w, 16, 8);
      ctx.fill();
      ly += 34;
    }
    ly += 20;
    for (let i = 0; i < 4; i++) {
      rr(
        ctx,
        40 + (i % 2) * ((pw - 96) / 2 + 16),
        ly + Math.floor(i / 2) * 120,
        (pw - 96) / 2,
        104,
        18,
      );
      ctx.fillStyle = ['#F2C9B8', '#CFE3D4', '#D9D3F2', '#F5E3B3'][i] ?? '#EEE';
      ctx.fill();
    }
    rr(ctx, 40, phh - 150, pw - 80, 80, 40);
    ctx.fillStyle = '#C24A2C';
    ctx.fill();
    ctx.fillStyle = '#FFFFFF';
    ctx.font = `700 ${Math.round(pw / 15)}px ${BODY}`;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText('Book now', pw / 2, phh - 110);
    ctx.textAlign = 'left';
    ctx.textBaseline = 'alphabetic';
    ctx.restore();
    // "Live today" badge
    ctx.save();
    ctx.translate(
      tall ? px + (pw * (1 - scaleP)) / 2 - 60 : px - 70,
      tall ? py + phh * scaleP * 0.66 : py + 560 * scaleP,
    );
    ctx.rotate(-0.08);
    rr(ctx, 0, 0, 250, 72, 36);
    ctx.fillStyle = '#FFD84D';
    ctx.fill();
    ctx.fillStyle = '#141414';
    ctx.font = `800 32px ${BODY}`;
    ctx.textBaseline = 'middle';
    ctx.fillText('★ Live today', 30, 37);
    ctx.restore();
  }

  footer(ctx, footY, d.layout === 'spotlight' && d.site ? d.site : link, !p.dark, mark);
  return true;
}

/** The finished picture as a JPEG file, for saving or sharing. */
export async function postFile(
  d: Design,
  link: string,
  size: Size,
  name: string,
): Promise<File | null> {
  const canvas = document.createElement('canvas');
  if (!(await drawPost(canvas, d, link, size))) return null;
  const blob = await new Promise<Blob | null>((r) => canvas.toBlob(r, 'image/jpeg', 0.9));
  return blob ? new File([blob], `${name}-${size}.jpg`, { type: 'image/jpeg' }) : null;
}
