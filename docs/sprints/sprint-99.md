# Sprint 99 — Back office polish: menu, Ask WURK, search, own domains

- **Menu order:** **Dashboard** (the back office's front page) first, then **Today**, **Website**, **Bookings**, Shop, Sell, Customers, Partners, Marketing, Money, Team, Reports, Messages, Account.
- **Every group starts closed**, so the whole menu fits on screen. The group you're in is always open, and groups you open stay open (remembered in this browser). Dashboard is a plain link.
- **Ask WURK:**
  - **Floating button**, bottom right, on every back-office screen: "Ask WURK" on laptops, just the icon on phones, sitting above the phone's bottom menu. It opens the same panel as the header button.
  - **Tidier panel:** "Try asking" suggestions are one per line and wrap, with no sideways scrolling. The monthly allowance has its own line above the buttons.
- **Search in the top bar now works** (⌘K / Ctrl+K):
  - **Screens:** type "leads" and the Leads screen comes up. Only screens this person can open are shown.
  - **Customers:** by name, email or number. A branch manager sees only their branches' customers.
  - **WURK HQ:** screens, and businesses by name or web address.
  - Arrow keys move through the results and Enter opens one. Results load the first time search opens, so they don't add to the first page load.
  - Each module registers its own results with `Platform\Contracts\GlobalSearch`, so more can be added over time: orders, invoices, bookings.
- **Owners' own domains switch on in Admin → Providers → Owners' own domains**: Cloudflare for SaaS API token and Zone ID, with Test and a "How to get these keys" guide (DNS names, fallback origin, token permissions). Saved there, it takes the place of the server's `CLOUDFLARE_*` settings.
- **How it's built:**
  - `config/navigation.php` (with a Dashboard group) and `AppShell` (groups closed by default, one-item groups shown as a link).
  - `AskWurk.tsx` and `AskWurkPanel.tsx`.
  - `GlobalSearch` contract and registry, `GlobalSearchController`, routes `tenant.search` and `admin.search`, and the `search` shared prop.
  - `CustomDomainSettings`, driver `domains.cloudflare`, and `ConnectionCheck`.
  - Tests: `GlobalSearchTest`, `ProviderGuidesTest`, `AdminBackOfficeTest`, and e2e (keyboard, ai, admin).
