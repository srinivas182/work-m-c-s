# Sprint 86 — Run the shop by voice

Goal: the owner runs the day-to-day money and team from Ask WURK, by typing or speaking — no forms. As with every Ask WURK action, each change is shown first, happens only when confirmed, and has Undo.

## What owners can say

| Say                                                        | WURK does                                                                                                                                                                                                                                                                                                                      | Undo                                                           |
| ---------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | -------------------------------------------------------------- |
| "Sold braids to Thandi, R450 cash"                         | Records an in-store sale (cash, card, EFT or on account) as Sales → Record sale does. A walk-in with nobody named makes no nameless contact. Above the owner's approval amount, the sale waits for approval. QR payments stay on the counter screen, where the provider confirms them.                                         | Refunds it while refunds are open (a pending sale is declined) |
| "Send Sipho an invoice for tiling, R2 400, due Friday"     | Makes the invoice with its pay link and sends it on WhatsApp, SMS or email — or keeps it as a draft.                                                                                                                                                                                                                           | Cancels it while unpaid                                        |
| "Send Thandi a quote for the wedding package, R6 500"      | **New: quotes.** The customer's page has **Accept quote**. Accepted, the quote becomes an invoice with the same number, due in 7 days, payable right there, and the business gets a push. While it's a quote it isn't owed, isn't reminded and can't be paid. Quotes can also be made on Money → Who owes me ("It's a quote"). | Cancels it                                                     |
| "I spent R350 on airtime" or 🧾 (a photo of the till slip) | Adds the expense. With 🧾, WURK reads the slip first (amount, date, VAT as printed, kind, shop) and asks to add it; the slip photo is kept with the expense.                                                                                                                                                                   | Removes it                                                     |
| "How much did I make this month?"                          | Money in (shop, bookings, in-store sales, paid invoices, after refunds), expenses by kind, and what's left.                                                                                                                                                                                                                    | —                                                              |
| "Lindiwe works Saturday 9 to 5"                            | Puts the shift on the roster; Lindiwe sees it in My shifts.                                                                                                                                                                                                                                                                    | Takes it off                                                   |

These sit alongside what Ask WURK already did: bookings, stock, orders paid, coupons, campaigns, the website, posts, and the business's figures.

## How it's built

- **New tools:**
  - Sales: `record_sale`.
  - Money: `send_invoice`, `add_expense`, `profit` (read).
  - Shifts: `add_shift`.
  - Each tool checks the same permission and package feature as its screen.
- **Quotes:**
  - Migration: `money_invoices.quote` and `accepted_at`. A sent quote has status `quote`; the label is `QUO-0001`.
  - `Invoices::accept()`; signed route `money.public.accept`.
  - Quotes are never sent with the WhatsApp payment-request template; they go by SMS or email with quote wording.
- **Slip reading:** `POST /money/expenses/slip` answers JSON for Ask WURK; the 🧾 button in the panel uses it.
- **Sales:** `Sales::record` keeps a walk-in sale without a contact.

## Tests

- `modules/Money/tests/Feature/RunTheShopByVoiceTest.php`: sales (walk-in, named, refused methods, undo), invoices and quotes (sent, not owed, the customer accepts, pushes, can't accept twice, undo), expenses typed and from a slip (kept, not reused), profit, shifts (clash, undo), suggestions.
- Money, Sales, Shifts and Ai module suites pass.
- e2e: `money-and-setup.spec.ts`, `ai.spec.ts`.
