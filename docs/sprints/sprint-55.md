# Sprint 55: Signature cleaning

|             |                                                                                                             |
| ----------- | ----------------------------------------------------------------------------------------------------------- |
| **Status**  | Built under WURK's direction of 2 Dec 2026: "continue one after other category … with your recommendations" |
| **Release** | v1.0.0-rc.25: `website:install-templates` installs the three designs and imports their 42 photos on deploy  |
| **Gate**    | `docs/templates/quality-bar.md` §0                                                                          |

## The comparison

The leaders are ThemeForest's cleaning themes: Cleanmate, Maid, Cleanex, Clenix and Justclean. They offer a slider, service icon boxes, a "book a clean" form, pricing tables by number of bedrooms, a vetted-team section, counters and testimonials.

Their weaknesses for our market:

- No price until you fill in a long form.
- Little on vetting, insurance or what happens if something breaks.
- No WhatsApp.
- The same stock photos of European apartments.

| Sub-category    | Where ours wins                                                                                                                                   |
| --------------- | ------------------------------------------------------------------------------------------------------------------------------------------------- |
| Home cleaning   | A ticked checklist of what every clean includes on the first screen. Prices by bedrooms, how cleaners are vetted, a re-clean guarantee and areas. |
| Commercial      | A supervisor per site, monthly audits, washroom hygiene prices, the compliance documents procurement asks for, and a free site survey.            |
| Carpet & paving | Results first: a before-and-after sweep. Prices for couches, carpets, mattresses and paving, quotes from photos, and honest words about stains.   |

## Designs

- **Ukhanyo Home Cleaning:** Minimal, fresh teal and butter, Friendly fonts, the new checklist hero.
- **Ikhwezi Facility Cleaning:** Bold, navy and lime, Office fonts, the panel hero.
- **Revive Deep Cleaning:** Luxury, deep violet and mint, Bold fonts, the new reveal hero.

## Platform change

Two new Signature hero layouts:

- **Checklist:** words beside a tall photo, with a card listing what every visit includes. Each tick lands in turn. The card's title is the hero's "line above the links".
- **Reveal:** a squeegee line sweeps slowly across a photo, the before on one side and the after on the other. With two photos they are labelled Before and After. With one, the before is the same photo, dulled. It stays still at the half-way mark when motion is reduced.

## Recommendations

- Let owners upload real before-and-after pairs for the reveal hero from their phone.
- Add recurring bookings (weekly or fortnightly) to online booking for home cleaners.

## Test on the test server

1. Run `scripts/vps update`.
2. Preview the three designs on a laptop and a phone.
