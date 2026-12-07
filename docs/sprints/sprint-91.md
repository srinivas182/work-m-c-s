# Sprint 91 — Email through a provider's API

Goal: WURK's email can go through a provider's API, like SMS, instead of only SMTP.

## What changed

- **Admin → Providers → Email** now offers:
  - Brevo (API), which is the default;
  - SendGrid (API);
  - Mailgun (API), with the sending domain and region (us or eu);
  - Postmark (API), with an optional message stream;
  - Resend (API);
  - Amazon SES (API), with an access key, secret and region (default af-south-1, Cape Town);
  - SMTP for any other provider.
- Each provider takes its key, a From address (a sender verified with the provider) and a From name.
- **Test** sends a real email with the saved settings, without switching them on. If the provider refuses, it shows the provider's own words, for example "Brevo: Key not found".
- **Every email WURK sends works unchanged:**
  - text and HTML;
  - cc, bcc and reply-to;
  - attachments such as invoice PDFs.
- The API providers send over HTTPS (port 443), so blocked SMTP ports don't matter. The provider's message ID is kept as the email's ID.
- Existing SMTP set-ups keep working as they are.

## How it's built

- `Messaging\Drivers\Email\ApiMailTransport`:
  - a Symfony mailer transport that posts each email in the provider's own format through Laravel's HTTP client;
  - registered as the `wurk-api` mail transport.
- Amazon SES uses Laravel's own `ses-v2` transport.
- `MailConfigurator` points the mailer at whichever provider is active.
- `Drivers::providers()['email']` lists the providers and their fields.
- **Tests:** `EmailApisTest`.
