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

## What the market leaders do

| Leader | What works | Where it falls short for WURK's owners | What WURK does better |
|---|---|---|---|
| **Shopify** (home page) | One promise, one button, a free trial; pricing a click away | Online shops only; prices in US dollars that move with the rand; apps cost extra | One app for the whole business, prices in rand with VAT included, no app store bills |
| **Wix** | "What kind of site?" up front; templates by industry | Website only; tiered prices that hide the useful features; no bookings-to-WhatsApp loop | Industry first everywhere (menu, hero, sign-up); WhatsApp built in |
| **Square** | The hero changes with the business type | Not available in most of Africa | Six South African trades in the hero, real local photos |
| **Booksy, Fresha** | Booking-first, clear per-industry pages | One industry; **Booksy charges R89 a month for each extra staff member** | Unlimited staff on every package; 26 industries |
| **HubSpot, Zoho** (pricing) | "Most popular" anchor, monthly/yearly switch | Per-seat pricing; prices shown before VAT in rand regions | VAT-inclusive prices, the price per day, a founding offer |
| **All of them** (findability) | Sitemaps, structured data | Their customers' sites often block AI crawlers, or have no llms.txt; private app pages leak into search | Every business site and the marketing site welcome AI answer engines; private areas say noindex; search engines are told the moment something is published |

Sources: [Booksy South Africa pricing](https://biz.booksy.com/en-za/pricing), [Shopify pricing in South Africa (Folio3)](https://ecommerce.folio3.com/blog/shopify-pricing-south-africa), [Google: spam policies](https://developers.google.com/search/docs/essentials/spam-policies), [IndexNow](https://www.indexnow.org/documentation).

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
  - `chatbot`, `loyalty`, `reviews`, `money` (invoices, expenses and cash-up), `shifts`, `customer-portal`, `reports`;
  - business routes for these modules check `entitled:<key>`, their menu entries hide, and their background work (loyalty stamps, review requests, the chat on the website) stops.
  - **Team stays in every package** (an owner always manages their staff), and **reports are in every package** (owners always see their numbers); Admin can still switch reports per business.
  - POPIA data requests always stay available.
- **No business loses anything:**
  - a migration grants the new keys to every existing package version;
  - Admin overrides keep working.
- **Placeholder seed:**
  - renamed Start / Grow / Pro, with the prices above;
  - `staff_limit` 0 means unlimited;
  - `custom_domain` on for every package.
- **Founding offer:**
  - the first 1,000 businesses keep their package price while they stay on their package;
  - already true for every subscriber (package versions are grandfathered), so no billing change; the site shows the places left;
  - Admin sets the number (0 hides it).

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
- **Fixed while building:** a leftover `public/robots.txt` was served by the web server for **every** address, so business sites' own robots.txt (with their sitemap) never reached search engines. Removed; each address now answers for itself.
- The help centre gets its own robots.txt and sitemap (published articles).

### 28.6 Default terms and privacy notice (added 1 Dec 2026)
- `/legal/terms` and `/legal/privacy` replace "being finalised" with version 1.0: trial, packages and prices, cancelling, your data (WURK as operator under POPIA), fair use, WURK AI, responsibility, ECT Act section 43 details; the privacy notice covers roles, what and why, sharing (incl. AI providers outside South Africa, section 72), retention, rights, the Information Regulator, breaches and children.
- The company's name, address and registration number come from Admin → Billing settings; nothing sample is shown.
- **To review:** WURK's legal advisers should review both before launch.

### 28.5 Website chatbot on by default
- On for every new website; the owner can switch it off.
- Existing behaviour stays the same:
  - visitors' details go into customer records as a contact and a lead;
  - the owner is emailed.
- New in this sprint: the phones of the people who answer chats get a push notification straight away (free). The owner's evening WhatsApp summary already lists chats waiting; a separate WhatsApp per chat would cost credits and needs a Meta-approved template.
- Found while building: the website chat's AI receptionist (Sprint 19) already books appointments and takes orders, so Sprint 30's chatbot item is smaller.

## Later sprints (approved 1 Dec 2026)

| Sprint | Scope |
|---|---|
| **29** | **The 26 industry pages** (outcome first, real African photos, FAQs written for AI answers). **Template quality pass** on all 78 designs: photos, wording, sections, phone fit. CI check for broken photo links. |
| **30** | **Card details at trial start:** the charge date shown, a reminder 3 days before, and an admin switch. **Trial on all Pro features**, then the chosen package. **Add-on modules** priced by Admin. **Pause plan** (R99). **Yearly bonus:** free .co.za domain and a WURK-built website. **Builder usability test** and fixes. **Chatbot** books appointments, sells from the shop and answers with AI (credits), falling back to ready-made answers (largely there since Sprint 19: check and polish). **Closed businesses' data** removed automatically after the 30-day download window, and the terms updated for card-at-trial. |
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
| 11 | Default terms and privacy notice with the company's details | `BeingFoundTest` | |
| 12 | MySQL, PHPStan, Pint, ESLint, types, i18n, CI green | CI | |
