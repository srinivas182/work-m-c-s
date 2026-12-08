# Sprint 101 — Website chat reopens; Mailpit copy on by default on the test server

- **Website chat:** after an owner or visitor closed the chat, the chat button did nothing until the page was reloaded. The loader only opened the chat on the first click. Now every click opens it. A second click while it first loads doesn't open it twice. Tests: `resources/js/site-chat.test.ts`.
- **Emails on the test server:** when the server's mail host is Mailpit (`MAIL_HOST=mailpit`), every email is copied to Mailpit as well as going through the email provider (Brevo). You don't have to switch it on. To turn it off, put `0` in Admin → Providers → Email → "Also copy every email to Mailpit". Tests pin `MAIL_HOST` so they aren't affected.
- **Email provider changes take effect without a restart.**
  - The settings cache built at container start (`php artisan optimize`) no longer captures the switched-on email provider. Before, the provider and its key were baked into the cache, so switching Brevo off in Admin (or in the database) did nothing until a restart.
  - The queue worker, which sends most emails, re-reads the provider before every job. When the provider is off, it goes back to the server's own mail settings (Mailpit on the test server).
