# Sprint 65 — Front-end feedback from testing (3 Dec 2026)

| # | Feedback | What changed |
|---|----------|--------------|
| 1 | The home page says 26 industries but shows 6 cards | Every industry is its own card (photo from its first design, group, name, what it covers). Six show first; **See all 26 industries** opens the rest. Filters by group above the cards. All 26 are in the page's HTML for search engines. On phones the cards are compact rows and the filters scroll sideways. |
| 1a | The cards don't open anything | Each card opens that industry's page (e.g. /salons) and remembers the industry for sign-up. |
| 2 | "Start free" shows a blank page before sign-up appears | The app's pages show WURK's mark the instant the page arrives, until the page has drawn (pure CSS: `#app:empty ~ .wurk-boot`; server-rendered pages never show it). The marketing site connects to app.<root> early (`preconnect`). |
| 3 | Choose your look | Working — no change (owner's note). |
| 4 | "Choose a package" shows no packages and "Create my business" stays off | Packages come from Admin → Packages; none were on sale. Admin → Packages now offers **Add the standard packages** (Start R299, Grow R699, Pro R1,499 a month incl. VAT, 14-day trial) while nothing is on sale, and warns that sign-up can't finish. Sign-up says plainly that packages are being set up instead of an empty list, and no longer tells a new owner they've "already had a free trial" when the real reason is a package without one. |
| 5 | The Industries menu: one column long, another half empty | Six groups of four or five, in two level rows of three: Beauty & wellness · Shops & suppliers · Hospitality & events · Car & home services · Professional practices · Schools & community. Wider panel, so every hint fits on one line. |

**Shared:** `StandardPackages` (Plans) is now the one definition of Start/Grow/Pro, used by the admin button and `packages:seed-placeholders`.

**Recommendation:** on a live server, open Admin → Packages once after install and press *Add the standard packages* (or create your own) — sign-up can't finish until a package is on sale.
