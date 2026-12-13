# [008] — Soft theme: off-white page instead of pure white

parent:: [[context]]
date:: 2026-12-13
status:: accepted

## Context
The user said pure white glares and pulls focus from the content.
See [[context#Stack]] for project background.

## Research that informed this
- none

## Decision
Page #f5f2ec, surfaces #fbf9f5 (never #fff), text #2a3446, borders #e0dacd, amber #f3ae4b, navy unchanged; Bootstrap bg-white is mapped to the surface colour. `tools/soften_theme.py` applies it, and the before/after image is at `docs/review/platform/theme_before_after.png`.

## Consequences
Applied in the working tree but not committed, waiting for the OK. Alternatives offered: a deeper beige or grey, or a dark mode.

## Related decisions
- [[decisions/007-short-tracking-link]]

## Session
- [[logs/2026-12-13]]
