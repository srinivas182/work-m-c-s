# Sprint 35: An AI receptionist that never misses a customer

| | |
|---|---|
| **Status** | Approved by WURK (1 Dec 2026: "a missed call gets a WhatsApp reply that books them in; AI answers WhatsApp 24/7 in local languages; AI voice answering through a telecom partner") |
| **Release** | v1.0.0-rc.6 |
| **Depends on** | Sprint 19 (AI receptionist on website chat and WhatsApp, in 8 languages), Sprint 21 (WhatsApp Business, voice notes), Sprint 25.2 (Africa's Talking), Sprint 34 (directory) |
| **Needs before it's live** | Africa's Talking voice: numbers bought for WURK, Admin → Connections → Africa's Talking (voice) with a webhook token, each number's voice callback set to `/webhooks/voice/{token}`, then Admin → Call numbers. The WhatsApp "missed call" template is submitted with the others when a business connects WhatsApp. |
| **Next** | Sprint 36: memberships, debit orders and vouchers |

## Why

A small business owner with clients in the chair, under a car or in a classroom misses calls all day — and a missed call is usually a lost booking: the caller rings the next business on Google. WhatsApp answering 24/7 already exists (Sprint 19); calls didn't.

## What the market leaders do

| Leader | What works | Where it falls short | What WURK does better |
|---|---|---|---|
| **Podium, Birdeye "missed call text-back"** | An SMS within seconds | US numbers and SMS; ~$300+/month | WhatsApp first (the business's own approved template), SMS only as a fallback; booking link where WURK AI books around the clock |
| **Google Voice, Vodacom/MTN voicemail** | Voicemail | Owners don't listen to voicemail; no follow-up | Voice messages arrive as **text with a one-line summary**, in the customer list, as a push notification — with **WhatsApp them** / **Call back** buttons |
| **Smith.ai, Ruby (human answering)** | A person answers | Expensive, US only | Included; AI voice conversation is the next step with a telecom partner (below) |
| **Fresha, Booksy** | Booking links | Nothing for calls | Works with the owner's own cellphone number: one forwarding code |

## Scope

### 35.1 A WURK number per business, with forwarding codes
- WURK's staff add numbers (Africa's Talking) and give one to a business (**Admin → Call numbers**).
- **Customers → Missed calls** shows the number and the codes to dial once on any South African network: `**61*` (no answer), `**67*` (busy), `**62*` (phone off), `##002#` to undo.

### 35.2 The caller hears a greeting and gets the link straight away
- The owner's greeting (or a ready one); then, while the caller is still on the line, a **WhatsApp** (the business's approved `wurk_missed_call` template) — or an **SMS** when WhatsApp isn't set up — with the booking link and the business's WhatsApp, where WURK AI answers and books 24/7 in English, isiZulu, isiXhosa, Afrikaans, Sesotho, Swahili, French and Portuguese.
- The same call is never texted twice. The owner can switch the message off.

### 35.3 Voice messages as text
- After the beep the caller can leave up to 90 seconds. It's transcribed (WURK AI), summarised in one line ("Thandi wants braids Saturday morning; call back"), saved to the customer list, and pushed to the owner's phone. The transcript is treated as data, never instructions.

### 35.4 The directory shows the next free time
- Directory cards show **Next free: Sat 21 Nov, 10:00** from online booking (refreshed nightly; only future times are shown).

### Next with a telecom partner
- AI voice conversation on the call itself (speech in and out, booking during the call) — the provider's real-time voice streaming is needed; the webhook and number model here are built so it slots in.

## Verification

| # | Check | How | Result |
|---|---|---|---|
| 1 | Call answered with the greeting and a voicemail prompt; SMS with the booking link; no double text | `MissedCallsTest` | Pass |
| 2 | Voice message → transcript, summary, contact, notification | `MissedCallsTest` | Pass |
| 3 | Wrong token refused; unused number says so | `MissedCallsTest` | Pass |
| 4 | Owner sees forwarding codes; switching off the message and voicemail works | `MissedCallsTest` | Pass |
| 5 | Staff add and assign numbers (one per business) | `MissedCallsTest` | Pass |
| 6 | CI green | CI | |
