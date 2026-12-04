# Sprint 73 — Customers stay on a business's own domain (4 Dec 2026)

A business can serve its website from its own domain (Sprint 17.3: `ServeCustomDomains` answers the domain as the
business's `{handle}.{root}` address, so the same routes match). Every address made after routing still used
`{handle}.{root}`. So a customer signing in to the customer portal at `glowsalon.co.za/account` was redirected to
`glow-salon.{root}/account`, where their host-only session cookie doesn't exist, and they looked signed out. An app
screen's redirect was blocked by the browser as another site. This only happened when the business's own domain
wasn't its main address; on the main address the 301 brought them back.

**Fixed**
- `KeepCustomHost`, first in the `web` group: once a route has matched, the visitor's domain is put back on the
  request and the URL generator is reset. Every address from then on — redirects after signing in, consent and
  signing out, `url()`, relative redirects — is on the domain the visitor used. Route-generated addresses for
  `{handle}.{root}` routes are unchanged.
- `Surface::of()` treats a business's own domain as its customer portal (closes TODO 13.6). Before, it fell through
  to the business back office's session policy.
- Website conversions (a contact remembered after a site visit) count on a business's own domain too.
- Side effect, intended: HSTS on a business's own domain no longer carries `includeSubDomains`, which would have
  bound the owner's other subdomains to HTTPS.

**Tests:** portal sign-in, consent and sign-out on a custom domain stay on it. Addresses and the surface on a custom
domain, and on `{handle}.{root}`.
