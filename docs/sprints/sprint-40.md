# Sprint 40: Payments at the counter, with 0% to WURK

| | |
|---|---|
| **Status** | Approved by WURK (1 Dec 2026: "tap-to-pay on Android (Yoco / Adumo / iKhokha partner); SnapScan and Zapper QR; WURK takes nothing from sales") |
| **Release** | v1.0.0-rc.10 |
| **Depends on** | Sprint 13.5 (record sale), Sprint 22.3 (money taken in person), Sprint 23 (cash-up) |
| **Next** | Go live on AWS Cape Town |

## Why

At the counter, the customer pays by SnapScan or Zapper on a sticker, so the staff member has to read the amount off the customer's phone, then type the same sale into WURK. Mistakes and "I paid, look" disputes end up in a cash-up that doesn't balance.

## What the market leaders do

| Leader | What works | Where it falls short | What WURK does better |
|---|---|---|---|
| **SnapScan, Zapper stickers** | Cheap, everyone has the app | The customer types the amount; the business checks it on the customer's phone; the payment is never linked to the sale | **A QR for the exact amount** with WURK's reference, `strict` so it can't be paid twice or for less; **confirmed by SnapScan or Zapper itself**, then the sale is recorded and counted in the cash-up |
| **Yoco, iKhokha, Adumo** | Tap on phone, card machines | Their own app and their own sales list, separate from bookings, customers and rewards | A card sale is recorded with the customer (rewards, history) and counts as a card payment in the cash-up; staff are reminded to tap in the business's chosen app |
| **Square, Shopify POS** | Everything in one | Not in South Africa / take a share of sales | WURK takes **0% of sales**: the money goes into the business's own SnapScan, Zapper or card account |

## Scope

### 40.1 Settings → Counter payments
- **SnapScan**: the SnapCode and, optionally, the Merchant API key, so payments are confirmed automatically.
- **Zapper**: the merchant ID, site ID and integration token.
- **Tap to pay**: the card app the business uses on its phone (Yoco, iKhokha or Adumo).
- Keys are **encrypted** and never sent back to the browser. A blank field keeps the saved key, and "-" removes it.

### 40.2 QR at the counter (Customers → Record sale)
- The **SnapScan / Zapper** option shows "Show SnapScan QR code" or "Show Zapper QR code". The code is for the exact amount, with a `ct_…` reference:
  - **SnapScan**: `pos.snapscan.io/qr/<SnapCode>?id=…&amount=…&strict=true`.
  - **Zapper**: an invoice on the business's site.
- The screen checks every 3 seconds whether the payment has arrived. SnapScan is checked through the Merchant API filtered by the reference and `status=completed` (a tip doesn't count toward the amount). Zapper is checked against its payments, by the invoice's external reference with status success.
- Once paid, the sale records itself. Each QR pays for **one** sale, and only for the amount it showed. After 30 minutes it is no longer accepted.
- With no API key, a staff member confirms the payment from the customer's phone ("I've seen it paid"), and the audit log records who did. With a key, only SnapScan or Zapper can confirm.
- QR sales appear in the **cash-up** under SnapScan / Zapper. Refunds go back by EFT, cash or store credit.

### 40.3 Tap to pay on Android
- With a card app chosen, staff see "Tap their card on your phone in the Yoco app, then record the sale here" when the customer pays by card. The sale counts as a card payment.
- **Fully built-in tap-to-pay** (the amount sent to the card app and the result sent back) needs a native WURK Android app, built with the partner's SDK under a partner agreement. Yoco, for example, issues an SDK integration key on application. That is a **WURK decision**: which partner to apply to. The native app follows go-live.

### Also fixed
- **Refunds of card sales** offered only cash or store credit, and the server then refused them (it expects card machine or EFT). The screen now offers the right ways for each sale.
- **Pricing** now says it plainly: "0% of your sales".

## Verification

| # | Check | How | Result |
|---|---|---|---|
| 1 | Keys encrypted at rest, never returned; blank keeps; ready list; tap partner shown on the sales screen | `CounterPaymentsTest` | Pass |
| 2 | SnapScan URL with exact amount, reference and strict; confirmation by the API (basic auth), tip excluded; staff can't confirm when the API can | `CounterPaymentsTest` | Pass |
| 3 | Sale needs a paid QR; amount must match; one QR, one sale; counted under QR in the cash-up | `CounterPaymentsTest` | Pass |
| 4 | No API key: staff confirm; no calls to SnapScan | `CounterPaymentsTest` | Pass |
| 5 | Zapper invoice (cents, ZAR, bearer token) → code and reference; confirmed from its payments | `CounterPaymentsTest` | Pass |
| 6 | Not set up: says so; no QR provider at all: QR sale on staff's word, as before | `CounterPaymentsTest` | Pass |
| 7 | CI green | CI | |
