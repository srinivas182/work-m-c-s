# Sprint 94 — "How to get these keys", for every provider

Goal: anyone setting up WURK can get every key themselves, without asking a developer.

- **Admin → Providers:** every provider now has a **How to get these keys** guide, with:
  - a link to the provider's own page;
  - the steps in plain words;
  - a note where it matters.
- The guide is open on providers that aren't set up yet, and folded away once they are.
- **Paste into the provider:** the webhook and sign-in redirect addresses to paste back into the provider, each with a Copy button. They're built from this server's own routes, so they're right on the test server, staging and production. This covers:
  - Meta WhatsApp: callback URL and verify token;
  - Twilio: status callback;
  - Paystack: webhook;
  - Africa's Talking: USSD, SMS and voice callbacks;
  - Google Meet, Zoom, Google Business Profile and Meta posting: OAuth redirect URLs.
- **Africa's Talking addresses:** these show YOUR-WEBHOOK-TOKEN until a webhook token is saved.
- **Providers covered:**
  - AI: Anthropic (Claude Console, credits first), Google Gemini (AI Studio; new keys are "auth keys", which WURK already sends correctly) and OpenAI.
  - Email: Brevo, SendGrid, Mailgun, Postmark, Resend, Amazon SES and SMTP.
  - SMS: SMSPortal, Clickatell, BulkSMS, Brevo and Twilio.
  - Also: Meta WhatsApp, Africa's Talking, Sentry, Paystack, Google Places, Google Meet, Google Business Profile, Meta posting and Zoom.
- **Payment methods** (in Admin → Payment methods, and in a business's own payment settings) each have the same guide, so owners can connect their own accounts:
  - Yoco, Payfast (and its sandbox), Ozow and Peach;
  - Paystack and Flutterwave;
  - M-Pesa (Daraja), MTN MoMo and Airtel Money;
  - EFT, where the guide says what to write.
- **How it's built:**
  - `Messaging\Support\ProviderGuides` holds the provider guides, which reach the page as `drivers[].guide`.
  - `GUIDES` in `Payments/components/MethodCard.tsx` holds the payment-method guides.
  - Test: `ProviderGuidesTest`, which checks that every provider has a guide and that the paste-back addresses are right.
