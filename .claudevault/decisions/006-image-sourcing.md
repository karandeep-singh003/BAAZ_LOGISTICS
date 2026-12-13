# [006] — Images: BAAZ renders + self-hosted Unsplash photos, no public credits page

parent:: [[context]]
date:: 2026-12-12
status:: accepted

## Context
The client wanted "real photos, not stock" for fleet and infrastructure. Other sections needed photos too. The unofficial Unsplash endpoint was blocked as unauthorized access.
See [[context#Stack]] for project background.

## Research that informed this
- none

## Decision
Fleet, hub, gate and hero images are our own Blender renders. The user provided an official Unsplash API key (kept in .env, never committed). `tools/fetch_unsplash.py` searches, builds review sheets and downloads 14 hand-picked photos to `assets/stock/unsplash/`, and `tools/web_images.py` converts them to WebP. Brand-led shots are avoided, and no stock portraits are used for named leaders. A public credits page was removed at the user’s request; `credits.json` stays as an internal licence record.

## Consequences
Everything is self-hosted, with no hotlinks. The Unsplash License needs no attribution.

## Related decisions
- [[decisions/001-blender-scroll-film]]

## Session
- [[logs/2026-12-12]]
