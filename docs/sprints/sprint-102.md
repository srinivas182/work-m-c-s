# Sprint 102 — Ideas for WURK

Owners say what their business needs. WURK HQ turns that into better industry templates, then thanks the owners.

## Owners: Account → Ideas for WURK
- **The idea form:**
  - "What do you need?", "Why does it matter?" and "Which part of your business?"
  - The **industry and template** are filled in automatically from the business's website.
  - Salons, barbers and spas also get a few short questions: deposits, products, walk-ins, choosing a stylist, home visits.
- **When they send it:** a thank-you on screen and a thank-you email straight away.
- **Their ideas list** shows where each one stands: Received → Planned → Being built → Live (or "Already in WURK").
- **Thank-you pop-ups:** everyone in the business's back office, owner and staff, sees one when an idea is answered, planned, being built or live, or when credits are paid. Each person dismisses it for themselves.
- **Opt-in naming:** owners choose whether WURK may thank them by name in announcements, by business name or first name.

## HQ: Admin → Owner ideas
- **Filters:** industry, area, status and words. **Export** as a spreadsheet, or every build request as one text file.
- **Grouping:** group ideas into **numbered ideas (IDEA-XXXXXX)** by hand, or with **"Group with Ask WURK"**.
- **Each numbered idea** has a status and a **"How it works"** text. It also has a ready-made **build request**, ending "Ships IDEA-…", and, once live, an **announcement draft** that names only businesses that allowed it.
- **Thank-you credits:** 100 to the first business that asked and 20 to the others, at most 200 a business a month. They're owed when an idea ships and paid with one click; HQ can skip one.
- **Monday summary email:** new ideas by industry, how many wait to be grouped, how many were answered automatically, the most-asked ideas, and credits waiting. It goes to the addresses set on the page, or else Watchtower's alert list. No email when there's nothing new.

## Automatic
- **Repeats:** each new idea is compared with the industry's numbered ideas (Ask WURK, or a close word match when it's off).
  - **Already live:** the idea is closed with a reply ("here's how it works; tell us more if it doesn't cover it").
  - **Planned or being built:** it joins as a vote, and the owner is told it's coming.
  - **Unsure:** it waits for HQ.
  - Wrong matches can be undone. Repeats of something already built earn no credits.
- **Releases:** a commit saying **"Ships IDEA-…"** marks the idea live on `scripts/vps update` (once, like "Fixes WT-…"). The owners who asked are told, and their credits are queued.
- **Prospects:** when someone in WURK's website chat asks for something WURK doesn't do, the need is noted as an idea, "asked by a prospect", with the industry and no personal details.

## How it's built
- **Module:** `modules/Ideas` (central tables: `idea_themes`, `ideas`, `idea_rewards`, `idea_notices`, `idea_notice_reads`, `idea_released`).
- **Commands:** `ideas:shipped`, and `ideas:weekly` (Mondays, 07:41 SAST).
- **Sales chat tool:** `note_missing_feature`.
- **Contract change:** `BusinessFacts::template()`.
- **Tests:** `OwnerIdeasTest`.
