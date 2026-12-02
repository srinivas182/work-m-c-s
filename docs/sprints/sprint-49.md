# Sprint 49: Signature retail

|             |                                                                                                             |
| ----------- | ----------------------------------------------------------------------------------------------------------- |
| **Status**  | Built under WURK's direction of 2 Dec 2026: "continue one after other category … with your recommendations" |
| **Release** | v1.0.0-rc.19: `website:install-templates` installs the three designs and imports their 37 photos on deploy  |
| **Gate**    | `docs/templates/quality-bar.md` §0                                                                          |

## The comparison

The comparison was made from the leading themes' published demos and reviews, because Chrome wasn't available while the owner was away.

| Sub-category     | Leaders                                                   | What they do well                                            | Where ours wins                                                                                                      |
| ---------------- | --------------------------------------------------------- | ------------------------------------------------------------ | -------------------------------------------------------------------------------------------------------------------- |
| Boutique         | Shopify Prestige and Impulse, WooCommerce Flatsome        | Product cards with prices on the home page; collection tiles | The same, plus free personal styling, trunk shows, WhatsApp shopping and a visit page with hours                     |
| General dealer   | No dedicated theme (general stores use generic templates) | —                                                            | “Shop by aisle” on the first screen; month-end specials; airtime, electricity, money transfers and lay-bys; delivery |
| Gifts & homeware | Shopify Dawn, Etsy-style maker shops                      | Clean product grids, maker stories                           | One-of-a-kind pieces shown first, makers named on every card, hampers and corporate gifts, care guides               |

## Scope

- **Hero:**
  - The chooser's line above its links is now an owner field ("Shop by aisle"). It still defaults to "Where does it hurt?".
  - The diptych fits short laptop screens.
- **Designs:**
  - **Nala Boutique:** Luxury, rosewood and sand, Brasserie fonts, the diptych hero.
  - **Ubuntu General Dealer:** Bold, rust and amber, Bold fonts, the chooser hero.
  - **Imbali Home & Gifts:** Modern minimal, deep teal and coral, Editorial fonts, the halo hero.

## Test on the test server

1. Run `scripts/vps update`.
2. Preview the three designs on a laptop and a phone.
