# Sprint 90 — Pay WURK by bank transfer, and a wider Watchtower

Goal: businesses can pay WURK before the payment gateways are live, and Watchtower reports problems with the server and with any AI feature, not only the receptionist.

## Paying WURK by bank transfer (EFT)

- **Owners** (Settings → Billing):
  - See WURK's bank details once finance saves them in **Admin → Payment methods → EFT / bank transfer**, with their business's handle as the reference.
  - With no card or other online method, the page says so: "Card payments open shortly. Until then, pay WURK by bank transfer (EFT)." The after-trial and suspended notices say to pay by EFT instead of by card.
  - **I've paid — let WURK know**: the owner enters the amount (filled in with what's due). The approvers get an email ("EFT to check") with a link to the business. The owner sees "Thanks — you told us on … that you paid …" until the payment is approved.
  - Saying they've paid changes nothing about what the business owes. It's limited to 3 times an hour.
- **Finance** (Admin → business → **Cash or EFT payment**):
  - The screen now records **cash at a WURK office** or a **bank transfer (EFT)**. For EFT, enter the reference from the bank statement.
  - It shows when the owner said they'd paid, how much, and their reference. It also says if owners can't see WURK's bank details yet.
  - Approval works as for cash: the code goes only to approvers other than the person recording. The approval email for EFT says to check WURK's bank account first.
  - Once approved, the subscription or credits are paid, the owner's "I've paid" note clears, and receipts say "Paid by bank transfer".
- **Refunds** of a bank-transfer payment are made by EFT, as for cash.

## Watchtower

- **Server checks** (every minute, with the others):
  - Disk: under 10% or 2 GB free.
  - Memory: under 5% available, read from `/proc/meminfo`.
  - Shown on Admin → System as "Server disk space" and "Server memory".
  - Switch them off with `WATCHTOWER_SERVER_CHECKS=false` where CloudWatch alarms watch the machines.
- **Every AI feature**, hourly for the hour that ended:
  - "AI failing: <feature>" when 20% or more of at least 10 steps failed. This covers Ask WURK, website writing, slips, photos, posts, the coach, the receptionist and the sales assistant.
  - Slow replies are flagged only where a person is waiting: the receptionist, the sales assistant and Ask WURK.
- **Every AI provider and model**: "AI provider failing: anthropic (model)" when half or more of at least 3 requests failed. It names the features hit and the last error (for example a bad key, an empty balance or a retired model). Failures where a fallback answered still count, and simulated AI is ignored.
- As before: high problems are emailed to the people in Admin → Watchtower straight away, everything else is in the 08:00 daily digest, and the AI explains each new problem with a ready-to-paste fix request.

## How it's built

- **Billing:**
  - Migration: `cash_payments.method` (`cash` or `eft`), and `billing_accounts.eft_sent_at` and `eft_sent_cents`.
  - `CashPayments::record(…, method)`, `ownerPaidByEft()` and `eftSent()`.
  - `EftSentMail`.
  - The approval and receipt emails know the method.
  - Route `tenant.billing.eft-sent`.
- **Ai:** `AiConversations::usage()`, which gives every task by provider and model, with the last error.
- **Watchtower:** `AiChats` (features and providers), and `SystemChecks::disk()` and `memory()`.
- **Tests:** `BankTransferTest`, `ServerAndAiWatchTest`.
