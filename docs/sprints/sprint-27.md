# Sprint 27: A sign-up that sells

| | |
|---|---|
| **Status** | Approved by WURK (1 Dec 2026: "i agree, we can proceed"), from the mock-ups reviewed the same day |
| **Release** | v1.0.0-rc.2 |
| **Depends on** | v1.0.0-rc.1 (Sprint 17). Builds on the industry templates and their three styles (Sprints 19–20), template photos (20.3) and "Make it yours" demo claims (14.8b) |
| **Next** | Sprint 28: the new home page and navigation. Sprint 29: the 26 industry pages |

## Why

Today's sign-up has **seven screens of plain boxes**, in this order:
1. details;
2. code;
3. package;
4. category;
5. design;
6. web address;
7. finish.

It asks for the package before the owner has seen anything they want, and it never shows them what they're getting.

Owners testing on wurkafrica.com found it dated. Every trial starts here, so it's the first thing to fix before the new marketing site sends people to it.

## What the market does

| Product | What works | Gap for WURK's owners |
|---|---|---|
| **Wix** | Asks "what kind of site?" first, then builds a site to match | Website only; long questionnaire; dollar pricing |
| **Shopify** | Few questions, then straight into a store with a trial; plan chosen at the end | Online shops only |
| **Square** | Asks the business type, then sets up the right tools | Not available in most of Africa |
| **Fresha, Booksy** | Industry-specific from the first screen | One industry each |

Industry practice:
- Shorter, multi-step sign-ups with a visible progress bar convert better than one long form.
- Personalising early on ("what kind of business?") makes the rest feel relevant.
- **The plan is chosen last**, once the owner is invested.

Sources:
- [SaaS sign-up flows (Userpilot)](https://userpilot.com/blog/saas-signup-flow/)
- [Multi-step vs single long forms (Insivia)](https://www.insivia.com/how-much-information-is-too-much-when-filling-out-an-online-form-insivia-insights)
- [SaaS onboarding examples 2026 (Supademo)](https://supademo.com/blog/saas-onboarding-flow-examples)

**WURK's edge:** the owner sees **their own website, with their business name, in their industry's design**, building up beside the form as they answer. No competitor in Africa does this at sign-up.

## Scope

### 27.1 Four steps instead of seven
The progress bar shows **You → Your business → Your look → Go live**.

| Step | Screen | Asks |
|---|---|---|
| **You** | details, then the code | First and last name, email or mobile number, country → 6-digit code |
| **Your business** | one screen | Business name, **what kind of business** (all industries as large buttons, with search), **web address** (checked live, suggested from the name) |
| **Your look** | one screen | The industry's designs and the style (modern, luxury or bold) |
| **Go live** | one screen | Package and monthly or yearly; summary; **Create my business** |

- The package is chosen **last**. The free trial and "no card needed" are shown on it.
- Without published designs (or for a claimed demo, which already has its site), "Your look" is skipped and the business step doesn't ask for an industry.
- **Resuming** works as today. Unfinished sign-ups from the old flow carry on at the nearest new step, so no one loses their place on release day.

### 27.2 Arriving with a choice already made
- `/signup?industry=<category>&template=<design>&package=<key>&period=yearly` fills these in. The marketing site (Sprints 28–29) links this way from each industry page and design.
- The industry is remembered across visits (`wurk_industry` cookie, set from the marketing site in Sprint 28, or from the link).
- Invalid values are ignored, never an error.

### 27.3 Their website, live beside the form
- On a computer, the right half shows **the real design they picked, with their business name**, at their web address. It's a framed preview of the published template.
- It updates as they type the name, pick an industry, a design or a style.
- Before an industry is chosen, it shows what they'll get.
- On a phone, the preview sits under the form behind **"Preview your website"**.
- **Template preview changes:**
  - `?name=` shows the business name;
  - `?embed=1` hides the "sample content" banner and page menu;
  - it may be framed **only by WURK's own app address** (`frame-ancestors 'self'`). Every other page still refuses framing.

### 27.4 Design
- The approved mock-up: a warm off-white background, a white form side, violet actions and a green available tick.
- Industry buttons with icons and a search box.
- Design cards with the template's real photo and colour.
- The web address shows a live tick or a reason it's taken.
- Works at 390 px wide.
- WCAG 2.2 AA, as everywhere: axe-clean, keyboard, and labelled radio groups.

## Out of scope
The marketing pages that link in (Sprints 28–29), and replacing the template photos that don't show African businesses (Sprint 29).

## Verification

| # | Check | How | Result |
|---|---|---|---|
| 1 | Four steps; package chosen last; trial wording | `SignupTest` (whole flow), `e2e/signup.spec.ts` | ✅ |
| 2 | Business step validates name, industry (when designs exist) and web address | `SignupTest`: taken, reserved, missing name, missing or unoffered industry | ✅ |
| 3 | Claim flow skips industry and design; keeps its address | `AgentDemoClaimTest` | ✅ |
| 4 | Old in-flight steps resume at the nearest new step | `SignupTest`: package, category and address resume on business; finish on plan | ✅ |
| 5 | `?industry=&template=&package=&period=` and the cookie prefill; bad values ignored | `SignupTest`: link, remembered, unoffered, cookie, junk cookie | ✅ |
| 6 | Template preview: `name`, `embed`, framable by the app only; other pages still `DENY` | `SignupTest`: `SAMEORIGIN`, `frame-ancestors 'self'`, name trimmed to 80; `/signup` still `DENY` | ✅ |
| 7 | Catalogue carries each design's colour and photo | `SignupTest` (`catalogue.0.templates.0.colour`) | ✅ |
| 8 | Live preview follows name, industry, design and style | e2e (desktop: frame `src` carries name; phone: behind the toggle) and a manual walk-through on both | ✅ |
| 9 | Accessible at every step, desktop and phone | e2e axe at every step, both projects | ✅ |
| 10 | MySQL, PHPStan, Pint, ESLint, types, i18n, CI green | CI on PR #300 | ✅ |
