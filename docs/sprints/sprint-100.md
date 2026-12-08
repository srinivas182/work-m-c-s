# Sprint 100 — On the test server, every email in Mailpit too

Problem: once Brevo was switched on, Mailpit stopped getting emails. Testers then couldn't read the emails sent to made-up addresses, which Brevo refuses.

- **Admin → Providers → Email** has a new setting for every provider: **"Also copy every email to Mailpit — test servers only"**. Put `1` in it to turn it on.
  - Every email goes through the provider, such as Brevo, to real inboxes. A copy also goes to the server's own mailbox (Mailpit), using the server's `MAIL_HOST`/`MAIL_PORT`.
  - If the provider refuses an address (a made-up one), the copy still lands in Mailpit and the action carries on. The refusal is recorded in Watchtower.
  - If both fail, the provider's error is shown as before.
- **Leave it off on staging and production.** There's no Mailpit there.
- **How it's built:**
  - `Messaging\Drivers\Email\CopyTransport` and the `wurk-copy` mail transport.
  - The `mailpit` mailer in `config/mail.php`.
  - `MailConfigurator` and the `copy_to_mailpit` setting.
  - Tests: `EmailApisTest`.
