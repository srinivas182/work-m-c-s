# Sprint 104 — Jobs for the team: phone, nudges, follow-ups

- **From the phone, on the job card:**
  - **Add a photo** opens the camera. Shared photos appear on the customer's job page; others stay with the team.
  - **Voice note:** tap to record, tap to stop. WURK AI writes it down, as a team note or, when "Send to the customer" is ticked, as a message to the customer.
- **Suggested person:** the active team member with the fewest open jobs is suggested on New job (pre-selected) and on an unassigned job card.
- **Late warnings:** `jobs:nudges` runs every 15 minutes. Thirty minutes before a promised time, the owner and the person on the job get a notification (once). The job card shows **"This job is running late"** with **Tell the customer**, which sends the apology, with a new time if one is set.
- **Quote reminders:** a quote unanswered for a day is sent to the customer once more, automatically.
- **Follow-ups:** the board lists **"Worth asking again"**: finished jobs where the customer said "not now" to part of the quote, a month or more ago. **Ask them** sends a friendly message with their link.
- **Keeping score** (managers' board, last 30 days): **ready on time**, **quotes approved** and **jobs done**.
- **Quicker board:** every card has a "→ next stage" link.

## Not in this sprint
Working offline (saving updates without signal and sending them later) needs the back office to work offline first. It's left for its own sprint.

## How it's built
- `JobTeam`, `jobs:nudges`.
- Migration `add_nudges_to_work_jobs`.
- New routes:
  - back office: `tenant.jobs.photos`, `.photo`, `.voice`, `.late`, `.follow-up`;
  - customer page: `jobs.public.photo`, signed.
- Tests: `JobCardsTest` (four new tests).
