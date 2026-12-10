# BAAZ LOGISTICS — Cinematic 3D Website

A scroll-driven, real-time 3D website. One fixed, eye-level camera stands beside a wet highway at golden hour. As the visitor scrolls, a BAAZ LOGISTICS truck drives in from the horizon, brakes, turns in through the single-lane gate (the boom barrier lifts), and reverses into its reserved dock among the parked fleet. Scrolling back plays everything in reverse, exactly.

## Run it

```bash
npm install
npm run dev        # http://localhost:5173
npm run build      # production build -> dist/ (static files, host anywhere)
npm run preview    # serve the production build locally
```

The `dist/` folder is a plain static site. It works from any folder or sub-path (`base: './'`).

## Where to change things

| What | File |
|---|---|
| All text, address, phone, email, captions, nav | `src/config/content.ts` (placeholders are in `[SQUARE BRACKETS]`) |
| Address printed on the containers, fleet colours | `src/config/content.ts` → `BRAND` |
| Every position and size in the world (camera, road, gate, warehouse, docks, bays, hero route) | `src/config/world.json` — the single source of truth |
| Story pacing (how much scroll each part of the drive gets) | `src/sim/timeline.ts` → `SEGS` |

After changing `world.json`, run the checks:

```bash
node scripts/check-route.ts      # clearances: parked trucks, gate posts, fence, dock wall, steering limits
node scripts/check-timeline.ts   # barrier is fully open whenever the truck is under it, light states
```

## How it is built

- **Vite + React + TypeScript + React Three Fiber + drei + GSAP ScrollTrigger**, plus postprocessing (AO, bloom, AgX tone mapping).
- **One world, one coordinate system.** `src/config/world.json` drives the scene, the simulation and the checks, so the parked trucks, docks, gate and warehouse can never drift between views.
- **Real vehicle kinematics** (`src/sim/trajectory.ts`). When driving forward, the tractor follows smooth clothoid turns and the trailer follows behind it the way a real articulated trailer does. When reversing, the trailer is steered into the bay and the cab's angle is worked out from the trailer's curve. The truck gets bigger only because it gets closer: there is no fake scaling.
- **Scroll timeline** (`src/sim/timeline.ts`). Every state (position, steering, wheel spin, brake, reverse and indicator lights, barrier angle) is a pure function of scroll progress, so scrolling backwards replays exactly.
- **Truck model** built in Blender by script (`tools/blender/build_truck.py` → `public/models/truck.glb`): a cab-over 6x4 tractor and a 40 ft skeletal trailer with a corrugated 40 ft container. The trailer is a separate object so it can articulate. The wheels are separate so they can spin and steer, and each light has its own switchable material.
- **Branding** is painted at runtime onto the container side walls only (`src/scene/Trucks.tsx`), so the address can be changed in `content.ts`.
- **Forest**: CC0 tree models rendered in Blender as pre-lit sprites under the same sun (`tools/blender/prepare_environment.py`). Because the camera never moves, camera-facing sprites look exact. Each tree also casts a real shadow.
- **Sky**: CC0 HDRI, rotated so its sun matches the scene sun. A sharp backplate is cropped to exactly what the camera sees.
- **Quality modes**: High (wet-road reflections, AO, 4K shadows, MSAA) and Light (for phones and weaker GPUs). Auto-detected, and switchable in the footer.
- **Accessibility**: respects `prefers-reduced-motion` (shows the final scene without animation), has keyboard-navigable content, and falls back to a poster image if WebGL is unavailable.

## Asset pipeline (only needed to rebuild assets)

```bash
node tools/fetch-assets.mjs                                                      # CC0 textures, HDRI, tree models (Poly Haven)
blender -b --factory-startup --python tools/blender/optimize_textures.py         # WebP / smaller sizes for the web
blender -b --factory-startup --python tools/blender/prepare_environment.py -- sky trees
blender -b --factory-startup --python tools/blender/build_truck.py
```

Third-party assets: see `public/assets/CREDITS.txt` (all CC0) and `src/assets/fonts/OFL-Archivo.txt` (fonts under the SIL Open Font License).

## Project history

- `phase-0/` — the original blueprint, site plan and fixed-camera study.
- `docs/review/` — screenshots captured by `scripts/screens.mjs` during testing.
