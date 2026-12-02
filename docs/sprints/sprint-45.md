# Sprint 45: Signature fitness and health, judged against the live demos

|             |                                                                                                                                                           |
| ----------- | --------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Status**  | Built under WURK's direction of 2 Dec 2026: "compare each design with the leaders and the best premium ThemeForest templates — make it as good or better" |
| **Release** | v1.0.0-rc.15: `website:install-templates` installs the six designs and imports their photos on deploy                                                     |
| **Gate**    | `docs/templates/quality-bar.md` §0, now with rule 7 (side by side with the live demos) and rule 8 (the laptop first screen)                               |

## The comparison (live demos, captured in Chrome)

| Sub-category | Compared with                                                                            | Where they win                                                      | Where ours wins                                                                                        |
| ------------ | ---------------------------------------------------------------------------------------- | ------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------ |
| Gym          | GymBase (ThemeForest's best-selling gym theme), Powerlift (Mikado), F7 (VamTam), Barry's | F7's confident volt and black; Barry's video first screen           | Huge readable condensed type, the week as a printed programme, phone-first; GymBase looks a decade old |
| Trainer      | Health Coach (Stylemix, best-selling coach theme)                                        | —                                                                   | A modern personal brand: portrait, results, packages; theirs is script fonts and icon boxes            |
| Yoga/pilates | Ativo (VamTam)                                                                           | One calm, striking photo with giant serif words on the first screen | Timetable, class cards, intro offer and teachers below; phone view                                     |
| Health       | Medicenter (Quantica Labs, 10,000+ sales; dental demo)                                   | Clean and bright                                                    | Warmth, reassurance cards, fees upfront, chronic-care and "where does it hurt?" journeys               |

Fixes made because of the comparison:

- The gym's headline sat below the fold on a 900-px-high screen; the opening now fits the screen.
- The yoga opening showed only words on the first screen; its photos now rise into it, and a repeated photo was replaced.
- Five designs (Gentlemen's Chair, Serenity, Crown, ProSalon, Forge) lost their buttons or photo below the fold at 1366 × 768. Display sizes now step down on short screens for every design.

## Scope

### 45.1 Library

- **Hero layouts:**
  - _Impact_: huge condensed capitals over a full-screen photo, with an offer card.
  - _Portrait_: a coach's portrait with result cards.
  - _Halo_: words above three photos, the middle one arched.
  - _Care_: a rounded photo with reassurance cards.
  - _Practice_: a practice card with a photo, facts and a button.
  - _Chooser_: a photo to the edge with "where does it hurt?" links.
- **Class timetable:** _agenda_, the week as a printed programme.
- **Font:** _Athletic_ (Big Shoulders & Inter).

### 45.2 Fitness

- **Forge Athletic Club (gym):** the Dark look, lime, Athletic, impact hero, wordmark footer.
- **Coach Kagiso (trainer):** Bold, cobalt and flame, Technical, portrait hero, columns footer.
- **Still Point Studio (yoga, pilates, barre):** Luxury, plum and lilac, Couture, halo hero, centred footer.

### 45.3 Health

- **Brightside Dental:** Modern minimal on mint, Friendly, round corners, care hero.
- **Parkview Family Practice:** Bold, navy and sky, Clean, practice hero, repeat prescriptions.
- **MoveWell Physio:** Luxury on warm sand, teal and orange, Market, chooser hero, wordmark footer.

## Test on the test server

1. Run `scripts/vps update`.
2. Preview the six designs on a laptop and a phone. On a 1366 × 768 laptop the heading, the main button and a photo show without scrolling.
3. On the gym's demo site, book a place in "Morning HIIT" from the Book page.
