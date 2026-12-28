import type { CSSProperties } from 'react';
import { generateNeutral, generatePalette } from '@/design-system/brand/palette';
import type { Branding, Ground, SiteStyle } from './types';

type FontPairing = { display: string; body: string };

const MODERN: FontPairing = {
  display:
    "'Plus Jakarta Sans Variable', 'Plus Jakarta Sans', 'Plus Jakarta Sans Fallback', 'Plus Jakarta Sans Fallback Android', system-ui, sans-serif",
  body: "'Inter Variable', Inter, 'Inter Fallback', 'Inter Fallback Android', system-ui, sans-serif",
};

export const FONT_PAIRINGS: Record<string, FontPairing> = {
  modern: MODERN,
  classic: {
    display:
      "'Playfair Display Variable', 'Playfair Display', 'Playfair Display Fallback', 'Playfair Display Fallback Android', 'Playfair Display Fallback Times', Georgia, serif",
    body: "'Source Sans 3 Variable', 'Source Sans 3', 'Source Sans 3 Fallback', 'Source Sans 3 Fallback Android', system-ui, sans-serif",
  },
  friendly: {
    display:
      "'Nunito Variable', Nunito, 'Nunito Fallback', 'Nunito Fallback Android', system-ui, sans-serif",
    body: "'Nunito Sans Variable', 'Nunito Sans', 'Nunito Sans Fallback', 'Nunito Sans Fallback Android', system-ui, sans-serif",
  },
  elegant: {
    display:
      "'Cormorant Garamond Variable', 'Cormorant Garamond', 'Cormorant Garamond Fallback', 'Cormorant Garamond Fallback Android', 'Cormorant Garamond Fallback Times', Georgia, serif",
    body: "Lato, 'Lato Fallback', 'Lato Fallback Android', system-ui, sans-serif",
  },
  bold: {
    display:
      "'Archivo Variable', Archivo, 'Archivo Fallback', 'Archivo Fallback Android', system-ui, sans-serif",
    body: "'Archivo Variable', Archivo, 'Archivo Fallback', 'Archivo Fallback Android', system-ui, sans-serif",
  },
  clean: {
    display:
      "'DM Sans Variable', 'DM Sans', 'DM Sans Fallback', 'DM Sans Fallback Android', system-ui, sans-serif",
    body: "'DM Sans Variable', 'DM Sans', 'DM Sans Fallback', 'DM Sans Fallback Android', system-ui, sans-serif",
  },
  editorial: {
    display:
      "'Fraunces Variable', Fraunces, 'Fraunces Fallback', 'Fraunces Fallback Android', 'Fraunces Fallback Times', Georgia, serif",
    body: "'Work Sans Variable', 'Work Sans', 'Work Sans Fallback', 'Work Sans Fallback Android', system-ui, sans-serif",
  },
  // Sprint 43 (Signature designs): high-contrast fashion serif with a geometric sans, and a couture serif with a calm sans.
  couture: {
    display:
      "'Bodoni Moda Variable', 'Bodoni Moda', 'Bodoni Moda Fallback', 'Bodoni Moda Fallback Android', 'Bodoni Moda Fallback Times', Georgia, serif",
    body: "'Jost Variable', Jost, 'Jost Fallback', 'Jost Fallback Android', system-ui, sans-serif",
  },
  atelier: {
    display:
      "'Cormorant Garamond Variable', 'Cormorant Garamond', 'Cormorant Garamond Fallback', 'Cormorant Garamond Fallback Android', 'Cormorant Garamond Fallback Times', Georgia, serif",
    body: "'Manrope Variable', Manrope, 'Manrope Fallback', 'Manrope Fallback Android', system-ui, sans-serif",
  },
  // Sprint 44: a book-face serif with a crisp grotesque, and a lively grotesque for busy shops.
  apothecary: {
    display:
      "'Newsreader Variable', Newsreader, 'Newsreader Fallback', 'Newsreader Fallback Android', 'Newsreader Fallback Times', Georgia, serif",
    body: "'Instrument Sans Variable', 'Instrument Sans', 'Instrument Sans Fallback', 'Instrument Sans Fallback Android', system-ui, sans-serif",
  },
  market: {
    display:
      "'Bricolage Grotesque Variable', 'Bricolage Grotesque', 'Bricolage Grotesque Fallback', 'Bricolage Grotesque Fallback Android', system-ui, sans-serif",
    body: "'Figtree Variable', Figtree, 'Figtree Fallback', 'Figtree Fallback Android', system-ui, sans-serif",
  },
  athletic: {
    display:
      "'Big Shoulders Variable', 'Big Shoulders', 'Big Shoulders Fallback', 'Big Shoulders Fallback Android', system-ui, sans-serif",
    body: "'Inter Variable', Inter, 'Inter Fallback', 'Inter Fallback Android', system-ui, sans-serif",
  },
  technical: {
    display:
      "'Space Grotesk Variable', 'Space Grotesk', 'Space Grotesk Fallback', 'Space Grotesk Fallback Android', system-ui, sans-serif",
    body: "'IBM Plex Sans Variable', 'IBM Plex Sans', 'IBM Plex Sans Fallback', 'IBM Plex Sans Fallback Android', system-ui, sans-serif",
  },
  // Sprint 46 (hospitality): a fine modern serif with a round sans, a warm bakery serif, and a heritage lodge face.
  brasserie: {
    display:
      "'Instrument Serif', 'Instrument Serif Fallback', 'Instrument Serif Fallback Android', 'Instrument Serif Fallback Times', Georgia, serif",
    body: "'Outfit Variable', 'Outfit', 'Outfit Fallback', 'Outfit Fallback Android', system-ui, sans-serif",
  },
  bakehouse: {
    display:
      "'Young Serif', 'Young Serif Fallback', 'Young Serif Fallback Android', 'Young Serif Fallback Times', Georgia, serif",
    body: "'Karla Variable', 'Karla', 'Karla Fallback', 'Karla Fallback Android', system-ui, sans-serif",
  },
  lodge: {
    display:
      "'EB Garamond Variable', 'EB Garamond', 'EB Garamond Fallback', 'EB Garamond Fallback Android', 'EB Garamond Fallback Times', Georgia, serif",
    body: "'Mulish Variable', 'Mulish', 'Mulish Fallback', 'Mulish Fallback Android', system-ui, sans-serif",
  },
  // Sprint 47 (catering): flared capitals for celebrations, a crisp office grotesque, and a round homely face.
  banquet: {
    display:
      "'Marcellus', 'Marcellus Fallback', 'Marcellus Fallback Android', 'Marcellus Fallback Times', Georgia, serif",
    body: "'Lexend Variable', 'Lexend', 'Lexend Fallback', 'Lexend Fallback Android', system-ui, sans-serif",
  },
  office: {
    display:
      "'Sora Variable', 'Sora', 'Sora Fallback', 'Sora Fallback Android', system-ui, sans-serif",
    body: "'Public Sans Variable', 'Public Sans', 'Public Sans Fallback', 'Public Sans Fallback Android', system-ui, sans-serif",
  },
  homely: {
    display:
      "'Fredoka Variable', 'Fredoka', 'Fredoka Fallback', 'Fredoka Fallback Android', system-ui, sans-serif",
    body: "'Rubik Variable', 'Rubik', 'Rubik Fallback', 'Rubik Fallback Android', system-ui, sans-serif",
  },
};

