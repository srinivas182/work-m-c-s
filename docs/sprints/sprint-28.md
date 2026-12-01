# Sprint 28: The home page, the packages and being found

| | |
|---|---|
| **Status** | Approved by WURK (1 Dec 2026), from the mock-ups and the package review the same day |
| **Release** | v1.0.0-rc.3 |
| **Depends on** | Sprint 27 (sign-up with `?industry=&template=&package=&period=`) |
| **Next** | Sprint 29: the 26 industry pages and the template quality pass |

## Why

- **The home page doesn't sell.** It doesn't show who WURK is for, and the hero speaks to salons only.
- **The packages are placeholders.** Seven built modules can't be switched on or off by package, and the website chatbot isn't in any package.
- **Search engines and AI assistants can't find the marketing site properly.** It has no sitemap, and the private areas (Admin, back office, app) aren't marked "noindex".

## Scope

### 28.1 Home page and navigation
- **Warm palette** from the approved mock-up: `#FFFBF5` background, `#1A1433` ink, violet actions.
- **Hero:** "Run your **[industry]** from one app". It rotates through salon, spaza, mechanic, clinic, food and cleaning, each with its own outcome line and a real photo.
  - It respects reduced motion.
  - Pause and next controls are keyboard-accessible.
- **Industries menu:** a mega menu with search across all 26 industries. It sets the `wurk_industry` cookie, which sign-up reads.
- **Pricing section:** the three packages from 28.2, with a monthly/yearly switch, the price per day ("from R10 a day") and the founding price lock.
- **WhatsApp button**, and calls to action that link to `/signup?industry=…&package=…`.
- **Headline test:** two headline versions, with each visit and each sign-up counted per version.

### 28.2 The three packages
All prices include VAT. Yearly = 10 × monthly. 14-day trial. **Unlimited staff and the business's own domain in every package.**

| | Start | Grow (most popular) | Pro |
|---|---|---|---|
| Monthly / yearly | R299 / R2,990 | R699 / R6,990 | R1,499 / R14,990 |
| Website and own domain, bookings, website chatbot, WURK AI | ✓ | ✓ | ✓ |
| Customers (CRM), invoices and quotes, reviews, team, customer portal | ✓ | ✓ | ✓ |
| Online shop and delivery, loyalty, referrals, campaigns and coupons | | ✓ | ✓ |
| Up to 5 branches, staff shifts, reports | | | ✓ |
| AI credits each month | 50 | 200 | 600 |
| Storage | 2 GB | 10 GB | 50 GB |

- **New module switches**, so every built module can be switched per package and per business:
  - `chatbot`, `loyalty`, `reviews`, `invoices`, `shifts`, `customer-portal`, `team`;
  - business routes for these modules check `entitled:<key>`.
- **No business loses anything:**
  - a migration grants the new keys to every existing package version;
  - Admin overrides keep working.
- **Placeholder seed:**
  - renamed Start / Grow / Pro, with the prices above;
  - `staff_limit` 0 means unlimited;
  - `custom_domain` on for every package.
- **Founding price lock:**
  - the first 1,000 businesses keep their package price for 24 months;
  - Admin sets the number and the months.

