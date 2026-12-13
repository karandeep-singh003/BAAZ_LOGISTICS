# [010] — Internal team portals with strict roles

parent:: [[context]]
date:: 2026-12-13
status:: accepted

## Context
The user wanted separate, isolated portals for sales, marketing and drivers, with the admin panel reserved for the owner. See [[context#Stack]].

## Research that informed this
- [[knowledge/references/gotchas]]

## Decision
- **Roles:** admin (owner), staff (operations), sales, marketing, driver, customer.
- **Portals:** `/portals/sales|marketing|driver`.
- **Sign-in:** email + password, then a 6-digit code sent by email. While no mail server is set up, the demo shows the code on screen.
- **Guard:** the `role` middleware returns 401 when signed out (JSON for API calls, the sign-in form for browsers) and 403 for the wrong role. It runs before route-model binding.
- **Not advertised:** no sign-up route, `noindex` headers, and the portals are absent from the sitemap and robots.txt.
- **Data scoping:** a sales rep sees only their own leads; a "Head…" designation sees the whole team. Marketing sees aggregates only. A driver sees only their own trips and pay.
- **Admin panel:** only the owner edits; operations staff see the operations screens only (`RoleGated` trait).
- **Checks:** `tests/Feature/InternalPortalsTest.php` and `tools/verify_portals.sh`.

## Consequences
Office portals stay English; the driver portal follows the driver's language ([[decisions/005-multilingual-strategy]]).

## Related decisions
- [[decisions/004-integrations-as-placeholders]]

## Session
- [[logs/2026-12-13]]
