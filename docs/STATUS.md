# BAAZ LOGISTICS 3D website — status report

_Last updated: 2026-12-11_

## How to view it

```bash
cd "Project 3D"
npm run dev          # opens on http://localhost:5173
# or the production build:
npm run build && npm run preview   # http://localhost:4173
```

To host it, upload the `dist/` folder (16 MB of static files) to any web host.

## What is finished

| Area | Status |
|---|---|
| Fixed eye-level camera (never moves) | Done. Same framing on all desktop screen sizes. Phones get a lens crop of the same shot that follows the action. |
| Opening shot: wet highway + forest + warehouse | Done. Golden-hour sky (CC0 HDRI), dense forest from CC0 tree models, wet asphalt with real mirror reflections. |
| Hero truck story on scroll | Done. Appears ~760 m away, approaches through real perspective, brakes (brake lights), signals left, turns in (brand reveal), barrier lifts, drives in, pulls past bay 7, reverses in (reverse lights), stops. |
| Reverse scrolling | Done. Every state is a pure function of scroll position. |
| Fleet consistency | Done. 12 parked trucks at fixed bays from `world.json`, instanced, never regenerated. Bay 7 is reserved for the hero. |
| Single-lane gate, ONE boom barrier | Done. The barrier opens before the cab arrives and closes after the trailer clears. Checked: 0 cases of the truck under a closed arm. |
| Branding only on container sides | Done. BAAZ / LOGISTICS / address, painted at runtime from `src/config/content.ts`. |
| Physics checks | Pass. Closest gap to a parked truck 1.16 m, gate posts 0.88 m, no fence contact, dock gap 0.30 m, max steering 22.9° (limit 38°). |
| Quality tiers | Ultra (dedicated GPUs), High (laptops), Light (phones). Auto-detected, switchable in the footer. |
| Loader, nav, captions, progress bar, About / Contact sections | Done. All text is in `src/config/content.ts`. |
| Reduced motion | Done. Shows the final parked scene, with a "Play animation" button. |
| No WebGL | Done. Shows a poster image (`public/poster.jpg`). |
| Production build | Done. 16 MB, no console errors. |

## Measured performance (Intel Iris Xe laptop GPU, 1920×1080)

| Tier | At rest | While scrolling |
|---|---|---|
| High (default on this laptop) | 34–35 fps | 23–24 fps |
| Ultra (AO, MSAA, 4K shadows) | 14 fps | 10 fps (meant for dedicated GPUs) |
| Light | 37 fps | 33 fps |
| Phone viewport (390×844, Light) | 60 fps | 60 fps |

## Waiting for the client

All marked `[PLACEHOLDER]` in `src/config/content.ts`:
- Real business address (also printed on every container)
- Phone, email, About text
- Fleet colours, if different from the current deep blue containers and white cabs

## Known limits (honest)

- The yard manoeuvre happens 70–110 m from the fixed camera, so the parking is visible but small. This was flagged in Phase 0 and follows from the fixed camera.
- The trees are pre-lit sprites rendered from real CC0 3D tree models. They look correct because the camera never moves, but they do not sway.
- The truck is a detailed procedural model built by script in Blender. A purchased, professionally modelled truck could be dropped into `public/models/truck.glb` (same node names) for even more detail.

## Screenshots

`docs/review/`: `hi_p*.png` (desktop story frames), `phone_p*.png` (mobile), `top_p*.png` (top-down QA of the parking manoeuvre), `cab_p*.png` (latest truck model).
