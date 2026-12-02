# Sprint 47: Signature catering, judged against the live demos

|             |                                                                                                                              |
| ----------- | ---------------------------------------------------------------------------------------------------------------------------- |
| **Status**  | Built under WURK's direction of 2 Dec 2026: "continue next category and proceed"                                             |
| **Release** | v1.0.0-rc.17: `website:install-templates` installs the three designs and imports their 43 photos on deploy                   |
| **Gate**    | `docs/templates/quality-bar.md` §0, including rule 7 (side by side with the live demos) and rule 8 (the laptop first screen) |

## The comparison (live demos, captured in Chrome)

| Sub-category    | Compared with                    | Where they win                                                  | Where ours wins                                                                                                                                                                       |
| --------------- | -------------------------------- | --------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Event catering  | Acaro, Catera (ThemeForest)      | Acaro's dark plate with floating photos and huge serif capitals | The same drama, but the first screen also has the button and “Planning a … wedding / traditional ceremony / corporate function”, each opening the quote form with the occasion chosen |
| Office catering | Catera, Daiquiri                 | —                                                               | Built for an office manager: an order ticket (price per head, cut-off time, 30-day account) and the button on the first screen; this week's menu; prices per head                     |
| Home kitchen    | (no ThemeForest theme serves it) | —                                                               | Personal and warm: this week's dishes pinned beside a note (order by Thursday, delivered Sunday), meal plans, family trays to order                                                   |

The photos show African celebrations: umembeso, weddings and buffets in Nigeria, Ghana and South Africa. The office photos show African teams, and the home cook's dishes are jollof, plantain and roast beef.

## Scope

### 47.1 Library

- **Hero layouts:**
  - _Feast_: a table spread across the screen, two floating photos, large capitals, and “Planning a …” occasions.
  - _Ticket_: words beside a photo with an order ticket. The ticket has a perforated foot, the facts as its lines, and the button.
  - _Polaroid_: this week's dishes as three pinned photos, with a note.
- **Prefill:** `?service=Wedding` now chooses the occasion in the quote form. It ignores case, and leaves the form alone when nothing matches.
- **Fonts:**
  - _Banquet_: Marcellus & Lexend.
  - _Office_: Sora & Public Sans.
  - _Homely_: Fredoka & Rubik.

### 47.2 Designs

- **Isiphiwo Events & Catering:**
  - Look: Bold, emerald and marigold, with the Banquet fonts, the feast hero and a wordmark footer.
  - Pages: weddings, traditional ceremonies, corporate functions, menus, gallery and quote.
- **Desk & Dish:**
  - Look: Modern minimal, tomato and slate, with the Office fonts, the ticket hero and a columns footer.
  - Pages: lunch boxes, platters, functions, this week's menu, company accounts and order.
- **Mama Thandi's Kitchen:**
  - Look: Luxury, garden green and tomato, with the Homely fonts and round corners, the polaroid hero and a centred footer.
  - Pages: this week's menu, meal plans, family trays, small parties and order.

## Test on the test server

1. Run `scripts/vps update`.
2. Preview the three designs on a laptop and a phone.
3. On the event caterer's demo site, press **Traditional ceremony** under “Planning a…”. The quote form opens with that occasion chosen.
