# Sprint 106 — Jobs without signal, library updates, the last industry pages

- **Jobs work with no signal** (workshop pits, customers' sites, load-shedding). The back office already opens pages last seen without a signal and queues everyday changes (Sprint 24.5). Job cards now join that queue:
  - **moving a job on**;
  - **notes and messages**;
  - **ready-by times**;
  - **quote lines**.

  They're saved on the phone ("1 waiting to send: Job moved on") and sent once the signal is back. The server's Idempotency-Key check means a retry is never recorded twice. Sending a quote, invoicing and photos wait for a signal on purpose: they reach the customer or move money.
- **Library updates** (what Dependabot's #290 and #356 proposed; they targeted an unused `develop` branch, so they're applied to `main` here):
  - **PHP:**
    - Laravel 13.43 → 13.46;
    - Octane 2.24 → 2.27;
    - inertia-laravel 3.7 → 3.8;
    - pao 1.1.5 → 1.1.6.
  - **JavaScript:** the 17 minor and patch updates, including:
    - Puck editor 0.24.0 → 0.24.2 (still pinned exactly);
    - lucide-react, Vite 8.4, Vitest 5.1.2, ESLint 10.16, Playwright 1.65.2, Prettier 3.10.2, typescript-eslint 8.75.
- **Industry pages:** tailoring, security and transport now describe job cards too (cleaning's office-quote answer is updated). Together with Sprint 105, every industry whose templates have Jobs switched on says so.
- **Job card:** vehicle and address details show as "Registration", "Mileage" and "Address".
- **Tests:** a new browser test, `e2e/jobs.spec.ts`. On a workshop sign-up it covers creating a job, sending a quote, the customer approving part of it on their link with no login, and a team note saved with no signal and sent once. The `offline.test.ts` unit test covers which job actions may wait.
