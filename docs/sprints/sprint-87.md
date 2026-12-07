# Sprint 87 — Money-finders

Goal: WURK points at money the business is leaving on the table, says carefully what it could be worth, and goes after it with one tap.

## What owners get

**"Money waiting for you — about R…" on Today** shows the most valuable findings first (up to five). Each has one button: Ask WURK with the words already in, or the screen that does it.

| Finding                       | How it's found                                                                                              | Valued at                                          | One tap                                                                                      |
| ----------------------------- | ----------------------------------------------------------------------------------------------------------- | -------------------------------------------------- | -------------------------------------------------------------------------------------------- |
| Free time tomorrow            | The team's booking hours not yet booked (shown at 2 hours or more)                                          | Free hours × the business's own price per hour × ¼ | **Fill tomorrow** — a special on the website, and an SMS draft to recent customers           |
| Regulars due back             | Two or more visits this year, their usual gap passed by a week, seen in the last six months, nothing booked | Their usual spend × ⅓                              | **Remind them** — an SMS draft to the new campaign audience "Due back for their usual visit" |
| Customers not seen in 60 days | Customers who agreed to hear from the business (at least 5)                                                 | Count × average spend × 1 in 10                    | **Win them back** — a 10% coupon for two weeks and an SMS draft with it (one plan)           |
| No-shows without deposits     | At least two no-shows in 30 days on services that take no deposit                                           | What those bookings were worth                     | **Ask for deposits** (Bookings → Settings)                                                   |
| Unanswered quotes             | Sent three days ago or more, still valid                                                                    | Their total                                        | **Follow up** (Who owes me)                                                                  |
| Overdue invoices              | Past their due date                                                                                         | Their total                                        | **Send reminders**                                                                           |

Other places it shows up:

- **The morning brief's "One thing to do today"** goes after the most valuable finding Ask WURK can act on, unless today is quiet; then it suggests today's special.
- **Ask WURK: "Where can I find more money this week?"** lists every finding with its estimate and what to say.

Estimates are deliberately careful: the owner should find more money than WURK said, never less. Nothing is sent without the owner seeing it first — Ask WURK drafts, previews and asks before anything goes out.

Not in this sprint:

- **Birthdays** need customers' birthdays, which WURK doesn't collect yet.
- **Upsells** need order history per product. Both come later.
- **Review requests** already go out on their own after each visit (Sprint 25.3).

## How it's built

- **Platform contract `MoneyFinders`** (`MoneyFindersRegistry`): each module registers findings, checks its own permission and package, and the registry sorts them by value.
- **Finders:**
  - Bookings `BookingsFinders`: gaps, due back, no-shows, plus the `due_back` audience via `AudienceSegments`.
  - Crm `WinBackFinder`.
  - Money `QuotesFinder`: quotes, overdue.
- **Growth:**
  - `DailyBrief::findersSection()` (Today section `money_finders`, order 9);
  - `bestFinding()` feeds `nextStep()`;
  - Ask WURK read tool `money_finders` (permission `growth.coach`).

## Tests

- `modules/Growth/tests/Feature/MoneyFindersTest.php`: every finder and its value, the due-back audience, win-back valuation, Today's card and the brief's choice, staff don't see it, nothing to find.
- The Growth, Identity, Campaigns, Crm and Money module suites pass.
