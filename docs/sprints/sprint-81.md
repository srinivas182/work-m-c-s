# Sprint 81 — Posts by voice, reply drafts, and answers that come by themselves (7 Dec 2026)

**Posts — say it, see it, publish now or later**

- **Ask WURK → `write_post`.** For example: “Write a post about our December specials and put it up Friday at 8”.
  - WURK AI writes the post as a draft straight away, so the owner reads it in the preview first.
  - **Publish** then makes it go live now, at the time asked, or keeps it as a draft.
  - Cancelled, it stays in Website → Posts as a draft.
  - Undo takes it down again, or cancels the time.
  - Needs the AI-posts feature (Grow and Pro) and `website.edit`.
- **Website → Posts:**
  - **Say what it's about** fills in the topic by voice, using Ask WURK's speech-to-text, charged like a voice note.
  - A new post opens in **Easy edit** (Sprint 80) instead of the advanced editor.
  - Posts show “Goes live …” when they're scheduled.
- **Publish later**, for any page or post, from Easy edit's **Later** button:
  - The draft as it is at that time is what goes live.
  - The owner gets a notification when it's live.
  - It can be set from 4 minutes to 90 days ahead, and cancelled.
  - How it works: `website_scheduled_publishes` is a central table. `website:publish-scheduled` runs every five minutes
    and only looks at what's due. Times are stored in the server's time zone like every other timestamp; a test
    covers this, after a two-hour shift was caught.

**Customer chats — the team stays in charge**

- **Suggest a reply** on WhatsApp conversations (Website → Chats):
  - WURK AI drafts a reply in the customer's language, from the business's own facts and answers only.
  - The person checks it, changes it and sends it. Nothing is sent by itself.
  - Charged like an assistant reply and refunded on failure. Without credits, it says so plainly.
- **What the AI assistant answers by itself** (Website → Chat → AI assistant):
  - Three switches: prices and services; opening hours, address and directions; other questions.
  - Anything switched off goes straight to a person.
  - Complaints and refunds always go to a person.
  - All three are on by default, which is how it already worked.

**WURK HQ support — how-to tickets answered within a minute**

- When a new ticket asks something the help centre covers, WURK AI answers it, signed as “WURK AI (help centre)”, with
  the articles it used.
- The ticket is then marked as waiting for the business:
  - If the business replies, it opens again for a person.
  - Nothing is ever solved by WURK AI.
  - The first-reply target still counts only a person's reply.
- Tickets the help centre doesn't cover, and the WhatsApp help line (which has its own AI), are left as before.
- HQ can switch it off in Admin → Support → Settings → “Answers from the help centre”. It is on by default.
