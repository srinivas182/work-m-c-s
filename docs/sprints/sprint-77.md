# Sprint 77 — Paid collaborations between businesses and creators (4 Dec 2026)

Until now a business could only ask a creator to promote it for a share of sales (Sprint 69). Now it can also **pay for
posts**: a brief and a fixed price, run by WURK so both sides are safe.

**The steps**

1. **Brief** (business, Marketing → Influencers → _Pay for posts_): a name, what to make ("1 Instagram reel and 2
   TikTok videos"), the brief, a date and a price (R100 to R200,000). The creator gets an email and an SMS.
2. **Answer** (creator, my.{root}/creator → _Paid work_): accept, say no, or suggest another price with a reason. The
   business can agree to that price or call it off.
3. **Pay** (business): once accepted, the business pays WURK with the same checkout it buys its package with
   (reference `COL-…`). The provider's notice or the return page confirms it; a different amount is never accepted. The
   creator is told to start.
4. **Deliver** (creator): links to the posts (https, up to 10) and a note. They share the business's link
   (`?utm_source=creator-{slug}`), and the business sees the visitors, bookings and orders it brought.
5. **Approve** (business): approve, ask for changes once, or tell WURK about a problem. With no answer in **7 days**
   it's approved for them (`creators:approve-overdue`, daily 07:40).
6. **Pay out** (HQ, Admin → Influencers → _Paid collaborations_): _Owed to creators_ lists each amount (price less
   WURK's fee) and whether the creator has bank details. HQ pays by bank transfer and marks it paid with the
   reference; the creator is told.

**WURK's fee**: 10% unless HQ changes it. Each collaboration keeps the fee it was agreed at.

**Problems**: from paid or delivered, the business can tell WURK what went wrong. HQ sees the problem and the posts,
then pays the creator or refunds the business. Refunds are made in the payment provider's dashboard with the payment
reference.

**The business's Today list** shows collaborations waiting for it: pay to start, a suggested price, or posts to approve.

**Database:** `creator_collaborations` (central). Every step is audited.
