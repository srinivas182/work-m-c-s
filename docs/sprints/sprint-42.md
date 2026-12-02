# Sprint 42: Food, shops & hospitality designs

| | |
|---|---|
| **Status** | Under WURK's standing approval (2 Dec 2026: "go industry by industry"); same standard as Sprint 41 |
| **Release** | v1.0.0-rc.13 (`website:install-templates` installs the designs and imports their photos on deploy) |
| **Depends on** | Sprint 41 (design standard, example business in previews) |
| **Next** | Auto, trades & cleaning; health, fitness & education; then the remaining industries; then go live on AWS |

## Why

The restaurant, café, hotel, catering, grocery and shop designs had three or four pages, a handful of sections and only a few photos. A restaurant owner couldn't see a real menu, a guesthouse owner couldn't see their rooms, and a spaza owner couldn't see airtime, delivery or month-end specials — the things their customers actually look for.

## What the market leaders do

| Leader | What works | Where it falls short | What WURK does better |
|---|---|---|---|
| **Wix / Squarespace restaurant & shop templates** | Beautiful photos, menus, online stores | Written for European cafés and boutiques; no airtime, no braai packs, no traditional ceremonies; prices in dollars | Designs written for South African businesses: spaza shops with airtime and electricity, caterers for umembeso and memorials, wholesale for spaza owners, rand prices |
| **Mr D, Uber Eats storefronts** | Ordering and delivery | 25–30% commission; the customer belongs to the platform; no website of your own | The business's own site and ordering, with WhatsApp orders and no commission |
| **Booking.com / Airbnb pages** | Bookings for guesthouses | 15%+ commission; guests can't find you directly | A full guesthouse site with rooms and rates, things to do and enquiries that come straight to the owner |
| **Facebook pages** | Free; where customers already are | Posts disappear; no menu, rooms or price list people can find on Google | Search-ready pages with menus, rooms, specials and opening hours |

## Scope

### 42.1 Twelve designs rebuilt
- **Restaurant:** a full menu with dietary tags, wine & drinks, weekly specials, functions & private dining, about, FAQs and table booking (`/booking`).
- **Café & bakery:** menu, celebration cakes, bread & pastries, office platters, about, FAQs, and order & visit.
- **Hotel / guesthouse:** rooms & rates, breakfast & dining, things to do, small weddings & groups, about, getting here & policies, and check availability.
- **Event catering:** menus, weddings, traditional ceremonies & memorials, parties, about, FAQs and quote.
- **Corporate catering:** menu, daily staff lunches, conferences, quality & food safety, about, FAQs and ordering.
- **Home kitchen:** weekly menu, braai packs, cakes, small parties, about, FAQs and ordering.
- **Fresh produce market:** specials, fresh boxes, our farmers, recipes & storage, trade buyers, FAQs and visit.
- **Wholesale:** deals, for spaza shops, events & schools, delivery, about, FAQs and order.
- **Corner shop:** in stock, airtime & services, delivery, month-end saving, about, FAQs and order.
- **Boutique:** shop, collections, styling, designers, about, FAQs and visit.
- **General store:** specials, what we stock, farm & feed, services, about, FAQs and visit.
- **Gifts & homeware:** shop, gift boxes, corporate gifts, makers, care guide, about, FAQs and contact.

Every design has at least 8 pages, 12–14 home sections, 1,000+ words and 10–12 photos.

### 42.2 Photos
- There are 91 new photos, each checked by eye against what its section shows. None is used twice across the 388 photo places.
- Photos with prominent brand logos were avoided.

### 42.3 Example business: prices, ratings and offers stay in previews
- Menus and room rates show prices only in the preview's example business. An owner's site starts without prices (new `dishes` and `rooms` helpers).
- Ratings and counts (e.g. "4.9★, 1,200+ reviews") are example-only in every upgraded design, including the 12 from Sprint 41. Owners add their own.
- Certificates (halaal, B-BBEE, food safety) appear only in the example; an owner's site lists their own.

### 42.4 Fixes found along the way
- **Booking pages linked to a missing `/contact` page.** The fallback link now points to the contact section on the same page. Twenty designs were affected, including six older ones.
- **A new test checks every internal link in every design.** It fails if a link points to a page the design doesn't have.
- **11 food and shop icons** for "Why choose us": utensils, coffee, flame, cake, wheat, fish, trees, mountain, bag, tag and package.

## Test on the test server

1. Run `scripts/vps update`. The rc.13 release task installs the 12 designs and downloads their photos.
2. Open the marketing site's industry pages for **Restaurants**, **Catering**, **Groceries & spaza** and **Retail**, and preview each design:
   - every section should have a fitting photo;
   - menus and room rates show example prices;
   - the restaurant books tables at `/booking`.
3. Sign up as a restaurant with the **Restaurant** design and check the new site:
   - the menu has no prices until you add them;
   - there's no rating strip, no "Tuesday steak night" banner and no reviews;
   - titles carry your business name.

## Decisions

| | Decision |
|---|---|
| A | Example ratings, counts, certificates, menu prices and room rates are preview-only, like reviews and specials (this sprint) |
| B | The restaurant's table booking moves to `/booking`, matching the beauty designs |
