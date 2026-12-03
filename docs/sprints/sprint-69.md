# Sprint 69 — Influencer marketplace (agreed 3 Dec 2026)

Local creators, run by WURK HQ, who promote WURK businesses and earn from the sales they bring.

**HQ (Admin → Directories → Influencers):**
- The influencer directory's on/off switch. It starts **off**.
- HQ creates each influencer's account from their name plus a phone or email.
- The influencer, or HQ, completes the profile. A profile is complete with a photo, a bio of 40+ characters, a town,
  topics, at least one platform with followers, three samples of work and payout details.
- HQ can approve a profile only when it is **100% complete**. HQ can pause or remove an influencer, and can mark their
  followers verified.
- Businesses can suggest influencers who aren't listed. HQ adds them as a draft or declines.
- HQ sees the latest requests between businesses and influencers.
- HQ can add and remove twelve sample influencers.

**Visible** only while the switch is on **and** the profile is approved. This applies to the website
(`/influencers`, `/influencers/{slug}`, with town, topic and platform filters) and to Grow and Pro businesses (Marketing
→ Influencers). The website never shows an influencer's phone, email or bank details.

**Businesses (Grow, Pro):**
- They find influencers by town and topic.
- They ask an influencer to promote them with a message and terms: a % of each sale, plus a fixed amount per new
  customer if they want. There is one open request per influencer.
- They can withdraw a request or end the partnership.
- They can suggest someone who isn't listed.

**Influencers:** they sign in at `my.{root}/creator` with the phone or email HQ entered (a one-time code).
- They complete their profile.
- They accept or decline requests, or end a partnership.
- Accepting makes them the business's **partner** (an affiliate on the Sprint 68 engine, at the terms offered). The
  business then appears in My WURK with their link, code and earnings. Each business pays them separately, with no WURK
  fee.

**Plans** are never public. HQ edits them in Admin → Influencers → Plans.

| Plan | Price | Businesses at once | Extras |
|---|---|---|---|
| Free | R0 | 2 | — |
| Creator | R99 a month | 5 | Verified badge |
| Pro | R249 a month | 10 | Verified, shown first in their area |
| Agency | R499 a month | Unlimited | Several creators |

- **Paying:** the influencer chooses a plan and 1, 3 or 12 months, then pays at the checkout businesses use to pay
  WURK. That is card, Capitec Pay and so on, whatever is switched on in Payment methods.
- **Switching on:** the plan switches on when the provider confirms the payment, only once and only for the exact
  amount.
- **Renewing and switching:** renewing adds to the end date. Moving from one paid plan to another credits the unused
  time.
- **Ending:** a reminder goes out 3 days before the end, by email and SMS. If they don't renew, the plan falls back to
  Free on its own. Their partnerships carry on, but they can't accept new ones above Free's limit.
- **EFT:** with no online payment method switched on, the influencer asks for a plan and HQ switches it on when the
  invoice is paid.

**Samples:** `influencers:samples --if-empty` runs on every deploy. It adds twelve invented creators, once:
- marked "Sample";
- no photo (they show initials);
- no contact details;
- `noindex`.
HQ removes them before launch.

**Release:** `influencers:samples --if-empty`. Daily at 08:20 SAST: `influencers:renewals`.
