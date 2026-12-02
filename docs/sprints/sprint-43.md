# Sprint 43: Signature salon designs

|              |                                                                                                                             |
| ------------ | --------------------------------------------------------------------------------------------------------------------------- |
| **Status**   | Built under WURK's direction of 2 Dec 2026: "go sub-category by sub-category, the three salon designs first, each the best" |
| **Release**  | v1.0.0-rc.13: `website:install-templates` installs the designs and imports their photos on deploy                           |
| **Replaces** | Sprint 42 (food, shops & hospitality), which is parked on its branch until salons pass the new gate                         |
| **Next**     | The next sub-category, held to the same gate                                                                                |

## Why

WURK reviewed the Sprint 41 salon designs on the test server and judged them boxy and template-like, not something owners would recommend. Two separate problems were found:

1. **No photos on previews or live sites.** This was a security-policy bug, fixed in PR #311: the policy didn't allow WURK's own file address from `app.` or from business subdomains.
2. **The design itself.** The pages were built from centred blocks, near-black bands, zebra backgrounds, left-pinned sections and inconsistent photos.

## The gate (now in `docs/templates/quality-bar.md`, section 0)

Every design must pass the gate before it ships, judged as the sub-category's owner and **on looks alone**. It must beat three groups: the leading businesses' own sites, the top paid themes (ThemeForest, CodeCanyon, TemplateMonster), and the best free Wix and WordPress themes. It must be phone first. Every design must also be unique in layout, section order, hero, colour, type and photography.

## What the market does, and where it falls short (looks only)

| Reference                                                                             | What works                                                        | Where it falls short                                                                                            | What these designs do                                                 |
| ------------------------------------------------------------------------------------- | ----------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------- |
| Leading salons (Hershesons, Raoul, Album, Townhouse)                                  | Warm neutrals, one deep brand colour, big photography, calm space | One-off custom builds no small salon can afford                                                                 | The same 60-30-10 colour, editorial type and photography, as a design |
| Paid salon themes (Vamtam Beauty, ThemeMove Hair Salon, Coiffeur, Neo Salon, MaBelle) | Several demos, image-heavy, before/after, price tables            | Every demo shares one structure; designed on desktop and squeezed onto phones; zebra bands, icon boxes, sliders | Three different compositions, phone first, no template tells          |
| Free Wix and WordPress salon themes                                                   | Clean and quick                                                   | Generic stock, lorem ipsum, same layout as thousands of other sites                                             | Custom-looking brand sites                                            |

## Scope

### 43.1 The Signature library (shared blocks, new looks)

- **Hero:** two new layouts. _Editorial_ is a full-screen photo with the menu over it, a kicker, huge type and a facts bar. _Arch_ is a "salon mirror": a tall arched photo with a round photo overlapping it.
- **New blocks:**
  - **Statement:** one large sentence about the business.
  - **Moving ribbon.**
  - **Service cards:** photo cards with a "from" price, swipeable on phones.
- **New looks on existing blocks:**

  | Block          | New looks                                                                                                 |
  | -------------- | --------------------------------------------------------------------------------------------------------- |
  | Prices         | Menu card beside a portrait; two clean columns                                                            |
  | Photo & text   | Two overlapping photos                                                                                    |
  | Why choose us  | Numbered                                                                                                  |
  | Gallery        | Editorial grid; Instagram strip. Both open full screen (keyboard-friendly), in previews and on live sites |
  | Team           | Tall portraits                                                                                            |
  | Testimonials   | One large quote; a brand-colour quote band                                                                |
  | FAQ            | Heading beside the questions                                                                              |
  | Opening hours  | "Visit us" with a photo and address                                                                       |
  | Call to action | Full-width photo band; photo card                                                                         |
  | Footer         | Wordmark; light columns; centred. Each footer carries visit, contact and hours                            |
  | Header         | Lies over the full-screen photo; a "Book" button stays at the bottom of phone screens                     |

- **Fonts:** Bodoni Moda + Jost (_Couture_) and Cormorant + Manrope (_Atelier_) added. Figures are always lining, never old-style.
- **The Luxury look** is now warm ivory and sand, lightly tinted by the brand, instead of near-black bands. Signature designs use one calm background; only a few sections take a second tone, chosen on purpose.

### 43.2 The three salon designs, each unique

- **Hair & braids, "Maison Amara":**
  - **Look:** soft luxury, Cormorant and Lato, cocoa and gold.
  - **Home page:** editorial hero, statement, service cards, menu card, story, numbered reasons, portfolio, stylist portraits, large quote, voucher card, Instagram strip, split FAQ, "Visit us", photo band and wordmark footer.
- **Nails, lashes & grooming, "Atelier Nineteen":**
  - **Look:** clean modern, DM Sans, charcoal and rose.
  - **Home page:** arched hero, studio cards, before and after, two-column prices, studio story, artist cards, review cards, split FAQ, photo card and columns footer.
- **Makeup & bridal, "Nala Bridal Artistry":**
  - **Look:** bold modern, Archivo, black and champagne.
  - **Home page:** collage hero, ribbon, lookbook, numbered services, packages, brand quote band, artist, timeline, before and after, Instagram strip, FAQ, photo band and centred footer.
- **Photos:** 51 new or replaced, checked by eye, with no repeats across the library.
- **Example-only content:** prices, ratings, reviews, team, addresses, Instagram handles and before-and-after pairs appear only in previews. An owner's site starts without them.

### 43.3 Each design stands on its own ground

- Every look has its own background trio, tinted by the site's accent colour, or its main colour when there's no accent:
  - **Luxury:** warm ivory and sand.
  - **Modern minimal:** a soft white with a pale wash of the accent.
  - **Bold:** bone and stone.
- The backgrounds follow the owner's colours when they change them, and text keeps AA contrast.
- **On the three salons:** braids is ivory and sand, nails is blush-white and pale rose, bridal is bone and stone.
- A new test fails if two designs in a category share the same style, colours and type, so they'd stand on the same ground.

### 43.4 Fixes found along the way

- Package inclusions were saved as lists, which the Packages block didn't read, so every Sprint 41 package card showed none. The block now reads both forms, and the generator writes text.
- A team of three now fills three columns instead of leaving a gap.

## Test on the test server

1. Run `scripts/vps update`. The rc.13 release task installs the three designs and downloads their photos.
2. On `wurkafrica.com/salons` and at sign-up, preview **Hair & braids salon**, **Nails, lashes & barbers** and **Makeup & bridal beauty**:
   - Check every section has its photo.
   - Check the three designs look nothing alike.
   - On a phone, check the "Book" button stays at the bottom while you scroll, service cards swipe, and gallery photos open full screen.
3. Sign up as a braids salon with the braids design and check the owner's site:
   - no example prices, reviews, stylists or address;
   - the business's name in titles and the footer;
   - the "Book" button on phones.

## Decisions

|     | Decision                                                                                                        |
| --- | --------------------------------------------------------------------------------------------------------------- |
| A   | Owner's first-impression gate: looks first, judged against leaders and paid themes (WURK, 2 Dec 2026)           |
| B   | Every design unique in layout and look; three per sub-category; sub-category by sub-category (WURK, 2 Dec 2026) |
| C   | One finish per salon: braids soft luxury, nails & grooming clean modern, bridal bold modern (WURK's choice)     |
| D   | The Luxury look becomes warm ivory and sand for every design that uses it                                       |
