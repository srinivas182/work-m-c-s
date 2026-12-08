# Sprint 95 — Watchtower: clickable counts, latest first

- **The four counts at the top** (Critical, High and Normal open; New today) can now be clicked. Each one shows exactly those problems in the list below and scrolls down to it.
  - The card you're viewing is outlined.
  - **New today** shows every problem first seen today, whatever its status. A "New today ✕" button clears that filter.
- **Latest first by default:** the list, and both exports, show the most recently seen problems first. **Order: Worst first** puts critical and high problems on top, as before.
- **Exports** follow every filter, including New today and the order.
- **How it's built:**
  - `IncidentsController::filters()` gains `new=today` and `sort=worst`.
  - `filtered()` orders by last seen (then first seen), with the severity order first when sorting by worst.
  - Tests are in `WatchtowerExportTest`.
