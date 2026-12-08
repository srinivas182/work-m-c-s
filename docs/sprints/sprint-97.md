# Sprint 97 — Live at sign-up, and a "You're live" page

Goal: the moment an owner presses "Create my business", their website is on the internet.

- **The website goes live at sign-up.** Every page of the chosen design is published with the design's own wording, so the address never shows "Coming soon" to a new business's first visitors. Publishing turns the pages into static files in the background, as before.
- **No example prices go live.**
  - A design's preview shows an example business (its prices, reviews and team). That stays preview-only: what's published is the design's general wording.
  - The design's usual services are added to Booking settings **switched off**. The owner checks the prices and switches each one on, and only then can customers book them.
- **"You're live" page** (`/signup/done/{handle}`), the first thing after "Create my business":
  - the website's address, with Copy and "See my website";
  - the back office: "Go to my back office", plus the `{website}/admin` shortcut (Sprint 96), so owners need only remember their website;
  - the first steps, each a link: check services and prices, add a logo and colours, make the words yours, add your own photos;
  - the trial's end date. A business without a free trial sees "Pay and keep going" first.
  - Only the person who just signed the business up can open it.
- **Demos claimed from an agent** say "Welcome to WURK", as their website is already set up.
- **How it's built:**
  - `SiteTemplates::apply(…, servicesOn: false)` then `publishAll('Live at sign-up')`.
  - `StarterBookings::seed` takes `active`.
  - `SignupController::done`, the page `Onboarding::Done`, and the route `signup.done`.
  - Tests: `SignupTest`, `TemplatePreviewBookingTest`, and the e2e sign-up journey (desktop and phone).
