# Sprint 76 — What Shop Local does for each business (4 Dec 2026)

**Counted (counts only: no visitor, no IP; robots, link previews and prefetches are skipped)**
- **Shown in searches**: each business on a page of Shop Local results.
- **Profile views**: `/b/{handle}` opened.
- **Taps** on each way to reach it, from the profile and the cards: Book, WhatsApp, Call, Website, Directions, Share,
  Save. They're sent with `navigator.sendBeacon` to `POST /b/{handle}/tap` (no session or CSRF; 120 a minute per
  visitor).
- One row per business per day in `directory_stats` (South African days).

**Bookings and orders from Shop Local.** Every link from Shop Local to a business's own website (website, booking page,
its main button) carries `utm_source=shoplocal`. Website analytics (15.2) count those visitors, and visitors referred
by WURK's own site, as **Shop Local**. Bookings and orders they make are credited the same way as other sources
(`SiteAudience::fromSource`).

**Owners**
- Website → Shop Local profile → **What Shop Local did for you**: the last 30 days against the 30 before: shown in
  searches, profile views, customers who reached out, bookings and orders. Also profile views each day, and taps by
  kind.
- **Reports → Shop Local**, and in the owner's weekly or monthly summary email: the same figures, with highlights,
  including how complete their profile is and where to finish it.
