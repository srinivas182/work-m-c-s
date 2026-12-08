# Sprint 101 — Website chat reopens; Mailpit copy on by default on the test server

- **Website chat:** after an owner or visitor closed the chat, the chat button did nothing until the page was reloaded. The loader only opened the chat on the first click. Now every click opens it. A second click while it first loads doesn't open it twice. Tests: `resources/js/site-chat.test.ts`.
- **Emails on the test server:** when the server's mail host is Mailpit (`MAIL_HOST=mailpit`), every email is copied to Mailpit as well as going through the email provider (Brevo). You don't have to switch it on. To turn it off, put `0` in Admin → Providers → Email → "Also copy every email to Mailpit". Tests pin `MAIL_HOST` so they aren't affected.
