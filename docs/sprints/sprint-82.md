# Sprint 82 — Pictures that fit (7 Dec 2026)

When Ask WURK writes or changes a page, or writes a post, it now fills the photo places too, and shows them in the
preview before anything goes live.

**Where photos come from, in order**

1. **The owner's own photos.** Every upload is described in one plain sentence by WURK AI (`DescribePhoto`, included,
   no credits). A description the owner typed is kept as it is. Older photos are described a few per business each
   night (`website:describe-photos`).
2. **The design's licensed photos** (HQ's photo for each slot, else the design's stand-in), for decoration only.
3. **AI images the owner already made**, for decoration only.

**Rules (checked on the server, whatever WURK AI says)**

- WURK AI sees each photo place as “(a photo)” or “(empty photo place)”, never its address. It picks photos only by
  id from `PhotoCatalogue` (`p1`, `d2`…), and a photo address can never be typed in.
- Sections that show real work, people or the place may only get the owner's own real photos. These are team,
  gallery, portfolio, before-and-after, accreditations, logos, listings, rooms and menus (`PhotoCatalogue::OWN_ONLY`).
  If none fits, the place stays empty and the change list says “📷 Add your own photo to …”.
- A photo's description goes into the neighbouring “alt” text (for screen readers).
- The change list says which photo went where and whose it is: “your photo”, “design photo — swap in your own any
  time” or “your AI image”.
- Undo puts the old photos back with the rest of the page.

**Posts get a cover**

`PostCovers`: after a post is written (from Ask WURK, the Posts page or the weekly writer), WURK AI picks the photo that
fits best. It goes in a banner under the menu, with the post's title. If none fits, there's no cover.

**📷 in Ask WURK**

Add a photo in the conversation, from the phone's camera or gallery. It goes into the website's photos and is described
straight away. The question box then reads “I just added a photo (…). Use it for ”, so the owner says where, by voice
or typing.

**Fixed on the way**

- Sections that Ask WURK adds are now stored at their current version (`SiteEdits::VERSIONS`, kept in step with the
  editor by a test). Before, a new banner section could lose its photos when it was first shown.
- Banners (Hero) can now be added by Ask WURK.
