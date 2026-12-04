# Sprint 78 — Launch readiness (4 Dec 2026)

**Backups you can trust on the VPS**

- `scripts/vps restore-drill [stamp]` restores a backup into scratch databases and compares every table with live. It
  checks the files archive, cleans up, and records the drill on Admin → System. Tested against MySQL 8: it flags a
  table that has lost rows since the backup.
- `scripts/vps restore <stamp>` puts a backup back. It asks first and backs up the present first. Tested: rows and
  files return to the backup's state.
- `WURK_BACKUP_COPY_TO` copies every backup off the server (rsync/scp over SSH, rclone, or a local path). A failed copy
  warns and never fails the backup.

**Security pass over Sprints 70–77**

- `composer audit` and `pnpm audit --prod`: no known vulnerabilities, after Laravel 13.45 (CVE-2026-142610, #347).
- Every new public route is throttled (the architecture test enforces it). The chat's voice upload is capped at
  3 MB, 2 minutes and audio types only, charged per use and refunded when nothing is heard. Shop Local taps store
  counts only.
- Creator money in HQ (payouts, settling problems, WURK's fee) needs the new **creators.pay** permission, like agent
  payouts (`agents.pay`).
- Collaboration payments: the amount is checked with the provider and a short payment is never accepted. Every step
  is scoped to the business or the creator it belongs to (tests cover another business's collaboration).

**Hidden CI gaps found and fixed (#347)**

- The production image's smoke test errored on the home page with no database: the Shop Local and Creators switches
  now read as on and the help link stays hidden.
- The server-rendering check looked for the old "Questions · WURK" title.

**What this sandbox can't prove (do these on the real server and phones)**

- Map tiles (OpenFreeMap is unreachable from here), and microphone and location prompts (they need HTTPS).
- Safari on a real iPhone: checks here use Chromium with phone sizes.
- Load at target scale: the k6 journeys (`docs/performance/load-testing.md`) need staging.

The full go-live list for the owner is in the WURK launch-readiness document.
