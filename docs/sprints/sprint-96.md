# Sprint 96 — {website}/admin opens the back office

Goal: owners only need to remember their website's address.

- **`srini-saloon.wurkafrica.com/admin`**, and `/admin` on a business's own domain, sends the visitor to the business's back office at `app.<root>/srini-saloon`.
  - The back office still requires signing in, and only that business's team can open it. Anyone else who signs in is refused.
  - Customers' own sign-in stays at `/account`.
- **`admin` and `account` are reserved page addresses**, so no website page can take them.
- **A business that doesn't exist** gets "not found" at `/admin`.
- **How it's built:** `Website\Http\Controllers\BackOfficeLinkController` and the route `website.public.admin` (throttled). Test: `BackOfficeLinkTest`.
