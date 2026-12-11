# HANDOFF — continue the BAAZ LOGISTICS project on the MacBook

> **Claude Code on the Mac: read this whole file first.** It replaces the conversation history from the Windows laptop.
> The full raw transcript is at `docs/handoff/session-transcript.jsonl` (46 MB, only read parts of it if something here is unclear).
> The previous Claude's saved memories are in `docs/handoff/claude-memory/` — save them into your own memory.

---

## 1. Who the user is and how to work with them (IMPORTANT)

- Speaks Hinglish (Hindi + English). Reply in simple Hinglish.
- **The user is the creative director.** Big visual decisions → show options / images and let them choose.
- **NEVER RUSH.** The first attempt (whole website built in one night) was rejected as "bekaar / game jaisa". The user wants: **one step at a time, tune each step slowly until it looks genuinely natural, show the image, wait for "OK", then move on.** "Don't ask me / don't stop" means *keep working without bothering me*, NOT *finish everything at once*.
- Visual quality and natural/photoreal look matter more than speed or completeness.
- Save everything only inside this project folder.
- The user likes watching renders live in the Blender app.

## 2. The project in one paragraph

A scroll-driven cinematic website for **BAAZ LOGISTICS**. One **fixed eye-level camera** (it never moves) beside a wet highway at golden hour after rain, dense forest on both sides, the BAAZ warehouse across the road. On scroll a BAAZ truck appears far down the road, drives closer (real perspective), brakes, indicates, turns into the single-lane gate (ONE boom barrier lifts), drives into the yard and reverses into the empty bay 7 among 12 parked BAAZ trucks. Branding BAAZ / LOGISTICS / [PLACEHOLDER ADDRESS] only on the container sides. Original brief: `docs/handoff/` transcript, first user message; blueprint: `phase-0/BLUEPRINT.md`.

## 3. Current approach (after the user rejected real-time WebGL)

The real-time three.js version (in `src/`) looked "game jaisa" and was not smooth on the old laptop. **Decision: render everything in Blender Cycles at film quality** (fixed camera), then later play the rendered frames on scroll in the website (Apple-style image sequence). The `src/` website + the vehicle simulation are still useful:
- `src/config/world.json` — **single source of truth** for every coordinate (camera, road, gate, warehouse, docks, 13 bays, hero route). config is three.js style (Y up); Blender conversion = `config (x, y, z) -> Blender (x, -z, y)`.
- `src/sim/trajectory.ts` + `src/sim/timeline.ts` — validated tractor+trailer kinematics (forward drive, gate turn, reverse into bay 7). Checks: `node scripts/check-route.ts`, `node scripts/check-timeline.ts`. Use these poses to animate the truck in Blender later (export them to JSON).
- `tools/blender/build_truck.py` — scripted truck model (GLB). Will be upgraded in Step 3.

## 4. Progress — step by step plan

| Step | What | Status |
|---|---|---|
| 1 | Opening shot environment frame: wet stony highway, verges with real 3D grass/weeds, forest (real CC0 tree models, ~23k instances), golden-hour sky + haze | **APPROVED by user** ("yaha tak OK"). Last tweak: stony asphalt road (asphalt_02 aggregate + asphalt_01 patches + tyre tracks + tar-chip shoulders, few puddles). Full-res render of this latest road version was NOT finished (laptop could not cope) — render it first on the Mac. |
| 2 | Warehouse + gate + fence + security cabin + docks in the same frame. Clear the compound: no plants inside the fence (concrete yard), short mown grass strip between road and fence, forest stays outside. (User asked and was promised this.) | **NEXT** |
| 3 | Truck model, high quality, judged in close-up renders first | later |
| 4 | Animation: render the frame sequence with the truck driving (poses from `src/sim`), barrier, lights | later |
| 5 | Website: scroll plays the frames, loader, captions, contact section, mobile | later |

## 5. Step 1 details (to reproduce / continue)

- Script: `tools/blender/cinematic/step1_environment.py`
  - Run headless: `blender -b --factory-startup --python tools/blender/cinematic/step1_environment.py -- preview A kloppenheim_06_puresky`
  - Modes: `preview` (960x540, 64 spp) / `final` (1920x1080, 160 spp). Env vars: `BAAZ_GUI=1` (open in the Blender app and render live — app mode does NOT save the .blend; saving the 400 MB scene from the app crashed once), `BAAZ_FULLRES=1`, `BAAZ_SAMPLES=n`, `BAAZ_BORDER="xmin,xmax,ymin,ymax"` (crop render for fast tests), `BAAZ_EXPOSURE` (default 1.0), `BAAZ_LOOK` (default AgX - Base Contrast), `BAAZ_HAZE_DIST` (3800), `BAAZ_HAZE_COL`.
  - Chosen look: **sky `kloppenheim_06_puresky`** (8k HDR, clouds + sun rays = after-rain feel), **lighting variant A** (sun just left of frame, low, warm sun lamp energy 6 matched to the HDRI sun), distance-based aerial haze (not a world volume — a world volume made the frame black).
  - Output images: `cinematic/step1/` — best approved full render (older smooth road): `step1_final_A_kloppenheim_06_1003.png`; new stony road close-up test: `step1_preview_A_kloppenheim_06_1105.png`.
- Assets (CC0, Poly Haven) are in `tools/.cache/` (1.4 GB). If the zip skips it: `node tools/fetch-cinematic.mjs` (textures, plant/tree models, 8k HDRI evening_road) — the extra HDRIs `kloppenheim_06_puresky`, `qwantani_sunset_puresky`, `belfast_sunset_puresky` (8k + 1k .hdr) were downloaded manually into `tools/.cache/cinematic/` from `https://api.polyhaven.com/files/<id>`; add them to the fetch script if missing.

## 6. Mac-specific setup

1. Install: Node.js 20+, Blender 4.x/5.x (`/Applications/Blender.app/Contents/MacOS/Blender`), Git.
2. In the project folder: `npm install` (do not copy `node_modules` from Windows).
3. **Use the Mac GPU for Cycles** (much faster than the Windows laptop CPU): in the render section of the scripts set
   `bpy.context.preferences.addons['cycles'].preferences.compute_device_type = 'METAL'`, call `.get_devices()`, enable the devices, and `scene.cycles.device = 'GPU'` (scripts currently force `CPU`).
4. Windows-only bits to adjust: `scripts/screens.mjs` / `scripts/poster.mjs` use the Windows Chrome path; `phase-0/render_final_sample.py` uses `C:/Windows/Fonts`. Everything else uses relative paths.
5. Git: the project is a git repo (`git log` shows the history). Large files (`tools/.cache`, `node_modules`, `.blend`) are git-ignored.

## 7. Open items waiting for the client

Real business address (printed on every container), phone, email, About text, fleet colours (current: deep blue containers `#0a2a6e`, white cabs). All in `src/config/content.ts`.

## 8. First thing to do on the Mac

1. Read this file + `docs/handoff/claude-memory/*` and save the memories.
2. Set Cycles to the Mac GPU, render Step 1 `final A kloppenheim_06_puresky` with the stony road (open it in the Blender app with `BAAZ_GUI=1` so the user can watch), show it to the user.
3. After the user's OK → start Step 2 (warehouse + gate), slowly, previews first.
