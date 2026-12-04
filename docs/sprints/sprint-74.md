# Sprint 74 — Shop Local: map, near me, filters, saved, share (4 Dec 2026)

**Finding businesses (`/find`)**
- Filters: **Near me**, **Open now**, **Verified**, **Rated 4+** (WURK or Google rating), **Up to R…** (lowest
  published price), and **Saved**. They're in the address (`?open=1&verified=1&rated=1&max=250&saved=a,b&lat=…&lng=…`),
  so a filtered search can be shared.
- **Near me** uses the browser's location. It's asked each time and never stored. It lists businesses that have put
  their pin on the map, within about 100 km, nearest first, with "2.3 km away". Without a pin, a business isn't in
  near-me results; the page says so.
- **List | Map**: the map shows the results' pins. Tapping a pin shows the name and links to the profile.
- **Saved**: a heart on each card and profile. Saved businesses are kept in this browser only (visitors aren't signed
  in). The Saved filter asks the server for exactly those businesses.
- Open now and near me are worked out per business over at most 3,000 matches (`Directory::SCAN`); everything else is
  in the database.

**A business's profile (`/b/{handle}`)**
- A small map at its pin, and directions to the pin.
- **Save or share**: save, share (the phone's share sheet, or copy the link), WhatsApp, and a **QR code**
  (`/b/{handle}/qr.svg`) to print for the counter, flyers or a vehicle.
- Search-engine data includes `GeoCoordinates`.

**Owners (Website → Shop Local profile)**
- **Your place on the map**: tap the map, drag the pin, or "Use my location"; save, or take the pin off.
- Profile strength gains **Your place on the map** (4). Introduction and team go from 8 to 6, so the total is still
  100.

**Where pins come from.** The owner's own pin (`pin_source = owner`), or later Google Business Profile once Google
approves WURK (`google`). Sample businesses get demo pins near the middle of their suburb (`sample`; samples version
3 refills them on deploy). Locations are never guessed from suburb names: free place data covers about 340 South
African towns and confuses names such as Rosebank (Johannesburg or Cape Town).

**The map.** MapLibre GL, loaded only when a map is shown (a separate 917 kB file; the first page load is unchanged).
OpenStreetMap through OpenFreeMap: no key, no usage limit, commercial use allowed. `WURK_MAP_STYLE` and
`WURK_MAP_HOSTS` switch to another provider; the content security policy allows those hosts and `worker-src blob:`.
If the map can't load, it says so and the list still shows every business.

**Database:** `directory_listings.lat`, `lng`, `pin_source`, `price_from`; index `(visible, lat, lng)`.
