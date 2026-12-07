# Sprint 85 — The daily habit

Goal: the owner opens WURK every morning and evening because it tells them, in a few seconds, what matters today, what came in, and what WURK earned them — and every suggestion is one tap into Ask WURK.

## What owners get

**Morning brief on Today** (for people with `growth.coach`; owners have it):

- bookings today, and yesterday's new orders and money paid online;
- money owed to you, and by how many customers (with "See who owes");
- how many things need you (links to Home's "Needs you now");
- **One thing to do today**, which opens Ask WURK with the request already typed in:
  - a quiet day (two bookings or fewer) gets "Write today's special";
  - otherwise one idea a day, in turn: check my home page, write a post, plan this week's special.

**End-of-day check** (Today from 17:00):

- what you took today, against the same time on the same day last week, with a **Cash up** button;
- tomorrow's bookings — if it's quiet, "Fill tomorrow with WURK" writes a special;
- chats still waiting.

**What WURK brought you** (Today, last 7 days), with values:

- bookings customers made online;
- bookings the AI receptionist made;
- orders in the online shop;
- customers the AI receptionist answered.

**First week's quick wins** (Today, a business's first 14 days, until all are done):

- add services and prices;
- put the website live;
- use real photos;
- let WURK check the home page;
- tell WURK one house rule;
- share the website on WhatsApp status.

Wins are judged from the business's real state where they can be. The owner ticks the others with "Done".

**Pushes**:

- 07:30: the day ahead;
- Monday 07:30: what WURK brought last week;
- 18:00: how the day went.

Each is sent once a day in the business's own time, under the new notification kind "Morning brief and end-of-day check". Switch it on or off on Reports → Weekly coach.

Everything is worked out from the business's own figures — no AI — so it costs nothing and never gets a number wrong.

## How it's built

- **Platform contracts:**
  - `WurkResults` (modules add what WURK brought: Bookings, Shop, Website);
  - `QuickWins` (Bookings, Website and Growth add wins).
  - Registries: `WurkResultsRegistry`, `QuickWinsRegistry`.
- **Growth `DailyBrief`:**
  - the Today sections `brief` (order 5), `quick_wins` (8) and `wurk_results` (950);
  - pushes;
  - quick-win ticks.
- **Command `growth:brief`** runs every 15 minutes. It sends each push once, using a unique row per business, kind and day in `growth_brief_sends`, so it is safe across servers.
- **Tables (tenant):** `growth_brief_sends` and `growth_quick_wins`; a `brief` switch on `growth_coach_settings`.
- **Route:** `POST /today/wins/{key}` (`tenant.growth.wins.done`).
- **Today actions** can now carry `ask` (opens Ask WURK with those words) or `link` (opens the page).

## Tests

- `modules/Growth/tests/Feature/DailyBriefTest.php`: morning and evening brief, staff don't see it, quiet-day special, WURK results and values, quick wins (judged, ticked, gone after two weeks), pushes once each, switch off.
- `TodayTest` updated for the new sections.
- e2e `sprint-26.spec.ts` checks the brief shows on Today.
