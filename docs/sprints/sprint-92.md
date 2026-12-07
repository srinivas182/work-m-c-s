# Sprint 92 — Export from Watchtower

Goal: hand problems from Watchtower to whoever fixes them, in bulk, without copying them one at a time.

- **Admin → Watchtower** has two export buttons below the filters. Each exports what the filters show (Open, Fixed, Resolved, Ignored or All, by severity and kind), worst first, up to 1,000 problems:
  - **Spreadsheet (CSV)**: one row per problem, with its reference, severity, kind, status, problem, where, times, businesses, first and last seen (SAST), last release, and its full **fix request**. It opens in Excel as UTF-8. A title that starts like a formula (`=`, `+`, `-`, `@`) is quoted so it can't run.
  - **Fix requests (one text file)**: every fix request, one after another, ready to attach or paste to whoever fixes them.
- Fix requests have personal data removed, as before.
- Each export is recorded in the audit log, with the format, the count and the filters.
- Anyone who can see Watchtower can export (engineering and support). The download is limited to 20 a minute.
- **How it's built:** `IncidentsController::export` and `filtered()`, which the list shares. The route is `admin.watchtower.export`, and the test is `WatchtowerExportTest`.
