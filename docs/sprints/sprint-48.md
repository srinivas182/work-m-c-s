# Sprint 48: Signature tailoring & fashion

|             |                                                                                                             |
| ----------- | ----------------------------------------------------------------------------------------------------------- |
| **Status**  | Built under WURK's direction of 2 Dec 2026: "continue one after other category … with your recommendations" |
| **Release** | v1.0.0-rc.18: `website:install-templates` installs the three designs and imports their 38 photos on deploy  |
| **Gate**    | `docs/templates/quality-bar.md` §0                                                                          |

## The comparison

The owner was away and the browser was unavailable, so the leaders were studied from their sales pages and published reviews, not side by side in Chrome.

| Sub-category  | Leaders                                                     | What they do well                                                          | Where ours wins                                                                                                                                  |
| ------------- | ----------------------------------------------------------- | -------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| Tailor        | Good Tailor and other ThemeForest tailoring themes          | A slider, a price list and a shop                                          | Fitting steps along a tape measure on the first screen, two-fitting process, traditional wear, wedding parties                                   |
| Fashion label | Zara, Coach, Nordstrom, Lucky Brand (praised designs, 2026) | Editorial canvas with staggered images; prices on the home page; lookbooks | The same editorial opening — a huge title over three staggered portraits — then new-in with prices, the lookbook, made to order and a size guide |
| Alterations   | No dedicated theme                                          | —                                                                          | Prices in the first screen (R80 hems, two days, R150 zips), express same-day, school uniforms and gown fittings                                  |

All the people photographed are African. The garments are suits, agbada, kaftans and wax-print and adire womenswear, made in workshops in Lagos, Kampala and Katsina.

## Scope

- **Hero layouts:**
  - _Runway_: a huge title over three staggered portraits.
  - _Measure_: a tall photo, with the steps marked along a tape measure.
- **Designs:**
  - **Asante Bespoke:** Luxury, navy and gold, with the Lodge fonts and the measure hero.
  - **Adire House:** Modern minimal, terracotta and indigo, with the Couture fonts, the runway hero, a product shelf and a wordmark footer.
  - **Needle & Thread Repairs:** Bold, violet and yellow, with the Market fonts and the ledger hero.
- **The design standard:** now also fails a design that repeats a block id on a page. The editor refuses to save such a page, so this catches it before install.

## Test on the test server

1. Run `scripts/vps update`.
2. Preview the three designs on a laptop and a phone.
