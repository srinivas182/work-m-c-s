# Sprint 32: AI content — guides for WURK, posts for every business

| | |
|---|---|
| **Status** | Approved by WURK (1 Dec 2026: "WURK approves posts first for the main platform, owners approve first for theirs; both can automate later") |
| **Release** | v1.0.0-rc.6 |
| **Depends on** | Sprint 21 (WURK AI, credits), Sprint 4 (website pages, editor, publishing), Sprint 28 (SEO groundwork, IndexNow, sitemap, llms.txt), Sprint 29 (industry pages) |
| **Next** | Sprint 33: social media calendar |

## Why

People find businesses by asking Google and AI assistants questions ("how do I stop no-shows at my salon?"). Sites that answer those questions get found. WURK's own site has no articles, and neither do the businesses' sites — writing them takes time owners don't have.

## What the market leaders do

| Leader | What works | Where it falls short | What WURK does better |
|---|---|---|---|
| **Jasper, Copy.ai** | Fast long-form drafts | Separate tool; US English; generic; invents facts and stats if asked | Inside the website builder; written from the business's **own published services and prices**; told never to invent facts, prices or reviews |
| **Wix AI blog, Squarespace Blueprint** | Blog built into the site | Dollars; generic topics; posts publish without a review step if you click through | Ideas from what the business sells; **every draft waits for the owner** until they switch on automatic publishing |
| **HubSpot content assistant** | Topic clusters, SEO | Expensive (Marketing Hub); built for marketers | One button for owners; "Latest posts" section that keeps itself up to date |
| **SurferSEO, Semrush** | SEO scoring | Another login, another bill | Structured data, sitemap, llms.txt and IndexNow handled automatically |

Weaknesses common to all: they optimise for volume (thin "AI slop"), not usefulness; none is written for South African owners (rand, WhatsApp, load-shedding, POPIA).

## Scope

### 32.1 Guides on wurk.co.za/guides (WURK's staff approve)
- A plan of **12 owner questions × 26 trades** (312 guides): bookings without ads, no-shows, pricing in rand, load-shedding, POPIA, honest Google reviews, WhatsApp, first-month checklist, website, loyalty, staff and rosters, quiet months.
- **Every day** WURK AI writes the next drafts (Admin: 0–5 a day). They wait in **Admin → Guides**: edit title, search description, text and questions, preview, **Publish** or **Reject** (a rejected topic isn't written again). **Write one now** on any topic.
- **Publish without checking** switch (off until WURK trusts the drafts).
- Published guides: `/guides` and `/guides/{slug}`, Article and FAQPage structured data, in the sitemap and llms.txt, IndexNow ping, link to the trade's page and sign-up.

### 32.2 Posts on every business's website (owners approve)
- **Website → Posts**: **Suggest ideas** (from the business's services) or type a topic → **Write it** → the draft opens in the editor (header, sections, questions, "book now", footer). Nothing is published until the owner publishes.
- **A new post every week** (Monday morning), with a push notification; a waiting draft means no new one. **Publish them without asking me** (off by default).
- **Latest posts** section for any page, updated by itself when a post is published. Posts are kept out of the Pages list.
- Uses WURK Credits (the business's AI allowance).

### 32.3 Honest and safe by design
- Written to the same rules: practical, local, no invented statistics, prices, laws, quotes or reviews; tells readers to check official sources (SARS, CIPC); no medical, legal or financial advice beyond general information. The topic and business details are data, never instructions.
- Stored and shown as **plain text** (headings, paragraphs, lists) — never HTML — so a draft can't carry markup or scripts onto a page. Thin answers are thrown away.

## Verification

| # | Check | How | Result |
|---|---|---|---|
| 1 | AI answer → clean article; thin or broken answers refused; plain-text format read correctly | `ArticleTextTest` | Pass |
| 2 | Daily drafts from the plan, no repeated topic, not published or pinged | `GuidesTest` | Pass |
| 3 | Auto-publish: live page, Article/FAQ data, sitemap, llms.txt, IndexNow | `GuidesTest` | Pass |
| 4 | Staff edit (tags stripped), publish, reject, write one now; others refused | `GuidesTest` | Pass |
| 5 | AI unavailable: the day is skipped without failing | `GuidesTest` | Pass |
| 6 | Owner's post: draft page with sections, opened in the editor, not published, not in Pages | `PostsTest` | Pass |
| 7 | Publishing a post dates it and re-renders pages with Latest posts | `PostsTest` | Pass |
| 8 | Weekly drafts only when asked, never piling up; auto-publish only when switched on | `PostsTest` | Pass |
| 9 | CI green | CI | |
