# Sprint 36: Regular income — memberships, packs and gift vouchers

| | |
|---|---|
| **Status** | Approved by WURK (1 Dec 2026: "memberships, packages of sessions, DebiCheck debit orders (provider to be chosen), and gift vouchers") |
| **Release** | v1.0.0-rc.6 |
| **Depends on** | Sprint 10/12 (the business's own PayFast and Yoco payments), Sprint 7 (customer list), Sprint 13 (loyalty features) |
| **Next** | Sprint 37: receipts, SARS-ready summaries, payslips and compliance |

## Why

Most small businesses live month to month on walk-ins. Money that comes back every month — memberships, prepaid packs, gift vouchers before Christmas and Mother's Day — smooths cash flow and brings customers back.

## What the market leaders do

| Leader | What works | Where it falls short | What WURK does better |
|---|---|---|---|
| **Mindbody, Glofox** | Memberships and class packs | Dollars; gym-only; card-on-file needed; expensive | Any trade; paid into the business's **own** PayFast or Yoco account; renewal by payment link — works for customers without a credit card |
| **Fresha, Booksy** | Gift cards, packages | Fresha charges fees on gift cards sold through its marketplace; beauty only | No fees from WURK; vouchers last **3 years** and can be used in parts, as South Africa's Consumer Protection Act (section 63) requires |
| **Square gift cards** | Physical and e-gift cards | Not sold in South Africa | Codes that can't be misread (no 0/O, 1/I/L), sent by SMS and email; one-tap redeem in the back office |
| **Netcash / Payfast subscriptions** | Debit orders and card subscriptions | The business sets it up alone; no link to bookings or customers | Members in the customer list, sessions ticked off, reminders and overdue status built in |

## Scope

### 36.1 Memberships and packs
- **Customers → Memberships & vouchers**: monthly memberships (price, sessions a month optional, what's included) and packs ("10 classes for R1,200, use within 90 days").
- Each has its own page on the business's site (`/join/{plan}`): name and cellphone, pay online, done. The member is added to the customer list.
- **Renewal by payment link**: 3 days before a member's month ends, an SMS (and email) with a signed link to pay the next month. Unpaid after 7 days → **Not paid**; after 30 → ended. No debit order, stop any time.
- **Tick off a session** in the back office; packs end when used up or out of date.

### 36.2 Gift vouchers
- On/off and suggested amounts; sold at `/gift` on the business's site with the recipient's name and a message.
- Issued only once the provider confirms the payment (a notification alone confirms nothing); code by SMS and email; **valid for 3 years**, usable in parts.
- **Use voucher** in the back office: code + amount; never beyond the balance or after expiry.

### Later (as approved): debit orders for customers
- DebiCheck collection from customers needs the business's own collection agreement with a provider (Netcash, Paystack or Peach — to be chosen with WURK). The renewal flow here is built so a debit-order mandate can replace the payment link.

## Verification

| # | Check | How | Result |
|---|---|---|---|
| 1 | Voucher sold online; issued only after the provider confirms the amount; code format; 3-year expiry; sent | `RegularsTest` | Pass |
| 2 | Robots refused (hidden field) | `RegularsTest` | Pass |
| 3 | Redeem in parts; never beyond the balance; unknown codes refused | `RegularsTest` | Pass |
| 4 | Membership: join, pay, sessions, renewal link once, overdue after 7 days | `RegularsTest` | Pass |
| 5 | Pack: confirmed once; ends when used up | `RegularsTest` | Pass |
| 6 | Owner page | `RegularsTest` | Pass |
| 7 | CI green | CI | |
