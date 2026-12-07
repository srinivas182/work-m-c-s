# Sprint 83 — Review my page (7 Dec 2026)

**What an owner does**

In Ask WURK, by speaking or typing: “Check this page for our December specials https://glowsalon.co.za/prices”, or
“review my home page for more bookings”.

1. The page can be given as a link (any address of the website, a post, or the Shop Local profile, which is built from
   the home page), or by the name of a page or post.
2. WURK AI reviews it for the goal and suggests 2 to 6 separate ideas, each with one line on why. For example:
   “Most visitors don't scroll — put the special at the top → Text “Our prices” — …”.
3. The owner **ticks the ideas they want**. **See the preview** shows exactly those (Now / After).
4. Then they choose:
   - **Publish**: live now.
   - **Later**: goes live by itself at a day and time (Sprint 81's scheduler).
   - **Edit first**: saved as a draft and opened in Easy edit to finish.
   - **Change something**
   - **Discard**
5. **Undo** puts the page back: its draft, what visitors saw, and no publishing time.

**Every website change from Ask WURK** (`change_website` as well as `review_page`) now offers Publish, Later and
Edit first.

**How it works**

- A proposal keeps its edits in separate groups (one per idea). The preview and the change apply only the ticked ones
  (`only`), worked out again from the page as it was. Each idea is described against the page as it is now, so the
  ideas read correctly whichever are picked.
- Photos in a proposal are stored as the photos themselves, not catalogue numbers, so a photo uploaded in between can't
  shift which photo goes where.
- Ask WURK actions carry an `offer` (`choosable`: how many of the changes are ideas to tick; `modes`: publish later or
  keep a draft). Confirming sends `mode` (now, later or draft), `at` and `only`; the tool gets them as
  `_options`.
- `ProposalPublisher` is the single place that publishes, schedules or keeps a draft, and puts everything back on undo.
- Fixed: a change's line now names the section as it was before the change.
