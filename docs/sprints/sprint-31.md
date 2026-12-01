# Sprint 31: Google Business Profile, from WURK

| | |
|---|---|
| **Status** | Approved by WURK (1 Dec 2026: "help business owners list their business on Google and manage reviews inside") |
| **Release** | v1.0.0-rc.6 |
| **Depends on** | Sprint 25.3 (reviews and review requests), Sprint 4 (website facts), Sprint 9 (owner OAuth pattern), Sprint 21 (WURK AI) |
| **Needs before it's live** | Google's approval for the Business Profile APIs (WURK applies once, with its Google Cloud project), then WURK's OAuth client in Admin → Connections → Google Business Profile. Until then owners see the steps to do it by hand. |
| **Next** | Sprint 32: AI content generator |

## Why

Most South Africans find a salon, plumber or crèche on Google Search and Maps. Most small businesses either have no listing, an unclaimed one with an old number, or one they never look at — with unanswered 2-star reviews. Owners shouldn't have to learn a second dashboard.

## What the market leaders do

| Leader | What works | Where it falls short | What WURK does better |
|---|---|---|---|
| **Birdeye, Podium** | Reviews from every site in one inbox; AI replies | From ~$299/month; US-centric; review gating in some flows | Included in every WURK package; replies drafted by WURK AI and **never sent without the owner**; no gating |
| **Yext, Uberall** | Listings sync to many directories | Enterprise prices; agency-run | One tap: "Put on Google" the website's phone, hours, website and description |
| **Localo, Semrush Local** | Profile checks and tips | Another tool and login; English-US advice | Side-by-side "Google and your website" inside the back office, in plain words |
| **Google's own app** | Free, complete | Owners forget it; no link to bookings or customers; verification confuses people | Create, verify and answer reviews where the owner already works; new reviews arrive as a push notification |
| **GoHighLevel** | Reviews + CRM | Complex; dollars | Google reviews sit beside WURK's own reviews; the review link is used by every review request |

## Scope

### 31.1 Connect
- **Customers → Google profile → Connect Google**: the owner signs in with their own Google account (scope: manage business listings). WURK never sees the password; tokens are stored encrypted; the `state` is tied to the owner's session; **Disconnect** revokes at Google.

### 31.2 Choose or create the listing
- Choose one of the owner's listings, or **Create my listing** from the website: name, phone (+27), website, hours, description, Google category (search), and a street address or, for mobile businesses, the area served.
- **Verify**: the options Google offers (SMS, call, email, postcard), then the code — in WURK.

### 31.3 Google and your website
- Side by side: name, phone, website, address, hours, about. **Put on Google** for phone, website, hours and description. Name and address stay on Google itself (Google re-checks those and can suspend a listing), with a note saying so.
- The listing's **review link** is saved for review requests automatically.
- **Last 30 days from Google**: calls, direction requests, website clicks.

### 31.4 Google reviews in WURK
- New Google reviews arrive every hour (and **Check now**) beside WURK's own, marked "Google", with a push notification.
- **Draft a reply with WURK AI**: short, warm, South African English, answers what the customer said, apologises on 1–3 stars; the review is treated as data, never as instructions. The owner edits and sends; it's posted on Google.
- Google reviews are not copied onto the business's website (Google's terms); the website keeps WURK's own reviews.

### 31.5 Admin
- Admin → Connections → **Google Business Profile** (OAuth client ID and secret) with the connection test.

## Verification

| # | Check | How | Result |
|---|---|---|---|
| 1 | Connect: Google sign-in with the right scope; state bound to the session; tokens encrypted | `GoogleProfileTest` | Pass |
| 2 | Choose a listing; its reviews come in with short names and stars | `GoogleProfileTest` | Pass |
| 3 | Differences shown; website and hours put on Google with the right mask and periods; name refused | `GoogleProfileTest` | Pass |
| 4 | Create from the website (+27 phone, ZA address, category); verify with SMS code | `GoogleProfileTest` | Pass |
| 5 | AI draft never sent by itself; owner's reply posted to Google | `GoogleProfileTest` | Pass |
| 6 | Hourly sync without duplicates; Google reviews not on the website | `GoogleProfileTest` | Pass |
| 7 | Not set up: steps by hand, Connect hidden | `GoogleProfileTest` | Pass |
| 8 | CI green | CI | |
