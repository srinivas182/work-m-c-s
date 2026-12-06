# Sprint 79 — Change my website by talking (7 Dec 2026)

**What an owner does**

Tap the ✨ Ask WURK button, tap **Speak** (or type), and say what to change, in any of the eleven languages:
“Braids are R350 now”, “We’re closed on Sundays”, “Add a question about parking”, “Add a page about our wedding
packages”. Ask WURK lists every change, offers **See the preview** (the page **Now** and **After the change**), and
waits for **Publish**, **Change something** (say what should be different; it follows on from the suggestion) or
**Cancel**. After publishing, **Undo** puts the pages back exactly as they were.

**New Ask WURK actions (Website module, `src/Assistant`)**

- `change_website` — change words, prices, opening hours and list lines; add or remove sections; on one page or on
  every page (“all”). WURK AI reads the pages and proposes edits; `SiteEdits` checks each one:
  - only settings that are already there, in the same kind (words stay words, prices stay cents);
  - never photos, videos or logos (the owner chooses their own pictures in the editor);
  - new sections only from an allowed list — never reviews or testimonials, which must be real customers' words;
  - links must pass the editor's link check; Header and Footer can't be removed;
  - when WURK AI can't tell what to change, it asks instead of guessing.
- `add_website_page` — a new page written from what the owner said, shown in the header menu when it has room.
  Undo removes the page and its menu link.
- Both need `website.edit` and the Website feature, like the editor.

**Safe by design**

- The proposal is kept for an hour. Publishing uses exactly the edits that were previewed. If the page was saved in
  the editor in the meantime, Ask WURK says so and starts again from what's there.
- Unpublished editor changes on the same page are named in the list (“Also publishes the changes you made…”).
- Undo only when nobody has changed the page since; otherwise the owner uses the page's versions.

**Speaking to Ask WURK**

- `POST _assistant/voice`: up to 3 MB of audio, charged as a voice note (`ai.transcribe`), refunded when nothing
  was heard; without credits it says so and typing still works. Throttled (10 a minute).
- The language heard goes with the question, so the answer comes in that language. Typed questions are answered in
  the language they're written in.

**Other**

- Ask WURK actions can carry a preview link (`AssistantActionTool::preview()` may return `preview`;
  `assistant_actions.preview_url`).
- Follow-up questions see the change suggested before (“make it R380 instead”).
- Website → Preview has a “Now / After the change” view for a suggestion, including a page that doesn't exist yet.
