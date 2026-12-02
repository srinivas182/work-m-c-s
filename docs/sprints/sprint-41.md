# Sprint 41: Designs that look like the owner's own business (beauty & wellness first)

| | |
|---|---|
| **Status** | Approved by WURK (2 Dec 2026: "go industry by industry … each template should have many relevant pages, sufficient content … relevant images to sections"; beauty & wellness first, with an example business in previews) |
| **Release** | v1.0.0-rc.12 (`website:install-templates` runs on deploy and imports the new photos) |
| **Depends on** | Sprint 18 (templates), Sprint 20 (demo photos), Sprint 29.2 (photo replacements) |
| **Next** | The same standard for food, shops & hospitality; then auto, trades & cleaning; health, fitness & education; the rest |

## Why

Owners judged the designs by their previews and found them generic: default menus, three or four boxes a page, grey placeholders and photos that didn't match the section. A braider, a barber or a spa owner should open a design and think "this is what I do, and it will get me bookings".

## What the market leaders do

| Leader | What works | Where it falls short | What WURK does better |
|---|---|---|---|
| **Wix, Squarespace** | Polished, photo-led templates; many pages | Generic ("Your Title Here", lorem-style copy); stock photos of a different market; the owner rewrites everything | Each design is written for one trade in South Africa, with real services, prices in rand, FAQs customers actually ask and photos picked for each section |
| **Fresha, Booksy, Setmore pages** | Booking is front and centre | One booking page, not a website; nothing for search or for the questions customers ask before booking | Full sites (8–10 pages) with booking built in, guides that answer customers' questions (fade care, which massage, opening a salon) and a page per main service |
| **Local web designers** | Personal, local copy | R5,000+ and weeks; the owner can't edit it | Ready on sign-up, edited by the owner, updated with the platform |

## Scope

### 41.1 Twelve beauty & wellness designs rebuilt
- Hair & braids, nails/lashes/barbers, makeup & bridal; classic, street-style and mobile barbers; day spa, mobile massage, wellness practitioner; beauty supply store, skin care brand, salon wholesale.
- Every design has 8–10 pages and a home page of 12–14 sections, with 1,000–2,300 words that the owner can keep. Each design adds a page that answers customers' questions: braids and locs, fade care, "Before your visit", "Which massage?", self-care at home, skin guide, wig care, and opening a salon.
- Every photo place (10–12 per design) has a photo chosen for that section: 82 new Pexels photos, each checked by eye against what the section says. No photo is used twice.
- Booking is on a `booking` page (`/booking`), because `/book` is the booking API on business sites.

### 41.2 An example business, in previews only
- Each design carries a `sample`: a believable business (for example Glow Braids Studio in Soweto) with prices, reviews, a team, contact details and a current special. It is shown only in previews (marketing, sign-up and admin).
- It is **never copied into an owner's site**. The site gets "Ask us" prices, no reviews (owners add real ones), and no special until the owner writes one.
- The example's name in page text is stored as `{{business}}`. It becomes the owner's name when the site is built, and the example's name in previews.
- Search titles never name the example's town. They read "Braids, natural hair and colour — {{business}}".
- `TemplateDefinition` validates the sample. Each section it changes must exist ("page:block"), and the result must still be a valid page.
- A promotion banner with no offer is hidden on the live site; in the editor it is shown as a prompt.

### 41.3 Section icons for each trade
- "Why choose us" sections gain 18 trade icons: scissors, gem, camera, gift, message, wallet, droplets, leaf, flower, hand, eye, palette, smile, award, home, car, truck and phone.
- The icons are inline SVG markup (Lucide's shapes, ISC licence) rather than 18 Lucide modules, to keep the download small.
- The generator rejects an unknown icon name, where before it silently fell back to sparkles.

### 41.4 The design standard, tested
- `DesignStandardTest` checks every upgraded design for:
  - at least 8 pages;
  - at least 10 home sections;
  - at least 1,000 words;
  - at least 10 photos, all chosen;
  - an example business;
  - no filler text ("lorem", "add your", "placeholder"…);
  - no `book` page.
- It also tests that the example business shows in previews, never reaches an owner's site, and is refused when invalid.
- Each trade group joins the list as it is done.

### 41.5 Data budget
- The two template preview pages (`Preview`, `TemplatePreview`) render a whole business website with every block type, like the editor. They now have their own heavy-page budget of 40 KB.
- They no longer count as the back office's "first load", which drops from 223.9 KB to 215.9 KB. The 225 KB ceiling is unchanged.

## How it's built

- Designs are generated by `scripts/templates/beauty_a.py`–`beauty_d.py` with `lib.py`. Run `python3 beauty_X.py` from `scripts/templates`.
- The generator writes:
  - the design JSON;
  - the photo-place descriptions in `photos/slots.json`;
  - the stand-ins.
- `photos/photos.json` lists the chosen Pexels photos. `website:install-templates` installs changed designs and imports photos it doesn't have yet, skipping those already there.

## Test on the test server

1. Run `scripts/vps update`. The release task installs the 12 designs and downloads their photos. If photos still show as plain colours, run `scripts/vps artisan website:import-template-photos modules/Website/templates/photos/photos.json` and look for the problems it lists.
2. Go to the marketing site, then **Industries → Beauty / Barbers / Spa**, and open each design's preview. Check that:
   - every section has a fitting photo;
   - prices, reviews and the special are filled in;
   - pages such as **Fade care guide**, **Which massage?** and **Opening a salon** are there (footer).
3. Sign up as a braider and choose **Hair & braids salon**. On the new site:
   - prices say "Ask us";
   - there are no reviews and no special banner;
   - titles carry your business name;
   - the booking page is `/booking`.

## Decisions

| | Decision |
|---|---|
| A | First group: beauty & wellness (WURK, 2 Dec 2026) |
| B | Previews show an example business; owners' sites never get its prices, reviews, specials or name (WURK, 2 Dec 2026) |
| C | Template previews get their own heavy-page data budget, like the editor (this sprint; the ceiling stays 225 KB) |
