# [007] — Short /t/{awb} tracking link and a single-shipment page

parent:: [[context]]
date:: 2026-12-13
status:: accepted

## Context
The user asked why the API docs are public and suggested that clients should just send their customers a tracking link, the everyday courier experience.
See [[context#Stack]] for project background.

## Research that informed this
- none

## Decision
Add `/t/{awb}` (with ?lang= support): a phone-first page with no navigation, showing the consignor ("Shipped by"), a big status, the ETA, progress, a timeline, the masked consignee and a WhatsApp opt-in. WhatsApp/SMS templates and the portal "public tracking link" now use it. The API stays public as documentation for enterprise IT; it holds no secrets, and private endpoints need portal-issued keys.

## Consequences
Not committed yet (it waits for the user’s OK together with [[decisions/008-soft-theme]]). The feature test could not be added because of the session lock (see [[decisions/009-background-isolation-off]]).

## Related decisions
- [[decisions/008-soft-theme]]
- [[decisions/004-integrations-as-placeholders]]

## Session
- [[logs/2026-12-13]]
