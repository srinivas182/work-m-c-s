# Sprint 56: Signature real estate

|             |                                                                                                             |
| ----------- | ----------------------------------------------------------------------------------------------------------- |
| **Status**  | Built under WURK's direction of 2 Dec 2026: "continue one after other category … with your recommendations" |
| **Release** | v1.0.0-rc.26: `website:install-templates` installs the three designs and imports their 42 photos on deploy  |
| **Gate**    | `docs/templates/quality-bar.md` §0                                                                          |

## The comparison

The leaders are ThemeForest's real-estate themes: Houzez, RealHomes, WP Residence and Homeo. They offer a big search bar over a photo, featured listings in cards, agents, a mortgage calculator and testimonials.

Their weaknesses for our market:

- American prices and imperial sizes.
- No guidance on transfer duty or bond originators.
- Nothing on PPRA or FICA.
- Tenants and landlords mixed together.
- Listings that only work with a paid IDX plug-in.

| Sub-category    | Where ours wins                                                                                                                        |
| --------------- | -------------------------------------------------------------------------------------------------------------------------------------- |
| Estate agency   | A property search on the first screen that fills in the "what are you looking for" form. Buying costs explained, suburb guides, PPRA.  |
| New development | One development, told well: unit types with prices, no transfer duty, how off-plan buying works, monthly building progress, show unit. |
| Rentals         | Landlords and tenants kept apart. Management plans, fees in rand and per cent, what tenants need to apply, and a repair form.          |

## Designs

- **Thula Properties:** Luxury, ink and brass, Editorial fonts, the new search hero.
- **Mvelo Park Residences:** Luxury, terracotta and sand, Atelier fonts, the runway hero.
- **Keystone Rentals:** Minimal, rose and apricot, Modern fonts, the practice hero.

## Platform changes

- **Search hero:** a wide photo of a home with a property search resting on it. The fields are buy or rent, area, bedrooms and price. It is a plain form that opens the properties page. The page's form then chooses Buy or Rent and writes the search into the message.
- **Listings block, two Signature layouts:**
  - **Feature:** the first home large, with its price and facts on the photo.
  - **Rows:** one home per row, with beds, baths, parking and size in ruled columns.
- **No invented homes:** owners now start with an empty listings block. Example homes and prices appear only in previews.

## Recommendations

- Give listings their own page per home (gallery, map, viewing booking) when the property module is built.
- Add a bond and transfer-cost calculator to the buying page.

## Test on the test server

1. Run `scripts/vps update`.
2. Preview the three designs on a laptop and a phone.
3. On the estate agency, search for "Rent · Fourways · 2+". The properties page should open with the form filled in.
