# Sprint 88 — WhatsApp, done properly

WhatsApp comes second to the app, but it should feel as easy. Owners already talk to WURK on **WURK's own number** — the same number as the help line — and are recognised by the verified mobile on their WURK ID (Sprint 26.1). They ask questions, give instructions, and nothing changes until they tap **Yes**. This sprint fills in the rest, and gets businesses that keep the WhatsApp Business app (coexistence) ready for Meta's current Embedded Signup.

## Owners on WURK's number

- **Free allowance, then credits:**
  - The first **20 instructions a month** per business are free.
  - After that, each instruction uses credits at the AI receptionist's rate.
  - Plain help questions still count against Ask WURK's monthly free questions.
  - HQ sets the allowance on Admin → AI ("Free instructions on WhatsApp a month").
  - This is how WURK recovers what Meta charges for its number: service replies beyond the 1,000 free a month, and templates.
- **WURK asks, you tap:** when WURK needs to know something, the answers come as buttons.
  - With more than three answers, or long ones, they come as numbers to reply with.
  - The tap carries on the conversation.
- **Website changes:**
  - The read-back includes **"See it first: <preview link>"**.
  - Its buttons are **Publish now · Keep as draft · Cancel**.
- **Photos:**
  - **Till slip:** send it with "slip" (or "receipt", "spent"…), or tap 🧾. WURK reads it, reads back the expense, and adds it after **Yes**, keeping the slip photo.
  - **Website photo:** send it with a few words, or tap 📷. It's added to the website's photos and described. The next instruction ("use it on my home page") knows about it.
- **More than one business:** reply **BUSINESS** to choose which one WURK answers for. WURK remembers the choice for 90 days.

## Coexistence (the owner keeps the WhatsApp Business app)

- Right after connecting, WURK asks Meta for the app's **contacts** and **past chats**. Meta allows this once, within 24 hours.
- **Contacts** become customers. Later additions and edits come over too.
- **Past chats** (up to 180 days) fill in Chats, as closed conversations with their real times. If the owner chose not to share them, that's noted and nothing comes over.
- **Replies the owner types in the app** now show in Chats as theirs. The AI receptionist then steps back from that conversation, so it never answers over the owner.

## Embedded Signup v4

Meta deprecated v2 and v3 on 15 October 2026 and now serves old requests as v4. v4 takes its products from the Login for Business configuration, not from `extras`.

WURK's dialog URL already sends no `version`, and keeps `featureType: whatsapp_business_app_onboarding` for coexistence. It works as v4 once HQ uses a v4 configuration.

**HQ must do (Meta App Dashboard):**

1. Go to Facebook Login for Business → Configurations → **Create configuration**.
2. Choose the **Embedded Signup** login variation and tick the WhatsApp products.
3. Copy the new **configuration ID** into Admin → Providers → WhatsApp → "Embedded Signup configuration ID".
4. Under webhook fields, subscribe the app to **`smb_message_echoes`**, **`smb_app_state_sync`** and **`history`** (as well as `messages`), so coexistence events arrive.

v5 is now out: coexistence is on by default there, and `sessionInfoVersion` is no longer used. Moving to v5 can come later; nothing in WURK depends on it.

## How it's built

- **Messaging:**
  - Webhook: `message_echoes`, `state_sync` and `history` are dispatched as `WhatsAppEchoed`, `WhatsAppContactsSynced` and `WhatsAppHistorySynced` inside the business.
  - Photos to WURK's number reach the help line.
  - `WhatsAppGraph::syncAppData()`; the connection controller requests both syncs for coexistence.
- **Website:** `CoexistenceSync` (echoes, contacts, history). `WhatsAppPhotos` implements the new Platform contract `SitePhotoUploads`.
- **Money:** `WhatsAppSlips` implements the new Platform contract `ExpenseSlips`.
- **Ai:**
  - `instruct()` also returns `choices`; its actions carry `preview` and `modes`.
  - `confirmFromWhatsApp(..., $options)` keeps drafts.
  - New setting `assistant.whatsapp_free_instructions` (default 20).
- **Support `HelpLine`:** business choice, tap answers, photos, publish modes.

## Tests

- `OwnerInstructionsTest`: free allowance, buttons and numbered answers, choosing the business, slip to expense and website photo, preview and Keep as draft.
- `WhatsAppChatsTest`: echoes and the receptionist stepping back; contacts; history, once; declined history.
- `WhatsAppConnectionTest`: sync requested for coexistence only.
