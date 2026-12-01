# Sprint 39: Funding, a weekly coach and prices near you

| | |
|---|---|
| **Status** | Approved by WURK (1 Dec 2026: "funding from WURK records (consent, partner lenders, referral fee); weekly AI business coach on WhatsApp; price comparison with nearby businesses") |
| **Release** | v1.0.0-rc.9 |
| **Depends on** | Sprint 15.1 (reports and takings), Sprint 21.6 (WhatsApp from WURK's number to verified owners), Sprint 34 (WURK Directory with published prices) |
| **Next** | Sprint 40: tap-to-pay and QR payments |

## Why

South African small businesses are turned away by banks for lack of records, get little help reading their own numbers, and price by guesswork. WURK already holds their takings, bookings, customers, reviews and published prices, so it can turn those into money, advice and a price check.

## What the market leaders do

| Leader | What works | Where it falls short | What WURK does better |
|---|---|---|---|
| **Lulalend, Retail Capital, Yoco Capital** | Fast funding from sales data | Each sees only its own channel; offers only one product; the business can't compare | One page with several lenders WURK has checked; the business sees which it qualifies for before asking; **figures go only with consent, to one lender**, and can be withdrawn (the lender is told to delete) |
| **Shopify Capital, Square Loans** | Offers from platform data | Platform takes part of each sale to repay; US-only | WURK never takes a cut of sales and isn't the lender (no credit risk, no NCR exposure); it earns a referral fee from the lender |
| **QuickBooks/Xero insights, Shopify reports** | Dashboards | Owners must read them and work out what to do | **Three things to do this week**, in plain words, on WhatsApp on Monday morning, built from last week's reports and prices; feedback ("Was this useful?") |
| **Fresha, Booksy, Google** | Show competitors' prices publicly | No private benchmark; manual research | **Prices near you**: the business's price against the range similar businesses publish, in its town (or nationally when too few), only as a range and only when at least 3 others offer it |

## Scope

### 39.1 Funding (Money → Funding)
- **Your business in figures**: months on WURK, the last 6 months' takings (after refunds), the monthly average, the trend, and reviews. This is exactly what a lender would see.
- **Lenders**: WURK's partners with their kind, NCR number, the most they lend, and **whether the business qualifies** (minimum months and average takings), with the reason when it doesn't.
- **Ask**: the amount, what it's for, and a consent box naming that lender and what goes to it. The request is emailed to that lender only, with a reference. One open request per lender.
- **Withdraw**: the lender gets an email asking it to delete the details (POPIA). WURK keeps the record of what was shared and when.
- **Admin → Funding partners**: add or edit partners (minimums, maximum, **referral fee %**, email, shown or hidden); record what each lender reports (in touch, approved, paid out with the amount, or declined). The owner gets a push at each step. The fee is calculated on what was paid out, and the totals funded and earned are shown.

### 39.2 Weekly coach (Reports → Weekly coach)
- **Monday from 07:00** in the business's time zone: WURK AI gets last week against the week before (takings and every report section the package has, plus prices outside the usual range nearby) and returns **three things to do**. Each is one sentence that starts with a verb and names the WURK feature to use.
- The tips are sent to **active owners' verified mobiles** from WURK's number (template `wurk_weekly_coach`, charged in credits), and kept on the page with earlier weeks. "Was this useful?" records the owner's answer.
- On or off, WhatsApp on or off. **Coach me now** writes this week's tips if they don't exist yet (limited to 3 tries an hour). If WURK AI is down, the coach tries again the next hour.
- A new AI task, **coach**, in Admin → WURK AI.

### 39.3 Prices near you (Reports → Prices near you)
- Each of the business's priced services against similar businesses **of the same trade**. Services match when their names share most of their words: "Ladies cut and blow" ≈ "Cut & blow-dry, ladies", but "Gents cut" ≠ "Gents haircut". Each business counts once. "From" prices aren't compared.
- **In your town**, or **across South Africa** when the town has fewer than 3. Shown as low–middle–high (quartiles) with a marker for the business's own price and "Lower than most", "In the usual range" or "Higher than most".

### Also fixed
- Push notifications for **reviews, social posts, missed calls, memberships, tax deadlines and low stock** (Sprints 31–38) were never delivered, because those kinds weren't registered. They are now, and each person can switch them on or off in their notification settings.

## Verification

| # | Check | How | Result |
|---|---|---|---|
| 1 | Figures (months, average, trend, 6 months); partners that fit and why not | `GrowthTest` | Pass |
| 2 | No consent → nothing sent; not qualified refused; email to that lender only with the figures; one open request; withdraw emails "delete" | `GrowthTest` | Pass |
| 3 | Admin: funded needs the amount; fee 3% of R75 000 = R2 250; owner pushed; partner fee % saved as basis points | `GrowthTest` | Pass |
| 4 | Coach Monday 07:00 once a week, from last week's figures, WhatsApp template to the owner's verified number, kept on the page; feedback | `GrowthTest` | Pass |
| 5 | Coach off, before 07:00, WhatsApp off; WURK AI down → next hour | `GrowthTest` | Pass |
| 6 | Prices: town quartiles; national fallback with ≥3; "from" prices and too few not compared; word matching | `GrowthTest` | Pass |
| 7 | CI green | CI | |
