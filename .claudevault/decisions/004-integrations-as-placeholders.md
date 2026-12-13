# [004] — Payments, WhatsApp/SMS, CRM/ERP/TMS ship as placeholders

parent:: [[context]]
date:: 2026-12-12
status:: accepted

## Context
Real integrations need the client’s accounts and keys. The user said to leave placeholders for now.
See [[context#Stack]] for project background.

## Research that informed this
- [[knowledge/references/requirements-coverage]]

## Decision
Payments use PAYMENT_DRIVER=demo (a built-in test checkout), with complete Razorpay code (orders and HMAC verification) that switches on with keys. Notifications use NOTIFY_DRIVER=log, writing to the admin WhatsApp/SMS log; the WhatsApp Cloud API and MSG91 code paths are present. `Connectors` holds the seams for CRM/ERP/TMS. GA4/GTM are consent-gated and need IDs.

## Consequences
The demo runs fully offline. Going live is a .env change plus the template registrations (DLT, Meta). See `docs/platform/INTEGRATIONS.md`.

## Related decisions
- [[decisions/002-laravel-platform-stack]]

## Session
- [[logs/2026-12-12]]