### 28.3 Footer credit
- **Where:** the marketing site, Admin, the back office, the app and every business website (including sites on the owner's own domain).
- **Default text:** "Developed by Mayura Consultancy Services", linking to https://www.mayuraconsultancy.com.
- **Who can change it:**
  - **Admin can change** the text and the link (Admin → Settings → Platform credit). For example, "Powered by WURK" linking to WURK's website.
  - Owners can't change or remove it: the core layout draws it, not an editable section.
- **Links:** `rel="nofollow"` on business websites (Google's link-scheme guidance); a normal link on WURK's own pages.

### 28.4 Being found by search engines and AI assistants
- **Marketing site:**
  - `sitemap.xml`;
  - `robots.txt` with a sitemap line, allowing search engines and AI crawlers (GPTBot, ClaudeBot, PerplexityBot, Google-Extended and others);
  - `llms.txt`;
  - structured data (JSON-LD): Organization, SoftwareApplication with Offers, FAQPage;
  - server-rendered HTML.
- **Private areas** (Admin, back office, app, sign-in, sign-up steps after the first): the `X-Robots-Tag: noindex, nofollow` header and a robots meta tag.
- **Template previews:** `noindex`. They hold sample content.
- **IndexNow:** search engines that support it are told when a business site or the marketing site publishes. The sitemap's `lastmod` covers Google.
- **Google Search Console code:** owners can paste theirs; Admin can paste WURK's.
- **CI check:** every public page must keep its title, description, canonical and JSON-LD.
- **Go-live checklist:** remove the Cloudflare "noindex" setting on wurkafrica.com when it's no longer a test server.

### 28.5 Website chatbot on by default
- On for every new website; the owner can switch it off.
- Existing behaviour stays the same:
  - visitors' details go into customer records as a contact and a lead;
  - the owner is emailed.
- New in this sprint: the owner also gets a WhatsApp alert.

## Later sprints (approved 1 Dec 2026)

| Sprint | Scope |
|---|---|
| **29** | **The 26 industry pages** (outcome first, real African photos, FAQs written for AI answers). **Template quality pass** on all 78 designs: photos, wording, sections, phone fit. CI check for broken photo links. |
| **30** | **Card details at trial start:** the charge date shown, a reminder 3 days before, and an admin switch. **Trial on all Pro features**, then the chosen package. **Add-on modules** priced by Admin. **Pause plan** (R99). **Yearly bonus:** free .co.za domain and a WURK-built website. **Builder usability test** and fixes. **Chatbot** books appointments, sells from the shop and answers with AI (credits), falling back to ready-made answers. |
| **31** | **Google Business Profile:** create the listing, start verification, sync hours, phone, services and photos, show reviews in WURK, and send AI-drafted replies the owner approves. Needs Google's API approval first. |
| **32** | **AI content:** daily industry pages and blog posts for wurkafrica.com, and unique blog posts and pages for each business (`content` module). |
| **33** | **Social media calendar:** ideas and tone → a monthly calendar → posts, images and reels → published to Facebook and Instagram (then TikTok, LinkedIn and Google). Uses the `social` module. |
| **34** | **WURK Directory:** consumers find, book and buy from WURK businesses (search by service and area, real prices, availability, reviews). Free listing for every business. |
| **35** | **AI receptionist:** a missed call gets a WhatsApp reply that books them in; AI answers WhatsApp 24/7 in local languages. AI voice answering of phone calls through a telecom partner. |
| **36** | **Regular income:** memberships, packages of sessions, DebiCheck debit orders (provider to be chosen), and gift vouchers. |
| **37** | **Paperwork done for them:** snap a receipt and AI files the expense; SARS-ready summaries (VAT, turnover tax, provisional tax); payslips, UIF and leave; CIPC, B-BBEE and POPIA reminders. |
| **38** | **Stock and load-shedding:** barcode scanning with the phone camera, low-stock alerts, reordering from suppliers on WhatsApp; the app works offline and syncs. |
| **39** | **Grow:** funding from WURK records (owner's consent, partner lenders, referral fee to WURK); a weekly AI business coach on WhatsApp; price comparison with nearby businesses. |
| **40** | **Get paid on the spot:** tap-to-pay on an Android phone (partner: Yoco, Adumo or iKhokha), and SnapScan and Zapper QR codes. WURK still takes nothing from sales. |

**Go live:** recommended after Sprint 30, on AWS Cape Town. Sprints 31–40 then reach businesses as updates.

## Verification

| # | Check | How | Result |
|---|---|---|---|
| 1 | Hero rotates through the industries; reduced motion shows one; keyboard controls | e2e and axe, desktop and phone | |
| 2 | Industries menu search sets the cookie that sign-up reads | e2e | |
| 3 | Pricing shows the three packages, the yearly switch and the price per day | Feature and e2e | |
| 4 | New module switches gate their routes; existing packages keep access | `PackagesAndEntitlementsTest` and a migration test | |
| 5 | Unlimited staff when `staff_limit` is 0 | `PackageSeatPolicy` test | |
| 6 | Footer credit on every surface; Admin can edit it; owners can't; nofollow on business sites | Feature tests per surface | |
| 7 | Marketing sitemap, robots and llms.txt; JSON-LD validates | Feature tests | |
| 8 | Private areas send noindex; template previews send noindex | Feature tests | |
| 9 | IndexNow is pinged on publish (queued, faked in tests) | Feature test | |
| 10 | Chatbot on by default for new sites; WhatsApp alert | Feature test | |
| 11 | MySQL, PHPStan, Pint, ESLint, types, i18n, CI green | CI | |
