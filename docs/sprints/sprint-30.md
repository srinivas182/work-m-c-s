# Sprint 30: A trial that turns into paying customers

| | |
|---|---|
| **Status** | Approved by WURK (1 Dec 2026: card at trial start with an admin switch; trial with every feature; reminder before the first charge) |
| **Release** | v1.0.0-rc.5 |
| **Depends on** | Sprint 28 (packages), Sprint 27 (sign-up), Sprint 3/15 (billing, saved cards, renewals, dunning) |
| **Next** | Sprint 30b: pause plan, add-on modules, yearly bonus, closed businesses' data, builder usability |

## Why

Today a trial ends with the back office locked until the owner remembers to pay. Owners who meant to stay drop off at that wall, and WURK can't tell a serious trial from a curious one. The trial also shows only the chosen package, so a Start owner never sees the shop or loyalty cards that would make them upgrade.

## What the market leaders do

| Leader | What works | Where it falls short | What WURK does better |
|---|---|---|---|
| **Netflix, Canva Pro, Spotify** | Card at sign-up, "we'll remind you before you pay", one-tap cancel | Some hide the date or remind too late; cancelling is buried | The exact date and amount on the last sign-up step, on Billing and in a reminder **3 days before**; cancel in one tap |
| **Shopify** | No card to start; cheap first months | Many trials stall: no card, no intent signal | An admin switch decides; card on by default, WURK can test both |
| **Booksy, Fresha** | Free to start | Paid features hidden until you pay; per-staff fees | **Trial with every feature** (Pro), then the chosen package |
| **Wix, Squarespace** | Clear plan picker | Prices in dollars; auto-renew emails easy to miss | Rand, VAT included; email and in-app notice; R1 card check refunded straight away |
| **All** | — | Card declined at the end of the trial = service cut off | Failed first charge falls back to "pay to carry on" with the existing payment options (card, EFT, debit order, cash at an office) — no data lost |

## Scope

### 30.1 Card at trial start (Admin switch, on by default)
- **Admin → Billing settings → "Ask for a card when a trial starts"** (on/off).
- When on and card payments are set up: after **Create my business**, the owner adds a card (a R1 check, refunded straight away) before the back office opens. The page says: "Free until **15 Dec 2026**. Then **R699 a month** (VAT included). Cancel any time before then and you pay nothing."
- When off, or card payments aren't set up yet: as today.

### 30.2 The first charge, on time and expected
- Sign-up's last step and **Billing** show the date of the first charge and the amount.
- **Reminder 3 days before** by email (and on the back office as a banner): date, amount, package, how to change or cancel.
- **At the end of the trial** the saved card is charged for the first period; the subscription becomes active with its period dates and the package's monthly credits. A declined card: "pay to carry on", as today, with a clear reason.

### 30.3 Trial with every feature (Admin switch, on by default)
- During the trial the business has every module of the most complete package on sale (Pro), so owners try the shop, loyalty and branches. From the first payment, the chosen package decides.
- The back office says "Trial: every feature until 15 Dec, then Grow".

### 30.4 Cancel before you pay
- **Billing → Cancel my trial** (one tap, with a confirm). No charge is taken; the business closes at the end of the trial.

### 30.5 Terms
- Terms section 2 updated: card at the start (where asked), the date shown, the reminder, automatic first charge, cancel before the date to pay nothing.

## Verification

| # | Check | How | Result |
|---|---|---|---|
| 1 | Switch on: sign-up leads to adding a card; back office waits for it; switch off: as before | `TrialCardTest` | Pass |
| 2 | Charge date and amount on sign-up's last step and Billing | `TrialCardTest`, e2e | Pass (feature test; sign-up shows date) |
| 3 | Reminder 3 days before, once | `TrialCardTest` | Pass |
| 4 | Trial end charges the saved card once; activates the period; declined → pay to carry on | `TrialCardTest` | Pass |
| 5 | Trial has every module; after payment only the package's | `TrialCardTest` | Pass |
| 6 | Cancel during the trial: no charge, closes at trial end | `TrialCardTest` | Pass |
| 7 | CI green | CI | See PR #303 |
