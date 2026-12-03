# Sprint 66 — After a free trial that isn't paid for (approved 3 Dec 2026)

**The owner's decision:** a paused website must make the owner feel the loss and pay — it must never become a free
contact page. So the paused page shows only the business's name and logo and "temporarily unavailable": no phone,
WhatsApp, email, address, hours, photos, prices, bookings or shop. And never a word about payment, because the
visitors are the owner's customers.

## Timeline (`Billing\Support\TrialTimeline`)

| When | Owner | Website |
|---|---|---|
| Trial −3 days | Email (as before) + WhatsApp/SMS; a countdown bar on every back-office page until the end | Live |
| Last day | Email + WhatsApp/SMS: "ends today" | Live |
| Trial end | Back office opens only Billing: when the website pauses and when the business closes | Live (7-day grace) |
| End + 7 days | Email + WhatsApp/SMS: "your website is paused — customers can't book, order or find your number" | **Paused page** (HTTP 503, Retry-After, never cached) |
| While paused | Billing shows how many people visited since it paused and couldn't book or find the number | Paused page (visits still counted) |
| End + 30 days | Business closes (`Catalog::closeUnpaidTrial`, from today); email + WhatsApp/SMS with the date the data is kept until | Paused page |
| Closed + keep days | `billing:closed-data` (existing): warned a week before, then removed; the web address is free again | Gone |

Paying at any point switches everything back on at once, exactly as it was (the pause check is cached for a minute and
forgotten the moment a payment lands). A business that cards pays for at the end is never paused. Dunning suspensions
and closed businesses get the paused page too (the old `ServiceStatus` contract was never used by the website).

## Leaders compared

- **Wix / Squarespace:** an expired site shows a platform page with nothing of the business — strong pressure, but the
  visitor lands on the platform's brand. WURK keeps the business's name and logo, so it's clearly their site, paused.
- **Shopify:** a paused store shows a password page ("opening soon"); the owner is emailed. WURK adds WhatsApp, the
  countdown bar and "N people visited and couldn't book" — loss the owner can count.
- **Search:** 503 + Retry-After keeps rankings through a short pause; the day-7 message tells the owner the risk grows.

## Setup on a live server

- WhatsApp notices need the template **`wurk_billing_notice`** (body: `{{1}}`) approved on WURK's number
  (Admin → Providers → WhatsApp). Until then the phone message goes as an SMS.
- Card payments (Paystack) must be connected, or owners can't pay on day 15.

## Files

`Billing`: TrialTimeline, TrialNotices, TrialNoticeMail (+ view), `billing_trial_notices` table, TrialsCommand,
RequirePayment (countdown), BillingController + Billing page (website state, corrected wording), DunningServiceStatus.
`Plans`: `Catalog::closeUnpaidTrial`. `Website`: paused page (`public/holding.blade.php`), PublicSiteController,
`SiteAudience` contract (visitors while paused). Tests: `AfterTrialTest`.
