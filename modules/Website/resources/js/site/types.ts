import type { ReactNode } from 'react';

/** One section of a page, as stored in WURK's content format (server: ContentDocument). */
export interface StoredBlock {
  id: string;
  type: string;
  version: number;
  props: Record<string, unknown>;
}

export interface ContentDocument {
  schema: 1;
  blocks: StoredBlock[];
}

export type SiteStyle = 'luxury' | 'minimal' | 'bold' | 'dark';

export type Ground =
  | 'ivory'
  | 'sand'
  | 'bone'
  | 'white'
  | 'stone'
  | 'sage'
  | 'mint'
  | 'sky'
  | 'blush'
  | 'lilac'
  | 'butter'
  | 'clay';

export interface Branding {
  primary: string;
  secondary: string | null;
  font_pairing: string;
  corners: 'square' | 'soft' | 'round';
  /** One design, three looks (Sprint 20.1); a site without one keeps the look it had (modern minimal). */
  style?: SiteStyle;
  /**
   * Sprint 136: the page background — its own tone for each design (ivory, sage, sky…), so designs don't all sit on the
   * same cream. None: the style's own ground. The dark style keeps its charcoal.
   */
  ground?: Ground | null;
  logo: string | null;
  favicon: string | null;
}

/** The business's reviews as its site shows them: all counted in the average, the shown ones newest first. */
export interface ReviewsSummary {
  count: number;
  average: number | null;
  reviews: {
    name: string;
    rating: number;
    comment: string | null;
    reply: string | null;
    date: string;
  }[];
}

/** What every block may know about the site it is rendered on. */
export interface MenuItem {
  label: string;
  href: string;
  children?: MenuItem[];
}

export interface SiteContext {
  businessName: string;
  /** The business's time zone (121.3): "Open now" works it out in the visitor's browser, in the business's time. */
  timezone?: string;
  /** Edited in 4.4; blocks read them from here. */
  menus?: { header: MenuItem[]; footer: MenuItem[] };
  /** Where forms post (set by the public site engine); absent in the editor and previews. */
  formAction?: string;
  logo?: string | null;
  /** Published products for shop sections (Shop module); undefined in template previews (samples shown). */
  products?: ProductSummary[];
  /** The business's reviews (Reviews module, 25.3b); undefined in the editor and previews (samples shown). */
  reviews?: ReviewsSummary | null;
  /** The business's latest posts (Sprint 32); undefined in the editor and previews (samples shown). */
  posts?: { title: string; path: string; excerpt: string | null; date: string | null }[];
  /** "Verified by WURK" (Trust module, 25.4): shown in the footer, linked to what was checked. */
  badge?: { verified: boolean; registered: boolean; checked_on: string | null; url: string } | null;
  /** On a product page (/shop/{slug}): the product shown. */
  product?: ProductPage;
  /** True inside the editor: links don't navigate, empty fields show prompts. */
  editing: boolean;
}

/** A video as blocks store it: the re-encoded MP4 and its still poster (empty src = none). */
export interface VideoValue {
  src: string;
  poster: string;
}

/** Editor field description, independent of the editor library (mapped to Puck in 4.3). */
export type Field =
  | {
      kind: 'text';
      label: string;
      multiline?: boolean;
      max?: number;
      /**
       * Editable directly on the page. Only for text a block renders purely as content:
       * in the editor the value becomes an editable element, so it must never be used
       * as a string (attributes, links, comparisons, splitting into paragraphs).
       */
      inline?: boolean;
    }
  /** Option values are the real prop values (true/false, numbers) — never 'true'/'false' strings, which are both truthy. */
  | {
      kind: 'select';
      label: string;
      options: { value: string | number | boolean; label: string }[];
    }
  | { kind: 'image'; label: string }
  /** A short uploaded video and its still poster (Sprint 20.2). */
  | { kind: 'video'; label: string }
  | { kind: 'link'; label: string }
  | { kind: 'money'; label: string }
  | { kind: 'list'; label: string; item: Record<string, Field>; max?: number };

export interface BlockDefinition<P extends Record<string, unknown>> {
  type: string;
  /** Bump when props change shape; add a step to `upgrade`. */
  version: number;
  label: string;
  description: string;
  fields: Record<keyof P & string, Field>;
  defaults: P;
  /** Brings props saved by an older version up to the current one. */
  upgrade?: (props: Record<string, unknown>, from: number) => Record<string, unknown>;
  /** True when the section has nothing to show yet: hidden on the live site, a prompt in the editor. */
  isEmpty?: (props: P) => boolean;
  render: (props: P, site: SiteContext) => ReactNode;
}

/** A product as shop sections see it (from the Shop module, via Website's ProductCatalog contract). */
export interface ProductSummary {
  id: string;
  name: string;
  slug: string;
  category: string | null;
  /** Sprint 117.1: its category and the category holding it ("Dresses", "Women"). */
  categories?: string[];
  price_cents: number;
  varies: boolean;
  compare_at_cents: number | null;
  photo: string | null;
  in_stock: boolean;
  /** 134a: the sizes in stock (from the variants' "Size" choice), shown on the card. */
  sizes?: string[];
}

/** A product's own page (from the Shop module, via ProductCatalog::pages()). */
export interface ProductPage {
  id: string;
  name: string;
  slug: string;
  description: string | null;
  /** 123.2: a line or two beside the price. */
  summary?: string | null;
  /** 123.3: buy more, pay less (percent off each from a quantity). */
  price_breaks?: { min: number; percent: number }[];
  photos: string[];
  options: string[];
  price_cents: number;
  varies: boolean;
  compare_at_cents: number | null;
  in_stock: boolean;
  variants: {
    id: string;
    label: string | null;
    price_cents: number;
    compare_at_cents: number | null;
    in_stock: boolean;
    /** 123.2: the choice as option values ({Colour: 'Black'}) and its own photo. */
    values?: Record<string, string>;
    photo?: string | null;
    /** 123.5: "Only 2 left" (only when stock is kept and low). */
    left?: number | null;
  }[];
  /** Whether customers can order online now (Add to cart), otherwise "Ask about this product". */
  can_order?: boolean;
  /** Sprint 107: the site's contact page, if it has one ("Ask about this product" opens the chat first). */
  contact_href?: string | null;
  /** Sprint 89: what customers often buy with it, from the business's own orders. */
  together?: { name: string; slug: string; price_cents: number; photo: string | null }[];
  /** 123.5: "You may also like" — the same category first. */
  related?: { name: string; slug: string; price_cents: number; photo: string | null }[];
}
