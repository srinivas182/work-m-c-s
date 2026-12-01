# Sprint 30b: Packages that bend with the business

| | |
|---|---|
| **Status** | Approved by WURK (1 Dec 2026: package extras — pause plan, add-ons, yearly bonus; closed businesses' data; builder usability) |
| **Release** | v1.0.0-rc.5 (with Sprint 30) |
| **Depends on** | Sprint 28 (packages, switchable modules), Sprint 30 (trials, cancel), Sprint 3/15 (renewals, saved cards, debit orders), Sprint 18 (data export) |
| **Next** | Sprint 31: Google Business Profile |

## Why

Small South African businesses are seasonal (December rush, January slump, school holidays, renovations). Today an owner in a slow month has one choice: cancel and lose their website. An owner who needs just the shop has to jump from R299 to R699. And a closed business's data has no clear end date.

## What the market leaders do

| Leader | What works | Where it falls short | What WURK does better |
|---|---|---|---|
| **Shopify** ("Pause and build", ~$9/mo) | Keeps the store for a fraction of the price | Checkout is switched off, so the shop earns nothing; only for some plans | **R99 a month**; the website **and chat** stay on, and every new enquiry still lands in the customer list |
| **Squarespace, Wix** | Yearly discounts | No pause; add-ons are third-party apps with their own bills in dollars | One feature added to any package from **R69 a month**, on the same invoice, in rand |
| **Booksy, Fresha** | Add-ons (marketing boosts, SMS packs) | Per-staff fees; add-ons priced per staff member | Add-ons priced per business; staff always unlimited |
| **Spotify, Netflix** | Simple cancel | Data gone or unclear when you leave | Data kept **30 days** (Admin sets it), download any time, an email a week before, start again where you left off |
| **Wix, Squarespace editors** | Undo, autosave, versions | No "is my site ready?" check; owners publish with "Lorem ipsum" and R0 prices | **Before you publish**: writing tips still in place, no contact details, prices not set, photos without descriptions, sample photos — advice, never a block |

## Scope

### 30b.1 Pause instead of closing (Admin switch and price)
- **Billing → Pause my business** for 1, 2 or 3 months (monthly packages that are paid up; not trials, yearly or pay-as-you-go).
- Starts when the paid month ends, so nothing paid is lost. Paused months cost **R99** (Admin sets it); no monthly credits.
- While paused: the website, chat and customer list stay on; everything else rests. A banner on every page says until when, with **Resume now**.
- Resume early: the package is charged again straight away. Call off a pause that hasn't started.

### 30b.2 Add one feature (Admin sets prices)
- **Billing → Add one feature**: shop R139, loyalty cards R69, marketing campaigns R99, referrals R69, more branches R199, staff shifts R99 a month (VAT included; Admin can change or stop selling each).
- Paid for the rest of the current period on the saved card (or checkout); free during a trial and included in the first payment; renews with the package on one invoice ("…, with Shop").
- Remove: on until the end of the period paid for. The price is kept for the business, like a package's.
- Admin prices are whole rand including VAT and must come to exactly that amount once VAT is added (R79 and R149 can't at 15%; Admin suggests the nearest that can).

### 30b.3 Yearly bonus (as approved in the Sprint 28 roadmap)
- Every yearly payment earns, on top of 2 months free, **a free .co.za domain for the year and a website built by WURK**. The owner chooses the name on Billing (and whether WURK builds the site); WURK's staff see the requests in **Admin → Yearly bonuses**, register and connect the domain, build the site and mark it delivered. (Registering domains automatically needs a registrar partner — a later step.)
- Admin can also add bonus AI credits per yearly payment (none by default); they don't lapse at month end.
- Billing suggests it to monthly owners; the Pricing page says it.

### 30b.4 Closed businesses' data (as approved: removed automatically after the 30-day download window)
- Kept **30 days** after closing (Admin: 30–3,650 days). Billing shows the date and **Download all your data**; "Your data" stays open even when closed or unpaid (POPIA).
- An email **a week before**: download it or start again.
- After the date the business and its data are removed for good, automatically (Admin can switch this off); never on the same run as the warning. What the law requires (invoices, health records) is kept as the terms say.

### 30b.5 Builder: "Before you publish"
- The publish dialog lists what's worth fixing (writing tips from the design, no way to reach you) and ideas (items without a price, photos without descriptions, sample photos), each with the sections they're in. Publishing is never blocked.

### 30b.6 Pricing page and terms
- Pricing: "Bends with your business" — no contract, pause, add one feature, pay yearly (2 months free, free .co.za domain, website built by WURK).
- Terms section 4: pause, add-ons, the 30-day data window. Privacy: kept 30 days after closing, then deleted automatically.

## Verification

| # | Check | How | Result |
|---|---|---|---|
| 1 | Pause from the end of the paid month at R99; only website, chat, customers while paused; full price after | `PackageExtrasTest` | Pass |
| 2 | Resume early charges the package now; a pause not started can be called off; trials, yearly and over 3 months refused | `PackageExtrasTest` | Pass |
| 3 | Add-on mid-month charges the rest of the month, renews with the package, removal ends at period end | `PackageExtrasTest` | Pass |
| 4 | Add-on during a trial is free and part of the first payment; never one the package has | `PackageExtrasTest` | Pass |
| 5 | Yearly payment earns the domain-and-website bonus once per period; owner claims; staff deliver; optional credits | `PackageExtrasTest` | Pass |
| 6 | Closed: kept 30 days, warned once a week before, removed after (not when switched off); data download open | `PackageExtrasTest` | Pass |
| 7 | Admin sets extras in rand incl. VAT; unreachable prices refused with suggestions | `PackageExtrasTest` | Pass |
| 8 | Before-you-publish finds tips, contact, prices, descriptions, sample photos; leaves finished pages alone | `checks.test.ts` | Pass |
| 9 | CI green | CI | |
