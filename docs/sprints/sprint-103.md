# Sprint 103 — Jobs (job cards)

Job cards for workshops and trades. They're on by default for car mechanics, car washes, trades & home services, cleaning, alterations and made-to-measure tailoring, security installations, and couriers & removals. Any other business can switch them on in **Jobs → Job settings**.

## The flow
1. **Request.** It comes from:
   - the back office (walk-in, phone call, WhatsApp);
   - the business's **AI receptionist** in its website chat or on WhatsApp (`request_job` tool).

   The customer gets a link straight away. The team gets a notification.
2. **Quote.** Add labour and parts lines (quantities like 1.5 hours are fine), then **Send quote**.
3. **Approve.** The customer opens the link (no app, no login), unticks anything they don't want now, and presses **Approve**. Approved lines start the work; declined ones are kept as "not now". **"They approved by phone"** records an answer given in person.
4. **Assign.** Pick a team member; they're notified. Staff see **My jobs**; managers see the whole board.
5. **Stages:** received → checking → quote → in progress → waiting for parts → ready → done.
   - Each business names the stages in its own words; the industry defaults are already filled in.
   - Each stage has a **"Tell the customer"** switch.
   - **Ready by** tells the customer when it's set, and a late job is flagged on the board.
6. **Conversation.** Messages both ways: the customer writes on their job page, the team replies from the job card, and the reply is sent to the customer. Notes for the team only are kept apart.
7. **Invoice.** **Invoice and send** turns the approved work into a Money invoice: the same numbering, VAT if registered, pay link and delivery as any other invoice. The job page links to it.

## Telling the customer
- **Channels:** the business's WhatsApp (new template `wurk_job_update`), then SMS (charged in credits), then email. Every message carries the job page link.
- **"Where's my job?"** The AI receptionist (`job_status` tool) asks for the **job number plus the last 4 digits of the phone number, or the registration**. On WhatsApp the number is already known, so it answers straight away. The number alone isn't enough, because job numbers run in order.

## Also in this sprint
- **Chat box restyle** (WURK's website chat and every business site's chat): one rounded input with the mic and send icons inside it, and a slim scrollbar.
- **Map note fix:** the shop map's "couldn't load" note is now readable in dark mode.

## How it's built
- **Module:** `modules/Jobs`.
  - Tenant tables: `work_jobs`, `work_job_items`, `work_job_events`, `work_job_settings`.
  - Permissions: `jobs.manage` (owners, branch managers) and `jobs.work` (staff).
  - Package feature: `jobs`, in every package (migration `add_jobs_to_packages`).
- **New Platform contract:** `JobInvoices`, implemented by Money.
- **Menu:** items can now be hidden per business (`shown`).
- **Tests:** `JobCardsTest`; the every-screen sweep also covers the job card.
