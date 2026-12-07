# Sprint 89 — Birthdays and upsells

Goal: two more ways WURK finds money for the owner. One is a birthday treat to customers who want one; the other is suggesting what customers usually buy together.

## Birthdays

- **Collected with consent:** the online booking form has an optional **Birthday** (day and month — never the year) with **"Send me a birthday treat and the odd special offer."** Ticking it is the customer agreeing to hear from the business, and it's recorded as such ("Birthday treat (booking form)"). It is never ticked for them.
- **On the customer's record:** Customers → a customer shows and edits the birthday (only real days; 29 February is allowed).
- **Campaign audience "Birthdays in the next 7 days":**
  - only customers who agreed to marketing;
  - across New Year;
  - 29 February birthdays are celebrated on 28 February in other years;
  - offered once the business has customers with birthdays.
- **Money-finder "N customers have a birthday this week"**, valued at their usual spend × 0.4, with **Send a birthday treat**: a 15% coupon for 30 days and an SMS draft to that audience, shown before anything is sent.

## Upsells

- **Often bought together:** worked out from the business's own paid orders of the last year. A pair counts when it's in at least two of the same orders and in at least a fifth of the orders with the first product.
- **Product pages** show **"Often bought together"** (up to three products, with photo, name and price, linked). Pages are re-rendered weekly (Monday 03:40, `website:render-products`) as well as on every product change.
- **Money-finder "N customers bought X but not Y":** the pair with the most customers who bought the first in the last 120 days and never the second. It is valued at the partner's price × 0.15, with **Suggest it**: an SMS draft to the new audience "Bought one of your best pairs, not yet the other".

## How it's built

- **Crm:**
  - Migration: `contacts.birth_month` and `birth_day`.
  - `ContactBook::setBirthday()`.
  - `Birthdays` (`upcoming`, `window`, `valid`, `any`).
  - `BirthdayFinder`, and the `birthdays` audience.
- **Bookings:** `PublicBookingController` takes `birth_day`, `birth_month` and `birthday_treat`; the booking form island has `birthdayRow()`.
- **Shop:** `Growth\BoughtTogether` (pairs cached 6 hours; `forPage`, `bestUpsell`, `finding`); `ShopCatalog::pages()` adds `together`; the `upsell` finder and audience.
- **Website:** the `ProductDetail` block shows "Often bought together"; the weekly `website:render-products` command.

## Tests

- `modules/Growth/tests/Feature/BirthdaysAndUpsellsTest.php`: contact birthday rules, upcoming birthdays (consent, New Year, 29 Feb), audience and finder, pairs from paid orders only, product page partners, the upsell finder, and nothing without enough orders.
- `PublicBookingTest`: a birthday from the booking form, with and without the treat; an unreal day is ignored.
- e2e: booking, tables, keyboard, contacts, shop and checkout specs. `getByLabel('Day')` is now exact, because "Birthday" also contains "day".
