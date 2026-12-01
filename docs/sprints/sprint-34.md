# Sprint 34: The WURK Directory

| | |
|---|---|
| **Status** | Approved by WURK (1 Dec 2026: "consumers find, book and buy from WURK businesses — search by service and area, real prices, availability, reviews; free listing for every business") |
| **Release** | v1.0.0-rc.6 |
| **Depends on** | Sprint 28–29 (marketing site, industry pages, sitemap), Sprint 25.3 (reviews), Sprint 8 (online booking), Sprint 4 (published websites) |
| **Next** | Sprint 35: AI receptionist (missed calls, WhatsApp 24/7, voice) |

## Why

A business's own website is found by people who already know its name. People who don't — "braids in Soweto", "plumber Durban North" — need one place that lists every WURK business with real prices and a way to book. Every listing also links back to the business's own site, which helps it rank.

## What the market leaders do

| Leader | What works | Where it falls short | What WURK does better |
|---|---|---|---|
| **Google Maps** | Everyone uses it | No prices or booking for most small businesses; fake reviews | Real prices from the business's own site; **Book online** and **WhatsApp** buttons on every card |
| **Fresha, Booksy marketplace** | Booking-first | Beauty only; Fresha charges a **new-client fee** on marketplace bookings; paid boosts | Every trade; **free**, no commission, **nobody pays to rank** |
| **Snupit, Cylex, Yellow Pages** | Broad categories | Pay for leads or placement; stale listings | Kept in step with the business's website every night and when the owner saves |
| **SweepSouth, Uber Eats** | Strong demand | One trade; take a cut of every job | The customer goes to the business, and so does the money |

## Scope

### 34.1 Every business listed, free
- Every live business with a published website is listed (owners can leave any time). The listing repeats only what its website publishes: name, what it does, services and prices, phone and WhatsApp, its own reviews, and the area (read from its address; the owner can set it).
- Kept up to date nightly and when the owner opens or saves **Website → Directory listing**, which also says what's missing to make the listing stronger.

### 34.2 Find
- **wurk.co.za/find**: what (words, a trade) and where (suburb or town). Results: photo, trade, area, ★ rating, "from R…", **Book online**, **WhatsApp**, **Website**.
- One ranking for everyone: matching words, then reviews and rating, then how complete the listing is. No paid placement exists.
- **Town pages** — "Salons in Cape Town" at `/find/salons/cape-town` — only while they have businesses; in the sitemap.

### 34.3 A page per business
- **wurk.co.za/b/{name}**: what it does, its services and prices ("as published on the business's own website"), how to book or reach it; LocalBusiness and AggregateRating structured data (its own WURK reviews); in the sitemap.

## Verification

| # | Check | How | Result |
|---|---|---|---|
| 1 | Area read from addresses | `DirectoryTest` | Pass |
| 2 | Listed from published websites only; trade, area, services, website address | `DirectoryTest` | Pass |
| 3 | Search by words, trade and town; ranking by reviews; wildcards escaped | `DirectoryTest` | Pass |
| 4 | Find page, town pages (404 when empty), business page with LocalBusiness data; sitemap | `DirectoryTest` | Pass |
| 5 | Owner's area kept; leaving removes the listing at once | `DirectoryTest` | Pass |
| 6 | CI green | CI | |