const RADIUS = { square: '2px', soft: '14px', round: '28px' } as const;

/**
 * The three styles of every design (Sprint 20.1). Choosing one sets its type pairing and corners (the owner can still
 * change those after); the rest of the look comes from these variables and site.css.
 */
export const STYLES: Record<
  SiteStyle,
  { label: string; description: string; font_pairing: string; corners: Branding['corners'] }
> = {
  luxury: {
    label: 'Luxury',
    description: 'Refined serif type, warm ivory and sand, generous space.',
    font_pairing: 'elegant',
    corners: 'square',
  },
  minimal: {
    label: 'Modern minimal',
    description: 'Clean type, white space and fine lines; one accent colour.',
    font_pairing: 'clean',
    corners: 'soft',
  },
  dark: {
    label: 'Dark',
    description: 'A moody dark ground, light type and one vivid accent (Sprint 43).',
    font_pairing: 'bold',
    corners: 'soft',
  },
  bold: {
    label: 'Bold',
    description: 'Big, confident type and solid colour bands.',
    font_pairing: 'bold',
    corners: 'round',
  },
};

const STYLE_VARS: Record<SiteStyle, Record<string, string>> = {
  dark: {
    '--s-section-y': 'clamp(4.5rem, 9vw, 7.5rem)',
    '--s-heading-weight': '600',
    '--s-heading-tracking': '-0.02em',
    '--s-heading-scale': '1.1',
    '--s-btn-case': 'uppercase',
    '--s-btn-tracking': '0.08em',
    '--s-btn-size': '0.875rem',
  },
  luxury: {
    '--s-section-y': 'clamp(5rem, 10vw, 8.5rem)',
    '--s-heading-weight': '500',
    '--s-heading-tracking': '0.005em',
    '--s-heading-scale': '1.12',
    '--s-btn-case': 'uppercase',
    '--s-btn-tracking': '0.14em',
    '--s-btn-size': '0.8125rem',
  },
  minimal: {
    '--s-section-y': 'clamp(4rem, 8vw, 6rem)',
    '--s-heading-weight': '650',
    '--s-heading-tracking': '-0.02em',
    '--s-heading-scale': '1',
    '--s-btn-case': 'none',
    '--s-btn-tracking': '0',
    '--s-btn-size': '1rem',
  },
  bold: {
    '--s-section-y': 'clamp(4rem, 8vw, 6.5rem)',
    '--s-heading-weight': '700',
    '--s-heading-tracking': '-0.035em',
    '--s-heading-scale': '1.22',
    '--s-btn-case': 'none',
    '--s-btn-tracking': '-0.005em',
    '--s-btn-size': '1.0625rem',
  },
};

