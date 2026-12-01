# Sprint 33: Social media calendar

| | |
|---|---|
| **Status** | Approved by WURK (1 Dec 2026: "ideas and tone → a monthly calendar → posts, images and reels → Facebook and Instagram, then TikTok, LinkedIn and Google"; owners approve first, then can automate) |
| **Release** | v1.0.0-rc.6 |
| **Depends on** | Sprint 32 (WURK AI content rules), Sprint 4/20 (website photos), Sprint 13 (marketing features), Sprint 21 (credits) |
| **Needs before it's live** | WURK's Meta app with **Facebook Login for Business** and Meta's app review for `pages_manage_posts` and `instagram_content_publish`; then Admin → Connections → Meta (Facebook and Instagram posting). Until then owners can plan and approve; posts go out once it's on. |
| **Next** | Sprint 34: WURK Directory |

## Why

Owners know they should post, but every week it's "what do I post?", "I'll do it tonight", and nothing goes out. A steady, local, honest feed brings bookings — and most small businesses in South Africa live on Facebook, Instagram and WhatsApp.

## What the market leaders do

| Leader | What works | Where it falls short | What WURK does better |
|---|---|---|---|
| **Meta Business Suite** | Free scheduling to Facebook and Instagram | You still write every post; no plan, no ideas | WURK AI plans the **whole month** from the owner's tone, goals, real services and prices, and their own photos |
| **Buffer, Hootsuite, Later** | Calendars, many networks | Dollars per channel; empty calendar to fill; AI captions are generic | South African calendar built in (Heritage Day, Mother's Day, payday on the 25th, Black Friday); posts invite people to book or WhatsApp |
| **Canva content planner** | Beautiful designs | Design-first, time-heavy; another subscription | Photos from the business's own website; Instagram's JPEG rule handled automatically |
| **GoHighLevel social planner** | Bundled with CRM | Complex; agency tool | One page: tone → plan → approve all → done; reel ideas with a shot list the owner films on their phone |

Weaknesses common to all: AI captions that invent offers; posts that fail silently; calendars built for a desktop.

## Scope

### 33.1 Connect
- **Customers → Social media → Connect Facebook** (Facebook Login for Business). The owner picks their Page; its linked Instagram professional account comes with it. Only the Page token is kept, encrypted; **Disconnect** any time. If no Instagram is linked, WURK says how to link it.

### 33.2 Voice and goals
- Tone (friendly, professional, fun, premium), goals for the month ("fill Tuesdays"), posts a week (1–7), and **Approve planned posts for me** (off until the owner trusts them).

### 33.3 Plan a month
- **Plan this month**: WURK AI writes the posts from the next free day: tips, behind the scenes, services with their real prices, customer care, the month's South African occasions; about one in five is a **reel idea** with a shot list for the owner to film. Photos come from the website's media library; Instagram only when there's a photo. Never invented prices, specials, reviews or names. **Plan again** keeps approved posts.

### 33.4 Check and approve
- A phone-friendly list by date: change the caption, time, photo and where it goes; **Approve**, **Hold it back**, **Delete**, **Approve all drafts**.

### 33.5 Published on time
- Every five minutes approved posts that are due go to the Page (photo or text) and to Instagram (photo, converted to JPEG when needed). Each channel's result is kept; a failure shows the reason on the post, notifies the owner's phone, and **Try again** is one tap.

### Later (as approved)
- TikTok, LinkedIn and Google Business Profile posts (Sprint 31's connection), and WURK's own social accounts run as a business on WURK.

## Verification

| # | Check | How | Result |
|---|---|---|---|
| 1 | South African occasions per month | `SocialCalendarTest` | Pass |
| 2 | Month planned from photos and occasions; no past, empty or out-of-month posts; tags stripped; Instagram only with a photo | `SocialCalendarTest` | Pass |
| 3 | Re-planning keeps approved posts; auto-approve approves posts but not reel ideas | `SocialCalendarTest` | Pass |
| 4 | Change, approve, hold back, delete; Instagram without a photo refused; past times refused | `SocialCalendarTest` | Pass |
| 5 | Connect: session-bound state; Page and Instagram chosen; token encrypted | `SocialCalendarTest` | Pass |
| 6 | Due approved posts published to both; failures recorded and notified; future and draft posts untouched | `SocialCalendarTest` | Pass |
| 7 | Only for packages with marketing features | `SocialCalendarTest` | Pass |
| 8 | CI green | CI | |
