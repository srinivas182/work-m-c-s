# Sprint 64: Signature agriculture (the last category)

|             |                                                                                                             |
| ----------- | ----------------------------------------------------------------------------------------------------------- |
| **Status**  | Built under WURK's direction of 2 Dec 2026: "continue one after other category … with your recommendations" |
| **Release** | v1.0.0-rc.34: `website:install-templates` installs the three designs and imports their 40 photos on deploy  |
| **Gate**    | `docs/templates/quality-bar.md` §0                                                                          |

## The comparison

The leaders are ThemeForest's agriculture themes: Agrikon, Agrul, Farmacy, Organic Farm and Agricola. They offer a field slider, "organic" badges, product cards, counters, a team, a shop and a newsletter.

Their weaknesses for our market:

- No prices per crate or per bag.
- No farm-gate hours or delivery days.
- Nothing on spaza and stokvel bulk orders.
- No advice line for small-scale farmers.
- Co-ops shown as charities rather than businesses.

| Sub-category  | Where ours wins                                                                                                                          |
| ------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| Family farm   | Weekly prices, veg boxes delivered on Fridays, the Saturday farm stall, eggs and chickens, and crates for spazas and restaurants.        |
| Agri supplies | "What do you need?" chooser. Prices per bag, free advice (send a photo of a sick plant or animal), delivery days, co-op accounts.        |
| Co-operative  | Run as a business. Impact from the audited report, a packhouse, buyer prices and standing orders, how to join, and member payment terms. |

## Designs

- **Mahlako Family Farm:** Minimal, earthy green and harvest orange, Bakehouse fonts, the halo hero.
- **Vhembe Agri Supplies:** Bold, barn red and wheat, Market fonts, the chooser hero.
- **Masibambane Farmers' Co-operative:** Luxury, deep teal and sunflower, Editorial fonts, the diptych hero.

## Platform change

The design standard test now also fails when a design uses a reserved web address, such as `/feed`. Installing would have refused it on deploy.

## Every category is now Signature

All 26 categories have been rebuilt (Sprints 43–64): 78 designs, each with 8 or more pages, real African-market photos, an example business shown only in previews, and a laptop first screen with the heading, the button and a photo.

## Recommendations

- Add a weekly "what's in the box" block that farms can update from a phone.
- Let agri stores publish their price list from a spreadsheet upload.

## Test on the test server

1. Run `scripts/vps update`.
2. Preview the three designs on a laptop and a phone.