/**
 * Each look's backgrounds (Sprint 43): a main tone and a second tone, lightly tinted by the site's accent colour (or its
 * main colour when there is none), so every design has its own ground — and it follows the owner's colours when they
 * change them. Text keeps the neutral scale's dark steps, so contrast stays above 4.5:1.
 */
const GROUNDS: Record<
  SiteStyle,
  {
    bg: [number, string];
    surface: [number, string];
    surface2: [number, string];
    border: [number, string];
  }
> = {
  // Warm ivory and sand.
  luxury: {
    bg: [4, '#fbf8f3'],
    surface: [9, '#f4ede4'],
    surface2: [14, '#ece3d8'],
    border: [20, '#ddd2c4'],
  },
  // Charcoal with a breath of the accent (Sprint 43): the dark ground's main and second tones.
  dark: {
    bg: [6, '#0d0d0f'],
    surface: [10, '#16161a'],
    surface2: [14, '#1f1f24'],
    border: [22, '#2c2c33'],
  },
  // Soft white with a pale wash of the accent (blush for a rose accent).
  minimal: {
    bg: [5, '#fdfbfa'],
    surface: [13, '#f8f3f1'],
    surface2: [18, '#f1e9e6'],
    border: [22, '#e4dad6'],
  },
  // Bone and stone.
  bold: {
    bg: [6, '#f8f5f0'],
    surface: [12, '#efeae2'],
    surface2: [17, '#e6dfd4'],
    border: [24, '#d6cdc0'],
  },
};

/**
 * Sprint 136: page backgrounds a design (or its owner) can choose, so every design has a ground of its own instead of
 * the same warm cream. Each keeps a light tone with dark text (4.5:1 and more), and takes only a breath of the brand.
 */
export const GROUND_TONES: Record<
  Ground,
  {
    label: string;
    bg: [number, string];
    surface: [number, string];
    surface2: [number, string];
    border: [number, string];
  }
> = {
  ivory: {
    label: 'Ivory',
    bg: [4, '#fbf8f3'],
    surface: [9, '#f4ede4'],
    surface2: [14, '#ece3d8'],
    border: [20, '#ddd2c4'],
  },
  sand: {
    label: 'Sand',
    bg: [4, '#f6efe3'],
    surface: [8, '#eee3d0'],
    surface2: [12, '#e5d6bd'],
    border: [18, '#d4c3a6'],
  },
  bone: {
    label: 'Bone',
    bg: [5, '#f8f5f0'],
    surface: [10, '#efeae2'],
    surface2: [15, '#e6dfd4'],
    border: [22, '#d6cdc0'],
  },
  white: {
    label: 'White',
    bg: [0, '#ffffff'],
    surface: [4, '#f6f6f7'],
    surface2: [7, '#eeeef0'],
    border: [10, '#e2e2e6'],
  },
  stone: {
    label: 'Cool grey',
    bg: [3, '#f3f4f6'],
    surface: [6, '#e9ebef'],
    surface2: [9, '#dfe2e8'],
    border: [12, '#cfd4dc'],
  },
  sage: {
    label: 'Sage',
    bg: [3, '#eff3ec'],
    surface: [6, '#e3eadd'],
    surface2: [9, '#d7e0cf'],
    border: [12, '#c4d0ba'],
  },
  mint: {
    label: 'Mint',
    bg: [3, '#ecf6f2'],
    surface: [6, '#ddefe7'],
    surface2: [9, '#cfe6dc'],
    border: [12, '#b9d8ca'],
  },
  sky: {
    label: 'Sky',
    bg: [3, '#eef4fa'],
    surface: [6, '#e1ebf5'],
    surface2: [9, '#d3e1ef'],
    border: [12, '#bfd0e3'],
  },
  blush: {
    label: 'Blush',
    bg: [3, '#fbf0ee'],
    surface: [6, '#f5e3df'],
    surface2: [9, '#eed5cf'],
    border: [12, '#e2c1b9'],
  },
  lilac: {
    label: 'Lilac',
    bg: [3, '#f4f1f9'],
    surface: [6, '#e9e3f3'],
    surface2: [9, '#ded6ec'],
    border: [12, '#ccc1e0'],
  },
  butter: {
    label: 'Butter',
    bg: [3, '#fcf7e6'],
    surface: [6, '#f6edcc'],
    surface2: [9, '#efe2b2'],
    border: [12, '#e0cf92'],
  },
  clay: {
    label: 'Clay',
    bg: [3, '#f7ece6'],
    surface: [6, '#efddd2'],
    surface2: [9, '#e6cdbe'],
    border: [12, '#d6b6a2'],
  },
};

