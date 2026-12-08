# Sprint 98 — No dead links in a site's menu, and "Publish all pages"

Problem found in testing: a new business published its home page, and the menu linked to the design's other pages (Menu, Braids & locs, Portfolio and so on), which weren't published, so each click showed "Page not found".

- **The public site only links to pages visitors can open.** Header and footer links to unpublished pages are left out. A dropdown whose pages are all unpublished disappears; one with some live pages shows just those.
- **The editor and previews still show every menu item**, so owners see the whole design while they work.
- **Menus stay right as pages go live.** Menus are baked into each published page, so when a page that's in the menu goes live for the first time, or is taken down, every published page is rendered again, in the background. This doesn't happen for posts, for pages not in a menu, or for the home page, whose link always shows.
- **Publish all pages** in Website → Pages, shown while any page is unpublished, puts the whole design live at once. Every page can still be edited and published again.
- **New businesses** get every page published at sign-up (Sprint 97). Sign-up, agent demos and HQ's sample businesses all use the same `Pages::publishAll`, which renders every page again once all of them are live.
- **Tests:** `MenusTest` and `PublicRenderingTest`, with the render counts updated.
