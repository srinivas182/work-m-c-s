# Changelog

All notable changes to WURK are documented here. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). Versioning: [SemVer](https://semver.org/).

## [Unreleased]

### Sprint 27: a sign-up that sells
- **Four steps instead of seven:** You (details, then the code) → Your business (name, kind of business, web address on one screen) → Your look (design and style) → Go live (package, then create). The package comes last.
- **Their website, live beside the form:** the real design they chose, with their business name, at their web address. It updates as they type and choose. On phones it's behind "Preview your website".
- **Arrive with a choice made:** `/signup?industry=&template=&package=&period=` fills these in, as does the industry last looked at on the marketing site (`wurk_industry` cookie). Bad values are ignored.
- All 26 kinds of business as large buttons with search; design cards show each design's photo and colour.
- Template preview takes `?name=` and `?embed=1`, and may be framed by WURK's own pages only (`frame-ancestors 'self'`); every other page still refuses framing.
- Unfinished sign-ups from the old flow carry on at the nearest new step.

### Temporary test server on a VPS
- **`docker/vps` and `scripts/vps`**: run WURK for the team's testing on one VPS until the AWS accounts are open. It uses the same production image, with MySQL (central database and two shards), Redis, Meilisearch, ClamAV and Mailpit (which catches every email) next to it.
- Reached only through a **Cloudflare Tunnel**: no ports open, and it is kept apart from anything else on the server (its own Compose project and network, memory limits).
- `scripts/vps init|up|update|admin|backup|status|logs|destroy`. Nightly backups are reported to Watchtower.
- Guide: `docs/deployment/vps-testing.md`. CI boots the whole stack on every Docker change.
- **On a busy server:** fewer web workers (`OCTANE_WORKERS`), a smaller MySQL buffer (`MYSQL_BUFFER_POOL`), and sharing another project's ClamAV (`CLAMAV_SHARED_CONTAINER`). WURK then needs about 1.5 GB of memory instead of 5 GB.
- `scripts/vps` checks WURK's health from inside its container, so a host firewall (CSF on cPanel servers) that blocks 127.0.0.1 → Docker no longer fails `up`. Visitors come in through the tunnel and aren't affected.
- `CLAMAV_HOST=off` (test servers only): files attached to forms are released unscanned, with a warning in the log. Production ignores it and holds every file.

### Fixed
- `WURK_STAFF_MFA=false` (test servers only): staff sign in to Admin without an authenticator app. Production always requires MFA. The VPS template sets it.
- The bare `admin.` and `app.` addresses open the staff dashboard and your businesses (via sign-in) instead of the old placeholder page.
- **Release steps with their own options now run.** Before this fix, `credits:rollup-usage --since=…` stopped the first deploy with "command does not exist". A test now checks that every step in `config/release.php` names a real command with options it accepts.
- Symfony security updates (http-kernel, routing, mailer 7.4.24+): forwarded-header URL and STARTTLS advisories.

## [1.0.0-rc.1] — 2026-11-20 — Sprint 17: Cloud & going live (release candidate)

The first release built to run in the cloud. It becomes **v1.0.0** once staging has passed the go-live checks: the load test, the restore drill, the pen test and UAT (`docs/deployment/go-live.md`). None of that can run until WURK's AWS accounts exist.

### Infrastructure as code — Sprint 17.1
- **`infra/` (OpenTofu): AWS Africa (Cape Town)**, staging and production built the same way:
  - a private network across three zones;
  - MySQL 8 for the central database and one per shard (production: Multi-AZ, 35 days' point-in-time restore, TLS);
  - Valkey;
  - a private, versioned files bucket, with CloudFront for website photos;
  - ECS Fargate running the one image as web, workers, scheduler, SSR and ClamAV, behind a load balancer that accepts only Cloudflare.
- **Files** move to the bucket in the cloud (`FILES_DRIVER=s3`), each disk its own private prefix, with no keys. Locally nothing changes.
- **CI checks every infrastructure change:** `fmt`, `validate`, TFLint with AWS's rules, and Checkov.

### Releases — Sprint 17.2
- **A version tag builds the image once,** deploys it to staging and checks it from outside. After approval, the **same image** goes to production. GitHub signs in with OIDC, so no AWS keys are stored anywhere.
- **Each deploy:**
  - snapshots the databases;
  - migrates central then every shard (canary first) and runs `release:tasks` (each version's steps, once per environment);
  - rolls out;
  - watches errors and health for 10 minutes and **rolls back by itself** if they fail;
  - is recorded on **Admin → System → Releases**, and HQ is emailed.

### Owners' own domains — Sprint 17.3
- **Website → Your domain:**
  - one CNAME record, and Cloudflare for SaaS issues and renews the certificate;
  - checked every 5 minutes;
  - can become the main address: page visits to the WURK address are redirected, but payment notices and signed links never are;
  - if the domain stops pointing at WURK, the site falls back to its WURK address and the owner is told.
- **Admin → Domains.** `wurk.co.za`'s DNS, certificates and TLS settings are now code too (`modules/edge`).

### Backups and DR — Sprint 17.4
- **Daily AWS Backup** of every database and the files bucket, copied to a **locked vault in a separate backups account** in Cape Town. Each finished backup is recorded in WURK.
- **`scripts/drill-restore`** runs the timed point-in-time drill. The restore runbook has the cloud steps.

### Monitoring and alerts — Sprint 17.5
- **CloudWatch alarms** go to WURK's Watchtower, are emailed to the recipients set in Admin, and have their SNS signatures checked.
- **Better Stack** checks WURK from outside, as code.
- **Sentry** is optional in Admin → Providers → Error tracking. Errors arrive already masked.

### Going live — Sprint 17.6
- **The go-live checklist** (`docs/deployment/go-live.md`) and `scripts/ecs-task` for one-off commands in an environment.
- **Browser tests** for Your domain, Admin → Domains and Releases.

## [0.27.0] — 2026-11-19 — Sprint 26: Run it from your phone

### Tell WURK what to do, on WhatsApp — Sprint 26.1
- **The owner, or a team member with the permission, messages WURK's number** in plain words or a voice note: "book Thandi for braids Saturday 10am", "move my 3 o'clock to 4", "mark order 1042 paid cash", "add 20 Kasi T-shirts".
- **WURK reads back what it will do and does it only after a Yes button** (decision B). Questions are answered straight away.
- It acts as that person, with their permissions; every action is audited.
- Charged at the AI receptionist's rate, with a daily cap per business (50 by default; **Admin → WURK AI**).

### The WURK app — Sprint 26.2
- **Installs from the browser** on Android and iPhone, with an icon, a full screen, and opens on **Today** (decision F: no store app).
- **Push notifications** (new Push module), each switched on or off per person in **Settings → Notifications on my phone**: bookings, chats waiting, orders, payments, credits running low. Sent with Web Push; the keys are made by WURK.
- **Today:** my bookings for the rest of the day with Start, Done, No-show and Paid in person; chats waiting; orders to pack; my shift. Actions queue offline (lite mode).

### "Needs you now" on Home — Sprint 26.3
- One list across WURK, newest first: money owed (with "Paid: cash"), chats waiting over 15 minutes, demo photos to replace, orders to pack or collect, credits running out. Each with its action; "All done for now." when it's empty.

### Shifts, clock-in and commission — Sprint 26.4
- **Settings → Shifts** (new Shifts module): the week's roster filled from booking hours, leave and swaps approved by the owner.
- **My shifts:** clock in and out — from anywhere by default, or only on the business's Wi-Fi or within 200 m (decision C). The location is checked, never stored.
- **Settings → Team earnings:** hours, services done, products sold, commission at each person's rates and tips, matching the takings, exported as a spreadsheet. Not payroll (decision E).

### Loyalty cards on WhatsApp — Sprint 26.5
- **Customers → Loyalty card** (new Loyalty module, in every package — decision D): the reward, the stamps needed, the least spend, and what counts.
- A stamp after each paid visit, order or sale, cash included, once per visit. The customer is told on WhatsApp (template `wurk_loyalty_progress`), sees the card on their account page, and gets it by replying "my card".
- The reward is used once: **Use reward** on Today, or at checkout instead of a smaller coupon — never on top of one — and given back if the order falls away.

### Release — Sprint 26.6
- Browser tests for Sprint 26 (`e2e/sprint-26.spec.ts`).

## [0.26.0] — 2026-11-19 — Sprint 25: Reach & trust

### Country packs — Sprint 25.1
- **Each country WURK serves has a pack:**
  - currency and how money is written;
  - tax name and rate, with dated rates and levies, each confirmed by HQ;
  - phone format, week start, languages, payment providers, SMS and USSD providers;
  - the returns-policy template.
- **First packs:** South Africa (confirmed and open), Namibia, Botswana, Eswatini, Kenya, Nigeria, Ghana (VAT plus the NHIL and GETFund levies) and Côte d'Ivoire.
  - Rates outside South Africa come from PwC Tax Summaries and are marked *to confirm*.
  - A country opens for sign-up only with a confirmed rate in force.
- **Admin → Countries:** edit a pack, and add, confirm or remove rates. A confirmed rate can't be removed, and a new rate applies from its date, so older invoices keep theirs.
- **Money in the business's currency everywhere,** the same on the server and in the browser: R1 380.00, KSh1,380.00, 5 000 CFA.
  - Amounts stay in hundredths for every currency.
  - Paystack and Flutterwave charge in the business's currency.
  - Invoices charge the business's country's tax.

### Book from any phone — Sprint 25.2
- **USSD** (new Reach module): one shared WURK code through Africa's Talking, and a four-digit number per business. Callers book, see, cancel or move their own bookings, and check what they owe.
  - Same rules as the website.
  - Screens fit 182 characters, with at most seven choices.
  - A dropped session can be picked up within 2 minutes.
  - Each session is charged once in credits; the business can switch USSD off.
  - Bookings show "Booked by USSD".
- **SMS booking:** a customer texts BOOK and the business's number (or its own word) to WURK's SMS number. The same menu answers by SMS.
- **Settings → Bookings by phone:** the business's number, how to dial and text it, switches, the SMS word, this month's use, and printable counter cards.

### Honest reviews — Sprint 25.3
- **After a visit or a delivered order,** one "How was it?" goes out on WhatsApp (template `wurk_review_request`) or by SMS, 2–26 hours later.
  - At most once per customer per 90 days, and never after STOP.
- **No gating:** everyone who answers sees the same thank-you, the same Google review link and the same private word with the owner.
- **Customers → Reviews:** low unanswered reviews first, replies, and hiding only for a stated reason. Hidden reviews are logged and still counted in the average.
- **The Reviews section on the business's site:** the average from every review, then the shown ones newest first, with replies. Kept up to date automatically.
- **Testimonials** show only words the owner confirms are real customers'. Existing sections are carried over as confirmed.

### Verified business — Sprint 25.4
- **"Verified by WURK":** the owner's phone was confirmed by code, and HQ checked their ID against a selfie in the last two years. Sole traders qualify.
- **"Registered business"** is added when HQ matches the company number with the registry.
- **Admin → Verification:** a queue, the documents (every view logged), approve or refuse with a reason.
- **Documents** are encrypted at rest on the private `trust` disk and deleted 90 days after the decision.
- **Where the badge shows:** the site footer and invoices. It links to a page that says what was checked, lapses after two years, and never shows for a suspended business.

### Clear refunds — Sprint 25.5
- **One refunds ledger:** every refund on a booking, shop order, sale or invoice is kept with how it was paid back, the reason, who did it and a note for the customer. The customer is told by SMS, or by email if there's no SMS.
- **How the money goes back:**
  - Online payments go back through the provider.
  - Cash, card machine and QR refunds show in cash-up as money out on the day they're paid.
  - Store credit is offered, never forced.
- **Invoices:** refund all or part. The customer's invoice shows the refund, with the VAT inside it reversed in proportion, and profit counts it.
- **Website → Pages → Returns policy:** written from the business's return window and what it offers.
  - In South Africa it states the Consumer Protection Act and ECT Act rights.
  - It stays a draft until published, and the owner confirms it isn't legal advice.

### Help in the owner's language — Sprint 25.6
- **The WhatsApp help line:** owners message WURK's number from their confirmed mobile. Ask WURK answers from the help centre in their language, with the article's link; voice notes are transcribed.
  - It never reads figures or makes changes.
  - It counts toward Ask WURK's free questions, then quotes the credit and waits for YES.
  - PERSON hands over to support with the conversation. Replies come back on WhatsApp (template `wurk_help_reply` once 24 hours have passed) and by email.
- **Video subtitles:** English WebVTT is written with each help video. WURK AI drafts each language on the same timings in Admin → Languages, and a reviewer approves them before they're shown. Changed English words send them back for review.

### Release — Sprint 25.7
- End-to-end tests (desktop and mobile):
  - a basic phone books by USSD;
  - a customer answers a review request and the owner sees it;
  - an owner refunds part of an invoice with a reason;
  - HQ approves an owner's ID and the badge appears.
- The data budget no longer counts the block board, which production never serves. First load is about 219 KB, against the 225 KB ceiling.

## [0.25.0] — 2026-11-19 — Sprint 24: Languages & light on data

### Fixed
- **Late-evening sales are counted on their own day.**
  - Between 22:00 and midnight in South Africa, a sale or payment was missing from that day's cash-up, evening summary, shop and money figures.
  - The cause: dates in database queries were compared in UTC, while times are stored in the app's time zone. Every date in a query is now converted first.
  - This affected v0.23.0–v0.24.0. Late-evening figures from those versions may have been too low.
- **The production Docker image builds again.** The data-budget check runs during the build, and its script is now included in the image.

### Release — Sprint 24.6
- End-to-end tests (desktop and mobile):
  - an owner picks their language;
  - lite mode follows the choice for the phone;
  - an expense recorded with no signal waits and is sent once when the signal returns.
- Covered by feature tests instead: translations and reviews, customer messages and pages in the customer's language, Data Saver, and the "sent once" rule.

### Offline — Sprint 24.5 (keep working with a weak signal, catch up later)
- **WURK opens without a signal:**
  - A service worker keeps the app's files on the phone and shows the last-seen pages, with a bar that says you're offline.
  - The app can be added to the home screen (a web app manifest), which is the base for Sprint 26's app.
- **Saved now, sent later**, for six everyday changes only (decision E): record a sale, money taken in person, add a booking, add an expense, a cash-up count, and a chat reply.
  - Offline, or when the signal drops mid-way, the change is kept on the phone and shown as "waiting to send". It's sent when the signal returns.
  - If something changed meanwhile (for example, the time was taken), the person is told plainly what wasn't recorded.
  - Nothing that moves money online is queued.
- **Sent once:** each change carries its own `Idempotency-Key`. The server records the first that succeeds and answers any repeat "Already sent" (`IdempotentRequests` middleware).
- **Signing out** clears the phone's saved pages and anything waiting to send.

### Lite mode — Sprint 24.4 (light on data)
- **Lite mode switches on by itself** when the browser's Data Saver is on (`Save-Data`) or the connection is 2G/3G. A person can set it to Automatic, Always on or Off for their phone in Account & security, which also shows about how much data WURK used on that phone this month.
- **What lite mode changes:**
  - On the business's site: web fonts aren't preloaded and system fonts are used; the hero slideshow doesn't move by itself; pages `Vary` on Save-Data.
  - In the back office: the page is marked lite, for the next steps to build on.
- **Data budget, checked on every build** (`scripts/bundle-budget.mjs`, run by `pnpm build`):
  - Each page's own code must stay within 60 KB compressed; the heaviest today is about 30 KB. The page editor, branding and the design showcase have their own larger limits.
  - The first load must stay within 225 KB compressed. That is a ceiling that only comes down: it's 219 KB today, and the approved target is 170 KB.
- **Lighter:** test files are no longer shipped in the app, and pages import design-system components directly.

### Languages — Sprint 24.3a (customer pages in the customer's language)
- **On a business's own address, pages follow the customer's language.** It comes from `?lang=` (remembered), then the cookie, then the browser. The pages say which language they're in (`<html lang>`, `Content-Language`), and the customer's language is remembered with their contact for their messages.
- **Translated so far:** the invoice page, the booking confirmations and manage pages, class and table pages, the shop order page, the mobile money and payment hand-off pages, and the enquiry thank-you page. The invoice page has language links.
- **Signed links stay valid** when `lang` or `utm_source` is added.
- `scripts/i18n-blade.py` marks plain texts in Blade views; sentences with values are written by hand with placeholders.

### Languages — Sprint 24.2b (messages in the customer's language)
- **Messages to customers follow the customer's language.** Booking messages, reminders, receipts, invoice messages and invoice reminders use the standard wording translated. A business's own wording is used exactly as they wrote it.
- **Each customer's language is remembered** from the customer page they used (24.3 turns this on), or set by the business. It's kept on the contact as `contacts.locale`, through `ContactBook::locale()` / `setLocale()`.
- Template placeholders (`{client}`) are protected in translations, like `:name`.
- Still to come: WhatsApp templates in each reviewed language, and dates spelt out in the customer's language.

### Languages — Sprint 24.2a (drafts and reviews)
- **Admin → Settings → Languages:** each language's progress (drafted and reviewed). **Draft the missing texts with WURK AI** runs in the background, using the language's glossary. Each language can be offered or withdrawn.
- **Reviewers** (the new permission `languages.review`) correct texts in context, one at a time, and save them as reviewed. A review takes effect at once in PHP and the browser, with no release needed.
- **Drafts and reviews stay safe:** a draft never replaces a review, and a text whose :placeholders don't match the English is refused.
- **Preview:** a language is marked "preview" in the language picker until 95% of its texts are reviewed (decision A).

### Languages — Sprint 24.1b (the back office's texts)
- **Every fixed text on the back-office screens is marked for translation, about 2,400 in all.** That covers labels, buttons, headings, hints, placeholders and accessible names, plus the menu and fixed flash messages. They show in each person's language as translations arrive, and in English until then.
- `scripts/i18n-codemod.mjs` marks texts in React files; it was run here for every back-office page. Pages use `__()`, because many already have a local variable called `t`.
- Not yet included: the business's public site and the wurk.co.za marketing pages, which come with customer pages in 24.3.

### Languages — Sprint 24.1a (the foundation)
- **Account & security → Language:** each person picks the language WURK uses for them, from English, isiZulu, isiXhosa, Afrikaans, Sesotho, Swahili, French, Portuguese, Hausa and Yoruba. Visitors get theirs from `?lang=` (remembered), then their browser.
- **How translations work:**
  - Texts are written in English and marked for translation (`t()` in React, `__()` in PHP).
  - Each language's translations load as a small cached script before the app, so pages draw in the right language from the start.
  - Anything not yet translated shows in English.
- **Money is written the same way on the server and in the browser:** R1 380.00, or 1 380,00 R in French and Portuguese.
- **The translation list is kept up to date:** `node scripts/i18n-extract.mjs` collects every marked text into `lang/_source.json`. `pnpm lint` fails when that list is out of date, and prints each language's coverage.

## [0.24.0] — 2026-11-18 — Sprint 23: Easy setup & money tools

### Release — Sprint 23.6
- End-to-end tests cover setup by talking, the share page, an invoice from creation to paid, a cash-up with a difference, an expense, and an agent's setup through to hand-over, on desktop and mobile. Google listings, payment providers, WhatsApp, reminders and the Monday summary are covered by feature tests against recorded responses.

### Money — Sprint 23.5b (cash-up, expenses, profit, Monday summary)
- **Money → Cash-up:** at the end of the day the owner or a cashier counts the till against what it should hold. That expected amount comes from the day's money taken in person (bookings, orders, invoices, sales on account paid) and in-store cash and card sales. A cash difference above an amount the owner sets (default R20) needs a reason. Each cash-up is locked and audited; only an owner can reopen it. Counting is a new permission, `money.cashup`, so cashiers can do it without seeing the rest of Money.
- **Money → Expenses and profit:**
  - Add an expense in seconds (amount, category and note), or take a **photo of the slip**. WURK AI reads the amount, date and what it was for (1 credit); the owner checks it before it's added, and the photo is kept privately with the expense.
  - Categories: stock, rent, wages, transport, data and airtime, other.
  - "This month you took R…, spent R…, so you made about R…" on this page, on Home, and as a new Profit section in Reports.
- **WURK AI reads photos:** new `Ai::see()`, through providers that can read images (Anthropic, OpenAI). There's a new task, "Reads expense slips", in Admin → AI.
- **Monday "how did I do" on WhatsApp** (`money:weekly-summaries`, 08:20 SAST), from WURK's number with the new template `wurk_weekly_summary`. It goes to each owner's verified mobile and covers last week's takings against the week before, the best seller, new and returning customers, who owes, and one tip. On by default; STOP turns it off, and switching it back on in Money → Expenses undoes STOP.

### Money — Sprint 23.5a (who owes me, invoices, reminders)
- **New module: Money → Who owes me.** One list of what customers still owe, and the total: unpaid deposits (Bookings), pay-later orders (Shop), sales on account (Sales) and invoices. Each module adds its own items through the new Platform contract `MoneyOwed`. Items can be marked paid in person (cash, card machine, QR) or by EFT, straight from the list.
- **Simple invoices:**
  - Lines, VAT at 15% with the VAT number when the business is VAT-registered, a due date, and a signed pay link to the customer's invoice page on the business's own address. The customer pays online with the business's own payment methods, or by EFT.
  - Sent from the business's WhatsApp number once Meta approves the new template `wurk_payment_request` (submitted automatically, like the reminder template). Otherwise by SMS (credits), then email. With no phone number or email, the invoice comes with a link to share, and a "Share on WhatsApp" button sends it from the owner's own phone.
  - Paid by link: marked paid only once the provider confirms the payment. Paid in person: recorded with who took it, and counted in the day's takings.
- **Reminders:** sent automatically on days 1, 7 and 14 after the due date (`money:remind-invoices`, 09:00 SAST), or with one tap. Never more than one a week, three in all. A customer's STOP on WhatsApp is respected. Reminders can be switched off per invoice.
- **Record sale → On account (pays later):** the sale shows in Who owes me until it's marked paid.

### Agents — Sprint 23.4 (a business set up in 15 minutes, on the agent's phone)
- **Agent area → Set up a business,** one guided flow with a clock:
  1. The owner's name, business and mobile. A one-time code goes to the owner's phone, and the owner reads it out.
  2. A package. The business is created, owned by the owner, and credited to the agent under the usual commission rules. A demo the agent made earlier can become the business.
  3. Set up by talking or from a link (23.1, 23.2), with the owner beside the agent. The agent helps as a team member until hand-over.
  4. The first top-up from R20: online (WURK's methods, such as Capitec Pay, SnapScan or card) or cash to the agent with a receipt number. Cash counts once a WURK approver confirms it. The top-up can also be left for later.
  5. Hand-over: the owner gets their sign-in link and share kit on WhatsApp (new template `wurk_agent_handover`; SMS until it's approved), and the agent's access ends.
- The agent's recent setups show how long each took and whether the site is live yet ("set up, not yet live" until the owner publishes).
- Billing has a new `CreditTopUps` contract, so other modules can top up without reading Billing's tables. Website has a new `SiteLaunches` contract.

### Website — Sprint 23.3 (share kit)
- **Website → Share:** share the website, the booking page, the shop and each product, current specials and the WhatsApp chat link in one tap. Only what's published is offered.
  - **WhatsApp Status:** a 9:16 image in the business's colours, with its logo, what's shared, a QR code and the link. On a phone it goes straight to the share sheet; elsewhere it downloads.
  - **WhatsApp chat, Facebook, Instagram,** or any app through the phone's share sheet, and copy link.
- **Posters and table cards** as PDFs: A4, A5, and a table card that folds in half. Each has "Scan to book", "Scan to order", "Scan to chat on WhatsApp" or "Scan to visit us", with the business's QR code, logo and colours.
- **Every link is tagged** with where it was shared (`utm_source`: status, whatsapp, facebook, instagram, share, poster). Reports → Website shows which brought visitors and bookings.

### Setup — Sprint 23.2 (set up from what you already have online)
- **Set up by talking → Already online? Start from there:** paste a Google Maps link, a business name and area, or a link to a Facebook page, Instagram profile or old website. WURK fills in the answers it finds (name, area and address, phone, hours, services and prices) for the owner to check and change. Nothing is set up until they confirm.
- **Google listings** are read through the Google Places API, with the key in **Admin → Providers → Google Places**. **Pages** are read from their public preview and text by WURK AI, fetched only from public https addresses (every redirect is checked too).
- **Photos:** only the business's own photos are offered (from its listing or its page's preview), and the owner ticks which to use. Chosen photos go through the same checks as an upload, then into the opening banner and the gallery.
- **Reviews stay on Google:** the website's reviews section links to them ("Read our reviews on Google") and never copies them. The Testimonials section has a new optional link for this.

### Setup — Sprint 23.1 (set up by talking)
- **Website → Set up by talking:** six short questions (the business, the area, what it sells and for how much, hours, contact, online booking or a shop), answered by typing or a voice note. WURK AI reads each answer and shows what it understood; every value is checked (prices, times, email, category) before it's kept.
- **Nothing is set up until the owner confirms.** One tap then makes the website (the first one is free), fills in the contact and opening-hours sections, adds bookable services and hours when the business has bookings, and adds products with prices when it has a shop.
- Modules add their own setup steps through a new Platform contract (`BusinessSetup` / `SetupStep`), so new modules can join setup without changes to Website.

## [0.23.0] — 2026-11-18 — Sprint 22: Mobile money & payments

### Payments — Sprint 22.6 (in the chat, in the summary, and release)
- **On WhatsApp, the mobile money prompt goes straight to the customer's phone.** When a business takes mobile money, the assistant's deposit request pops up on the customer's own WhatsApp number. They approve it with their PIN without leaving the chat. No email is needed, and the payment link still works as a fallback.
- **The owner's evening summary counts money taken in person.** Cash, card machine and QR payments recorded on bookings are added to today's money; shop orders paid in cash were already counted.
- **Pay-as-you-go warnings go by WhatsApp first,** on WURK's number with two new templates, `wurk_credits_low` and `wurk_credits_out`. They fall back to SMS until those are approved.
- End-to-end tests for recording cash and card-machine payments on a booking, cash on collection for an order, and Paystack's settings.

### Billing — Sprint 22.5 (pay as you go)
- **Admin → Packages → Pay as you go:** a package's price is taken from the business's WURK credits each day (the monthly price ÷ the days in the month) instead of an invoice. This makes low-entry packages practical without a card.
- **Top up any amount from R20** in Settings → Billing, by any of WURK's methods, including Capitec Pay and SnapScan.
- **Warnings** by email and SMS at 7, 3 and 1 day(s) left. When credits run out, the business keeps working for a grace period (Admin → Invoice settings, default 3 days), then the usual reminders and suspension apply. Nothing is deleted, and a top-up restores the business at once.
- **Home and Billing** show about how many days the credits last.

### Payments — Sprint 22.4 (businesses pay WURK by QR and mobile money)
- **Settings → Billing:** owners can pay WURK's invoices and credit packs by **Capitec Pay, SnapScan, EFT or card** through WURK's Paystack account. Every channel WURK's account allows is offered.
- **Flutterwave, WURK's second gateway,** takes mobile money and cards. HQ adds its keys and webhook secret hash in **Admin → Payment methods**, and the key is tested when saved. A payment counts only once Flutterwave confirms it, and refunds go back through Flutterwave. Businesses never offer it to their own customers.

### Payments — Sprint 22.3 (cash and in-person payments, recorded)
- **Bookings → Calendar → Paid in person:** record a deposit or the full price paid in cash, by card machine, or by SnapScan / Zapper at the counter. The amount is suggested, and WURK notes who took it. A booking awaiting its deposit is confirmed straight away.
- **Shop → an order → Mark as paid:** say how a pay-later order was paid (EFT, cash, card machine or QR at the counter).
- Every payment is audited, counts in **Reports → Takings**, and is kept by method and day.

### Payments — Sprint 22.2 (mobile money, direct)
- **M-Pesa** (Daraja STK push to the business's Paybill or Till), **MTN MoMo** (Request to Pay) and **Airtel Money** (USSD push), with the business's own keys in Settings → Payments. Keys are tested when saved.
- **The customer:** types their number on the business's payment page (prefilled when known), gets a prompt on their phone, and approves it with their PIN. The page waits and confirms, or says plainly what went wrong: declined, timed out, not enough money, or wrong PIN.
- **Reliable:** every result is read back from the provider, whether it comes from the page, the provider's callback or a job that keeps asking every 20 seconds. Prompts expire after 3 minutes. A phone gets at most 5 prompts per payment, 30 seconds apart. Trying again first re-checks the earlier prompt, so money is never taken twice.
- **Only where each provider works:** M-Pesa in Kenya; MTN in Ghana, Uganda, Zambia, Cameroon, Côte d'Ivoire and Rwanda; Airtel in Kenya, Uganda, Tanzania, Zambia, Malawi and Rwanda. South African businesses don't see them. They switch on with the country packs (Sprint 25).

### Payments — Sprint 22.1 (Paystack: SnapScan, Capitec Pay, card and EFT)
- **Settings → Payments → Paystack:** a business can connect its own Paystack account. The key is tested when saved and kept encrypted.
- In South Africa, Paystack's checkout offers card, EFT, **Capitec Pay** and **SnapScan (QR)**. The owner picks which appear; leaving them all unticked offers every way the account allows.
- Deposits, class places and shop orders can be paid this way, and refunds go back through Paystack.
- A payment counts only after WURK has verified it with Paystack (paid, in rand, the full amount). Webhooks must carry Paystack's signature.
- Settings shows the webhook address to paste into Paystack.
- **Admin → Payment methods:** WURK can take payments through its own Paystack account too.

## [0.22.0] — 2026-11-18 — Sprint 21: WhatsApp both ways

### WhatsApp — Sprint 21.6 (the owner's evening summary)
- **Settings → WhatsApp → Your evening summary:** owners can get one WhatsApp each evening, at a time they choose. It covers tomorrow's bookings, today's orders and money in, chats waiting, and up to five things that need a yes or no.
- **Reply to answer:** "1" says yes to item 1 and "N1" says no. Each answer is applied as the owner, audited and confirmed by reply. Answerable items today are EFT orders waiting to be marked paid and large in-store sales waiting for approval. Other modules can add their own.
- **Who can use it:** only the business's owner, and only from a mobile number they've proven is theirs with a code. Answers from any other number are ignored. The summary comes from WURK's own WhatsApp number and costs one message in credits.
- **Evaluation set:** the AI receptionist's evaluation set has 130 conversations. It now includes ten WhatsApp journeys: choices as buttons, booking by tap, voice notes in isiZulu and Afrikaans, unclear, unheard and too-long voice notes, the customer's own booking without a code, never someone else's, and prompt injection.

### WhatsApp — Sprint 21.5b (paying, reordering and click-to-chat)
- **Deposits paid by the link the assistant sent are confirmed in the chat** straight away. The diary shows **Booked on WhatsApp**.
- **"Same as last time?"** The assistant offers the customer's last order again, at today's prices and stock, with a **Check out** button. Collection or delivery is chosen at checkout. This only works on WhatsApp, where the number is verified.
- **Verified number:** on WhatsApp the assistant uses the customer's WhatsApp number for bookings without asking for it, and finds their bookings without a code.
- **Click-to-chat:** the website's WhatsApp button opens the business's connected number with a message ready to send ("Hi! I'd like to book."). The owner can change the message in **Settings → WhatsApp**, which also has a QR code to print.
- Reminders and payment confirmations sent from the business's number appear in the customer's conversation in Chats.

### WhatsApp — Sprint 21.5a (reminders with Confirm, Move and Cancel)
- **Appointment reminders come from the business's own WhatsApp number** with **Confirm**, **Move** and **Cancel** buttons, once Meta approves the reminder message on its account. Until then, and without a connected number, reminders go out as before.
- **A tap is handled straight away:**
  - **Confirm** marks the booking "Confirmed by the customer" in the diary.
  - **Move** offers the next free times as a list, and a tap moves the booking.
  - **Cancel** frees the time. If the deposit wouldn't be refunded, it asks first.
- Only the booking's own customer, by WhatsApp number, can act on it. The taps and answers show in Chats.
- **Meta's reviews** of WURK's messages arrive by webhook and are checked every hour. New messages that come with updates are submitted to each connected account automatically.

### Templates — demo photos installed by default
- **Every design now comes with real photos.** WURK has chosen a Pexels photo for each of the 215 photo places in the 78 designs, matched to what the place shows (a dentist with a patient, foam on a car in the wash bay, solar panels on a roof…). `website:install-templates` imports them with the designs, so a new installation looks finished, like a Wix or WordPress demo.
- Photos already in place are skipped. A photo that can't be fetched keeps its stand-in and is reported, without failing the install. HQ can still change any photo in **Admin → Templates → Demo photos**.
- Turn it off with `--no-photos` or `WURK_TEMPLATE_DEMO_PHOTOS=false`.

### WhatsApp — Sprint 21.4 (voice notes understood)
- **Voice notes are transcribed** as they arrive. Chats shows the words with a player, the length and the language. The assistant answers them as if typed.
- **When WURK AI isn't sure** of the words, Chats marks them, and the assistant says what it understood and asks the customer to confirm or type it. Notes longer than 2 minutes, or ones that can't be heard, get a polite request to type or send a shorter one.
- **Costs:** each voice note costs 0.1 credits (refunded if it can't be transcribed). Without credits, the team can still play it.
- **Privacy:** the audio is deleted after 30 days (`WURK_VOICE_NOTE_DAYS`); the words stay with the chat. WhatsApp conversations are now kept like the chats in the WhatsApp app, not swept after 30 days like the website assistant's.
- **For HQ:** **Admin → AI** has a speech-to-text model (OpenAI `gpt-4o-transcribe` by default), a fallback (Gemini) and per-minute prices. Anthropic has no speech-to-text. The AI receptionist and voice notes no longer count towards a business's daily WURK AI request limit; they have their own monthly limit and credits.

### WhatsApp — Sprint 21.3 (the AI assistant on WhatsApp)
- **Website → Chat → AI assistant:** a separate switch lets the assistant answer on the business's WhatsApp number too, with the same answers, booking tools, limits and hand-over as the website chat.
- **Customers tap instead of type:** free times, services, classes and products come as WhatsApp reply buttons (up to 3) or a list (up to 10). A booking's **Pay the deposit** or **Change or cancel** link comes as a button.
- **Out of hours:** outside the opening hours on the website, customers first get the owner's away message (once a day), and the assistant still answers and books.
- It waits a few seconds so a customer can finish typing, then answers all their messages at once.
- **Never silence:** when the assistant is switched off, over its monthly limit or out of credits, the chat goes to the team in Chats and the customer is told someone will reply. **Take over** and **Hand back** work as on the website.

### WhatsApp — Sprint 21.2 (two-way WhatsApp in Chats)
- **Customers → Chats → WhatsApp:** customers' messages to the business's own number arrive in Chats, one thread per customer, matched to a contact (or a new one is added). Text, photos, documents, locations and voice notes all come in; files are virus-checked and kept privately.
- **Reply from Chats** with text, a photo or a PDF. The thread shows how long you can still reply freely (WhatsApp's 24-hour window) and sent, delivered and read ticks. The reply box says what each message costs in credits, since Meta now charges replies too. When WhatsApp refuses a message, the reason is in plain words and the credits come back.
- **After 24 hours:** a **Send follow-up** button sends the business's approved follow-up message ("Hi Zodwa, this is Glow Salon following up on your message…"), once per silence. WURK submits it to Meta for each business when the number is connected; **Settings → WhatsApp** shows Meta's review.
- **STOP** (and "unsubscribe", "yima", "hamba", "stop asseblief"…) stops marketing messages to that customer, with a confirmation.
- **Security:** Meta's webhooks must carry WURK's app signature and are routed to the business by its number. Files are fetched only from Meta's own servers, never followed elsewhere, and are stored encrypted. Repeated deliveries from Meta are ignored.

### WhatsApp — Sprint 21.1 (connect the business's own number)
- **Settings → WhatsApp:** an owner connects their own WhatsApp number through Meta's sign-up, in about five minutes. By default they keep using the WhatsApp Business app on their phone, and WURK sees the same chats. A new number works too.
- The page shows the number's display-name review, quality rating and daily messaging limit in plain words, with **Check with Meta** and **Disconnect**.
- **Security:** the business's token from Meta is encrypted and never shown. The return from Meta must match the owner's own session, user and business, and a number can belong to only one business on WURK.
- **For HQ:** the Meta app ID and Embedded Signup configuration ID are set in **Admin → Providers → WhatsApp**, next to the app secret. Until they're set, owners see "Coming soon".

## [0.21.0] — 2026-11-18 — Sprint 20: Premium templates

### Premium templates — Sprint 20.6 (quality bar and release)
- **A written quality bar** for every design (`docs/templates/quality-bar.md`). It covers structure, the first screen, typography, photography, copy, mobile, motion, speed, accessibility and launch in under an hour, and says which checks are automatic and which are reviewed.
- **78 designs in 26 categories, each in three styles (234 looks).** Each one passes WCAG 2.2 AA in its own and six other colours, fits a phone, and scores 97–100 on mobile Lighthouse.
- **Steadier pages on Android:** while a site's fonts load, text uses a phone font sized to match (Roboto, Noto Serif, Liberation), so nothing jumps when the real font arrives.

### Premium templates — Sprint 20.5 (a third design for every category)
- The first twelve categories each get a third design:
  - **Salon & beauty:** makeup and bridal beauty.
  - **Health:** physiotherapy and allied health.
  - **Spa & wellness:** massage and mobile spa.
  - **Retail:** gifts and homeware.
  - **Fitness:** yoga, pilates and dance studio.
  - **Professional services:** consultant and coach.
  - **Car mechanics:** tyres and fitment centre.
  - **Hospitality:** café and bakery.
  - **Trades & home:** builder and renovations.
  - **Education:** driving school.
  - **Events & creative:** DJ, sound and entertainment.
  - **Transport & logistics:** freight and trucking.
- **78 designs in 26 categories**, each in three styles (234 looks).

### Premium templates — Sprint 20.4d (real estate, legal & accounting)
- **New section: Property listings.** Homes for sale or to rent, with price (or "price on request"), rent per month, area, bedrooms, bathrooms, parking and size. Each listing can be marked under offer, sold or let, and links to a viewing form or a portal.
- **Real estate:** estate agency (featured homes, selling steps, free valuation, PPRA), new development (unit types, how to buy, show-unit tour, register interest), rentals and property management (rentals, landlord packages, applications, deposits in trust).
- **Legal & accounting:** law firm (six practice areas, how we work, a "not legal advice" note, LPC), accounting and tax practice (monthly packages, once-off services, SARS), business registration and compliance (CIPC, B-BBEE, CSD, tender-ready bundle).
- All 14 new categories now have three designs each: 42 new designs in all.

### Premium templates — Sprint 20.4c (four more categories)
- **Church & NGO:** community church (service times, "New here?", ministries, giving), charity and NGO (programmes, ways to give, registration, volunteering), ministry and outreach (events, film, weekly programme).
- **School:** primary school (admissions, fees, application steps), high school and college (facilities, subject streams, extra lessons, open days), skills academy (accredited courses, intakes, employers).
- **Funeral services:** funeral home (24-hour line, what to do first, plans), funeral cover and burial society (plans, claims, call-back), tombstones and memorials (designs, process, quotes). The tone is calm, and the photos are flowers, candles or the chapel, never grieving people.
- **Security:** armed response (what happens when the alarm goes, coverage, PSIRA), guarding (sectors, risk assessment, compliance), alarms, CCTV and fencing (installations, projects, free site quote).
- "How it works" with four steps now shows them in one row on wide screens.

### Premium templates — Sprint 20.4b (four more categories)
- **Spaza & grocery:** corner shop (airtime, electricity, WhatsApp orders), fresh produce market (weekly boxes), wholesale and bulk (delivery areas, trade accounts).
- **Beauty supplies:** beauty supply store, skin care brand (story, ingredients, routine), salon wholesale (trade accounts, equipment).
- **Tailoring & fashion:** made-to-measure tailor (fittings, group orders), fashion label (lookbook, collection shop, film), alterations and repairs.
- **Agriculture:** family farm (produce, farm-gate orders), agri supplies and feed (advice, quotes), co-operative (how it works, partners, buyers).
- Shop pages use the online shop's product sections, with an introduction so the page reads well before products are added.

### Premium templates — Sprint 20.4a (four new categories)
- **Barbershop, Cleaning, Car wash and Catering**, each with three designs that differ in layout, not only colour:
  - **Barbershop:** classic shop, street-style studio, mobile barber.
  - **Cleaning:** home cleaning, office and commercial, carpet and pressure washing.
  - **Car wash:** drive-in wash, detailing studio, mobile wash.
  - **Catering:** event catering, office lunches, home kitchen and meal prep.
- Each design comes with real copy for that kind of business and the sections it needs: booking, quote forms with the right questions, menus, packages, before and after, service areas, and directions.
- No invented reviews or prices: owners add their own.
- Photo places show crisp placeholders until HQ adds real demo photos (Admin → Templates → Demo photos).
- **Fixed:** the hero slideshow's photos can be scrolled with the keyboard.

### Premium templates — Sprint 20.3 (demo photos)
- **Demo photos for every design.** HQ fills each photo place (hero, gallery, team…) with a sharp, licensed photo: paste a link from Nappy, Pexels or Unsplash, or upload one. WURK records the photographer, licence and source, and keeps WURK AI images to decorative places. New sites, previews and demo sites get the photos straight away.
- **Owners see what to replace.** Demo photos carry a **Demo** badge in the editor, and the launch checklist says **Replace demo photos (N left)**. Choosing a photo also offers the design's other demo photos, to use until the owner has their own.
- **For HQ:** Admin → Templates → a design → **Demo photos**, and `php artisan website:import-template-photos` for a list (see docs/templates/demo-photos.md).

### Premium templates — Sprint 20.2b (video)
- **Video hero:** a new "Full video" first screen. A short, muted clip loops behind the heading, with a **Pause the video** button. Visitors who've asked for less motion, have Save-Data on or are on a slow connection see the still picture instead, and download none of the video. With no video yet, the hero uses its first photo.
- **Video section:** a short clip of the business's work or premises. It plays, with sound and controls, only when a visitor taps it; until then only the still loads. Without JavaScript the picture links to the video.
- **Videos in the media library:** MP4, MOV or WebM, up to 20 MB. WURK keeps the first 30 seconds, makes it at most 1280 wide in a light format every phone plays, removes the phone's hidden details (such as where it was filmed), and takes a still from it. Videos are listed in **Website → Media** with where each is used; deleting one removes the file too.
- **Fixed:** the emergency switch for the admin IP allow-list (`WURK_ADMIN_IP_ALLOWLIST=false`) was ignored, because a second "security" settings block hid it.
- **Deploying:** the production image now includes ffmpeg (see docs/deployment/docker.md, v0.21.0).

### Premium templates — Sprint 20.2a (new sections and motion)
- **Four new sections:**
  - **Numbers:** years open, customers served, a rating.
  - **How it works:** numbered steps from first contact to done.
  - **Logos:** brands you stock, clients, medical aids, press.
  - **Map and directions:** address, a "how to find us" landmark, and buttons for Google Maps, Waze and Apple Maps. Optionally a map that loads only when the visitor taps "Show the map", so the page spends no data on it and no map provider learns of the visit until then.
- **Motion:** sections rise gently into place as they scroll into view, and a full-photo hero settles with a slow zoom. It's off in the editor and for visitors who've asked for less motion, and nothing ever fades, so text stays readable.

### Premium templates — Sprint 20.1 (three styles for every design)
- **Every design now comes in three styles: Luxury, Modern minimal and Bold.** A style sets the type, spacing, headings, buttons, corners and the look of alternate sections:
  - **Luxury:** refined serif type and generous space; alternate sections become deep, quiet bands.
  - **Modern minimal:** clean type, white space and fine lines.
  - **Bold:** big type, round corners and washes of the brand colour.
- **Owners choose the style when they sign up** (preview opens in that style). They can change it any time in **Website → Branding → Style**; their words and photos stay as they are.
- **Readable in every colour.** Text in Luxury's deep bands uses the dark side of the same colour engine, so it stays readable whatever colour the owner picks (checked for eight brand colours). Every template page passes WCAG 2.2 AA in Luxury and Bold, and fits a phone in Bold (the largest type).
- **Sites keep a steady rhythm.** Alternate bands and section spacing now come from the page and the style, not from each section, so sections never sit in two grey bands in a row. Existing sites keep their look (Modern minimal).
- The template preview takes `?style=luxury|minimal|bold`.

## [0.20.0] — 2026-11-18 — Sprint 19: AI receptionist

### AI receptionist — Sprint 19.7 (quality and release)
- **An evaluation set of 120 conversations with a demo salon** covers booking, moving, cancelling, prices, opening hours, out of scope, abuse, prompt injection, eight languages, no free time and closed days. It runs in CI on every change, with the model's behaviour scripted, so it checks WURK's guardrails around any model:
  - only real bookings;
  - no invented times or prices;
  - the owner's permissions;
  - nothing reaching another customer.
- **`wurk:eval-receptionist` runs the same set against the real model on staging** before a release, and scores what doesn't depend on wording.
- **Fixed (found by the evaluation set): prices of R1 000 or more were wrongly blocked** when written with a space ("R1 200.00", "R2 500"), as WURK and South Africans write them. Customers got "I couldn't check that" instead of the correct price.
- **Watchtower watches the AI receptionist and the sales assistant**: many failed AI replies in an hour, or several very slow ones, become a problem, emailed like any other.
- An isolation test for the receptionist's tools: one business's assistant never sees another's services, times or bookings, even with another business's booking number.

### Keys in settings — Sprint 19.6b (contact addresses and the uptime token)
- **Admin → Security → WURK's contact addresses**: where contact-form messages go, the support address, and the security contact (security.txt, the Trust and Security pages). Before, they were only in the server's settings. The saved addresses apply to every page, email and background job straight away. The server's values are used only until they're set here.
- **Admin → Watchtower → Uptime checker**: shows the webhook address for Better Stack or UptimeRobot, and **makes a new one** (encrypted; the old address stops working at once). Only people who manage Watchtower see it. The server's token is used only until one is made here.
- Infrastructure secrets (database, app key, Redis) stay on the server, as agreed.

### Keys in settings — Sprint 19.6a ("Test connection" for every key)
- **Every key in Admin → Providers can now be tested before switching it on.**
  - AI keys (Anthropic, OpenAI, Google) and Paystack are tried with a read-only request.
  - Google Meet and Zoom app credentials are checked without anyone signing in.
  - Nothing is sent or charged. A refused key is reported in plain words, and the last result is shown.
- **Fixed: Paystack's "Check" button always failed**, because the server asked for an address to send a test to, which the page never showed.
- **Removed from Providers: PayFast, Yoco, Ozow and Peach keys.** Nothing used them. WURK's keys for these are set in Admin → Payment methods, where they're checked when saved, so keys entered in Providers did nothing.

### WURK's sales assistant — Sprint 19.5b (the chat on wurk.co.za)
- **wurk.co.za has a chat button while HQ has the sales assistant on.** It's the same chat as businesses' websites: the AI notice, cards (e.g. "Start your free trial" with the package chosen), the conversation kept across pages, and accessible. It loads only when tapped. "Talk to someone" opens the contact page. When the assistant can't reply, the visitor is pointed to the pricing and contact pages.

### WURK's sales assistant — Sprint 19.5a (engine and settings)
- **WURK's own AI sales assistant** answers visitors' questions about WURK from the **live packages and prices** (rands, excluding VAT, said so) and the help centre. It recommends a package, gives a link that **opens signup with that package chosen**, and passes the visitor to WURK through the contact form (with consent). When the visitor came through an **agent's link**, it can pass them to that agent, who is emailed their details. Like the receptionist, it never states a price no tool gave it.
- **Admin → WURK AI → WURK's sales assistant**: on or off (off until HQ switches it on), the greeting, and the most replies a month, with this month's replies and their cost to WURK. WURK pays for it: no credits. Over the cap, or when WURK AI can't be reached, visitors are offered the contact form.
- Conversations are kept for 30 days, and visitors are told so. A daily clean-up (`ai:sweep-sales-conversations`) deletes them after that.
- The chat on wurk.co.za comes in 19.5b.

### AI receptionist — Sprint 19.4b (Chats and Results)
- **Customers → Chats → AI assistant conversations**: every conversation with a customer (not the owner's tests), newest first, with what was said and the outcome: booked, ordered, answered, or passed to you.
- **Take over**: the assistant stops for that chat. If the customer hasn't left a phone number or email, the chat asks for one and keeps it, so you can reply by phone, WhatsApp or email. **Hand back** gives the chat back to the assistant; **Close** ends it.
- **Teach it**: turn a question the assistant couldn't answer into one of your chat's answers (the words people use and your answer), which the assistant reads from then on.
- **Reports → Website chat assistant**: conversations, bookings and orders it made, chats passed to a person, and the credits used, compared with the period before. If many chats are passed to a person, Reports suggests teaching it.

### AI receptionist — Sprint 19.4a (owner settings and "Try it")
- **Website → Chat → AI assistant**: switch it on, choose what it may do besides answering (book, move or cancel bookings, help with shop orders; options not in the package are shown but can't be ticked), how it sounds (friendly or formal), its greeting, the languages it replies in (English, isiZulu, isiXhosa, Afrikaans, Sesotho, Swahili, French, Portuguese; others get English), when a person can take over, and the most replies a month. **The price of a reply and this month's use are shown before switching it on.** The website chat has to be on first.
- **Try it**: chat with the assistant as a customer would, with your real answers and free times. Nothing is booked, changed, ordered or handed over, and test chats don't count towards the monthly limit. Each test reply costs the same as a real one (up to 100 a day).
- **Fixed: a long business name no longer pushes the website header off a phone's screen.** The name now wraps. Before, "Book now" and the menu were pushed out, the phone zoomed the whole page out, and taps landed in the wrong place (the chat button couldn't be tapped). Every template is now checked at phone width.
- **Fixed in CI: the template checks from 18.5b now run.** The colour checks on all 24 templates (their own colours and six others) were tagged for the "screens" runs, but those runs only ran the screen crawl. They now run everything tagged for them, including the new phone-width check.

### AI receptionist — Sprint 19.3 (the website chat)
- **When the owner switches the receptionist on, the website chat says so** ("You're chatting with an AI assistant…") and typed questions go to it. Its bookings, class places, tables and carts appear as **cards** with one clear action: pay the deposit, check out, or change or cancel.
- **The conversation carries on across the site's pages**, in the same tab.
- **While it works**, the chat says "The assistant is replying…" once, for screen readers too. If the receptionist is off, out of credits, over its cap, or can't be reached, **the business's own answers carry on** without the visitor noticing a break. The quick-question buttons and "Talk to someone" work as before.
- The chat code still loads only when someone opens the chat. Links in cards must be the business's own pages or secure (https) payment pages.

### AI receptionist — Sprint 19.2c (classes, tables, shop)
- **Class places**: the receptionist lists classes in the next two weeks, with the price, how it's paid and the places left, and books a place. It never overbooks. Paid places get a payment link and are held until paid.
- **Tables**: it offers only arrival times with room for the party and reserves one, with notes such as a birthday. Bigger parties than the restaurant takes online are passed to a person.
- **Shop**: it finds products with their options, prices and stock, and sends a **"Check out" link that fills the customer's cart on the website**, where they choose delivery and pay. The chat never takes card details, and the website re-checks every price and stock level.
- A class place or a table is changed or cancelled with the link in its confirmation, as before.

### AI receptionist — Sprint 19.2b (booking)
- **The receptionist books appointments for real**: it lists the business's services and prices, offers only times that are actually free (in the business's own time zone), and books with the customer's name, mobile number and consent. The same rules apply as the booking form: staff, hours, breaks, buffers, blocked time, notice and how far ahead.
- **Deposits**: when a service needs one, the customer gets a "Pay the deposit" link in the chat, and the time is held until it's paid.
- **Changing and cancelling** (when the owner allows it): bookings made in the same chat, or any upcoming booking once the customer types a **6-digit code sent to the phone or email on that booking**. Nobody can change a booking just by knowing someone's details, and the chat never reveals whether someone has a booking. The code goes by SMS when the business has credits, otherwise by free email. Cancelling follows the business's cancellation policy, stated before the customer confirms.
- Bookings made by the assistant show **"Booked by the AI assistant"** in the calendar, and the chat is marked as booked.

### AI receptionist — Sprint 19.2a (the receptionist)
- **Every business can switch on an AI receptionist on its website chat.**
  - It answers from the business's own website facts and the owner's own answers, and hands the chat to a person (stored with the customer, owner emailed) when asked, when it can't help, or for anything sensitive.
  - Tools that book, change bookings or take orders are offered only when the owner allows them. Booking is on by default; changing bookings and orders are off.
- **It never states a time or price no tool gave it**: any reply that does is replaced with an honest "I couldn't check that" and an offer of a person. It never claims to be a person.
- **Customers are told it's an AI**, and that the conversation is kept for 30 days. Conversations that led nowhere are deleted after 30 days (`website:sweep-conversations`, daily). Ones that led to a booking, an order or a hand-off are kept.
- **Each AI reply costs credits** (rate card "AI receptionist: a reply", 0.2 credits in South Africa until WURK sets it), within the owner's monthly cap and spending limit. When it's off, out of credits, over its cap, or WURK AI is unavailable, the chat carries on as the rule-based chat.

### AI receptionist — Sprint 19.1 (conversations with tools)
- WURK AI can now hold a **conversation with tools**: the AI asks for a tool (for example "free times on Saturday"), WURK runs it with the business's own permissions, and the AI answers from the result. It works with Anthropic, OpenAI and Google. Each step is logged and costed. If a provider fails mid-conversation, the next one carries on without repeating any action already taken.
- New AI tasks in Admin → AI: **AI receptionist** and **WURK's sales assistant**.

## [0.19.0] — 2026-11-18 — Sprint 18: Hardening

### Polish and acceptance — Sprint 18.6
- **Error pages in WURK's words** (403, 404, 419, 429, 500, 503): what happened and what to do next, in light and dark, with no internal details. They work even when the rest of the app can't load. Moving around the app shows the same words in place. An expired form goes back with a message instead of a dead end.
- **Beta acceptance script** for PRD criteria 1–12 (`docs/uat/acceptance-script.md`): each step, the expected result, and who runs it, with a bug-bash process. Criteria 2 and 12 run on staging in Sprint 17.
- **Release checklist** (`docs/runbooks/release-checklist.md`), including a screen-reader check before each release.
- **Sprint plan**: Sprints 19–25 for the African market (AI receptionist, premium templates, two-way WhatsApp, mobile money, easy setup and money tools, languages and light on data, reach and trust), then Sprint 17 (cloud and going live).

### Accessibility — Sprint 18.5b (keyboard, no dragging, every template's colours, statement)
- **The main journeys are tested with the keyboard alone**: signing in (pasting the one-time code), booking an appointment, buying something, adding and moving a section in the page editor, and Ask WURK. Focus is checked to be visible at every step.
- **Nothing needs dragging** (WCAG 2.2): the page editor has **"Add section"** (a list of every section; it goes in after the selected one) and **"Move up" / "Move down"** above a selected section's fields and on its toolbar.
- **Booking times and class lists are one Tab stop**: the arrow keys, Home and End move between the choices. Before, a day with 30 free times took 30 Tab presses to reach "Your name".
- **Focus goes back where it came from** when any dialog or panel closes. Dialogs opened from a plain button (Ask WURK, confirmations) left focus at the top of the page.
- **All 24 website designs pass WCAG 2.2 AA on every page in their own colours, and on their home page in six very different brand colours.** Checked in CI on every change. A design can be previewed in other colours (`?primary=#rrggbb&secondary=#rrggbb`).
- **Accessibility statement** at wurk.co.za/accessibility (linked in the footer): what WURK aims for, what works, how it's checked, what isn't perfect yet, and how to report a problem.

### Accessibility — Sprint 18.5a (every screen checked, WCAG 2.2 AA)
- **Accessibility crawl of every screen** in CI: every GET route that shows a page — the back office, Admin, the agent area, sign-in and signup, the marketing site and help centre, and the pages a business's customers see (booking, class and table pages, orders, the public site). 131 screens, each in the **light and the dark theme**, on **desktop and mobile**: no serious or critical WCAG 2.2 AA issue (including target size), and every control reached with Tab stays visible (WCAG 2.2 "focus not obscured"). `php artisan wurk:screens` creates a business with a record behind each detail screen and lists them. A route that isn't a page (files, data for scripts, redirects) is reviewed in one list, and a new route that can't be resolved fails the crawl.
- **Fixed**:
  - On phones, the bottom navigation hid the control someone had tabbed to near the bottom of the screen (on 30 screens), and the sticky header could hide it at the top. The page now scrolls focused controls clear of both.
  - In a dark theme, the labels on the marketing site's contact form and on signup were light grey on their white card. Those pages are light-only now.
  - The page editor's buttons in its header were light-on-white in a dark theme. The editor is light-only, like its canvas.
  - The editor's first-use tips covered the block list for keyboard users. Tabbing away, or Escape, now closes them, as tapping elsewhere already did.
  - The coupon form's discount amount had no label for screen readers.
  - A button lost its name for screen readers while it was saving (its label was hidden behind the spinner). Seen once in 18.0b on Support settings; it affected every button with a loading state.

### Resilience — Sprint 18.4c (Admin → System, backups, restore drill)
- **Admin → System**: the central database's and every shard's migrations (up to date or how many waiting), the businesses on each shard against its capacity, the latest backup of each part (size, where it's kept, overdue), the latest restore drills against the targets (data lost ≤ 15 minutes, back within 4 hours), and recent business moves and restores. Engineering and Support can see it.
- **Backups report in**: backup jobs call `php artisan system:backup-taken <target>`. With `BACKUP_TARGETS` set, **Watchtower raises a problem** when a part has had no backup for `BACKUP_MAX_AGE_HOURS` (26).
- **Restore drills are recorded** with `php artisan system:drill-recorded` and judged against the targets. `scripts/dr-drill` runs a timed drill on a local multi-shard MySQL setup: a lost shard, and one business losing its customers. Locally, 300 businesses: the shard was back in 5 s, the business in 4 s.
- **`php artisan shards:repoint <shard>`**: points a shard at a restored copy of its database, only once the copy passes the health check.
- Fixed: moving a business between shards didn't update the shards' business counts, so new businesses could have been placed on a shard that was already full.
- `docs/runbooks/restore.md` now covers restoring a whole shard, the central database and files; the canary rollout; backups; and the drill.

### Resilience — Sprint 18.4b (canary shard rollouts, dates past 2038)
- **`shards:migrate` migrates the canary shard first** (`WURK_CANARY_SHARD`, otherwise the first by name) and health-checks it before touching any other: it answers, it has every migration WURK ships, and every business table can be read. Every shard is checked the same way after its migrations. On a failure the rollout stops, and **the migrations that run applied to that shard are rolled back**. `--canary` migrates only the canary, so it can be watched before the rest.
- **The release step now migrates the shards too.** The image's `migrate` command ran only the central database's migrations; it now runs `shards:migrate` straight after.
- **Year 2038**: every `TIMESTAMP` column (central database and shards) becomes `DATETIME`, keeping precision, nullability, defaults and comments. MySQL's `TIMESTAMP` can't hold dates after 19 January 2038 — bookings, subscription ends and retention dates would have failed. On MySQL, `timestamp()`, `timestamps()` and `softDeletes()` now create `DATETIME` columns anyway, so a new shard or a fresh install never has a column that stops in 2038. New migrations must still use `datetime()`, `datetimes()` and `softDeletesDatetime()` (architecture test), and `make:migration` writes `datetimes()`.

### Resilience — Sprint 18.4a (move, restore and remove a business)
- **`php artisan tenants:move <business> --to=<shard>`**: copies every row of the business to another shard, compares the copies (rows and a SHA-256 of every row, table by table), and only then switches. The business's pages say "being moved to a new server — back in a few minutes" (503) for that time. If anything fails, it stays where it was and the partial copy is removed. The old copy is kept for 7 days, then removed by `tenants:clear-moved` (daily 04:13). Needed to rebalance shards as WURK grows.
- **`php artisan tenants:restore <business>`**: restores **one** business from a shard backup restored as a separate database (the `restore` connection, `RESTORE_DB_*`), without touching the other businesses on the shard. Either `--replace` (what it has now is saved to a file first, and put back if the restore fails) or `--to=<shard>` (its current rows stay on the old shard for 7 days). This is WURK's side of decision 16-C.
- Every move and restore is recorded (`tenant_moves`). See `docs/runbooks/restore.md`.
- **Archived businesses can be removed for good**: their rows and their files. **Agent demo sites are removed for good 7 days after they're archived** (carried over from Sprint 14).

### Performance — Sprint 18.3b (load testing)
- **`php artisan wurk:seed-load`**: load-test businesses spread over the shards — an owner who can sign in, customers, a bookable service with hours, bookings over the next 14 days, products — and `storage/app/load-test.json` for the scripts. Safe to re-run; refused in production.
- **k6 scripts** (`load/k6/journeys.js`): public site, booking times, back office (signed in) and sign-in, mixed as real traffic. Profiles: `smoke` (any machine; checks the journeys work) and `target` (1,000 requests a second for 15 minutes; 95% within 300 ms; < 0.1% errors) for staging in Sprint 17. CI runs the smoke profile with the performance gate.
- **`WURK_LOAD_TEST_TOKEN`** (staging only, refused in production): test machines can play many separate visitors, so per-visitor rate limits behave as for real people.
- `docs/performance/load-testing.md`: targets, journeys, how to run on staging, what to do when a journey misses.

### Performance — Sprint 18.3a (fair queues, no N+1)
- **Three queues, in priority order** — `critical` (booking messages), `default`, `bulk` (campaigns, exports, Watchtower's AI). Workers run `queue:work --queue=critical,default,bulk`: a customer's booking confirmation never waits behind another business's campaign.
- **Campaigns are sent in the background, in batches of 200** — no longer inside the owner's request ("Send now" with 50,000 customers would have timed out) or one business at a time in the scheduler. Each campaign has at most **one job waiting** at a time, so businesses' campaigns take turns. The campaign list shows progress ("120 of 1,000 done"). Customers who withdraw consent after a campaign starts are skipped (POPIA).
- **Booking messages are queued** (critical queue, after the booking is saved) instead of making the customer wait for the SMS or email provider.
- **Query budgets in CI**: customers, leads, today's bookings, products, orders, campaigns, pages, enquiries and the team page are loaded with 1 and 26 rows; the number of queries may not grow with the rows. Found and fixed: the team page queried each member's roles separately.
- Watchtower watches all three queues for backlogs.

### Security — Sprint 18.2b (security emails, "Confirm it's you")
- **"Was this you?" emails**: when an account is signed in to on a device it hasn't used before (browser and system, partial internet address), when the password changes, and when two-step sign-in is turned on or off — with exactly what to do if it wasn't them. Not on the first device, not again on a known one. (People with only a phone number see their devices under Account → Security; no SMS per sign-in.)
- **"Confirm it's you"** before downloading all of a business's data: the password, or a code sent to the person's email or phone — valid for 15 minutes; signing in with a password or code counts, a remembered device doesn't. Available to every module as the `confirmed` middleware.

### Security — Sprint 18.2a (isolation sweep — acceptance criterion 7)
- **Automated isolation test over every route**: two businesses on the same shard (the case where only WURK's scoping keeps them apart); the other business gets a row in **every table** — its shard and its rows in the central database — with every text column marked. Alpha's owner then calls **every back-office route, every method** (≈300 requests), and a visitor calls **every route on Alpha's website address** (bookings, orders, record links, payments, campaign links, the portal) with Bravo's IDs, tokens and references. No response may contain Bravo's data, none of Bravo's rows may change, nothing may crash. New routes are covered automatically. The sweep also proves it would catch a leaky route. Runs on SQLite and MySQL.
- Static rule: models can't be filled from `$request->all()`, `input()` or `except()` (mass assignment) — CI fails.

### Security — Sprint 18.1b (scanning, disclosure, trust)
- **Security checks on every change** (new CI job, about a minute, drafts included): `composer audit` (any advisory fails), `pnpm audit --prod` (high/critical fails), **gitleaks** on the PR's commits, and **WURK's own Semgrep rules** (eval, unserialize, shell, SQL from variables or request input, saving `$request->all()`, predictable secrets, unescaped request data in Blade, raw HTML in React). **OWASP ZAP baseline** scans the running back office with the performance gate; a page without clickjacking protection or a CSP, or a cookie without SameSite, fails (the other headers and HttpOnly are enforced by tests).
- **Dependabot**: grouped weekly updates for PHP and JavaScript, monthly for GitHub Actions and the Docker image.
- Static files served by the production server (built scripts, images) now carry the basic security headers too, and no `Server` header (`docker/production/Caddyfile`).
- **`/.well-known/security.txt`** on WURK's addresses (RFC 9116), **wurk.co.za/security** (how to report a security problem — reply within 3 working days, safe harbour for good-faith research) and **wurk.co.za/trust** (how WURK looks after businesses' data, in plain words), linked from the footer.
- **OWASP ASVS Level 2 self-assessment**: `docs/security/asvs-l2.md` — every control with how WURK meets it and the test that proves it, plus open gaps.

### Security — Sprint 18.1a (baseline)
- **Libraries with security advisories updated**: Laravel 13.38 → 13.42 and Symfony 7.4 components (routing, HTTP foundation/kernel, mime and others) — `composer audit` now clean. The rich-text editor's `happy-dom` (a server-side DOM it bundles but WURK never runs) is pinned to its patched release — `pnpm audit --prod` clean.
- **Security headers on every response**: a **Content Security Policy with a per-request nonce** on every back-office and platform page (only WURK's own scripts run; styles, images, media and connections limited to WURK and where uploads are stored); no framing; `nosniff`; strict referrer and permissions policies; **HSTS** over HTTPS (with subdomains on WURK's own domain only). Pages with their own policy (public websites, record links, payment hand-offs) keep it. `WURK_CSP=report-only` or `off` for a careful rollout.
- Session cookies are HTTPS-only wherever WURK runs on HTTPS (unless `SESSION_SECURE_COOKIE` says otherwise).
- **`TRUSTED_PROXIES`** (new): behind the load balancer WURK now sees each visitor's own IP (rate limits, audit) and HTTPS — previously it would have seen the load balancer for everyone.
- Every public route that changes something is rate-limited — **checked in CI**, so a new unthrottled one fails the build. The unused `/storage/{path}` file routes are gone.
- Browser tests fail if the Content Security Policy blocks anything on a page.

### Added — Sprint 18.0b (Watchtower: AI explanations, slow pages, uptime)
- **WURK's AI explains each problem worth explaining** (high or critical, back after a fix, or a normal one that keeps happening): it reads the error, the trace, the lines of WURK's own code where it happened (from the running release) and earlier problems in the same file, then writes what broke and for whom, the likely cause, a suggested fix with a test, and its confidence. The explanation leads the email and the fix request. It can raise severity, never lower it. In the background, at most 50 a day (`WATCHTOWER_AI_DAILY_CAP`), on WURK's own AI account; **Explain again** on the problem page. High problems wait up to 3 minutes for it; critical ones never wait.
- **Slow pages**: response times sampled per route per hour; a route where more than 5% of requests take over 300 ms (the PRD's p95 budget), or five take over 2 seconds, becomes a problem; the slowest routes of the last 24 hours are on the Watchtower page.
- **Uptime**: the external uptime checker's webhook (`/_wurk/uptime/{WATCHTOWER_UPTIME_TOKEN}` — Better Stack, UptimeRobot or plain JSON) records each outage; when it's over, HQ is emailed how long it lasted and **what Watchtower saw meanwhile** (usually the reason). Uptime % over 30 days per monitor.

### Added — Sprint 18.0a (Watchtower: platform monitoring)
- **Admin → Watchtower**: every server error, browser crash, failed job, failing or missed scheduled task, backed-up queue and failing system check (central database, every shard, cache, file storage) — **grouped into problems** (the same bug across businesses and orders is one problem), worst first, with how often, since which release, which businesses, and the trace.
- **Emails to HQ**: critical and high problems straight away — **one email per problem**, again only if it comes back after a fix, gets ten times worse or more serious; recoveries are announced; everything else in a **daily report at 08:00 SAST** ("all quiet" when it is). Addresses set in Admin (up to 5).
- Every email and problem page carries a **fix request** — a self-contained report to paste to engineering. **Personal data is removed** before anything is stored (emails, phone numbers, IDs, quoted values; no request data at all).
- **Mark fixed in a release** — if it happens again, it's flagged as a regression. Acknowledge, ignore, reopen; quiet problems resolve after 7 days.
- `/health/heartbeat` for the external uptime checker: 503 when the scheduler stops.
- New **Engineering** platform role (`watchtower.view`, `watchtower.manage`); Support can view.

## [0.18.0] — 2026-11-15 — Sprint 16: Self-service and support

Help centre with 30-second videos and "?" on every screen; the "Ask WURK" assistant (answers from help and the business's own figures, changes confirmed first with undo; 50 free questions a month); support tickets with help-first deflection, the page and last error attached, screenshots, WURK's inbox (assign, priority, notes, canned and AI-suggested replies, reply targets by package in business hours) and ratings; consent-based support access (view-only by default, up to 2 hours, sensitive actions always blocked, audited on behalf); business health for WURK's success team (nightly score, reasons and next steps, MRR at risk, weekly digest); "Your data" full export and 30-day "Recently deleted". Release steps: docs/deployment/docker.md (v0.18.0 rows).

### Added — Sprint 16.6c (deleted customers, cancelled bookings)
- **Customers can be deleted** (contact page, `contacts.manage`): hidden everywhere and **never in a campaign** while deleted; restorable from Recently deleted for 30 days, with their history. After that their details are **erased** exactly as for a customer's own request (name, phone, email, notes, consent; what they wrote in forms and chats) — once.
- **Cancelled bookings can be put back** from Recently deleted for 30 days while they're still ahead and **their time is still free** for the same person; the customer is told as for a new booking. Not for bookings with a deposit (refunded when cancelled) or online meetings (their link was removed) — the reason is shown. A cancelled booking stays in the history after 30 days.

### Added — Sprint 16.6b (recently deleted)
- **Settings → Recently deleted**: what was deleted in the last 30 days, with **Restore**; each kind shown only to people who manage it. After 30 days it's removed for good (nightly).
- **Products** (with their options and stock) and **shop categories** (with the products that were in them) now go to Recently deleted instead of being deleted for good; their web addresses stay reserved meanwhile.
- **Booking services** can now be deleted: off the booking page at once, while bookings already made keep the service (name, moving, messages, the customer's manage page). After 30 days a service with bookings stays hidden so those bookings keep its name.
- **Campaign drafts** can now be deleted (sent and scheduled ones can't); a deleted draft can never be sent.
- **Website pages** join the same list (already restorable); after 30 days they go for good with their published versions and old addresses.
- Platform: `RecentlyDeleted` registry (list, restore, purge per kind).

### Added — Sprint 16.6a (your data: full export)
- **Settings → Your data** (`data.export`; owners): **Export everything** builds one ZIP in the background — a CSV per area (customers and their history, products and stock, orders and items, services, bookings, campaigns, coupons, website pages, patients and their documents' list) and the files (website photos at full size; patient documents, decrypted) — and emails a **signed link valid for 24 hours** (only for signed-in people allowed to export). Deleted after 24 hours.
- Only what the person may see: health records only with `records.view`; each document read for the export is logged like any other access. Secret-looking columns (tokens, hashes, keys, passwords) never leave; cells that spreadsheets would run as formulas are kept as text; a README lists what's inside.
- One export at a time, three a day; requested, ready and downloaded are audited.
- WURK support can never export a business's data, whatever access the owner gives.
- Platform: `DataExports` registry — each module offers its own tables and files.

### Added — Sprint 16.5 (business health)
- **Admin → Business health** (`health.view`; Support and Finance roles): every business scored **nightly** (0–100: healthy 80+, watch 50–79, at risk below 50) from what each part of WURK sees, each with **a plain reason and a suggested next step** — e.g. "No one has signed in for 34 days → Call the owner". Signals: no sign-ins (or never), failed payment / suspended / trial ending, website not published a week in, out of credits while using them, support tickets waiting past target / rated "not good" / many this month, and server errors.
- **MRR at risk** by grade; "needs attention" first, sorted by MRR, lowest score, biggest drop or name; filter by grade, package or name; **CSV export**; the score's trend since the last run.
- **Weekly digest** (Mondays) to WURK's success team: newly at risk this week, then the most MRR at risk — with what to do. Address set on the page.
- Server errors are now counted per business per day (no details; the logs keep those).
- Platform: `HealthSignals` registry — each module contributes its own signals; one failing never hides the others. SSL/DNS for custom domains joins in Sprint 17.

### Added — Sprint 16.4 (consent-based support access)
- **WURK asks, the business decides**: from a ticket, WURK support asks for view-only or full access with a reason; the owners are emailed and see a banner. **Support access** (Settings; `support.access`) shows the request: **view-only by default** or full, for **15 minutes to 2 hours**; approve or decline.
- **While WURK is in**: a banner on every screen for both sides (whose back office, which level, until when); **view-only refuses every change**; full access still **never** touches payouts, bank and payment details, billing and credits, the team and roles, security settings or health records; WURK staff can't see or decide on their own access.
- **Ends at once** when an owner says so, when time runs out, or when WURK is done.
- **Audited as "WURK staff: name (on behalf of the business)"** — actor type `support`, with the staff member as the impersonator on the business's audit chain.
- Platform: `SupportSessions` contract (nobody, by default); Access grants WURK staff the business's screens minus the never-list only during an approved session; Identity's workspace check accepts it.

### Added — Sprint 16.3b (support inbox)
- **Assign** tickets to anyone on WURK's support team (they're emailed, and hear about the business's replies); **priority** (urgent first); views: **mine, unassigned, first reply late, due within an hour**, and by priority; a banner when tickets are past target.
- **Internal notes** — only WURK sees them; never emailed or shown to the business.
- **Canned replies** with `{name}` and `{business}` filled in; most used first.
- **Suggest a reply**: a draft from the help centre with the articles it used, for staff to check and edit — or a nudge to write the missing article.
- **Admin → Support inbox → Targets and canned replies**: first-reply hours per package, managed and others; business hours and days; the inbox email. New tickets use them; open ones keep theirs.

### Added — Sprint 16.3a (support tickets)
- **Contact support** (every back office: Settings menu, "?" help, Ask WURK): **help first** — matching articles and an answer from them (free) — then the ticket. It carries **the page, browser and last error** automatically (shown, and removable) plus up to 3 **screenshots**, re-encoded on upload so nothing hidden survives, and kept private.
- **Your tickets**: the conversation, replies (reopen a solved ticket by replying), **"How did we do?"** when solved. Everyone sees the tickets they opened; owners (`support.tickets`) see all of the business's.
- **Admin → Support inbox** (`support.manage`, given to the Support role): every business's tickets, soonest due first; the business, package, page, browser and last error beside the conversation; reply, or reply and solve; status; late first replies flagged.
- **First-reply targets (decision B)**: Starter 24, Growth 8, Pro 4, managed 2 hours — in business hours (weekdays 08:00–17:00 SAST); shown to the business.
- **Emails both ways**: new tickets and business replies to WURK's support inbox (`WURK_SUPPORT_EMAIL`); WURK's replies to the person who opened the ticket.
- Ai: `HelpAnswers` contract (answers from the help centre only, with sources; also for 16.3b's suggested replies). Plans: subscriptions include the package type.

### Added — Sprint 16.2 ("Ask WURK" assistant)
- **"Ask WURK"** (✨ in every business back-office header): ask how to do something — answered from the help centre, with the articles linked — or ask about your own figures ("how many bookings tomorrow?", "best seller this month?"), read-only from the reports you may see.
- **Changes on request, confirmed first**: "add Saturday 9–1 for Thandi", "create a 10% December coupon", "draft a win-back email" — shows exactly what will change; nothing happens until you confirm (within 30 minutes); checked like the screen itself; your role and package decide what it can do; logged in the audit trail; **Undo** while it still can be (unused coupon, unchanged hours, unsent draft). Campaign drafts are never sent by the assistant.
- **Allowance (decision A)**: 50 free questions a month per business, then the rate card's "Ask WURK: a question" price (1 credit in South Africa) — asked before spending, refunded if WURK AI can't answer; changes are free; a monthly cap. Free questions, cap and on/off in **Admin → WURK AI**; the assistant's model and fallback are chosen there too.
- Privacy: only the question, matching help and totals go to the AI provider — never customers' names or contact details. Questions nothing answered are counted by their words for WURK to write next.
- Platform: `AssistantTools` registry — modules offer read tools and change tools (preview, apply, undo); Help: `HelpSearch` contract.

### Added — Sprint 16.1 (help centre)
- **help.wurk.co.za**: categories, articles and **30-second videos** (on WURK's own storage — no third-party players or cookies), search, "Was this helpful?". Server-rendered; text rendered safely.
- **Admin → Help centre** (`help.manage`): write in Markdown, add images and a video, link each article to the screens it helps with; see views, helpfulness and **searches that found nothing** (words only).
- **"?" on every back-office screen** opens that screen's help in a side panel, with search. **"What's this?"** on key fields (auto top-up, VAT registration, campaign audiences, coupon limits, running cost).

## [0.17.0] — 2026-11-11 — Sprint 15: Reports and campaigns

Business reports (sales, bookings with utilisation, customers, leads, stock, takings and VAT, referrals; any dates; per branch; highlights; CSV/PDF; owners' summary email), website analytics without cookies, email and SMS campaigns with coupons, WURK's SaaS metrics (MRR, ARR, churn, cohorts, movement, revenue, agents, credits, at-risk businesses), profitability (costs, profit per package, margin alerts, pricing what-if, provider reconciliation), auto top-up and the monthly usage summary. Waiting on Meta-approved templates: WhatsApp campaigns and the weekly WhatsApp summary (email until then). CI: MySQL tests in five parts, 12 minutes each. Release steps: docs/deployment/docker.md (v0.17.0 rows).

### Added — Sprint 15.6 (closing the spec gaps)
- **Bookings utilisation**: booked time ÷ working time (each person's hours less time off; no-shows count as booked).
- **Any dates**: "Choose dates" on Reports and Admin → Metrics (exports too); up to two years.
- **Reports → Referrals**: sales from referred customers, rewards cost, owed in wallets, and a link to the full referral reports.
- **Admin → Metrics → At risk**: paying businesses no one has signed in to for 30+ days, with their MRR.
- **Net revenue by package and country** in Admin → Metrics → Revenue.
- **Campaign phone preview**, filled in with a sample first name and the opt-out.

### Added — Sprint 15.5c (provider reconciliation)
- **Admin → Reconciliation** (`costs.manage`): upload any provider's statement CSV (decision B), map its columns, and match it against WURK's delivery log — by the provider's message ID, or by number (hashed as WURK keeps it) and South African day; repeats counted. Shows matched, **on the statement only** (billed, not sent), **in WURK only** (sent, not billed — including sends with no provider ID), unreadable lines, and the statement total against the expected cost. Unmatched lines download as CSV.
- **The statement is never stored**: held encrypted in the cache for 30 minutes at most, clearable at once; the run is logged with counts only.
- Messaging: `DeliveryLog` contract.

### Added — Sprint 15.5b (auto top-up, usage summary)
- **Auto top-up** (Billing page → Credits): when credits run low, buy the chosen pack with the saved card (the usual saved-card path), within an optional monthly limit (excl. VAT). Queued, so it never slows a send; never retried; **every outcome emailed** (topped up, declined, limit reached, no saved card) and logged.
- **Monthly usage summary** email on the 1st (from 08:00 in the business's time, once a month): credits used by channel, what's left, automatic top-ups. On by default; can be switched off. `billing:usage-summaries` runs hourly.

### Added — Sprint 15.5a (profitability)
- **Admin → Profitability** (`costs.manage`: super admin, finance): what each SMS, WhatsApp and email costs WURK (per 1 000 messages) and WURK's **running cost per business per month** (decision A — default or per package); empty means **not set, never guessed**. A **pricing "what if"**: MRR at a new monthly price if today's paying businesses stayed.
- **Admin → Metrics → Profit**: per package — businesses, revenue, provider costs, running costs, profit, margin — and **margin alerts** (businesses whose messages cost more than they paid). Costs that aren't set are named.
- The credit usage roll-up also counts messages (providers bill per message).

### Added — Sprint 15.4b (WURK's SaaS metrics, continued)
- **Admin → Metrics** also shows **Revenue** (received excl. VAT — including payments later refunded or charged back — less credit notes and chargebacks = net; VAT collected; failed payments; by purpose), **Agent commission** (earned, reversed, paid out; payable and pending now), **Credits used** by channel, **MRR movement** (opening + new + expansion + reactivation − contraction − churn = closing) and **cohort retention** (six months).
- **Download CSV** of the metrics.
- **Credit usage roll-up**: `credits:rollup-usage` nightly (01:30) into a central table; `--since` backfills from each business's ledger history (run once after deploying).

### Added — Sprint 15.4a (WURK's SaaS metrics)
- **Admin → Metrics** (`metrics.view`: super admin, finance): **Subscriptions** — MRR and ARR (excl. VAT), paying, on trial, new, lost, in grace, suspended, average revenue per business, churn, trial conversion and estimated lifetime value, by package and country; compared with the period before; highlights.
- **Daily subscription snapshots** (`plans:snapshot-mrr`, 23:50): each business's subscription and MRR. **History starts on deploy** — comparisons, new, lost and churn fill in from then (the page says so).
- Report section cards are shared between business reports and Admin → Metrics.

### Added — Sprint 15.3b (coupons)
- **Customers → Coupons**: amount or % off, for the shop and/or booking deposits; minimum spend, last day, total uses, once per customer (by a one-way key from their phone), optionally for a campaign; switch off.
- **At the shop**: a coupon field in the cart, quoted by the same pricing checkout uses; off the goods, never delivery; **commission on what was charged**; given back when an order is cancelled or never paid.
- **On booking deposits and classes**: the stored deposit is what's due; a code covering it all confirms the booking at once; given back on cancellation, expiry, or if payment can't start.
- **Campaign results** show coupon redemptions and the sales they brought. New audience **"Your top referrers"** while the referral programme is on (Platform `AudienceSegments`; Referrals registers it).

### Added — Sprint 15.3a (campaigns)
- **Customers → Campaigns** (`campaigns.manage`; packages with *Campaigns & offers*): **email** (free) or **SMS** (credits) to customers **who agreed to marketing** — everyone, seen in the last 30 days, not seen in 60+ days, or one branch.
- **Credit estimate before sending** (the balance, capped by any spending limit); refused when it won't cover it. **Test send** to yourself; **send now or schedule**. `{first_name}` in the subject and message.
- **Opt-out on every message** (one click; consent withdrawn in CRM, logged); email `List-Unsubscribe`. **Results**: sent, failed, opened (email, indicative), clicked — links tracked through the business's site and signed (no open redirect).
- **Ready-made**: "We miss you" (60+ days) and "Thank you" (recent), with suggested wording.
- CRM: `Audiences` contract.

### Added — Sprint 15.2 (website analytics)
- **Reports → Website**: visitors, page views, top pages, where visitors came from (Google, Facebook, Instagram, WhatsApp, a campaign's `utm_source`, or Direct), and the orders and bookings each source brought.
- **No cookies, no script, no consent banner**: counted on WURK's servers (pages revalidate, so revisits count too); visitors are a one-way hash with a random daily secret kept two days — no IP stored, not traceable across days; bots, link previews and prefetches skipped.
- Only orders and bookings made on the public site are credited to a source.

### Added — Sprint 15.1b (more reports, export, summaries)
- **Takings and VAT** (first section): everything taken — shop, bookings, in-store sales — after refunds; **VAT** (included in prices, at the country's rate) **only once the business says it's VAT-registered** (**Settings → VAT registration**, owners).
- **Leads**: new leads by source, won of those closed, median first response. **Stock**: out of stock, lowest stock, didn't sell in the period (shown as "right now").
- **Download** any report as **CSV** or **PDF**.
- **Owners' summary email**: weekly (Mondays) by default, monthly (the 1st) or off — from 07:00 in the business's time, once per period (`reports:send-summaries`, hourly). By email until the WhatsApp template is approved (decision D).

### Added — Sprint 15.1a (business reports)
- **Reports → Overview** (`reports.view` — owners and branch managers; managers see only their branches): this month, last 7/30 days, this quarter or year, **compared with the period before**, per branch or combined, with **plain-language highlights** at the top.
- **Shop sales**: after refunds, orders, average order, by day, best sellers, payment methods.
- **Bookings**: bookings, value (from service prices), no-show rate, busiest times, outcomes.
- **Customers**: seen, new vs returning, repeat rate, average lifetime value, and customers not seen in 60 days.
- Each module supplies its own section through Platform's `BusinessReports` contract; CRM records what each purchase was paid (from the purchase notices) for lifetime value.

## [0.16.0] — 2026-11-09 — Sprint 14: Agents

WURK's agents: the sponsor hierarchy, referral links and attribution, commission on subscription payments (up to 7 levels, percentages set by the super admin), WURK's refund window and clawback, EFT payout batches with remittance advice, banking details, the agent area (dashboard, businesses, earnings, team, payouts, marketing kit), and demo sites with "Make it yours". CI: MySQL tests in five parts. Release steps: docs/deployment/docker.md (v0.16.0 rows).

### Added — Sprint 14.8b ("Make it yours")
- **Claim link** for an agent's demo (signed; works until the demo expires): on the demo's banner and the agent's Demo page (copy, **send on WhatsApp**).
- **Signup for that demo**: name and address filled in, no design step; the prospect may keep the demo's address or choose another.
- **Completing it turns the same business into theirs** — pages kept, demo restrictions lifted, they become the owner — then the agent's access ends and the business is credited to them (source `demo`). Damaged or expired links get the normal signup with a plain message.

### Added — Sprint 14.8a (agents' demo sites)
- **Agent area → Demo site**: a real business marked as a demo, built from one of the industry templates and published at once, with the agent as owner; one active per agent; edit it in the back office, show a QR code, delete and remake.
- **On a demo**: a "Demo site made by a WURK agent" banner; `noindex` (header and meta); **payments** (methods, checkout, deposits, EFT details) and **outgoing messages** (SMS, WhatsApp, customer emails) switched off with a plain reason.
- **Expiry**: reminders to the agent on days 10 and 13; archived on day 14 (`agents:sweep-demos`, daily 03:15) — offline, address freed, hidden. Archived demos' data is purged permanently in Sprint 18.
- **Admin → Businesses**: demos labelled and filterable; archived businesses hidden unless "Archived" is chosen.
- **Release note:** demos need the industry templates installed (`website:install-templates`), as production setup already does.

### Added — Sprint 14.6b (agent area: earnings, team, payouts, marketing kit)
- **Earnings**: every commission line (date, business, level, amount, payable date; refunds shown) for a period, and as CSV for the agent's records.
- **Team**: the downline by level (up to 7) — names, businesses onboarded, suspended — counts only, never others' earnings.
- **Payouts**: the agent's payouts with bank reference, masked account and status (being paid · paid · bounced); cancelled batches hidden.
- **Marketing kit**: link (copy), QR download, a ready message with **Share on WhatsApp** and copy.
- CI: Agents' tests moved to MySQL part 4 (part 2 reached 8m15s).

### Added — Sprint 14.6a (agent dashboard and My businesses)
- **Agent dashboard** (`app.wurk.co.za/agent`): businesses onboarded (total, this month); active, at risk (payment overdue) and churned; commission available, pending and paid out; earned this month; **next payout** — in the next batch or why not, by finance's own rules; what becomes payable in the next 30 days; 12 months of earnings (bars, with a table for screen readers).
- **My businesses**: package, status (trial · new — first payment due · active · at risk · churned), monthly subscription and the commission earned from it; at-risk first. Agents see only their own.

### Added — Sprint 14.5b (settling agent payout batches)
- **Mark paid** (once the bank has paid; locks the batch): each agent is emailed a **remittance advice** — amount, bank reference, the account it went into (masked), and the businesses it covers since their previous payout.
- **Mark bounced** on one payment (in a paid batch, once): the money returns to the agent's balance and they're emailed a link to check their banking details. Both actions logged.

### Added — Sprint 14.5a (agent payout batches)
- **Admin → Agent payouts** (`agents.pay` — Finance and the super admin): a minimum payout (none until set); a **preview** of who's included, **held** (banking details changed in the last 7 days) and skipped, with reasons (no banking details, below the minimum, suspended, owes WURK).
- **Making a batch** reserves each amount in the agent's ledger at once, so nothing is batched or paid twice; reference `WURK-AG-YYYYMMDD-NNN`.
- **EFT CSV** (holder, bank, branch code, account type, account number, amount, reference): account numbers decrypted only for the file; refused if an agent's banking details changed after the batch was made; spreadsheet-formula safe; not cached; every download logged. **Cancel** an unpaid batch to release the reservations.

### Added — Sprint 14.7 (agent banking details; the agent area begins)
- **Agent area** at `app.wurk.co.za/agent` (agents only; `agent` is now a reserved handle): their link and commission; the full dashboard follows in 14.6.
- **Banking details**: a change is confirmed with a code to the agent's phone (email if none) before it's saved, and held encrypted in the session meanwhile; account numbers encrypted at rest, shown masked, never logged; the change date is kept so a payout can be held after a recent change (14.5).
- `php artisan agents:create <contact>` makes someone an agent (as Admin → Agents does) — used by the test setup.

### Added — Sprint 14.4 (WURK's refund window and clawback)
- **Admin → Billing settings: refund window** (default 30 days; 0 = no refunds). Credit notes are refused once a payment's window has closed; agent commission on a payment becomes payable when it closes (at once with 0).
- **Refunds within the window** reverse agent commission in proportion — cumulatively, so a full refund lands exactly on zero (before anything is paid).
- **Record a chargeback** (Admin → business billing, paid card payments; WURK has no dispute feed): reverses that payment's commission in full; if it was already paid out, the agent owes WURK — shown on Admin → Agents and flagged after 90 days, recovered from future commission (decision C).

### Added — Sprint 14.3 (agent commission)
- **Commission** on each paid WURK subscription (excluding VAT; not credits): the business's agent earns "self", each sponsor up earns their level — at the percentages WURK's super admin sets in **Admin → Agent commission** (self plus up to 7 levels; 0% until set; logged; finance can view). Each agent earns only within their own commission period; suspended agents are skipped without shifting levels. Append-only ledger, once per payment; pending until refunds close (30 days — a setting in 14.4). **Admin → Agents** shows each agent's available, pending and paid-out commission. Billing gains a `SubscriptionPayments` contract.

### Added — Sprint 14.2 (agent attribution)
- **Agent links** `wurk.co.za/a/CODE` (and QR codes in Admin → Agents): remember an active agent for 90 days across wurk.co.za and its sub-addresses (a cookie holding only the public code); first link wins; suspended agents' links do nothing.
- A business **created during signup** is credited to that agent — never businesses created by staff in Admin.
- **Admin → Business → Agent**: see and correct who brought a business (logged; finance can look). Admin → Agents shows each agent's link, QR and business count.

### Added — Sprint 14.1 (agents and the sponsor hierarchy)
- **Admin → Agents** (new Agents module; `agents.view` / `agents.manage` — finance and support can view): add agents (their WURK ID, a 7-character referral code), place and move them under a sponsor (loops refused), suspend them, and set commission for life or N months from each business's start; direct and whole-team counts. Every change in the platform audit log.

## [0.15.0] — 2026-11-08 — Sprint 13: Referral engine

Referral programme rules, links and QR codes, commission (pending then available after the business's return window), wallets, Record sale, the customer portal (sign-in by code or password, POPIA consent, data copies and deletion), payouts, My WURK, referral reports and branch settlements for wallets. Release steps: see *Version-specific release steps* in docs/deployment/docker.md (v0.15.0 rows).

### Added — Sprint 13.6c (spending the wallet)
- **Wallet at shop checkout and on booking and class deposits**, for customers signed in to the business's portal: "Use R… from your wallet" (bookings: "up to", as the form knows the price, not the deposit). The site's checkout has no session, so the portal issues a **signed wallet pass** (bound to the business and customer; 15 minutes) that the server checks before spending.
- Card payments ask for and check **only what's due**; ledgers record only cash received; paid wholly from the wallet is paid at once. **Rewards on the full amount** (decision E).
- **Refunds** return the wallet part to the wallet and the rest to the card or account (decision F) — in proportion, exact on the last refund. Unpaid orders and holds that expire, or that can't be paid, give the wallet part back. A wallet problem can never stop a form working.

### Added — Sprint 13.9b (inter-branch settlement for wallets)
- When a customer spends rewards at a different branch from where they were earned, the branch ledger (11.5) records what the earning branch owes the spending branch. Spends use the oldest rewards first; same-branch parts (and single-branch businesses) record nothing; give-backs reverse in proportion, the last exactly.
- `StoreCredit::spend()` takes the branch the money is spent at (Shop: the order's; Bookings: the booking's or class session's).

### Added — Sprint 13.9a (referral reports and home tiles)
- **Customers → Referral reports** (`referrals.manage`; packages with referrals), for this month, the last 30 days, this year or all time: referral sales vs commission cost by month (own-purchase vs referral rewards, cost as a share of sales), top referrers, wallet liability now (in wallets, on its way, payouts waiting, expiring in 30 days), payouts paid and declined.
- **Business home tiles** through a new Platform `DashboardTiles` contract (any module can add tiles): *Referral sales (this month)* and *Wallet liability*, for people who manage referrals at businesses whose package has them.
- **Fixed during the build:** report periods are in the time zone WURK stores times in (converting to UTC dropped the last two hours and shifted month boundaries).

### Added — Sprint 13.8 (My WURK)
- **`my.wurk.co.za`** (`WURK_MY_DOMAIN`; its own surface and session policy): customers sign in with their WURK ID (code or their own password — never creates one) and see one card per business they have an account with — wallet, rewards on the way, latest visit — each built from that business alone.
- **Open** goes to that business's portal already signed in (a one-time pass: signed, one business and person, 60 seconds, once). **Remove from My WURK** hides a card.
- A central index holds only which businesses a WURK ID has an account with (added on portal sign-in, removed on an approved deletion).
- **Fixed:** every `{handle}` route (business sites, shop, bookings, referral links, portal) now refuses reserved handles — `my.{root}` had been matched as a business site.
- **Release steps:** DNS for `my.wurk.co.za`; run `php artisan portal:index-memberships` once after migrating.

### Added — Sprint 13.6b (customer passwords)
- **Settings → Customer accounts** (`contacts.manage`): customers sign in with a code only (default), or a code or a password; send someone their access by email or SMS (uses SMS credits).
- **Default passwords** (decision J): emailed automatically to new customers with an email when passwords are on; generated by WURK, never shown to staff, hashed, single-use, valid 7 days; kept per business, never on the WURK ID, and never issued to someone whose WURK ID has its own password. The first sign-in goes straight to choosing their own (WURK's password rules). Repeated wrong attempts are throttled.
- Identity's `Accounts` contract gains `hasPassword`, `checkPassword` (throttled like staff sign-in), `setPassword` and `passwordRules`.

### Added — Sprint 13.7 (payouts)
- **Portal → Payouts** (when the business allows them): ask for an amount between the business's minimum and the wallet, with bank details; the amount is reserved at once (can't also be spent at checkout); one open request.
- **Customers → Payouts** (`referrals.manage`): the business pays from its own bank and marks it paid with a reference, or declines with a reason (the amount returns to the wallet); the customer is emailed (wording in Settings → Messages).
- **Bank details:** account numbers encrypted at rest and deleted once the payout is decided (last four kept); never in logs. A deletion request waits for an outstanding payout.

### Added — Sprint 13.6e (POPIA data requests)
- **Portal → Your information:** download a full copy (details, all history including their own enquiries and chats, notes the business keeps about them, every reward and wallet movement, consent date); ask for deletion (explained first, confirmed; one open request; status shown).
- **Customers → Data requests** (`contacts.manage`): the wallet is settled first (EFT or cash, recorded as a payout); approving emails the customer, then erases their details (and every record merged into them; enquiry and chat summaries blanked; orders and sales kept as the law requires), ends portal access, retires their referral link and forfeits pending rewards; declining needs a reason they're told. Both emails editable in Settings → Messages.
- **Audit:** customers' own portal actions are logged as "Customer" with their WURK ID only; deletion steps carry ids and amounts only — the log is a sealed chain, so it must never hold details a deletion would need to remove.

### Added — Sprint 13.6d (identity QR for Record sale)
- **"Show this at the till"** in the customer portal: a QR proving who the customer is — signed, for one business and customer, valid 5 minutes, refreshed every 4; only for the signed-in, consented customer.
- **Record sale → Customer's code** (scanner, paste, or the camera where the browser reads QR codes): once proven, no name or phone needed; the sale is linked to exactly that customer (receipt and referral rewards as usual). Altered, other businesses' and expired codes are refused.

### Added — Sprint 13.6a (customer sign-in and portal)
- **The customer portal** (new Portal module) at `{business}/account` on the business's own address, with its own host-only session (a new "portal" surface: 2 hours idle, 30 days, remember me). A session counts only for the business it was started at.
- **Sign in with a code** to phone or email (the same rate limits as signup); new customers give their name (asked before the code is checked, so it isn't spent); linked to their customer record, found as bookings and orders find it. **POPIA consent** once, before the portal opens.
- **The portal page:** wallet, pending rewards and expiry; their referral link (copy) and QR code; who they referred (first names only); their own history (orders, bookings, classes, in-store) — never internal entries. No back-office menu is ever sent to the portal.
- Not yet: businesses on their own custom domain.

### Added — Sprint 13.5 (Record sale)
- **Customers → Record sale** (new Sales module): an in-store sale (cash, card, EFT) linked to the customer — found by phone or email exactly as bookings and orders find them, or new — with branch and note; phone-first for the till.
- **Approval** above an owner-set amount (`sales.manage`): staff (`sales.record`) can't approve; managers (`sales.approve`) approve, decline and refund — branch managers only their branches. A sale earns rewards only once recorded or approved.
- A recorded sale is a **purchase** (rewards; final once the return window from the sale closes) with an **email receipt** (Settings → Messages; no SMS, which would spend credits on every sale). **Refunds** only within the window, capped at what was paid. Every action logged with who and which device.
- Finding customers by scanning a QR arrives with the customer portal (13.6).

### Added — Sprint 13.4b (wallets)
- **Wallets:** each customer's available rewards, less what's spent, paid out or expired (the same append-only ledger). Payments' **`StoreCredit`** contract lets Shop and Bookings use them without knowing about referrals (no credit by default).
- **Spending** within the balance and the business's share of an order (refused in plain words above it; one spend at a time); a **refund gives the wallet part back** (never more than spent). Spending at checkout and online booking payments is switched on in 13.6, once customers sign in.
- **Expiry** nightly (02:30): unused rewards expire oldest first, counting what's been spent; logged.
- **Settings → Referrals → Wallets:** the share of an order a wallet can pay (default 50%), expiry (default 12 months; 0 = never), payouts on/off and the minimum payout. **Customers → Referrals** shows each customer's wallet.

### Added — Sprint 13.4a (the return window)
- **Settings → Payments → Refunds and returns:** the business's return window (default 14 days; 0 = no refunds). **No refunds in WURK after it closes** — orders counted from payment (refunds and cancelling a paid order are refused, with the date it closed), bookings and class deposits from the appointment. Logged.
- **Referral rewards become available when the window closes** (the referral programme's own "available after" setting is replaced by it), so a refund never touches an available reward.

### Added — Sprint 13.3 (commission)
- **Rewards on purchases:** when a shop order is paid (card or EFT) or a booking or class deposit is paid online, the buyer earns their cashback and each referrer up the chain earns their level — on the items, not delivery; whole cents; within the package's current limits; once per purchase (resent payment notices can't pay twice).
- **Pending, then available** after the return window (derived from dates). **Refunds reverse** in proportion — a full refund exactly — without editing anything (append-only ledger); a reversal reduces pending or available, matching the reward it cancels.
- **Customers → Referrals** shows each customer's available and pending rewards. Shop and Bookings only announce purchases and refunds (CRM `PurchaseMade` / `PurchaseRefunded`); they know nothing about referrals.

### Added — Sprint 13.2 (referral links and attribution)
- **Referral links** `{business}/r/CODE` (7-character codes, no look-alike characters): remember the referrer in a first-party cookie for the programme's link validity, and land on any page of the same site.
- **Who referred whom:** when a referred visitor becomes a customer (booking, order, form, chat), the referrer is recorded — once (first referrer) or each time (last); self-referral, loops and other businesses' codes refused; logged. CRM now raises `ContactRemembered`.
- **Customers → Referrals:** each customer's code, link (copy) and QR code, who referred them and how many they referred; search by code.

### Added — Sprint 13.1 (referral programme rules)
- **Settings → Referrals** (new Referrals module; owners, `referrals.manage`; packages with referrals): run a programme (off by default) with a percentage back on customers' own purchases and up to the package's levels (at most 7) — the total never above the package's cap, refused in plain words otherwise; first or last referrer; how long a link counts; how long before rewards become available (refunds cancel them). Logged.
- **Architecture guard:** raw queries on business tables must filter by business or be on a reviewed list (catches the class of bug fixed in v0.14.1 and v0.14.2).

## [0.14.2] — 2026-11-03 — Hotfix: branch settlements shared between businesses on a shard

### Fixed
- **Team → Settlement between branches** (Sprint 11.5, since v0.13.0): a business's monthly statement included the settlement entries — amounts, references and notes — of **every** business on the same database shard. It now shows only that business's. Found by a scan of every raw database query while adding an automatic check for this kind of mistake; a new test puts two businesses on one shard (and fails without the fix).

## [0.14.1] — 2026-11-03 — Hotfix: settings shared between businesses on a shard

### Fixed
- **Settings → Shipping → Parcels**: saving deleted the boxes of **every** business on the same database shard; it now replaces only that business's boxes.
- **Courier prices** could use another business's boxes or default weight (same shard).
- **The "We got your message" auto-reply** switch could switch on for other businesses on the same shard.
- **Website → Chat**: "most used" counts included other businesses' taps.
- **`crm:link-existing`** (the v0.14.0 release step) reported a contact count for the whole shard; it now counts each business's own. A full review of the other raw queries found them safe (looked up by records that belong to the business).
- Cause: these tables were read and written with the query builder without filtering by business (Eloquent models filter automatically). New tests put two businesses on one shard and check each sees and changes only its own.

## [0.14.0] — 2026-11-03 — Sprint 12: CRM and messaging

**Release steps** (docs/deployment/docker.md): run **ClamAV** next to WURK and set `CLAMAV_HOST`; after migrating, run `php artisan crm:link-existing` once.

### Added — Sprint 12.6 (product weights and parcel sizes)
- **Weights and sizes** on products, in kg and cm (a variant can have its own); stored in grams and millimetres.
- **Settings → Shipping → Parcels**: the default weight for items without one (starts at 0.5 kg — nothing changes until a business adds weights) and the boxes the business ships in.
- **One parcel per order**: the smallest box that fits by volume, the largest item and weight; if none fits, the courier's size-based weight (L×W×H ÷ 5,000) and a warning on the order. The same parcel for the checkout quote, the re-check when placing the order, and booking — Bob Go is sent the box size (field names to confirm with the sandbox).
- **Products** shows how many products use the default weight, with a filter; the **order page** shows the box to pack it in.

### Added — Sprint 12.5 (message templates)
- **Settings → Messages** (owners; `messages.manage`): every message customers receive — bookings (confirmed, reminder, moved, cancelled) and orders (placed and its updates) — with each channel's wording, a live preview, placeholder buttons and an SMS length/parts counter.
- **Rewording email and SMS** (decision A; replaces the Sprint 8 fixed-wording agreement for these channels) within safety rails: known placeholders only, required ones (like the booking link) kept, plain text, SMS within two parts, a subject for emails; "Back to standard wording"; every change logged. Standard wording is unchanged until a business edits it.
- **WhatsApp stays fixed** (Meta-approved templates) and is shown as such.
- **Test sends** to the owner's own email (free) or phone (SMS credits, decision B).
- **"We got your message"** — an optional auto-reply email (off by default, decision C) for form replies and chat hand-offs; email only.
- Order emails: only the subject and opening line (placed) or sentence (updates) are worded; items, totals, payment details and links stay generated.
- Tests: page accessibility scans leave out the toast area (axe misjudges stacked toasts); a single toast is still checked.

### Added — Sprint 12.4 (the website chat)
- **A rule-based chat** on the business's website (off by default; every page when on; hidden on chosen pages). Ready-made answers from what the business published — prices, location and map, call, WhatsApp, and opening hours once confirmed — follow those details until the owner rewrites them.
- **Website → Chat**: greeting, fallback, quick buttons (up to 8) and keyword answers with links (the site's own pages, call, WhatsApp, map, email), a preview, and the most-used buttons.
- **Talk to someone**: a visitor's details and the conversation are stored only then, with consent (decision A) — a contact, a lead (a setting), and the owner emailed; reply times from confirmed hours (decision C). Spam field, per-visitor limit, daily cap per business. **Customers → Chats** lists them.
- **Accessible and light**: a labelled dialog (focus kept inside, Escape closes it from anywhere, answers announced), full screen on phones; answers matched on the visitor's device; the panel's code loads only on first use; anonymous counts of button taps only.
- Published pages' ETag includes the chat's state, so switching it reaches visitors at once.

### Added — Sprint 12.3b (file uploads on public forms)
- **"Attach a file"** questions on the Quote and Form blocks: JPEG, PNG, WebP or PDF, up to 3 files of 5 MB each.
- **Checked on arrival**: the real type is read from the file's contents; images are re-saved (hidden content, metadata and location dropped); PDFs with scripts, launch actions or attachments are refused; one bad file refuses the whole reply.
- **Malware scanning with ClamAV**: files are encrypted on a private disk and held ("Being checked") until scanned clean; infected files are deleted and logged; while the scanner is down files stay held and are retried.
- **Owner-only downloads** from Enquiries — clean files only, always saved (never opened in the browser), sandboxed, not cached, logged.
- Uploads count towards the package's storage; files of enquiries archived over 12 months are removed daily (logged; a setting).
- **Deployment (v0.14.0):** run ClamAV next to WURK — see "Malware scanning (ClamAV)" in docs/deployment/docker.md. CI scans the standard antivirus test file with a real ClamAV.
- HEIC is not accepted (it can't be re-saved safely here); iPhones send JPEG to these forms.

### Added — Sprint 12.3 (forms)
- **Form replies join the CRM**: every reply becomes (or joins) a contact; past enquiries via `crm:link-existing`. Quote forms open a lead per reply by default (a setting on the block), with the message and answers as its first note.
- **Optional "Send me news and offers"** on forms — unticked; marketing consent recorded only when ticked, with where.
- **Your own questions** on forms (short or long text, a choice, a date, yes/no; required or optional), stored with the enquiry and shown in the owner's email, the lead and Enquiries.
- **A general Form block** for enquiries, waiting lists and registrations of interest, sharing the Quote form's view, spam protection and limits; the message is optional.
- **Enquiries** show the form's kind, the answers, and links to the contact and lead (for those allowed to see them).
- CI: the MySQL parts rebalanced (Billing and Tenancy moved to part 3); every test still runs exactly once.

### Added — Sprint 12.2 (pipelines)
- **Leads** (Customers → Leads; `leads.view` / `leads.manage`): every business starts with a Sales pipeline (New → Contacted → Quoted → Won / Lost) whose stages can be renamed, added, reordered and removed (not while they still hold leads; one open stage always remains). Leads carry a value, source, assignee, branch and follow-up date; a board (moved with a stage choice, so it works by keyboard) and a list, open leads by default with won and lost on request; a lead page with its full history; New lead from a contact's page.
- **Follow-up reminders**: a daily email (07:00 South Africa) to the assignee — once per follow-up date, never for closed leads, with the contact's name only.
- Branch managers handle their branches' leads and leads assigned to them.

### Fixed
- Follow-up times were stored two hours off (found while completing an interrupted session's work).
- Removing a stage on the pipeline screen didn't remove it on the server.

### Added — Sprint 12.1 (contacts)
- **Contacts** (Customers → Contacts; new Crm module, `contacts.view` / `contacts.manage`): one contact per person per business, matched by exact phone or email (South African numbers written one way), built automatically from bookings, class places and orders, with their branch. Search by name, number or email; tags and notes; a contact's history; merge (nothing deleted) and split (exact undo); CSV export (audited, not cached). Branch managers see their branches' contacts.
- Marketing consent is recorded only when given, with where; patient records stay out of the CRM.
- **Release step (v0.14.0):** `php artisan crm:link-existing` once after migrating — makes contacts of existing customers (safe to run again). See docs/deployment/docker.md.

## [0.5.0 – 0.13.0] — Sprints 4–11

These releases' entries were not moved under their own version headings at the time; each version's exact contents are in its GitHub release (v0.5.0 … v0.13.0). Grouped here, newest first:

### Added — Sprint 11.6 (shipping)
- **Shipping** (new module; Settings → Shipping): the business's own **Bob Go** (courier delivery at live rates) and **Pargo** (pickup points, flat rate) accounts, for the business or a branch, test or live; credentials checked with the courier before saving. WURK never pays couriers.
- **Checkout**: "How should we deliver?" — the shop's own flat-fee delivery, a courier at live prices for the customer's address, or a Pargo pickup point near them; the courier's price is checked again when the order is placed.
- **Orders**: "Create shipment" saves the tracking number and label and sends the order out for delivery; customers see tracking on their order page; Bob Go's signed tracking updates mark delivered orders done.
- Provider request/response details and Bob Go's signature header are marked to confirm against Bob Go and Pargo sandbox accounts before go-live. Items count as 0.5 kg each until products have weights.

### Fixed
- The payments permission label listed only PayFast and Yoco.

### Added — Sprint 11.5 (settlement between branches)
- **What one branch owes another** is recorded when one branch's account is paid for something another branch supplied (card and EFT orders, booking deposits, class places; the business-wide account counts as the main branch's). Refunds and card cancellations net it off. Nothing is recorded within a branch.
- **Between branches** (Settings → Branches): monthly statements per pair of branches, with what makes up each amount; owners mark a month settled (who and when). Records only — no money moves through WURK. Branch managers see their branches only.

### Added — Sprint 11.4 (payments by branch)
- **A branch can have its own payment accounts** (PayFast, Yoco, Ozow, Peach, EFT — test or live, keys per mode), set by the owner under Settings → Payments ("Accounts for"); without one, the branch uses the business's.
- Payments go through the branch they belong to (shop orders: the fulfilling branch; deposits: the booking's; classes: the session's), and are verified and refunded through the account used. Providers' notifications say which branch (each account's own signature and secrets).

### Added — Sprint 11.3 (shop by branch)
- **Stock per branch** (the product's stock is the total, so pages and "sold out" work as before); existing stock moved to each business's main branch.
- **Orders fulfilled by a branch**: collection from the branch the customer chooses (checkout asks where, and re-prices for that branch), delivery from a "ships from" branch. Never oversold per branch; cancelled, expired and restocked items go back to their branch.
- **Optional prices per branch** (product editor), used by the cart, checkout and orders.
- **Orders get their own permission** (`shop.orders`): branch managers see and handle only their branches' orders, and are alerted only about those; products, prices and shop settings stay business-wide (`shop.manage`).

### Fixed
- A shop that never saved its shop settings couldn't take an order (no order number).
- A single-branch shop's stock total was reset to 0 when saving a product (caught by the browser tests during this sprint; regression test).

### Added — Sprint 11.2 (bookings by branch)
- **Bookings, classes, reservations and team hours belong to a branch** (existing rows moved to each business's main branch; anything created without a branch goes there too — single-branch businesses see no change).
- **Hours per branch** (someone can work Mondays at one branch and Tuesdays at another; never two branches at once); a person's booked time is shared across branches, so no double bookings.
- **Services offered at chosen branches**, with an optional **price per branch** (deposits use it).
- **Customers choose a branch first** on the website (several branches only), then see that branch's services, prices and times.
- **Branch managers run their branch**: bookings, hours, time off, classes and tables at their branches only. A new permission, `bookings.settings`, covers business-wide booking settings (services and prices, policy, messages, meeting links, health practice, table settings); `bookings.manage` is now day-to-day only.

### Added — Sprint 11.1 (branches and team)
- **Branches** (Settings → Branches): address, phone, close and reopen (history kept; the main branch stays open), within the package's limit (`multi_branch` / `max_branches`, now enforced). Other modules read and manage branches through Tenancy's new `BranchDirectory` contract.
- **Team** (Settings → Team) — owners couldn't manage their team before: members with their role and branches; invite by email with a role (seat limit checked), cancel invitations; change roles; limit people to branches (a branch manager always has particular branches); remove someone (their history is kept). Owners can't change or remove themselves, and the business never loses its last owner.

### Fixed
- Branch's fillable list silently dropped new fields (closing a branch, address and phone).

### Added — Sprint 9.5 (patient documents)
- **Patient records** for health practices (new Records module; permissions `records.view` and `records.manage`): patients, documents and corrections (each correction says what changed; the original is kept), the private link, an access log in plain words, and a "due for removal" list.
- **Encrypted at rest** on a private disk, separate from website media; never public; every upload, correction, view, download, link, code and removal logged.
- **Kept 6 years** from the patient's most recent document (a setting): removal is refused until then; afterwards patients are flagged daily (via a central list — no full scan) and the owner may remove them (logged). Nothing is deleted automatically.
- **The patient's side**: a private link (only its hash stored; no health details in the email), then a one-time code by email or SMS (5 tries, 10 minutes; keyed hash), then a 30-minute encrypted session scoped to the link, showing only their own documents.

### Fixed
- **Rate limits per business**: unnamed throttles on public routes shared one counter per IP across every business and route — patient page loads used up the code limit, and providers' payment notifications for all businesses shared one limit. Now named limiters per business (and link/visitor, or provider), with regression tests.
- Records' dates are DATETIME (MySQL's TIMESTAMP ends on 19 January 2038).

### Added — Sprint 10.6 (payment methods)
- **Five methods**: PayFast, Yoco, **Ozow** (instant EFT), **Peach Payments** (cards) and **EFT / bank transfer**.
- **Businesses** (Settings → Payments): each method on or off, **test or live**, with **test and live keys kept separately** (live only once live keys are saved; keys encrypted, never shown again). Customers choose from the business's enabled methods; deposits and class payments use its card methods. EFT moved here from Shop settings.
- **Super admin** (Payment methods): which methods businesses may offer (a method switched off disappears from every business), and **WURK's own accounts** for businesses paying WURK — the Billing page offers "Pay with…" and WURK's EFT details. Automatic monthly card charges and DebiCheck are unchanged.
- One driver per provider, shared by businesses and WURK; every payment confirmed with the provider before it counts (Ozow: hash + Ozow's API; Peach: signed notification + status read back).

### Fixed
- Notification fields are read exactly as sent (PHP's form parser turned Peach's dotted names into underscores, which would have failed every Peach signature).
- WURK's payment routes are registered before businesses' (the business address pattern also matched WURK's app address); "pay" and "payments" reserved as business handles.

### Added — Sprint 9.4 (health consultations online)
- **Health practice** (Booking settings): a switch, and each practitioner's **registration** (council and number, e.g. HPCSA MP0123456).
- Online services and online classes at a health practice need **every practitioner registered**; health mode can't be switched on while any isn't, and a registration can't be removed from someone who sees patients online.
- **Consent before an online consultation**: fixed, versioned wording (a working default for WURK's lawyers to confirm); bookings and class places without it are refused; what was agreed and when is recorded and never rewritten.
- Registrations shown in the booking and class widgets, the confirmation, and the patient's own page (with when they agreed).

### Added — Sprint 10.4 (orders and refunds)
- **Orders** (Shop → Orders): filters with counts (to do, awaiting payment, ready / on its way, done, cancelled); each order with items and totals, customer, collection or delivery, notes, **only the next steps that make sense**, and a **timeline** of every change (what, who, when).
- **The journey**: paid → packed → ready for collection / out for delivery → done. Owners mark EFT orders paid; card orders are marked paid only by the verified payment.
- **Cancel** before it leaves (stock back; card payments refunded in full) and **refund** all or part (card refunds through the provider, never more than what's left; optional restock; EFT refunds recorded).
- **New-order alert** to everyone who can manage the shop (Access: `TeamDirectory::emailsWithPermission`), and **customer emails** as the order moves on (paid, ready, on its way, cancelled, refunded).

### Added — Sprint 10.3 (card payments into the business's own account)
- **Payments module** (every package): each business connects **its own Yoco** (secret key tested on the spot by registering our webhook) **or PayFast** account (passphrase required) under **Settings → Payments**. Keys are encrypted and never shown again; owners see a masked label and a clear test-mode badge. New permission `payments.manage`.
- **Verified payments only**: Yoco webhooks must be correctly signed and recent, and the checkout status is read back from Yoco; a PayFast notification counts only if its signature, PayFast's own validation ("VALID"), status and exact amount all check out.
- **Card payment at checkout** (card or EFT when both are on): stock held for 15 minutes while paying; confirmed only after verification (notification or return); stock back at once if payment can't start; late payments refunded automatically.
- **Deposits and class payments** now use the business's own PayFast or Yoco account too — the Paystack subaccounts WURK set up in Sprints 8–9 are retired, so WURK is never in any customer payment.

### Fixed
- PayFast's signed fields are kept in order (stored as text: MySQL's JSON type reorders keys).
- Tests no longer leave temporary shard databases and folders behind (they had filled the disk).

### Added — Sprint 10.2 (cart and checkout)
- **Add to cart** on product pages (sold-out options disabled; "Ask about this product" without JavaScript), and **the cart and checkout at `/cart`**: quantities, collection or delivery with a live total, details and consent, then the customer's order page. The cart lives in the shopper's browser; **the server re-checks every price and stock level**.
- **Never oversold**: each variant is locked and its stock taken off in the same transaction as the order — or nothing is saved. Order numbers per business (#1001…); names and prices copied into the order.
- **Paying by EFT or on collection** (optional, per business, agreed with WURK): customers see the business's instructions with their order number as the reference; unpaid orders release their stock after the hold time (default 72 hours). Card payments follow in 10.3.
- **Shop settings**: collection, delivery fee and areas, EFT/pay-on-collection instructions and hold time. **Order confirmation email** to the customer.
- Demo shops take orders; the full purchase is tested in the browser on desktop and phone; product pages still score 98–100.

### Fixed
- **Cart pages are kept per business**: they were stored under one fixed id, but that id is unique across a whole shard — so only one business per shared shard could ever have had a cart. Now keyed by the business's own id, tested with two businesses on one shard. Found when CI's fresh setup failed (the two retail demos share a shard).

### Changed — online appointments use pasted meeting links (agreed with WURK)
- **Meeting links per team member**: each person's own Google Meet or Zoom link, plus an optional default for the whole business — simpler than connecting accounts. Appointments use the practitioner's link; classes the instructor's; anyone without one, the default. No calls to Google or Zoom are needed.
- An online service needs everyone who does it to be reachable (their link, or a default); an online class needs its instructor's link (or a default).
- Settings → Meeting links, with a waiting-room tip. Account connections (Sprint 9.1) stay in the code, shown only if WURK enables them.

### Added — Sprint 10.1 (catalogue)
- **Shop module** (Growth and Pro): products with up to three options (e.g. Size, Colour) and variants — each with its own price, "was" price, SKU and stock (empty = not tracked); categories; unique slugs; variant ids kept when editing.
- **Product photos** from the business's one photo library (Website's `MediaLibrary` contract) — shop managers needn't edit the website.
- **Products section** for the website, rendered at publish through Website's `ProductCatalog` contract (Shop implements it; Website never depends on Shop): "from" and "was" prices, sold out; hidden when there's nothing to sell; a prompt in the editor; samples in template previews.
- **Product pages** at `/shop/{slug}`: the site's header and footer around the product, rendered ahead of time and served through the same shell as every page; rebuilt when products, the home page, branding or menus change; removed when unpublished.
- Only while the package includes the shop (downgrades hide grids and product pages).
- Demo shops (`shop:demo`); "New in" products on the retail templates; the performance gate also measures product pages (`--only` for local checks) — all 100.

### Added — Sprint 9.3b (online payment for classes)
- **Paid online when booking**: a class's price goes straight to the business's Paystack account. The place is **held while paying (and counts toward capacity)**, confirmed only once Paystack verifies the payment, and released after 15 minutes if unpaid; late payments are refunded automatically.
- **Refunds**: leaving in time refunds (cancellation policy); when the business cancels a class, everyone who paid is refunded.
- Owners tick "Paid online when booking" when scheduling (needs a connected bank and a price); paid classes are marked.

### Fixed
- `class_attendees.status` widened to 20 characters — `pending_payment` (15) would have been rejected by MySQL (SQLite ignores lengths). Caught by the MySQL test run.

### Added — Sprint 9.3 (group classes)
- **Classes**: scheduled sessions with a capacity, in person or online, an instructor and a price (paid at the class for now). **No overbooking** — the session is locked while places are counted.
- **One shared video link per online class** (the business's Google, Zoom or fixed link), in every attendee's email and on their page from 15 minutes before.
- **Book online in class mode**: upcoming classes with places left (full ones shown, not selectable); confirmation with a change-or-cancel link. The class timetable section can link to booking.
- **Owners**: Bookings → Classes — schedule, see who's coming, add someone by hand (capacity still holds), mark attended or no-show, cancel a class (everyone is told).
- Confirmations, the 24-hour reminder and cancellations reuse the booking messages ("Class: Yoga Flow").
- The gym template and demo book classes; browser tests and public scans cover them.

### Fixed
- **Public rate limits were shared across all businesses per IP address**: bookings, table reservations, classes and quote forms keyed their limit by the route's domain pattern (the same for every business), so a few bookings anywhere could block other customers on a shared mobile IP (carrier NAT). Limits are now per business and visitor (bookings and quotes: 10 per 10 minutes), with regression tests. Found when CI ran all booking tests together.

### Added — Sprint 9.2 (pay before the slot)
- **The full price** as a payment option, alongside a fixed or percentage deposit — paid straight to the business before the booking is confirmed.
- **Charge it always, or only for online appointments** (in person, clients can pay at the desk).
- **No joining link until the payment is verified** — online appointments get their link on confirmation, and a booking awaiting payment isn't confirmed. Refunds follow the cancellation policy.

### Changed
- CI: the browser job's limit is 20 minutes (454 checks plus the 24-template performance gate outgrew 12).

### Added — Sprint 9.1 (online appointments)
- **Where, per service**: in person, online, or the client chooses. A service can't go online until clients have a way to join.
- **A private video link per appointment**, hosted by the business's **own** Google (Meet) or Zoom account — created before the confirmation (so the email carries it), moved and deleted with the booking; Zoom meetings use a waiting room. If the provider is down, the booking stands and the link is retried before the reminder.
- **Connecting Google or Zoom** (OAuth): the business travels in an encrypted, expiring state bound to the owner's own session (a forged return is refused); tokens are encrypted at rest and refreshed automatically; disconnecting revokes access. Super admin enters WURK's Google and Zoom app credentials under providers.
- **Fixed meeting link** as a fallback (https only), with a clear "same link for everyone" warning.
- **Clients** choose In person / Online in "Book online"; the joining link appears on their booking page from 15 minutes before (and in emails).

### Fixed
- The handle `oauth` is reserved (the video-connection return address lives under `/oauth`).

### Added — Sprint 8.5 (restaurant table reservations)
- **Tables by covers** (no floor plan yet): covers, sitting length, interval between times, largest party online, notice, and arrival hours per weekday (lunch and dinner).
- **Exact capacity**: a time is offered only if the most guests present at any moment during the sitting, plus the party, fits the covers — parties that never share the room don't block each other.
- **No overbooking**: the evening is locked while capacity is re-checked and the reservation saved; tested on SQLite and MySQL 8.
- **Online**: "Book online" in table mode (guests → day → time → details); a signed reservation page to cancel; confirmations, a 24-hour reminder and cancellations reuse the booking messages ("Table for 4"), with the same email fallback.
- **Owners**: Bookings → Tables — the day's reservations with guests booked against covers; add a reservation (any time if there's room); seated, no-show, cancel; table settings.
- The restaurant template takes table reservations; its demo site does too (browser tests and public scans cover the live widget).

### Added — Sprint 8.4 (confirmations and reminders)
- **Booking messages** in fixed wording (agreed with WURK): confirmed, reminder, moved and cancelled — client's first name, service, business, date and time, and the manage link. WhatsApp uses matching Meta templates (`wurk_booking_<kind>`, parameters: client, service, business, when, link) for WURK to register once.
- **Channels**: email free; SMS and WhatsApp through WURK's providers, charged in WURK Credits first and refunded if the send fails. **Essential messages never silently stop**: when credits (or a spending limit) run out or a send fails, the message goes by free email, and the reason is recorded.
- **Triggers**: confirmation on booking (or when the deposit is paid), a message when a booking moves or is cancelled; nothing for expired holds or no-shows. Each message is sent once.
- **Reminders** 24 hours (default) and/or 2 hours before, via a central due list and a 5-minute sweep; moving a booking reschedules them, cancelling removes them.
- **Settings**: the channel, with costs stated and channels WURK hasn't switched on shown as unavailable; reminder times.

### Added — Sprint 8.3 (deposits and policies; Paystack test mode)
- **Deposits paid straight to the business** through a Paystack subaccount (Billing `SplitPayments`; 0% WURK commission; the business bears Paystack's fee). Owners connect their bank in Booking settings; only a masked label (e.g. "Capitec Bank ••••7890") is kept.
- **Deposit per service**: none, a fixed amount, or a percentage of the price. Email is required when a deposit applies.
- **Held times**: a booking awaiting its deposit holds the time for 15 minutes; an every-minute sweep releases unpaid holds. Payment is confirmed only after verifying with Paystack, idempotently (return redirect and signed webhook); short payments aren't accepted; a payment arriving after its hold expired is refunded automatically.
- **Cancellation policy** (default 24 hours, editable window and wording): customer cancels in time → deposit refunded; later or a no-show → kept; the business cancels → always refunded.
- **Self-service manage link** (signed, expires at the booking's start): see the booking and the policy, what cancelling now means, cancel, or move to another free time — plain HTML, works without JavaScript.

### Fixed
- The deposit return page's view wasn't registered (customers returning from Paystack would have seen an error).

### Added — Sprint 8.2 (online booking and the owner calendar)
- **Online booking API** on each business's own address (`/book/services`, `/book/times`, `POST /book`): active services and team, free times in local time, booking with consent, a spam trap and rate limits; a time taken a moment ago is refused kindly (409). Only for packages that include bookings.
- **"Book online" website section**: service → team member ("anyone") → day → free time → details → confirmation, as a small island (DOM-built, so business names can't inject markup; announces progress; focuses the confirmation). Without JavaScript it shows how to book instead. Added to nine booking-led templates.
- **Calendar**: day (per team member) and week views; add bookings and walk-ins (owners aren't held to notice or listed hours — never to overlaps), move atomically, mark done, no-show or cancel (frees the time). Viewing needs `bookings.view`; changes `bookings.manage`.
- `bookings:demo` (development only) makes the demo sites bookable, so browser tests book on a published site and the public scans cover the live widget.
- Access contract `TeamDirectory::add()`.

### Added — Sprint 8.1 (services, team hours and availability)
- **Bookings module** (entitlement `bookings`): bookable services (length and buffers in 5-minute steps, price, who does it), weekly team hours with breaks, time off for one person or the whole business.
- **Availability** in the business's time zone: hours and breaks, buffers that must fit inside working hours, time off, existing bookings, 60 minutes' notice, 60 days ahead; "anyone" spreads bookings across the team.
- **No double-booking, enforced by the database**: each booking claims its 5-minute slots under a unique key per team member — tested with a race on SQLite and MySQL 8.
- **Booking settings** screen (services, team hours, time off), accessibility-scanned on desktop and phone.
- Access contract `TeamDirectory`; tenancy contract `timezone()`.

### Fixed
- Bookings stored times in UTC while WURK stores South African wall-clock time (APP_TIMEZONE): every booking would have been two hours out. One helper (`Instant`) now converts every stored and compared time.

### Added — Sprint 5.4 (visitor features and the performance gate)
- **Performance gate in CI**: mobile Lighthouse on the public home page of every template — **≥ 90 and layout shift < 0.1, enforced**. All 24 score 99–100 (layout shift ≤ 0.002, main image 1.3–2.2 s), against 65–71 for the old previews.
- **Every public page of every template accessibility-scanned** on desktop and phone (338 checks), from demo sites (`website:demo-sites`, development and tests only). The preview scan now covers each template's home page (the preview's own controls).
- **WhatsApp chat button** on every page once a WhatsApp number is published: a plain link (no third-party script), in WhatsApp's darker green so the icon meets the 3:1 contrast graphics need.

### Fixed
- **Quote forms on published sites would all have failed**: the form route existed only on the app's domain while pages post to their own address (and the content policy allows only that). Each site now has its own quote route, with the same spam protection.
- Business facts (contact, services) vanished for renders that reported no block values (an empty list wasn't treated as missing).

### Added — Sprint 5.3 (search engines and AI answers)
- Every published page: canonical address, Open Graph and social card (the page's first photo), favicon.
- **Structured business data** (schema.org LocalBusiness) on the home page: name, description, phone or WhatsApp, email, address, **opening hours once the owner has confirmed them** (templates ship sample hours), services with prices — **no price where the price is "ask us"**, each service once.
- **`sitemap.xml`, `robots.txt` and `llms.txt`** per site; sites not yet live ask not to be indexed.
- Everything is taken from **what visitors see**: the renderer reports each block's final values (defaults filled in), stored with the render — e.g. hours left at the section's defaults are included once confirmed.
- Owner text can't break out of the structured-data block (`</script>` escaped).

### Added — Sprint 5.2 (serving, caching and safety)
- **Statuses for public sites**: "coming soon" before the first publish (not indexed); **suspended businesses show "temporarily unavailable"** (503, Retry-After) and nothing of the business; missing pages get a 404 in the business's name with a link home.
- **Renamed pages redirect** (301) from their old addresses, so shared links keep working.
- **Security headers** on every public response: a Content Security Policy allowing only the business's own address (no third-party requests — POPIA), no framing, no type sniffing, a strict referrer policy.
- **Caching**: the stored render is the page cache; browsers revalidate by ETag (changing with each render and each deploy), and `Cache-Tag: site-{id}` is ready for CDN purges (Sprint 17).

### Fixed
- **A deploy would have broken every published page**: stored pages had baked-in links to hashed asset files that a new build replaces, served from the app's address. Only content is stored now; the page shell is added per request from the current build, as same-site paths.
- **Unpublished pages stayed live**: only currently published pages are served.

### Added — Sprint 5.1 (rendering pipeline)
- **Published pages are ready-made HTML**, rendered once at publish by Node (bootstrap/site-render) with the same SiteRenderer as the editor — no second copy of any block. Stored per published version; a failed render never takes a live site down (the previous version stays live; retried with back-off).
- **Public websites** at `{handle}.{root}` (`*.wurk.test` in development and tests): complete HTML with JavaScript off, a public-only stylesheet (site blocks only), and no third-party requests.
- **Fonts without layout shift**: each page preloads its two fonts (Latin, regular — the renderer reports them); size-matched fallbacks for all 14 families, generated from font metrics (`pnpm fonts:fallbacks`).
- **Islands**: a tiny script, only on pages that need it, for before & after, the slideshow (dots, arrows, autoplay that pauses on hover/focus and never runs with reduced motion) and closing promotions.
- **Re-rendering**: on branding and menu changes, and nightly at 00:05 SAST for pages with dated content (promotions, expiring specials).
- `createdAt()` stays on the tenancy contract; the renderer ships in the production image.

### Fixed
- **Business context lost after a synchronous job**: the after-job reset (right for queue workers) also fired for jobs run inline in a request, leaving the rest of the request without its business.
- **Published slideshows would have autoplayed with no pause button** (the server can't know a visitor's motion preference): the control is now always present when autoplay runs (WCAG 2.2.2).
- The public-site route no longer swallows other routes on business subdomains (a fallback now).
- The renderer's build output had been committed; it's ignored now.

### Added — Sprint 7.6 (preparation)
- **Time to launch**, measured automatically: the first time a business publishes its home page, WURK records the minutes since the business was created (and its template). **Platform → Time to launch** shows each business, the median and the share launched within an hour — for the timed launch test now, and as an ongoing product metric.
- **Timed launch test kit** (docs/research/launch-test.md): who to recruit, POPIA consent for screen recording, the session script, an observation sheet and what happens after.

### Added — Sprint 7.5 (launch checklist and quality)
- **Launch checklist** at the top of Website → Pages: logo, contact details, prices, your own photos, opening hours, legal pages, publish — each judged from the site’s real state (or confirmed by the owner where it can’t be), each linking straight to where it’s done.
- **Editing tips** in the editor: three short tips that step through, dismiss, and stay dismissed; on phones they sit above the bottom controls and close when the owner taps elsewhere.
- Template guard: every template photo must be a 1600 px WebP with its 640 px phone size.

### Changed
- Template photos are responsive WebP sizes (phone size about a fifth of the JPEGs).
- **Performance gate moved to Sprint 5** after measuring: template previews score 65–71 on mobile because the preview is built in the browser; the ≥ 90 gate (and layout shift < 0.1) will be enforced on real public pages served as ready-made HTML.
- One money format across WURK (the package pages and WURK AI admin used locale formatting, e.g. “R0,28”).

### Fixed
- Editor accessibility (Puck’s chrome): unnamed list “add” buttons, untitled preview frame, unlabelled zoom control, invalid label on the loading indicator — found by the first scan of the editor with its fields panel open.
- Package “Edit/View” links named per package; checklist buttons name their visible words first (label in name).
- An unproven “under an hour” claim and stale copy (“the editor and preview arrive next”) on the Pages screen.

### Added — Sprint 7.4 (Plan & usage)
- **Settings → Plan & usage** (was “WURK Credits”): renewal date and amount (incl. VAT); monthly credits, storage and team members as accessible progress bars; the balance in rands (cheapest pack, incl. VAT); when monthly credits expire vs bought credits that never expire; usage by type; the price list; statement download (CSV).
- **Spending limits**: a monthly limit for the business (set by those who manage billing) and per staff member, enforced when credits are charged, inside the balance lock. A limit is a kind of “insufficient credits”, so messaging and WURK AI handle it automatically; AI quotes explain a limit instead of offering an action that would be refused.
- **Usage meters** (Plans contract): storage (Website) and team members, so future modules can add their own.
- **Team-member limit enforced** wherever team members are added (it was defined and sold but never enforced; no owner invite screen exists yet, so it couldn’t be exceeded in practice).

### Fixed
- Usage “this month” counted refunded charges as spent; it’s now net of refunds.
- A circular dependency between Plans and Access (introduced while building the staff meter) — Access now defines small contracts that Plans implements; credit pricing lives in Plans so Credits never depends on Billing.
- Outdated copy on the credits page (“Buying credits arrives with billing”).

### Added — Sprint 7.3 (AI images and media library)
- **AI images**: “Generate an image” in the photo picker, with the same confirmation (8 credits; balance before and after), charged once and refunded on failure. Stored through the same safe pipeline as uploads and marked as AI. Image providers in WURK AI settings: OpenAI and a simulated provider (Google once a key lets us verify its API); price per image.
- **Decorative only, enforced on save**: AI images are allowed in the Hero and Image & text sections and refused elsewhere (galleries, Before & after, Team, Portfolio, Rooms, Reviews, Accreditations, logo) with a plain message. The editor only offers and shows AI images where allowed; a test keeps the editor's and server's lists identical. Every image request asks for no real, identifiable people, logos or brands.
- **Media library** (Website → Media): every photo with an AI badge, size, where it's used, an editable description offered wherever it's placed, delete (refused while in use), and storage against the package quota.

### Fixed
- Photo usage detection read stored page JSON as text, where “/” is escaped — every photo looked unused, so a photo still on a page could have been deleted. It now reads the content as data, through one shared helper.

### Added — Sprint 7.2 (templates II, part 2)
- Eight templates: Trades & home services (Solar & electrical; Home services), Education & training (Tutor & online classes; Early-learning centre), Events & creative (Photographer & events portfolio; Venue & event planner), Transport & logistics (Shuttles & tours; Couriers & removals). **All 24 templates across the 12 categories are done.**
- The early-learning centre's sample photos show rooms and play spaces, never children (photos of children need parental consent under POPIA); registrations are left for the owner, never claimed.

### Changed
- Browser tests: the sign-in code limit per IP (20/hour in production, unchanged) is raised only in the browser-test environment; the full suite sends more codes from one IP than that, which made CI fail.
- The template accessibility scan runs one test per page (338 page checks across desktop and phone): clearer failures and no timeouts.

### Fixed
- Every page's HTML now has a title from the first byte (it was added only by JavaScript): untitled pages for screen readers, browser tabs and link previews until scripts ran — and a CI accessibility scan that raced it.
- Copy reviewed against the honesty rules: an invented class size, and safety claims for the early-learning centre (in its features and its headline), removed.

### Added — Sprint 7.1 (templates II, part 1)
- Six templates: Professional services (Advisory practice; Agency / consultancy), Car mechanics (Workshop & service centre; Panel beater & auto electrician), Hospitality (Hotel / guesthouse with rooms & rates; Restaurant with a food menu). 16 templates in total.

### Fixed
- Sections with nothing in them yet showed an orphan heading on the live site (portfolio, team, accreditations, timetable and other lists, including in Sprint 6 templates). They're now hidden on the live site and show a prompt in the editor; the main heading goes to the first section actually shown.
- The template guard now also catches pages that would be blank before the owner adds content.
- Three invented policies removed from template copy (free quotes, a kitchen closing time, a reply-time promise).
- CI: changes to website templates (and their photos) now run the backend and frontend tests that read them; previously a template-only change would have skipped them.
- Marketing site: the Monthly/Yearly price switch changes colour instantly; its fade could be caught mid-way by the accessibility scan (a CI timing race).

### Added — Sprint 6.4 (first 10 templates)
- Ten templates in the repository (modules/Website/templates): Salon & beauty (Hair & braids salon; Nails, lashes & barbers), Health (Dental practice; Doctor’s practice), Spa & wellness (Day spa; Wellness practitioner), Retail (Boutique; General store), Fitness (Gym & class studio; Personal trainer) — each pair visually distinct.
- `website:install-templates`: creates templates and publishes a new version only when a file changes (fingerprint); safe on every deploy.
- Privacy, terms and cookies pages for every template, written for POPIA, kept in one place; the business’s name is filled in when its site is built. General templates, not legal advice.
- Honest sample content: no sample reviews, team members, prices, offers or invented policies — those sections prompt the owner. Health templates ask visitors not to send medical details in messages; the doctor’s practice shows the emergency numbers.
- Template guard: every prop is a real field, every option valid, every photo present, every page has exactly one main heading. Every template page is accessibility-scanned on desktop and phone.

### Fixed
- Switching between designs failed when both had a section with the same id.
- “Write my website” never filled Text sections’ main content (wrong field name); a test now checks every AI slot against the real block fields.
- Links inside sections weren’t validated; only site paths, #anchors, https://, mailto: and tel: are accepted, at any depth.
- Galleries left gaps for 3, 4 and other photo counts.
- Low contrast with bright brand colours: faded call-to-action text and an inverted button using the wrong colour; guard tests prevent both returning.
- “Use this design” buttons now name their design for screen readers.

### Added — Sprint 6.3 (WURK AI, credits and transparency)
- **WURK AI** module: Anthropic, Google and OpenAI providers on the existing Providers screen (encrypted, write-only keys) plus a simulated provider that never answers in production. Model per task (pinned versions; "latest" aliases refused), fallback order, every attempt logged with its real cost, daily limit per business and monthly spend cap per provider.
- **Owners:** "Write with AI" — describe the business, add services and prices, choose a tone; a confirmation shows the exact credits and balance before and after; charged once (double-clicks included), refunded automatically on failure. The first website is free on every package; later AI actions need a package that includes WURK AI. Not enough credits → Buy credits and/or Upgrade.
- **Honesty by design:** the AI fills only whitelisted text slots; testimonials, team, prices, opening hours, qualifications and registrations are never sent or written; prices come only from the owner. Results are drafts for review.
- **Admin → WURK AI:** this month's real cost per provider (requests, failures, fallbacks, $ and R) and per business; models and fallbacks; "try a model" with a sample and its cost; prices, exchange rate, buffer and margin; caps; model retirement dates with a "retiring soon" warning.
- **Package cost tip:** as monthly credits are entered — cost if fully used (range across channels), share of the package price, minimum safe price per extra credit at the target margin, and which costs aren't set yet. New "Your cost per message" setting on every SMS, WhatsApp and email provider.
- **Can buy credit packs** per package (versioned; absent means allowed). When off, purchases are refused at the server and the billing page suggests upgrading.
- Per-action credit prices on the rate card: "AI: write a website" (20) and "AI: rewrite a section" (1) for South Africa.

### Fixed
- "Write with AI" page crashed (business resolved the wrong way) — caught by the browser test; the page now has its own test.
- Unlabelled dropdowns on the admin AI and AI writer screens (accessibility scan).
- A test that passed for the wrong reason (CSRF 419 instead of the production guard) now proves the guard itself.

### Added — Sprint 6.2 (category sections)
- Ten sections: Before & after (keyboard-accessible slider or side by side), Packages & specials (expired specials hide themselves), Class timetable (week grid on desktop, days with classes on phones), Food menu (dietary tags), Rooms & rates (links out to a booking engine — never embedded), Portfolio, Accreditations, Service areas (map link, no embedded map), Promotion banner (between dates, dismissible, above the header), Quote form.
- Quote form submissions: stored per business and emailed if the owner sets an address; consent required; hidden-field spam trap, per-visitor limit and a daily cap per business; visitors' IP addresses stored only as a hash. New Website → Enquiries screen (new first, one-tap Call / WhatsApp / Email, mark read, archive, notification email).
- The design board shows all 24 sections, accessibility-scanned on desktop and phone.

### Fixed
- Pages without a Hero had no main heading (accessibility and SEO): the first section's heading becomes the page's only h1; four blocks that wrote their own h2 now follow the rule.
- The Before & after caption couldn't be edited until both photos were uploaded.
- The inline-editing safety test skipped fields in lists inside lists (e.g. a menu's dishes); nested lists are now filled and tested.

### Added — Sprint 6.1 (template system)
- Website categories (the 12 agreed, `website:seed-categories`) and templates managed by WURK staff: create blank or as a copy, edit pages in the same visual editor owners use, template photos (same safe pipeline, kept apart from businesses' photos), preview drafts, publish immutable versions with a note, restore a version, retire. Permission `templates.manage`.
- Signup: "What kind of business is it?" and "Choose your website design" steps with live previews (published designs only); categories appear once they have a design. Completing signup builds the site from the design (pages, menus linked to real pages, branding). Applying a design can never block signup — on failure the business gets the starter layout.
- Owners switch to the other design in their category from the Pages screen, keeping every text, photo, price, menu item and page (only style settings and fonts change; colours and logo stay). The site is snapshotted first; the live site changes only when they publish.
- `website:seed-sample-templates` for development and browser tests (refused in production).

### Fixed (review of unfinished work found on the branch)
- The template photo list read every image from storage to get its size; sizes are now recorded at upload.
- A refused template save could still rename the template.
- Staff saw "0 MB of 0 MB used" in the template photo picker.

### Added — Sprint 4.4 (menus, branding, site preview)
- All 8 curated font pairings work (6 font families added, self-hosted, OFL); a test keeps the server's list and the site theme in step.
- Menus: one header menu for desktop and phones, with one level of accessible dropdown sub-items, plus footer links. Items point to pages by id (renaming a page's address never breaks a menu; deleted pages drop out). Only https://, mailto:, tel: and #section links are accepted — never javascript: or data:.
- Branding screen: logo and browser icon (only this business's own uploads accepted), main and optional second colour with the generated palette, font pairing cards written in their own fonts, corner styles, and a live preview that updates before saving.
- Site preview inside the back office: the whole site with its real blocks, latest changes or exactly what's published, page switcher, menu links that stay within the preview.

### Changed
- Signup rate limits are counted per browser session with a high per-IP backstop (30/min per session + 300/min per IP; starting a signup 5/hour per session + 60/hour per IP). South African mobile networks share IP addresses, so IP-only limits let strangers throttle each other.
- A rate-limited app screen now shows a plain message on the same screen instead of a raw "429" box (API and JSON still receive 429).

### Fixed
- The Branding service is a singleton; it now looks up the current business on every call (a captured context could outlive the request under Octane).
- The photo picker's hidden upload input had no label (accessibility scan).
- An unset second colour showed a misleading swatch; it is now an "Add a second colour" button.
- On short pages the back office's background showed below the preview's footer.

### Added — Sprint 4.3 (visual editor, photo uploads)
- Visual editor (Puck `@puckeditor/core` 0.23.0, pinned, behind our own adapter — pages stay in WURK's format): all blocks, click-to-edit text on the page (38 fields, each checked safe), drag-and-drop, undo/redo, phone/tablet/desktop previews, autosave with a clear conflict message (never a silent overwrite), offline/"couldn't save" retry, leave-page warning, publish with a note, version history with restore. On phones Puck's header folds away and its canvas covers that menu, so save status, Versions and Publish sit in a bar within thumb reach.
- New pages never start blank: Home starts with header, hero and footer; other pages with header, a text section headed with the page title, and footer.
- Photo uploads (GD, added to both Docker images and CI): content-checked JPEG/PNG/WebP up to 10 MB, dimensions checked before decoding, phone orientation applied, re-encoded to WebP at 640px and 1600px with all metadata (GPS, camera) removed; the original is never stored; counts towards the package storage quota. Photo picker (upload or choose an uploaded photo). Every block photo serves the 640px file to phones (`srcset`/`sizes`).
- Guard tests: inline-editable fields render safely with and without photos; select options carry real values; no stylesheet may load from another host.

### Fixed
- On/off options were stored as the text "true"/"false" (both truthy): choosing "No" would have auto-played the slideshow, pinned the header and shown every price as "from".
- Puck's block ids were longer than the server allowed, so every save would have failed.
- Puck's default stylesheet loaded Inter from rsms.me (a third-party request from every owner's browser); the no-external stylesheet is used with our self-hosted font.
- The first edit after opening the editor could not be undone (Puck doesn't record the page as loaded); history is now seeded.
- The Text block's empty heading had no height and couldn't be clicked.
- Browser-test setup now clears rate limits, and test businesses no longer share a seeded business's name.

### Fixed
- Website header: logo and button now line up with the content of every section (the header kept its side padding inside the content column).

### Added — Sprint 4.2 (block library, part 1)
- 14 server-renderable website blocks, used unchanged by the editor, the preview and the Sprint 5 public engine: Header and menu, Hero, Why choose us, Services and prices, Photo and text, Gallery, Testimonials, Team, Opening hours, Contact details, Questions and answers, Text, Call to action, Footer.
- Hero (version 2) with five layouts: Full photo, Text and photo, Photo collage, Slideshow and Text only. The slideshow never advances on its own unless the owner chooses it — then slowly, pausing on hover/focus, with a pause button, and never for visitors who prefer reduced motion; only the first photo loads immediately. Without photos, every layout falls back to a strong text-only hero on the live site.
- Block contract: versioned props with upgrade steps (Hero v1 → v2 converts the single photo to a photo list); unknown blocks, or blocks saved by a newer release, are skipped instead of breaking the page.
- Site theming from each business's branding through the Sprint 0 palette engine, scoped to the site; site base styles so back-office fonts never leak into a website; self-hosted font pairings (Playfair Display and Source Sans 3 added, OFL licence).
- Page structure built by the renderer: header before `<main>`, footer after, skip link.
- No third-party requests from public sites: the map is a link to Google Maps, not an embed (POPIA); phone and WhatsApp links use South African international format.
- Design board at `/_blocks` (not in production) with two contrasting sample businesses; accessibility-scanned on desktop and phone.

### Fixed
- Block upgrades merged old props into the new shape, so removed fields survived; each step now replaces them and defaults apply afterwards.
- A block with nothing to show left an empty wrapper on the page.

### Added — Sprint 4.1 (site model, branding)
- Website module (entitlement `website`): one site per business on its shard, created with a home page the first time it's needed.
- Pages: titles, addresses (unique per site, engine paths reserved), order, exactly one home page, SEO title and description, soft delete with 30-day restore (a reused address gets `-2`).
- Content stored in WURK's own versioned format (`schema` + blocks with id, type, version and props), validated on every save (size, section count, ids, types) — never raw editor data, so editor upgrades can't break saved pages.
- Drafts with a revision number: a second editor saving a stale copy gets a conflict (HTTP 409) instead of silently overwriting.
- Publishing creates an immutable numbered version; any version can be restored as the draft (publishing it is a separate step); unpublish.
- Branding inputs (primary/secondary colour, curated self-hosted font pairing, corner style) validated and stored; the accessible palette is computed from them by the Sprint 0 engine wherever the site renders.
- Pages screen for owners; JSON endpoints for the editor (4.3) and branding (4.4). Permissions `website.edit` and `website.publish`; every publish, restore, delete and branding change is on the business's audit chain.

## [0.4.0] — 2026-10-22 — Sprint 3: Signup & billing

### Added — Sprint 3.4 (invoices, proration, dunning)
- SARS tax invoices for every payment: gapless `WURK-INV-` numbers (allocated under a row lock in the issuing transaction), issuer and customer details snapshotted at issue, all required fields, PDF (dompdf, no network access while rendering), emailed with the PDF attached; owners download only their own. Invoices are immutable — corrections are credit notes.
- Credit notes (`WURK-CN-`, own PDF, emailed): full or partial, never more than is left; card payments refunded through Paystack automatically, cash and debit orders flagged for an EFT refund that finance marks paid.
- Invoice issuer details (legal name, address, VAT number, registration) as settings with placeholder defaults, clearly flagged on the settings page and on invoices until replaced.
- Proration (PRD §11.3): upgrades charged now for the rest of the period (monthly → yearly starts a new year, crediting the unused month); downgrades and yearly → monthly scheduled for renewal and charged at the new price then.
- Dunning (PRD §11.1, schedule editable): owner told on failure (email; SMS when a billing mobile is set), banner on days 1–7, retries on days 3/5/7 (once per day), Billing-only from day 8, suspended on day 15, restored at once on payment. Suspension is a billing state — the owner can still reach Billing — and `ServiceStatus` tells the Sprint 5 site renderer to show "temporarily unavailable".
- Admin: invoice and dunning settings, a business's invoices and payments (credit notes, EFT refunds, retry now), failed-payments queue. Permissions `invoices.view` and `invoices.manage`.
- Generic page banner in the back office (`banner` prop), set per request.
- Guard tests: no `Inertia::share()` in modules; every menu icon is registered.

### Fixed
- A request-specific banner was set with `Inertia::share()`, which outlives the request in Octane workers and could have shown one business's notice to another; it is now attached to the request.
- Billing, Failed payments and Invoice settings showed blank menu icons (unregistered icon).

### Added — Sprint 3.3 (cash, DebiCheck)
- Cash at a WURK office (PRD §4.5): staff record cash for a subscription or credit pack; a 6-digit code goes to the approvers in Security settings — never to the person who recorded it, and recording is refused when nobody else can approve. Codes are hashed, valid 15 minutes, 5 attempts. Once confirmed the payment settles like any other; receipts go to finance and the business. Recorded, approved and cancelled cash is audited. New platform permission `payments.record-cash` (finance and super admin).
- DebiCheck debit orders behind a `DebitOrderProvider` contract with a stand-in provider until WURK chooses one (Sprint 3 decision 2); the stand-in refuses to run in production. Owners set up a mandate (SA ID number checksum, 6-digit branch codes with universal codes prefilled, account details encrypted and masked); approval, rejection and collection outcomes arrive as signed events, each handled once. Renewals collect by debit order when one is active; outcomes settle days later without moving the billing date.
- Any failed subscription payment (card now, debit order later) makes an active subscription past due.

### Fixed
- Wrong cash approval codes never counted: the attempt was rolled back with the error, allowing unlimited guesses. Attempts now commit before the error is reported.
- A new payment's status was empty in memory (database default not loaded), so a submitted debit-order collection was marked past due; payments now set "pending" explicitly.
- Rate limits shared one counter per user across routes (e.g. wrong codes used up "send a new code"); every throttled route now has its own counter.

### Added — Sprint 3.2 (card payments, credit top-ups)
- Billing module with a `PaymentGateway` contract and Paystack as the first driver (checkout, server-side verify, saved-card charges, refunds, HMAC-SHA512 webhooks).
- A payment is marked paid only on server-side confirmation from Paystack (signed webhook or our own verify call), and only if the confirmed amount and currency match; every confirmation path goes through one idempotent, row-locked settle step. Webhook events are handled once.
- VAT added per the business's country (15% in ZA) and stored on each payment for invoicing (3.4).
- Subscriptions: first payment, paying during a trial (the paid period starts when the trial ends), and hourly renewals on the saved card; failed renewals mark the subscription past due (dunning in 3.4). Subscriptions now record their current period.
- Saved cards: Paystack's reusable token only (encrypted), deduplicated by card signature; "add a card" makes a R1 check refunded straight away.
- Credit packs (set by WURK staff) bought by card or one tap on the saved card; credits granted only after confirmation.
- Owner Settings → Billing: package, price incl. VAT, renewal or trial date, billing details (SA VAT number check), card, credit packs, payment history. A business that hasn't paid, or whose trial has ended, can only reach Billing.
- Signup: when the free trial was already used, the business is created waiting for payment and the owner goes straight to Billing.

### Added — Sprint 3.1 (marketing site, signup wizard)
- Marketing module: wurk.co.za home, pricing (live from public packages, monthly/yearly, prices excl. and incl. VAT), questions, contact (stored, emailed to `WURK_CONTACT_EMAIL`, honeypot and rate limit) and legal pages (awaiting WURK's final text).
- Server-side rendering for wurk.co.za only (Inertia SSR): full HTML for search engines; if the renderer is down, pages render in the browser. Self-contained SSR bundle; the production image ships a pinned Node runtime and an `ssr` role; CI renders a page from the built image.
- Onboarding module: signup wizard — details → verify (one-time code) → package → web address (live availability) → finish → signed in to the new business on its free trial with the first month's credits. Resumes on another device after re-verifying; one free trial per verified email or mobile; temporary mailboxes refused; finishing twice never creates two businesses; signups expire after 7 days; rate limits.
- Contracts: `Identity\Contracts\Verification` and `Accounts`, `Tenancy\Contracts\TenantProvisioner`, `Plans\Contracts\Catalog`; subscriptions record the billing period.
- One-time codes go to new addresses only for the signup purpose; every other purpose still only reaches existing WURK IDs.
- `packages:seed-placeholders` (development and testing only; refused in production).
- Mobile Lighthouse (production-like compression): home 98 / 100 / 100, pricing 98 / 100 / 100 for performance / accessibility / SEO.

### Fixed
- Prices could format differently on the server and in browsers (`R343,85` vs `R343.85`); rand amounts now format identically everywhere.
- The marketing site downloaded the whole design-system bundle; it now loads only the components it uses (page weight 729 KB → about 220 KB).

## [0.3.0] — 2026-10-22 — Sprint 2: Super admin

### Added — Sprint 2.4 (WURK Credits, security settings)
- Credits module (ADR-0008): one balance per business, kept in thousandths of a credit. Append-only ledger (allowance, purchase, adjustment, debit, refund, expiry) with a cached balance kept in step under a row lock; every write is idempotent by key.
- Monthly allowance spent first; unused allowance expires at the next one; purchased credits never expire. First allowance on a business's first package, then daily `credits:grant-allowances` on each billing anniversary (31st → last day of shorter months).
- Effective-dated rate card per country and channel (starting ZA: SMS 3, WhatsApp 5, email 0.1, AI 2); past charges keep their price.
- Business messages are charged before sending and refunded automatically on failure; sending is refused cleanly without credits; platform messages (sign-in codes, invitations) are free.
- Low-balance alert raised once and re-armed by a top-up (recorded; owner notifications arrive with the notification engine).
- Admin: credit rates, a business's balance and ledger, audited manual adjustments. Owners: Settings → WURK Credits (balance, usage, prices, alert level).
- Security module: admin IP allow-list (off by default; refuses a list that would lock out the person saving it; `WURK_ADMIN_IP_ALLOWLIST=false` emergency switch), cash-payment approval and receipt recipients (used from Sprint 3), and owners can require an authenticator for their whole team.
- Extension points: the `tenant.back-office` middleware group; `CurrentTenant::countryCode()`.

### Fixed
- Two rates set in the same second could apply in either order; the most recently set rate now always wins.

### Added — Sprint 2.3 (countries, providers, messaging)
- Regions module: countries with currency, VAT, phone prefix and time zone; South Africa open for sign-up, neighbours prepared but off (their VAT rates must be confirmed before enabling). Business creation only allows open countries.
- Messaging module: one interface over five SMS providers (SMSPortal, Clickatell, BulkSMS, Brevo, Twilio), the WhatsApp Cloud API (Meta) and SMTP email (Brevo relay or any provider).
- Provider settings in the admin: credentials encrypted at rest, write-only (never returned to the browser; blank keeps the saved value; never written to the audit log), "send test" per channel, recent platform messages.
- Sign-in codes to mobile numbers by WhatsApp first (approved authentication template with copy-code button), falling back to SMS.
- Delivery records for every message (recipient stored as a hash plus masked number); signed delivery receipts from Twilio and Meta update status; forged calls are rejected.
- Invitations by mobile number (business owners and team): SMS with the link; accepting verifies the number.
- Payment gateway credentials (PayFast, Paystack, Yoco, Ozow, Peach) stored encrypted, used from Sprint 3.
- docs/messaging/whatsapp-templates.md: templates to submit to Meta and webhook set-up.

### Added — Sprint 2.2 (packages, entitlements, feature flags)
- Plans module: packages with monthly/yearly prices (cents, VAT added at checkout), trials, storage/staff/branch limits, custom domain, monthly credits, referral guardrails, managed fee and included modules.
- Versioning: presentation edits change in place; any commercial change creates a new immutable version. Existing businesses keep their version (grandfathering); new subscriptions get the latest. Archive instead of delete.
- Module catalogue: modules can be sold before they are built and switch on when a module ships with the same entitlement key.
- Entitlements: package modules plus per-business grant/revoke exceptions with a reason; `entitled:{module}` route middleware shows a friendly "not in your package" page; menus hide modules a business does not have (`use-module` Gate ability).
- Business plan page for WURK staff: change package (first package starts its trial) and module exceptions; every change audited.
- Features module (Laravel Pennant): modules declare flags; WURK staff choose off (kill switch), opt-in (standard for everyone after 90 days), percentage rollout (stable per business) or on; owners opt in from Settings → New features. Rule changes purge cached values; opt-ins are kept separately.

### Fixed
- `wurk:make-module` refreshes the autoloader itself (the app could not boot until `composer dump-autoload` was run); a missing module provider now fails with a clear message.
- Creating a package with an empty description failed (found by the browser test).

### Added — Sprint 2.1 (super admin back office)
- Admin module: WURK staff dashboard (businesses, staff, shard capacity, recent platform activity).
- Businesses: list with search and filters, detail with web addresses and audit link, manual creation with owner invitation, suspend / reactivate with a recorded reason.
- WURK staff: invite by email, change roles (always one super admin), deactivate / reactivate (signs out everywhere and removes every platform permission at once); custom staff roles from platform permissions.
- Invitations: signed, single-use, 7-day links stored as hashes; accepting proves control of the email and counts as the first sign-in factor (staff still set up an authenticator); a newer invitation replaces an older one.
- Navigation shows each back office only its own items (by route host).
- Browser test signs WURK staff in with a real authenticator code and runs the admin (create business, staff, roles), accessibility-scanned.

### Fixed
- Toast close button meets the WCAG 2.2 minimum touch target (now 28×28 px); found by the mobile accessibility scan in CI.

### Changed
- Docker images pin FrankenPHP 1.13.0 (Debian Trixie); the dev image builds with buildx and caching.

## [0.2.0] — 2026-10-21 — Sprint 1: Platform core

### Added — Sprint 1.4 (audit logging)
- Audit module: append-only, tamper-evident trail — one SHA-256 hash chain for the platform (central database) and one per business (on its shard). Each event links to the previous one; gapless sequence numbers per chain.
- Security events recorded automatically and synchronously: sign-in success and failure, code requests, MFA on/off, password changes, sessions revoked, sign-out, staff and membership grants, business created and status changes, every role and branch-access change.
- `AuditLog::record()` for any module and an `Auditable` model trait (create/update/delete with before/after values); secrets redacted at any depth.
- Request ids on every response (`X-Request-Id`), shared with logs, jobs and audit events.
- `audit:verify` checks every chain and reports edits, gaps and removed events.
- Audit log viewer for WURK staff (platform chain) and owners (their business), with filters and CSV export; hidden from people without permission.

### Fixed
- Concurrent audit writers on MySQL could deadlock and lose events; proven fixed with 8 parallel writers (400/400 events, chain intact, three runs).

### Added — Sprint 1.3 (access control)
- Access module (ADR-0009): permissions declared by each module with a platform or business scope; system roles defined in code (super-admin, finance, support, managed-services; owner, branch-manager, staff); custom roles from declared permissions only.
- Checks through Laravel's Gate: declared permissions answered by Access, everything else falls through to policies. Business permissions apply only inside the current business; super admins get no business permissions inside a business.
- Team records, role assignments and branch assignments on the shard; `BelongsToBranch` limits branch-restricted members to their branches.
- Guards: a business always keeps an owner; WURK always keeps a super admin; custom roles cannot mix scopes or be deleted while assigned.
- Policies for businesses and branches; navigation items hidden without the required permission.
- `permissions:sync` (validates system roles, prunes undeclared permissions from custom roles on the central database and every shard); `identities:create --role` and `--staff-role`.
- Exhaustive permission-matrix test (every role × permission × place).

### Added — Sprint 1.2 (WURK ID)
- Identity module: one WURK ID per person (email and/or mobile), business memberships, platform staff.
- Sign-in with one-time codes (6 digits, 5 minutes, 5 attempts, 30-second resend, hourly limits per address and IP; stored only as keyed hashes; neutral responses) or password (min 10 characters, ~98 000 common passwords rejected, lockout after 5 failures).
- Authenticator-app MFA (RFC 6238, replay-protected) with ten single-use recovery codes; mandatory for WURK staff, optional for everyone else. Nobody is signed in until every required factor passes.
- Sessions: admin 30-minute idle / 8-hour maximum; back office 2-hour idle with optional 30-day remember-me; device list and "sign out other devices"; password change signs out other devices.
- Screens: sign in, code entry, password, MFA challenge and set-up, recovery codes, forgot password, choose business, account & security; business home and admin placeholders.
- `identities:create` to bootstrap staff and team members; `scripts/e2e-setup` for isolated browser-test environments.
- Security events dispatched for the Audit module (Sprint 1.4).

### Fixed
- Business handles can no longer capture platform paths on the back-office host (Laravel matches domain routes first); an architecture test keeps every platform path reserved.

### Added — Sprint 1.1 (tenancy core)
- Tenancy module: shards, tenants and domains in the central database; branches in shard databases.
- Tenant context: shard connection per shard, tenant in log and queued-job context, scoped cache keys and storage, URL defaults; reset at Octane request boundaries and after every queued job.
- Isolation guard: `BelongsToTenant` filters every query to the current tenant, fills `tenant_id`, and throws on use without context or on another tenant's rows. `CentralModel` marks central data; an architecture test requires every model to be one or the other.
- Resolution by back-office path (`app.{root}/{handle}`) and by host (subdomains and custom domains), cached by id and invalidated on change; `Route::tenant()` and `Route::tenantSite()` route macros.
- Commands: `shards:register`, `shards:migrate` (shard-by-shard, stops on first failure), `tenants:create`, `tenants:run`.
- CI job running the full suite on MySQL 8 with two real shard databases; local dev stack creates and registers two shards.

## [0.1.0] — 2026-10-21 — Sprint 0: Foundations

### Added — Sprint 0.1 (skeleton)
- Laravel 13 application with React 19, TypeScript 6 (strict), Inertia v3, Tailwind CSS v4, Vite 8, pnpm.
- Module system: `modules/*/module.json` manifests, `ModuleRegistry` (discovery, validation, dependency ordering, cycle detection), `ModuleServiceProvider` base class (migrations, web routes, versioned `/api/v1` routes, contribution declarations).
- `php artisan wurk:modules` and `php artisan wurk:make-module`.
- Platform module (kernel, temporary welcome page) and Health module (`/health/live`, `/health/ready`, pluggable checks via `HealthCheck` contract).
- Module-namespaced Inertia pages (`Module::Page`).
- Architecture tests enforcing module boundaries, strict types, no debug helpers, `env()` only in config.
- Pest, Larastan (level 8), Pint, ESLint, Prettier, Vitest.
- Docker Compose dev stack (FrankenPHP + Octane, Vite, MySQL 8.4, Redis, Meilisearch, Mailpit); `scripts/dev` and `scripts/check`.

### Added — Sprint 0.2 (CI)
- GitHub Actions CI: change detection, quick checks on draft PRs, full tests and build when ready for review, Docker dev-image build when Docker files change, a single always-running `CI` summary job used as the required status check.
- Concurrency cancellation of superseded runs; Composer, pnpm and PHPStan caches.
- Branch protection on `develop` and `main` (PR required, `CI` must pass).
- Feature tests no longer depend on a compiled Vite build.

### Added — Sprint 0.3 (design system)
- Brand palette engine (OKLCH): one brand colour → 12-step light and dark scales plus brand-tinted neutrals, with a WCAG 2.2 contrast guard (muted text ≥ 4.5:1, body text ≥ 7:1, focus ring ≥ 3:1, text on solid fills ≥ 4.5:1). Tested on 16 edge-case colours and 300 random colours.
- Generated design tokens (`resources/css/tokens.css`, `pnpm tokens`), semantic colour roles, type scale (Inter + Plus Jakarta Sans, self-hosted), radius, elevation, motion; light, dark and system themes without a flash on load; reduced-motion support.
- Components: Button, Input, Textarea, Field (label/hint/error wiring), Select, Checkbox, Switch, Radio group, Card, Badge, Avatar, Tooltip, Dropdown menu, Dialog (bottom sheet on mobile), Sheet, Tabs, Toast, Table, Skeleton, EmptyState, StatCard, PageHeader.
- Back-office AppShell: collapsible sidebar, top bar (search ⌘K, notifications, theme, account), mobile bottom navigation and menu sheet, skip link; navigation built from module `menu()` declarations.
- `/_design` showcase (not in production) with live brand colour lab and contrast report.
- Playwright end-to-end smoke and axe accessibility checks (desktop and mobile, light and dark) in CI, with failure annotations on the PR.
- `Table` requires a `label` and its scroll area is keyboard-focusable; `Field` supports composite controls (e.g. Select) via a render function.

### Added — Sprint 0.4 (production image)
- Cloud-agnostic production Docker image: multi-stage build, FrankenPHP + Octane, non-root user, tuned OPcache/JIT, liveness `HEALTHCHECK`, logs to stderr.
- One image, four roles via the entrypoint: `serve`, `worker`, `scheduler`, `migrate`.
- CI builds, lints (hadolint) and smoke-tests the image: health endpoints, home page, showcase not exposed, non-root, no `X-Powered-By`, Docker health `healthy`.
- `docs/deployment/docker.md`.

### Fixed
- Branch protection now applies to administrators (an admin merge could bypass the required `CI` check).

### Changed
- Removed the framework default `/up` route in favour of the Health module.
