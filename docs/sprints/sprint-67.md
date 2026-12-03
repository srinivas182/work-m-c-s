# Sprint 67 — See everything, sell everything (agreed 3 Dec 2026)

## 67.1 A switch per module
Missed calls, WhatsApp commands, the evening summary, bookings by phone, patient records, memberships, social media,
shipping and AI-written posts each came with another module; each now has its own switch, so a package includes
exactly what the pricing table says. Everything sold so far keeps what it had (migration `split_module_switches`).
Start / Grow / Pro follow the agreed table; referral levels 1 / 3 / 7.

## 67.2 Pricing page
Headline strip (in every package), package cards that list only what's new over the one before, and **Everything in
each package**: 13 groups that open and close (the first open; a closed group shows "All" or "5 of 7" per package),
"Grow+" / "Pro" tags, an ⓘ tip with the business outcome on every row (hover, tap or keyboard), and on phones one
package at a time with a full-width price bar. The ticks come from the packages (Admin → Packages), so the table can't
promise what a package doesn't have.

## 67.3 Menus
`config/navigation.php` groups both back offices: Today · Bookings · Shop · Sell · Customers · Partners · Marketing ·
Website · Money · Team · Reports · Messages · Account for businesses; Overview · Businesses · Products · Directories ·
Revenue · Agents & partners · Marketing site · Messaging & AI · System for HQ. Groups open and close and are
remembered; the group you're in never closes. Yearly bonuses and Support settings got their missing menu items.

## 67.4 Admin → Modules
Every module: what it does, the packages that include it, how many businesses have it, and a switch that turns it off
for every business at once (taken out of entitlements and out of the packages offered for sale; nothing deleted).

## 67.5 Business directory
Admin → Business directory: open or close wurkafrica.com/find (open now); when closed its pages 404, its links and
sitemap entries disappear and owners see "opens soon". **Sample businesses**: 15 invented businesses in different
trades and towns, added once on a new server (and from the admin), each marked "Sample", without phone numbers, with
no structured data and `noindex`; "Remove all samples" before launch. "Find a business" in the website menu, footer
and a search strip on the home page; a "Your directory listing" card on Today; the owner's page shows the real domain.
