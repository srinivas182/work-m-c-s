# Sprint 57: Signature education & training

|             |                                                                                                             |
| ----------- | ----------------------------------------------------------------------------------------------------------- |
| **Status**  | Built under WURK's direction of 2 Dec 2026: "continue one after other category … with your recommendations" |
| **Release** | v1.0.0-rc.27: `website:install-templates` installs the three designs and imports their 40 photos on deploy  |
| **Gate**    | `docs/templates/quality-bar.md` §0                                                                          |

## The comparison

The leaders are ThemeForest's education themes: Eduma, MasterStudy, Kiddy and Kinder Heaven. For driving schools they are Fast & Safe, DriCub and Coachzee. They offer course grids, teacher profiles, pricing tables, timetables, counters, a sign-up form and a slider.

Their weaknesses for our market:

- A full LMS, where a one-tutor business needs a clear timetable and a WhatsApp number.
- Nothing on CAPS, matric rewrites, ECD registration or the K53 test.
- Fees hidden behind "contact us".
- Only one driving theme has booking built in.

| Sub-category   | Where ours wins                                                                                                                                  |
| -------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| Tutor          | A free assessment first, small groups, online classes (with a note on data use), matric rewrites, fees in rand, and WhatsApp reports to parents. |
| Early learning | Photos pinned up with the facts on a note, a day's timetable, meals, safety and registration, fees, and home languages.                          |
| Driving school | A lesson package on a ticket on the first screen, licence codes explained, the K53 test step by step, nervous drivers, and online booking.       |

## Designs

- **Bright Minds Tutoring:** Minimal, indigo and coral, Modern fonts, the blueprint (squared paper) hero.
- **Khula Early Learning Centre:** Minimal, warm orange and mint, Homely fonts, the polaroid hero.
- **Tsela Driving School:** Bold, road red and lane yellow, Bold fonts, the ticket hero.

## Recommendations

- Show a class timetable for tutors using the existing class timetable block.
- Add a daily-update feed for crèche parents, so photos are shared privately rather than on WhatsApp.

## Test on the test server

1. Run `scripts/vps update`.
2. Preview the three designs on a laptop and a phone.
