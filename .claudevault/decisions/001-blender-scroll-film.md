# [001] — Hero is a Blender-rendered film played on scroll

parent:: [[context]]
date:: 2026-12-12
status:: accepted

## Context
The client wanted a cinematic, non-stock home page. A real-time three.js scene looked too game-like and was too heavy for phones.
See [[context#Stack]] for project background.

## Research that informed this
- [[knowledge/references/runbook]]

## Decision
Render 360 frames in Blender Cycles: a 65 mm camera that follows the truck after the brake, the hero docking in bay 3, the warm grade "B" and a real 1/50 s motion blur. Export the frames to WebP (lg 1920 / sm 960) and play them on a canvas driven by GSAP ScrollTrigger, loading progressively (every 16th frame first). Phones crop around the truck using a per-frame focusX value.

## Consequences
The film looks photographic and lives entirely in our assets (no stock). It is 104 MB of frames, served lazily. A full re-render takes about 9 h on the M4, so the only finals are final-quality renders (user preference: no low-res tests).

## Related decisions
- [[decisions/002-laravel-platform-stack]]
- [[decisions/006-image-sourcing]]

## Session
- [[logs/2026-12-12]]
