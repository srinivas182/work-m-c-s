# Sprint 46: Signature hospitality, judged against the live demos

|             |                                                                                                                              |
| ----------- | ---------------------------------------------------------------------------------------------------------------------------- |
| **Status**  | Built under WURK's direction of 2 Dec 2026: "compare each design with the leaders … images still fit the African market"     |
| **Release** | v1.0.0-rc.16: `website:install-templates` installs the three designs and imports their 48 photos on deploy                   |
| **Gate**    | `docs/templates/quality-bar.md` §0, including rule 7 (side by side with the live demos) and rule 8 (the laptop first screen) |

## The comparison (live demos, captured in Chrome)

| Sub-category       | Compared with                                               | Where they win                                              | Where ours wins                                                                                                                 |
| ------------------ | ----------------------------------------------------------- | ----------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| Restaurant         | Laurent (Qode, a ThemeForest best-seller), Grand Restaurant | Atmosphere: a dark slider with widely spaced serif capitals | Readable at a glance: tonight's hours, the tasting menu and the booking button in one strip; a printed menu card; table booking |
| Guesthouse & lodge | Hoteller (ThemeGoods), Bellevue                             | Many demo variants; Bellevue's booking bar over the photo   | The same booking bar, but no third-party widget: it opens our enquiry form with the dates filled in; rooms as large photo rows  |
| Café & bakery      | Dolcino (Qode pastry theme)                                 | One striking product photo with an elegant script           | Round photos, a turning “baked fresh daily” stamp, today's bakes to order ahead, a counter-board menu and the bakers themselves |

Every person in the photos is African, and the food is the food our customers sell: jollof, suya, peri-peri prawns, Cape Malay curry, Karoo lamb. The lodge is near Kruger, with elephants, rhinos and a local guide.

## Scope

### 46.1 Library

- **Hero layouts:**
  - _Table_: the room by night across the whole screen, the heading centred, and a reservation strip (facts and the button) beneath it.
  - _Bakery_: a large round photo, a smaller one tucked beside it, and a turning stamp. The stamp stays still for visitors who prefer less motion.
  - _Stay_: a wide photo with a booking bar (arrive, leave, guests). The bar opens the enquiry page as `?arrive=…&leave=…&guests=…`.
- **Food menu:**
  - _Card_: a printed menu card, with section names in small capitals between hairlines.
  - _Board_: a counter board, each section a tile with its own round photo.
- **Rooms & rates:** _Suites_, a room per row: a large photo, then the story, the features, and who it sleeps and the rate in ruled cells.
- **Enquiry prefill:** a new `prefill` island fills the form's date questions from the booking bar. If the message box is empty, it also writes the stay into it. Only well-formed dates and guest counts are used, and nothing the guest has typed is overwritten.
- **Fonts:**
  - _Brasserie_: Instrument Serif & Outfit.
  - _Bakehouse_: Young Serif & Karla.
  - _Lodge_: EB Garamond & Mulish.

### 46.2 Designs

- **Ndlovu River Lodge (guesthouse & lodge):**
  - Look: Luxury, in red earth and sage, with the Lodge fonts, the stay hero and a centred footer.
  - Pages: Rooms, Safaris, Dining, Getting here, and an enquiry page with the dates.
- **Kwela Dining Room (restaurant):**
  - Look: Dark, in wine and brass, with the Brasserie fonts, the table hero, a menu card and a wordmark footer.
  - Pages: Menu, Chef's table, Private dining, Live music, Gift vouchers, and table booking.
- **Honeycomb Bakehouse (café & bakery):**
  - Look: Modern minimal, in cocoa and honey, with the Bakehouse fonts and round corners, the bakery hero, a menu board and a columns footer.
  - Pages: Menu, Order ahead, Celebration cakes, Office & events, FAQs and Visit.

## Test on the test server

1. Run `scripts/vps update`.
2. Preview the three designs on a laptop and a phone. On a 1366 × 768 laptop, the heading, the main button and a photo show without scrolling. On the lodge, the booking bar shows too.
3. On the lodge's demo site, choose dates in the booking bar and press **Check availability**. The enquiry form opens with the dates filled in.
4. On the restaurant's demo site, book a table from the Book page.
