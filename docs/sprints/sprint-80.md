# Sprint 80 — Tap to edit, Easy mode and “Check my site” (7 Dec 2026)

**Easy edit — the default way to change a page**

Website → Pages → **Edit** now opens Easy edit (`/website/easy/{page}`): the page exactly as visitors see it, made for a
phone.

- **Tap any words** (a dashed outline shows what can be tapped) and type over them in a big box. Empty places show
  “+ what goes here”.
- **Tap anywhere else in a section**, or its **Edit** button, for a plain form: big fields, prices in rand, photos from
  the phone's camera or gallery, lists with “Add one”, “Remove” and up/down. Move the section up or down, or remove it.
- **Add a section here** between sections, from a plain list with a line about each; its form opens straight away.
- Saved as you go (a draft); visitors see nothing until **Publish**. If the page was changed elsewhere, it says so and
  offers Reload instead of overwriting.
- Header and footer stay on every page; the menu and logo are changed in Menus and Branding (it says so).
- **Advanced** (next to Edit, and in the tip at the top) opens the full editor, unchanged.
- Ask WURK is in Easy edit's top bar too.

How it works: `SiteRenderer` takes an optional `wrap` for each section. Only fields marked `inline` become tappable,
because a section shows those purely as words, so an element in their place is safe. Saving and publishing use the
editor's draft endpoints.

**Check my site** (Website → Pages, and in Easy edit)

`GET /website/check` (`SiteCheck`) lists what stops the website working, most important first, with a readiness score:

- the site isn't live;
- a page in the menu isn't published;
- writing tips are still there;
- a page is empty;
- there's no way to reach the business;
- prices are still on “Ask us”;
- sample photos are still in place;
- changes are waiting to be published;
- there's no logo.

Each one has a single fix:

- **open** Easy edit at the right section; or
- **“Write it for me” / “Add them for me”**, which opens Ask WURK with the request. Ask WURK (Sprint 79) shows the
  change and a preview before anything is published.

**Other**

- `askWurk(question)` opens Ask WURK from anywhere in the back office and asks.
- Bundle budget: Easy edit is a heavy tool (it draws every section type, like Preview), with its own 60 KB budget.
  The back office's first load is 222.5 KB, under its 225 KB budget.
- Browser tests that open the full editor now use its new name (“Edit … in the advanced editor”).