function grounds(style: SiteStyle, ground?: Ground | null): Record<string, string> {
  const g =
    style !== 'dark' && ground && GROUND_TONES[ground] ? GROUND_TONES[ground] : GROUNDS[style];
  const mix = ([pct, base]: [number, string]) =>
    `color-mix(in oklab, var(--s-tint) ${pct}%, ${base})`;
  return {
    '--s-bg': mix(g.bg),
    '--s-surface': mix(g.surface),
    '--s-surface-2': mix(g.surface2),
    '--s-border': mix(g.border),
  };
}

/**
 * A site's look as CSS variables, scoped to the site's root element so one
 * business's palette never reaches another's (or the back office). Colours come
 * from the Sprint 0 engine, which guarantees WCAG 2.2 AA pairings.
 */
export function siteTheme(branding: Branding): CSSProperties {
  const brand = generatePalette(branding.primary).light;
  const neutral = generateNeutral(branding.primary).light;
  const accent = branding.secondary ? generatePalette(branding.secondary).light : brand;
  const fonts = FONT_PAIRINGS[branding.font_pairing] ?? MODERN;
  const n = neutral.scale;
  const b = brand.scale;

  return {
    '--s-bg': n[0],
    '--s-surface': n[1],
    '--s-surface-2': n[2],
    '--s-border': n[5],
    '--s-fg': n[11],
    // Secondary text sits a step deeper than the neutral scale's, so it keeps 4.5:1 on every tinted ground (Sprint 43:
    // a bright accent tints the sand more than a cocoa does).
    '--s-fg-muted': `color-mix(in oklab, ${n[11]} 40%, ${n[10]})`,
    '--s-brand': b[8],
    '--s-on-brand': brand.onSolid,
    // Brand-coloured text a touch deeper too, for the same reason (pale or grey brand colours on a tinted ground).
    '--s-brand-text': `color-mix(in oklab, ${b[10]} 78%, ${n[11]})`,
    '--s-brand-soft': b[2],
    '--s-brand-softer': b[1],
    '--s-accent': accent.scale[8],
    '--s-on-accent': accent.onSolid,
    '--s-font-display': fonts.display,
    '--s-font-body': fonts.body,
    '--s-radius': RADIUS[branding.corners] ?? RADIUS.soft,
    ...STYLE_VARS[branding.style ?? 'minimal'],
    '--s-tint': branding.secondary ? accent.scale[8] : b[8],
    ...grounds(branding.style ?? 'minimal', branding.ground),
    // Dark (Sprint 43): the whole site takes the dark side of the same palettes — the engine's dark pairs keep every
    // text and button readable — on its own charcoal ground.
    ...(branding.style === 'dark' ? darkSide(branding) : {}),
    // The colours of a deep band (Luxury's alternate sections): the dark side of the same palettes, so text on it is
    // as readable as on the light side, whatever colour the owner picks.
    ...inverted(branding),
  } as CSSProperties;
}

function darkSide(branding: Branding): Record<string, string> {
  const inv = inverted(branding);
  const pick = (k: string) => inv[`--s-inv-${k}`] ?? '';
  return {
    '--s-fg': pick('fg'),
    '--s-fg-muted': pick('fg-muted'),
    '--s-brand': pick('brand'),
    '--s-on-brand': pick('on-brand'),
    '--s-brand-text': pick('brand-text'),
    '--s-brand-soft': pick('brand-soft'),
    '--s-brand-softer': pick('brand-softer'),
    '--s-accent': pick('accent'),
    '--s-on-accent': pick('on-accent'),
    ...grounds('dark'),
  };
}

function inverted(branding: Branding): Record<string, string> {
  const brand = generatePalette(branding.primary).dark;
  const n = generateNeutral(branding.primary).dark.scale;
  const accent = branding.secondary ? generatePalette(branding.secondary).dark : brand;

  return {
    '--s-inv-bg': n[0],
    '--s-inv-surface': n[1],
    '--s-inv-surface-2': n[2],
    '--s-inv-border': n[5],
    '--s-inv-fg': n[11],
    '--s-inv-fg-muted': n[10],
    '--s-inv-brand': brand.scale[8],
    '--s-inv-on-brand': brand.onSolid,
    '--s-inv-brand-text': brand.scale[10],
    '--s-inv-brand-soft': brand.scale[2],
    '--s-inv-brand-softer': brand.scale[1],
    '--s-inv-accent': accent.scale[8],
    '--s-inv-on-accent': accent.onSolid,
  };
}
