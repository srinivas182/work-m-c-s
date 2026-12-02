# Sprint 63: Signature transport & logistics

|             |                                                                                                             |
| ----------- | ----------------------------------------------------------------------------------------------------------- |
| **Status**  | Built under WURK's direction of 2 Dec 2026: "continue one after other category … with your recommendations" |
| **Release** | v1.0.0-rc.33: `website:install-templates` installs the three designs and imports their 39 photos on deploy  |
| **Gate**    | `docs/templates/quality-bar.md` §0                                                                          |

## The comparison

The leaders are ThemeForest's logistics and tour themes: Transportex, Logisco, Cargo, Trucking, Travel Tour, Tourio and Safari. They offer a slider, service tiles, a "track your shipment" box, counters, a quote form and tour cards.

Their weaknesses for our market:

- Tracking boxes that track nothing.
- Prices never shown.
- No cross-border detail: permits, border posts, SADC.
- Nothing on insurance.
- Tours with no inclusions or departure point.

| Sub-category        | Where ours wins                                                                                                                       |
| ------------------- | ------------------------------------------------------------------------------------------------------------------------------------- |
| Shuttles & tours    | Trip photos pinned with a note. Transfer prices per vehicle, tours with inclusions, free waiting for late flights, the fleet.         |
| Couriers & removals | A waybill ticket: same-day courier from R95. Courier and removal prices, box packs, goods-in-transit insurance, fixed quotes.         |
| Freight & trucking  | The name huge over a truck at dusk. Guide rates by route, cross-border into five countries, tracking, RTMS safety and cover per load. |

## Designs

- **Mopane Shuttles & Safaris:** Minimal, savanna green and amber, Lodge fonts, the polaroid hero.
- **Hamba Couriers & Removals:** Bold, electric blue and yellow, Bold fonts, the ticket hero.
- **Ndlela Freight:** Dark, midnight and safety orange, Technical fonts, the impact hero.

## Recommendations

- Add a real tracking page fed by the courier's own job system, instead of the leaders' fake tracking box.
- Add a route-rate table block that owners can edit as a spreadsheet.

## Test on the test server

1. Run `scripts/vps update`.
2. Preview the three designs on a laptop and a phone.
