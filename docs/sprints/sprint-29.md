# Sprint 29: A page for every industry, and designs that look the part

| | |
|---|---|
| **Status** | Approved by WURK (1 Dec 2026, roadmap in Sprint 28: "continue each sprint one after other") |
| **Release** | v1.0.0-rc.4 |
| **Depends on** | Sprint 28 (home page, Industries menu, sitemap, structured data), Sprint 27 (sign-up prefill `?industry=&template=`) |
| **Next** | Sprint 30: card at trial start, billing extras, builder usability, chatbot polish |

## Why

- The Industries menu and the home page point owners at sign-up directly. An owner who wants to know "what does this do for **my** salon / workshop / crèche?" has nowhere to read it.
- Search engines and AI assistants answer "best booking app for a salon in South Africa" from pages that are **about that question**. WURK has none.
- 23 of the 215 design photos either no longer load (3) or show people and places that don't look like WURK's market (20). A new owner's first impression is their design.

## What the market leaders do

| Leader | What works | Where it falls short | What WURK does better |
|---|---|---|---|
| **Square** (square.com/za isn't live; US "for restaurants", "for retail", "for beauty") | One page per vertical, outcome first, the vertical's own photos and proof | Square isn't sold in most of Africa; pages sell card machines, not the whole business | Every page sells the whole app for that trade, in rand, with the trade's three designs to try |
| **Shopify** (industries) | Strong storytelling per vertical | Online shops only; dollars; apps for bookings cost extra | Bookings, shop, WhatsApp and customers on every page |
| **Fresha / Booksy** | Deep pages for salons, barbers, spas | One family of trades; per-staff fees (Booksy R89 a staff member) | 26 trades; unlimited staff |
| **Wix** (templates by industry) | Lets you open a template from the page | Template gallery, not a business case; no pricing per trade | The page shows what the owner gets, the designs **with their own business name**, and the price |
| **HubSpot / Zoho** | FAQ sections and comparison tables that AI answers quote | Generic B2B language | Answer-first FAQs in owners' words, with South African facts (rand, POPIA, WhatsApp, load-shedding) |

Weaknesses common to all: pages are written for search engines first and owners second; none shows the owner their own site; none is written for WhatsApp-first, cash-and-card, data-light businesses.

## Scope

### 29.1 26 industry pages — `/{industry}` on the marketing site, e.g. `wurk.co.za/salons`
Each page, in this order:
1. **Hero:** "WURK for [trade]" eyebrow, an outcome headline ("Fill every chair without answering the phone all day"), one line on what's included, **Start free for [trade]** (sign-up with `industry=` set and the cookie remembered) and **See the designs**. The photo is the trade's first design's photo.
2. **Three problems** owners in that trade tell us about, each with how WURK solves it.
3. **What you get** for that trade (6 features, chosen per trade: deposits for salons, quotes for trades, class timetables for gyms, menus for restaurants, patient records for practices…).
4. **Your website, ready today:** the trade's 3 designs with their photo and colour; **Preview** opens the real design; **Use this design** goes to sign-up with the design chosen.
5. **Price:** "From R299 a month, VAT included. Unlimited staff." with a link to pricing.
6. **Questions** (4 per trade), answer first — also FAQPage structured data.
7. **Other trades like yours** (the same group) and the final call to action.

Plus: breadcrumb and Service structured data, canonical, in the sitemap with the trade's pages, and in llms.txt. Friendly short addresses (`/salons`, `/spaza-shops`, `/mechanics`…); the Industries menu, home page chips and footer link to the pages instead of straight to sign-up.

### 29.2 Template quality pass
- **Broken photos replaced:** bakery hero and cakes, nails & lashes studio.
- **Photos that didn't look like WURK's market replaced** with photos of African businesses and people: braids salon hero and story, bridal make-up hero, home cleaning hero, dental hero, restaurant kitchen, barber studio, early learning play, high-school lab, gym class, physio hero and rehab, panel & auto-electrical workshop, tyre fitment hero, law firm hero, advisory meeting, agency studio, consultant workshop, rentals hero, tailoring hero, commercial cleaning hero.
- **A check that runs in CI:** `scripts/check-template-photos` loads every photo link and fails the build when one is gone, so a broken photo never reaches a new owner again.
- **On every server:** the next release re-imports changed photos (`website:install-templates`, safe to run again).

## Out of scope
Rewriting every design's sample wording (reviewed per trade in Sprint 32 with the AI content module, so it's kept fresh); new design layouts.

## Verification

| # | Check | How | Result |
|---|---|---|---|
| 1 | 26 pages answer, each with its own title, outcome, problems, features, 4 questions | `IndustryPagesTest` | Pass |
| 2 | FAQPage, Service and BreadcrumbList structured data; canonical | `IndustryPagesTest` | Pass |
| 3 | Pages in the sitemap and llms.txt | `IndustryPagesTest` | Pass |
| 4 | Designs shown with preview and "use this design" links to sign-up | `IndustryPagesTest` | Pass |
| 5 | Unknown addresses are 404; old `?industry=` links still work | `IndustryPagesTest` | Pass |
| 6 | Menu, home and footer link to the pages | e2e `marketing.spec.ts` | Pass |
| 7 | Accessible on desktop and phone | e2e axe | Pass |
| 8 | Every template photo loads | `scripts/check-template-photos` in CI | Pass (215 photos, all unique, all load) |
| 9 | CI green | CI | See PR #303 |
