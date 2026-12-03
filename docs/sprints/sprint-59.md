# Sprint 59: Signature church & NGO

|             |                                                                                                             |
| ----------- | ----------------------------------------------------------------------------------------------------------- |
| **Status**  | Built under WURK's direction of 2 Dec 2026: "continue one after other category … with your recommendations" |
| **Release** | v1.0.0-rc.29: `website:install-templates` installs the three designs and imports their 41 photos on deploy  |
| **Gate**    | `docs/templates/quality-bar.md` §0                                                                          |

## The comparison

The leaders are ThemeForest's church and charity themes: Faith Connect, Exodus, Brivona, Charitius, Kindheart and Benevolence. They offer a slider, service times, sermons, events, a giving button, campaign progress bars and volunteer forms.

Their weaknesses for our market:

- Giving built only for card and PayPal: no EFT, no SnapScan, no tax receipts.
- Sermons that need a paid media plug-in.
- NGOs showing stock photos of somebody else's beneficiaries.
- Counters with no source.

| Sub-category   | Where ours wins                                                                                                                               |
| -------------- | --------------------------------------------------------------------------------------------------------------------------------------------- |
| Church         | Service times and "New here?" first. Ministries for every age, EFT and SnapScan giving (with a warning about scam accounts), prayer requests. |
| Charity & NGO  | One clear sentence, then impact figures with their source. Programmes, consent for children's photos, audits, monthly giving, volunteering.   |
| Youth ministry | The worship night across the screen with "Join us for…" chips that open the sign-up with the choice made. Outreach, media and team.           |

## Designs

- **Grace Fellowship Church:** Luxury, midnight and gold, Elegant fonts, the arch hero.
- **Bright Waters Foundation:** Minimal, river blue and sunrise orange, Editorial fonts, the manifesto hero.
- **Ignite Youth Ministry:** Dark, magenta and yellow, Athletic fonts, the feast hero.

## Platform change

The feast hero's line above its chips now uses the hero's "line above the links" setting. The default is still "Planning a…", so a ministry can say "Join us for…".

## Recommendations

- Add a sermon library block (audio and video links by series) so churches don't need YouTube embeds on every page.
- Add a donations module with section 18A receipts once payments are switched on.

## Test on the test server

1. Run `scripts/vps update`.
2. Preview the three designs on a laptop and a phone.
