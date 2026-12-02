# Sprint 44: Signature barbershops, spas and beauty supplies

|             |                                                                                                                        |
| ----------- | ---------------------------------------------------------------------------------------------------------------------- |
| **Status**  | Built under WURK's direction of 2 Dec 2026: "continue one sub-category after another — screenshot, verdict, move next" |
| **Release** | v1.0.0-rc.14: `website:install-templates` installs the nine designs and imports their photos on deploy                 |
| **Gate**    | `docs/templates/quality-bar.md` §0, the owner's first impression on looks alone, plus rule 6 (every design unique)     |
| **Next**    | The next sub-category, held to the same gate                                                                           |

## What the market does, and where it falls short (looks only)

| Sub-category    | Leaders and paid themes looked at                                                       | Where they fall short                                                                             | What these designs do                                                                         |
| --------------- | --------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------- |
| Barbershops     | Heritage barbers (Murdock, Pall Mall), ThemeForest barber themes, Wix barber templates  | Black-and-gold clichés; one desktop layout per theme; phones get squeezed sliders                 | Three different moods: heritage poster and price board, dark studio, mobile-first van barber  |
| Spas & wellness | Resort spas (Six Senses, One&Only), Vamtam and Qode spa themes, Wix spa templates       | Beige sameness; stock candles; booking buried                                                     | Editorial calm, warm mobile massage, a candle-lit dark practice — booking one tap away        |
| Beauty supplies | Aesop, Glossier, Rhode; Sally Beauty, Ulta; CosmoProf, Salon Services; Shopify Prestige | Brand sites are one-off builds; retail themes are cluttered grids; wholesale sites look like ERPs | An apothecary brand, a colour-block retailer and a trade catalogue — all with product shelves |

## Scope

### 44.1 Shared library additions

- **Hero layouts:**
  - _Poster_: words above a wide framed photo.
  - _Bleed_: words beside a photo that runs to the edge.
  - _Diptych_: two photos side by side, words over them.
  - _Panel_: words on a block of the brand colour beside a photo.
  - _Ledger_: words and a framed photo, the business's numbers set large beneath.
- **Price board:** a shop's painted price board on the brand colour (ServicesPrices `board`).
- **Products (ProductGrid):**
  - _Shelf_: tall photos on a brand-tinted plate, swipeable on phones, with a "shop all" link.
  - _Feature_: one large product beside four.
  - Sale and sold-out tags.
- **Dark look:** a fourth style, charcoal with a breath of the accent; every text and button pair stays readable.
- **Fonts:** _Apothecary_ (Newsreader & Instrument Sans) and _Market_ (Bricolage Grotesque & Figtree), self-hosted with size-matched fallbacks.
- **Phones:**
  - Where the booking button is docked at the bottom of the screen, the header no longer repeats it, so long business names keep their room.
  - Swipe rows keep the first card off the screen edge and can never widen the page.

### 44.2 Barbershops

- **Gentlemen's Chair (classic):** forest and brass, Playfair, luxury ground, poster hero, price board, wordmark footer.
- **Fade Lab (studio):** the Dark look, teal and cyan, Archivo, editorial hero, columns footer.
- **Cuts On The Move (mobile):** green and amber, Space Grotesk, split hero, centred footer.

### 44.3 Spas & wellness

- **Serenity Day Spa:** sage and clay, Fraunces, luxury ground, editorial hero, menu card with photo, arched inner heroes, columns footer.
- **Restore Mobile Massage:** terracotta and honey, Nunito, collage hero, two-column prices, centred footer.
- **Mindful Body Wellness:** the Dark look, sage greens, Cormorant & Manrope, bleed hero, wordmark footer.

### 44.4 Beauty supplies

- **Marula & Co. (skin care brand):** olive ink on a pale marula ground, Apothecary, square corners, diptych hero, ingredient ribbon, bestseller shelf, founder's promise, shop by concern, overlapping ingredient story, Instagram strip, poster inner heroes, wordmark footer.
- **Crown Beauty Supplies (store):** aubergine and coral, Market, round corners, panel hero, range ribbon, range cards, bestseller shelf, braiding-hair wall, click & collect, brand-colour review band, trade card, "Visit us", columns footer.
- **ProSalon Wholesale (salon wholesale):** ink and steel blue, Plus Jakarta & Inter, ledger hero with its numbers, range cards, trade deals (feature layout), fit-outs, trade accounts, six reasons, large quote, fit-out gallery, centred footer.
- **Photos:** 34 new or replaced for supplies (no shop signs or brand names in view), 371 rows in the library, no repeats.

## Test on the test server

1. Run `scripts/vps update`. The rc.14 release task installs the nine designs and downloads their photos.
2. Preview each design on desktop and on a phone:
   - Every section has its photo, and no two designs in a sub-category look alike.
   - On a phone, the booking or shop button stays at the bottom, the header shows the name and menu only, and product and service rows swipe without the page moving sideways.
3. Sign up as a skin care brand with Marula & Co. and check the owner's site: no example products, reviews or address; the shelves show the owner's own products once added in Shop → Products.

## Decisions

|     | Decision                                                                     |
| --- | ---------------------------------------------------------------------------- |
| A   | Product-led trades get Signature product shelves, not a generic grid         |
| B   | Two new font pairings so no two beauty designs share a whole look            |
| C   | With the phone dock on, the header button is shown from tablet width up only |
