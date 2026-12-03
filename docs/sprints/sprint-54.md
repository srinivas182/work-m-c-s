# Sprint 54: Signature car mechanics & car wash

|             |                                                                                                             |
| ----------- | ----------------------------------------------------------------------------------------------------------- |
| **Status**  | Built under WURK's direction of 2 Dec 2026: "continue one after other category … with your recommendations" |
| **Release** | v1.0.0-rc.24: `website:install-templates` installs the six designs and imports their 76 photos on deploy    |
| **Gate**    | `docs/templates/quality-bar.md` §0                                                                          |

## The comparison

The workshop leaders are ThemeForest's and TemplateMonster's automotive themes: Autrics, CarFix, Mechanicum and Garage Master. For car washes they are Auto Spa, Aqualine and AutoWash. They offer a slider, a "book a service" form, service icon boxes, a pricing table, counters, testimonials and a team grid.

Their weaknesses for our market:

- Photos of European garages.
- Prices that ignore car size.
- No WhatsApp.
- Nothing on insurance claims, fleet or taxi accounts.
- Heavy sliders that crawl on a phone.

| Sub-category      | Where ours wins                                                                                                                                                                    |
| ----------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Workshop          | A job card on the first screen: the service price, the guarantee and same-day turnaround. Photos of worn parts before replacing. Warranty-safe servicing, fleet and taxi accounts. |
| Panel & auto elec | Two trades in one place. Insurance claims step by step, quotes from four photos, a paint-match explainer and battery call-outs.                                                    |
| Tyres & fitment   | "What does your car need?" chooser. Prices for popular sizes on the home page, how to read a tyre size, tyre care after potholes, and taxi accounts.                               |
| Drive-in wash     | The wash board by car size, a loyalty card (10th wash free), Tuesday specials, taxi washes from 06:30 and opening hours on the home page.                                          |
| Detailing studio  | Quiet and dark, like the studio itself. Packages, coating versus film, the process, aftercare and an online consultation booking.                                                  |
| Mobile wash       | About 5 litres of water, office-park wash days where staff book their own slot, monthly plans and the areas covered.                                                               |

## Designs

- **Mokoena Motor Works:** Dark, burnt amber, Technical fonts, the ledger (job-card) hero.
- **Voltz Panel & Auto Electrical:** Bold, deep cyan and coral, Modern fonts, the diptych hero.
- **Tread Tyre & Fitment:** Minimal, black and racing yellow, Athletic fonts, the chooser hero.
- **Shine Time Car Wash:** Bold, sky blue and sunshine yellow, Homely fonts, the poster hero.
- **Obsidian Detailing Studio:** Luxury, near-black and champagne, Couture fonts, the editorial hero.
- **Splash & Go Mobile Wash:** Minimal, fresh green and water blue, Clean fonts, the bleed hero.

## Platform change

The poster hero is tighter on short laptop screens (1024 px or wider, 920 px tall or less). The wide photo now starts on the first screen under the heading and the button. This also helps the builder design from Sprint 51.

## Recommendations

- Add online deposits for detailing bookings once payments are switched on.
- Add a "job status" page that the workshop updates and the customer checks with their registration number.

## Test on the test server

1. Run `scripts/vps update`.
2. Preview the six designs on a laptop and a phone.
