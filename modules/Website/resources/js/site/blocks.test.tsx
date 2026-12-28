import { renderToString } from 'react-dom/server';
import { describe, expect, it } from 'vitest';
import { internationalDigits } from './blocks/Contact';
import { gallerySpan } from './blocks/Gallery';
import { BLOCKS } from './registry';
import { SiteRenderer, upgradeBlock } from './SiteRenderer';
import type { Branding, ContentDocument, ReviewsSummary } from './types';

const branding: Branding = {
  primary: '#9D174D',
  secondary: null,
  font_pairing: 'classic',
  corners: 'soft',
  logo: null,
  favicon: null,
};
const site = {
  businessName: 'Glow Salon',
  editing: false,
  menus: {
    header: [{ label: 'Prices', href: '#prices' }],
    footer: [{ label: 'Privacy', href: '/privacy' }],
  },
};
const render = (blocks: ContentDocument['blocks'], editing = false) =>
  renderToString(
    <SiteRenderer
      document={{ schema: 1, blocks }}
      branding={branding}
      site={{ ...site, editing }}
    />,
  );

describe('block library', () => {
  it('has 39 blocks whose types and versions the server accepts', () => {
    expect(Object.keys(BLOCKS)).toHaveLength(40); // + Instant estimate (143), Savings calculator (134a), Statement, Moving ribbon, Service cards (43), Latest posts (32), Reviews (25.3b), Book online (8.2), Products (10.1), Form (12.3), Numbers, How it works, Logos, Map and directions, Video (20.2), Property listings (20.4d)
    for (const [type, def] of Object.entries(BLOCKS)) {
      expect(type).toMatch(/^[A-Z][A-Za-z0-9]{1,40}$/);
      expect(def.type).toBe(type);
      expect(def.version).toBeGreaterThanOrEqual(1);
    }
  });

  it('renders every block on the server with its defaults, in the editor and live', () => {
    for (const def of Object.values(BLOCKS)) {
      const block = { id: def.type.toLowerCase(), type: def.type, version: def.version, props: {} };
      expect(() => render([block], true)).not.toThrow();
      expect(() => render([block], false)).not.toThrow();
    }
  });

  it('keeps a promotion banner with no offer written off the live site, but shows it in the editor (Sprint 41)', () => {
    const banner = {
      id: 'promo',
      type: 'PromotionBanner',
      version: 1,
      props: {
        text: '',
        linkLabel: 'Book now',
        linkHref: '/booking',
        tone: 'brand',
        starts: '',
        ends: '',
      },
    };
    expect(render([banner], false)).not.toContain('aria-label="Promotion"');
    expect(render([banner], true)).toContain('aria-label="Promotion"');
    const offer = { ...banner, props: { ...banner.props, text: 'Tuesday special' } };
    expect(render([offer], false)).toContain('Tuesday special');
  });

  it('upgrades a hero saved by version 1 (single photo) to version 2 (photo list)', () => {
    const props = upgradeBlock({
      id: 'h',
      type: 'Hero',
      version: 1,
      props: { layout: 'split', heading: 'Old', image: '/a.jpg', imageAlt: 'The salon' },
    });
    expect(props).toMatchObject({
      heading: 'Old',
      images: [{ src: '/a.jpg', alt: 'The salon' }],
      autoplay: false,
    });
    expect(props).not.toHaveProperty('image');
    expect(
      render([
        {
          id: 'h',
          type: 'Hero',
          version: 1,
          props: { layout: 'split', heading: 'Old', image: '/a.jpg', imageAlt: 'The salon' },
        },
      ]),
    ).toContain('alt="The salon"');
  });

  it('skips unknown blocks and blocks saved by a newer release instead of breaking the page', () => {
    const html = render([
      { id: 'x', type: 'Mystery', version: 1, props: {} },
      { id: 'y', type: 'Text', version: 99, props: { text: 'From the future' } },
      { id: 'z', type: 'Text', version: 1, props: { text: 'Still here' } },
    ]);
    expect(html).toContain('Still here');
    expect(html).not.toContain('From the future');
  });

  it('never auto-advances a slideshow on the server and only loads the first photo eagerly', () => {
    const html = render([
      {
        id: 's',
        type: 'Hero',
        version: 2,
        props: {
          layout: 'slideshow',
          autoplay: true,
          images: [
            { src: '/1.jpg', alt: 'One' },
            { src: '/2.jpg', alt: 'Two' },
          ],
        },
      },
    ]);
    expect(html).toContain('aria-roledescription="carousel"');
    expect(html).not.toContain('Pause slideshow');
    expect(html.match(/loading="eager"/g)).toHaveLength(1);
    expect(html.match(/loading="lazy"/g)).toHaveLength(1);
  });

  it('shows photo prompts only in the editor', () => {
    const block = { id: 'g', type: 'Gallery', version: 1, props: {} };
    expect(render([block], true)).toContain('Add up to 12 photos');
    expect(render([block], false)).toBe(render([], false));
  });

  it('builds call and WhatsApp numbers for South Africa', () => {
    expect(internationalDigits('082 123 4567')).toBe('27821234567');
    expect(internationalDigits('+27 82 123 4567')).toBe('27821234567');
  });

  it('puts the header and footer outside <main>, with a skip link', () => {
    const html = render([
      { id: 'f', type: 'Footer', version: 1, props: {} },
      { id: 't', type: 'Text', version: 1, props: { text: 'Body' } },
      { id: 'h', type: 'Header', version: 1, props: {} },
    ]);
    expect(html.indexOf('<header')).toBeLessThan(html.indexOf('<main'));
    expect(html.indexOf('</main>')).toBeLessThan(html.indexOf('<footer'));
    expect(html).toContain('Skip to content');
  });

  it('scopes each site’s theme to its own root', () => {
    const html = render([]);
    expect(html).toMatch(/class="wurk-site" data-style="minimal" data-motion="" style="--s-bg:/);
  });
});

describe('main heading', () => {
  const page = (types: string[]) =>
    renderToString(
      <SiteRenderer
        document={{
          schema: 1,
          blocks: types.map((type, i) => ({
            id: `b${i}`,
            type,
            version: BLOCKS[type]!.version,
            props: { heading: `${type} heading` },
          })),
        }}
        branding={branding}
        site={site}
      />,
    );
  const count = (html: string) => (html.match(/<h1[\s>]/g) ?? []).length;

  it('gives every page exactly one main heading', () => {
    expect(count(page(['Header', 'Hero', 'Text', 'Footer']))).toBe(1); // the Hero's
    const noHero = page(['Header', 'PromotionBanner', 'ServicesPrices', 'Text', 'Footer']);
    expect(count(noHero)).toBe(1); // the first section's, not the banner's
    expect(noHero).toMatch(/<h1[^>]*>ServicesPrices heading<\/h1>/);
  });
});

describe('gallery grid', () => {
  /** Cells used, given the spans at a column count; must fill whole rows. */
  const cells = (n: number, cols: 2 | 4) =>
    Array.from({ length: n }, (_, i) => {
      const cls = gallerySpan(i, n).split(' ');
      const col =
        cols === 4
          ? Number(
              cls.find((c) => c.startsWith('sm:col-span-'))?.slice(12) ??
                (cls.includes('col-span-2') && i === 0 ? 2 : 1),
            )
          : cls.includes('col-span-2')
            ? 2
            : 1;
      const row = i === 0 || (cols === 4 && cls.includes('sm:row-span-2')) ? 2 : 1;
      return col * row;
    }).reduce((a, b) => a + b, 0);

  it('never leaves a gap, on phones or desktop, for 2 to 9 photos', () => {
    for (let n = 2; n <= 9; n++) {
      expect(cells(n, 2) % 2, `${n} photos on a phone`).toBe(0);
      expect(cells(n, 4) % 4, `${n} photos on desktop`).toBe(0);
    }
  });
});

describe('colour contrast guards', () => {
  const sources = import.meta.glob('./blocks/*.tsx', {
    eager: true,
    query: '?raw',
    import: 'default',
  }) as Record<string, string>;
  // Fading text undoes the palette engine's contrast guarantee. Allowed: decorative marks,
  // disabled controls (WCAG-exempt) and editor-only states.
  const ALLOWED = [
    'Testimonials.tsx:opacity-25',
    'Reviews.tsx:opacity-25', // empty stars: decorative, the rating is in the label
    'QuoteForm.tsx:disabled:opacity-60',
    'Packages.tsx:opacity-60',
  ];

  it('never fades text (including on hover) outside the allowed cases', () => {
    const found = Object.entries(sources).flatMap(([file, src]) =>
      (src.match(/(?:[a-z]+:)?opacity-\d+/g) ?? []).map(
        (o) => `${file.replace('./blocks/', '')}:${o}`,
      ),
    );
    expect(found.filter((f) => !ALLOWED.includes(f))).toEqual([]);
  });

  it('uses the guaranteed pair on brand backgrounds: brand on on-brand, never brand-text', () => {
    const bad = Object.entries(sources).flatMap(([file, src]) =>
      (src.match(/className="[^"]*"/g) ?? [])
        .filter(
          (c) =>
            /bg-\[var\(--s-(?:on-)?brand\)\]/.test(c) && c.includes('text-[var(--s-brand-text)]'),
        )
        .map((c) => `${file}: ${c.slice(0, 80)}`),
    );
    expect(bad).toEqual([]);
  });
});

describe('empty sections', () => {
  const doc = {
    schema: 1,
    blocks: [
      {
        id: 'r',
        type: 'Testimonials',
        version: BLOCKS.Testimonials!.version,
        props: { heading: 'Reviews', items: [] },
      },
      {
        id: 't',
        type: 'Text',
        version: BLOCKS.Text!.version,
        props: { heading: 'About us', text: 'Hello' },
      },
    ],
  };
  const html = (editing: boolean) =>
    renderToString(
      <SiteRenderer document={doc as never} branding={branding} site={{ ...site, editing }} />,
    );

  it('are hidden on the live site, with the main heading going to the first section shown', () => {
    expect(html(false)).not.toContain('Reviews');
    expect(html(false)).toMatch(/<h1[^>]*>About us<\/h1>/);
  });

  it('show a prompt in the editor', () => {
    expect(html(true)).toContain('Add a testimonial from a real customer.');
  });
});

describe('general form', () => {
  it('asks the business’s own questions, marks optional ones, and sends its purpose', () => {
    const html = render([
      {
        id: 'form-1',
        type: 'Form',
        version: 1,
        props: {
          ...BLOCKS.Form!.defaults,
          purpose: 'waiting_list',
          questions: [
            {
              label: 'Which class?',
              type: 'choice',
              choices: 'Saturday yoga, Sunday pilates',
              required: 'yes',
            },
            { label: 'Start date', type: 'date', choices: '', required: 'no' },
          ],
        },
      },
    ]);
    expect(html).toContain('Which class?');
    expect(html).toContain('Saturday yoga');
    expect(html).toContain('Start date<span');
    expect(html).toContain('(optional)');
    expect(html).toContain('name="form" value="waiting_list"');
    expect(html).toContain('name="answers[0][q]" value="Which class?"');
    expect(html).not.toMatch(/name="message"[^>]*required/);
  });
});

describe('sections added in Sprint 20.2', () => {
  const block = (type: string, props: Record<string, unknown>) => ({
    id: type.toLowerCase(),
    type,
    version: 1,
    props,
  });

  it('shows numbers as a description list, and steps in order', () => {
    const html = render([
      block('Stats', {
        heading: 'In numbers',
        items: [
          { value: '12', label: 'years open' },
          { value: '4.9', label: 'average rating' },
        ],
        note: '',
      }),
      block('Steps', {
        heading: 'How it works',
        intro: '',
        items: [
          { title: 'Book', text: 'Choose a time.' },
          { title: 'Arrive', text: 'We start on time.' },
        ],
      }),
    ]);
    expect(html).toContain('<dt class="sr-only">years open</dt>');
    expect(html).toMatch(/<ol[^>]*>.*01.*Book.*02.*Arrive/s);
  });

  it('opens the map apps people use, and loads no map until asked', () => {
    const html = render([
      block('Directions', {
        heading: 'Find us',
        address: '12 Vilakazi St\nOrlando West, Soweto',
        landmark: 'Opposite the Shell garage.',
        showMap: true,
      }),
    ]);
    expect(html).toContain(
      'https://www.google.com/maps/search/?api=1&amp;query=12%20Vilakazi%20St%20Orlando%20West%2C%20Soweto',
    );
    expect(html).toContain('https://waze.com/ul?q=12%20Vilakazi%20St%20Orlando%20West%2C%20Soweto');
    expect(html).toContain('data-island="map"');
    expect(html).not.toContain('<iframe');
    expect(
      render([
        block('Directions', {
          heading: 'Find us',
          address: '1 Main Rd',
          landmark: '',
          showMap: false,
        }),
      ]),
    ).not.toContain('data-island');
  });

  it('shows logos with their names for screen readers, and nothing until one is added', () => {
    expect(
      render([
        block('Logos', {
          heading: 'We stock',
          items: [{ image: '/a.png', name: 'Dark and Lovely' }],
        }),
      ]),
    ).toContain('alt="Dark and Lovely"');
    expect(
      render([block('Logos', { heading: 'We stock', items: [{ image: '', name: 'x' }] })]),
    ).not.toContain('We stock'); // empty: hidden live
  });

  it('lists properties with the facts buyers compare, status and rent per month (20.4d)', () => {
    const listing = {
      title: '3-bedroom house with a garden',
      photo: '',
      photoAlt: '',
      deal: 'rent',
      price: 1250000,
      area: 'Midrand',
      beds: '3',
      baths: '2',
      parking: '2',
      size: '180',
      status: 'under-offer',
      detailsHref: '/viewing',
    };
    const html = render([block('Listings', { heading: 'To let', listings: [listing] })]);
    expect(html).toContain('R12');
    expect(html).toContain(' / month');
    expect(html).toContain('Under offer');
    expect(html).toContain('180 m²');
    expect(html).toContain('<span class="sr-only"> bedrooms</span>');
    expect(html).toContain('href="/viewing"');
    expect(
      render([
        block('Listings', {
          listings: [{ ...listing, price: 0, deal: 'sale', status: 'available' }],
        }),
      ]),
    ).toContain('Price on request');
    expect(render([block('Listings', { heading: 'To let', listings: [] })])).not.toContain(
      'To let',
    ); // empty: hidden live
  });
});

describe('reviews (25.3)', () => {
  const reviews = {
    count: 3,
    average: 3.7,
    reviews: [
      {
        name: 'Sipho D.',
        rating: 2,
        comment: 'Waited 40 minutes.',
        reply: 'Sorry — we’ve added a stylist.',
        date: '2027-05-03',
      },
      {
        name: 'Thandi M.',
        rating: 5,
        comment: 'Beautiful braids!',
        reply: null,
        date: '2027-05-01',
      },
    ],
  };
  const page = (
    s: Partial<typeof site> & { reviews?: ReviewsSummary | null },
    blocks: ContentDocument['blocks'],
  ) =>
    renderToString(
      <SiteRenderer
        document={{ schema: 1, blocks }}
        branding={branding}
        site={{ ...site, editing: false, ...s }}
      />,
    );
  const reviewsBlock = {
    id: 'r',
    type: 'Reviews',
    version: BLOCKS.Reviews!.version,
    props: { heading: 'Reviews', intro: '', limit: 'up-to-6' },
  };

  it('shows the average from every review and the shown ones in date order, with the owner’s replies', () => {
    const html = page({ reviews }, [reviewsBlock]);
    expect(html).toContain('3.7<!-- --> out of 5');
    expect(html).toContain('from <!-- -->3<!-- --> <!-- -->reviews');
    expect(html.indexOf('Sipho D.')).toBeLessThan(html.indexOf('Thandi M.')); // as given: newest first, not by stars
    expect(html).toContain(
      'Reply from <!-- -->Glow Salon<!-- -->: </span>Sorry — we’ve added a stylist.',
    );
  });

  it('is hidden live with no reviews, and shows samples only in previews', () => {
    expect(
      page({ reviews: { count: 0, average: null, reviews: [] } }, [reviewsBlock]),
    ).not.toContain('Reviews');
    expect(page({ reviews: null }, [reviewsBlock])).not.toContain('Reviews');
    expect(page({}, [reviewsBlock])).toContain('Every review is shown — not only the best.');
  });

  it('shows testimonials only once the owner confirms they’re real (older sections keep showing)', () => {
    const t = (real?: string) => ({
      id: 't',
      type: 'Testimonials',
      version: real ? BLOCKS.Testimonials!.version : 1, // no value: saved by version 1
      props: {
        heading: 'Kind words',
        items: [{ quote: 'Lovely', name: 'Ayanda', detail: '', rating: 5 }],
        moreLabel: '',
        moreHref: '',
        ...(real ? { real } : {}),
      },
    });
    expect(page({}, [t('not-yet')])).not.toContain('Lovely');
    expect(page({ editing: true }, [t('not-yet')])).toContain(
      'Hidden on your website until you confirm',
    );
    expect(page({}, [t('yes')])).toContain('Lovely');
    expect(page({}, [t()])).toContain('Lovely');
  });
});

describe('verified badge (25.4)', () => {
  const footer = { id: 'f', type: 'Footer', version: BLOCKS.Footer!.version, props: { text: '' } };
  const live = (
    badge: {
      verified: boolean;
      registered: boolean;
      checked_on: string | null;
      url: string;
    } | null,
  ) =>
    renderToString(
      <SiteRenderer
        document={{ schema: 1, blocks: [footer] }}
        branding={branding}
        site={{ ...site, editing: false, badge }}
      />,
    );

  it('shows “Verified by WURK” in the footer, linked to what was checked, only when verified', () => {
    const url = 'https://wurk.test/verified/glow-salon';
    expect(live({ verified: true, registered: false, checked_on: '2027-05-03', url })).toContain(
      `href="${url}"`,
    );
    expect(live({ verified: true, registered: true, checked_on: '2027-05-03', url })).toContain(
      'Verified by WURK · Registered business',
    );
    expect(live({ verified: false, registered: false, checked_on: null, url })).not.toContain(
      'Verified by WURK',
    );
    expect(live(null)).not.toContain('Verified by WURK');
  });
});

describe('shop page (116.1, 117.1)', () => {
  const product = (name: string, categories: string[]) => ({
    id: name,
    name,
    slug: name.toLowerCase().replace(/\s/g, '-'),
    category: categories[0] ?? null,
    categories,
    price_cents: 25000,
    varies: false,
    compare_at_cents: null,
    photo: null,
    in_stock: true,
  });
  const products = [
    product('Summer dress', ['Dresses', 'Women']),
    product('Golf shirt', ['Shirts', 'Men']),
    ...Array.from({ length: 13 }, (_, i) => product(`Sock ${i}`, ['Socks', 'Men'])),
  ];
  const shop = (props: Record<string, unknown>) =>
    renderToString(
      <SiteRenderer
        document={{
          schema: 1,
          blocks: [
            {
              id: 'g',
              type: 'ProductGrid',
              version: 1,
              props: { ...BLOCKS.ProductGrid!.defaults, ...props },
            },
          ],
        }}
        branding={branding}
        site={{ ...site, products }}
      />,
    );

  it('shows every product with “All of them”, and its categories as filters, main categories first', () => {
    const html = shop({ limit: 'all' });
    expect(html.match(/data-cats=/g)).toHaveLength(15);
    expect(html).toContain('data-island="product-filter"');
    const filters = [...html.matchAll(/data-filter="([^"]*)"/g)].map((m) => m[1]);
    expect(filters).toEqual(['', 'Women', 'Dresses', 'Men', 'Shirts', 'Socks']);
  });

  it('finds a sub-category’s products by its main category, and keeps short grids as they were', () => {
    expect(shop({ limit: 'up-to-12', category: 'Women' })).toContain('Summer dress');
    expect(shop({ limit: 'up-to-12', category: 'Women' })).not.toContain('Golf shirt');
    expect(shop({ limit: 'up-to-6' })).not.toContain('data-island="product-filter"');
  });
});
