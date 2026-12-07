# Sprint 93 — Problems marked fixed when the fix is released

Goal: nobody has to go back to Watchtower to press "Mark fixed" after a fix goes live.

- A commit that says **"Fixes WT-9GGZ9N"** marks that problem **Fixed** in the release that brings it. The release is noted, exactly as pressing "Mark fixed" notes it.
  - "Fixed" and "Fix" also work, with or without a colon.
  - Several references work too, separated by commas, "&" or "and".
  - A mention without one of those words (for example "see WT-…") changes nothing.
- **If the problem comes back, it's a regression**, as with a manual "Mark fixed": it reopens and HQ is emailed.
- **Each reference is applied once.** A later release that still carries the same commit never closes a problem that came back.
- **Left alone:** problems already fixed or ignored, references that aren't on this server, and a reference that matches two problems. Watchtower never guesses between two.
- **Every fix request** now ends by asking for "Fixes WT-…" in the commit message.
- **The test server** (`scripts/vps update`) runs this after the release steps, using the commits of the last 90 days. If it fails, the update carries on and says to mark them by hand.
- **Other deploy pipelines** can run the same step: `git log --format='%H%x1f%B%x1e' | php artisan watchtower:fixes-released`.
- **How it's built:**
  - `Watchtower\Support\ReleasedFixes` (`parse`, `apply`, `find`), with the `watchtower_released_fixes` table holding one row per reference applied.
  - The `watchtower:fixes-released` command.
  - The audit entry `watchtower.fixed_by_release`.
  - Test: `ReleasedFixesTest`.
