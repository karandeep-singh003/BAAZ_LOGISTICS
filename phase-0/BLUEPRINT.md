# BAAZ LOGISTICS — Phase 0 Blueprint (for client approval)

Status: **WAITING FOR CLIENT APPROVAL** — no website code has been written yet.

Files in this folder:

| File | What it is |
|---|---|
| `world-config.json` | The single source of truth. Every coordinate (road, gate, warehouse, docks, every truck, hero route, camera) lives here. All later phases read from it. |
| `site-plan.png` / `.svg` | Top-down map of the whole world, drawn from the config. |
| `camera-view.png` / `.svg` | What the fixed camera actually sees — real perspective maths from the same config (grey boxes only, not the final look). |
| `generate.mjs` | Script that draws both images from the config (`node generate.mjs`). |

---

## 1. Understanding of the concept (updated with client changes)

- **The camera NEVER moves.** One fixed, eye-level shot (1.7 m high), like a person standing still on the grass verge beside a highway.
- The site opens on **dense forest and an empty, wet road** at golden hour, just after rain. The BAAZ warehouse, its fence, the single gate and the parked fleet are **already in the same frame**, across the road.
- **Only scrolling moves things.** When the user scrolls, one BAAZ hero truck appears far down the road, drives towards the viewer, slows, turns into the gate, the boom barrier lifts, it drives in, pulls past its empty bay and **reverses into it**.
- Scrolling back plays everything backwards exactly. Nothing appears, disappears or changes position except the hero truck and the barrier arm.
- Cancelled from the original brief: camera turning, the rear loading-dock view, the camera returning to the highway.

## 2. World coordinates (metres)

X runs along the highway (the truck comes from −X), Y is up, +Z is the camera / forest side, −Z is the warehouse side.

| Object | Position / size |
|---|---|
| Fixed camera | (0, 1.7, 10), on the grass verge, looking 33° off the road line towards the warehouse, 45° vertical field of view |
| Highway | Single undivided 2-lane road, 7 m wide + 1.5 m shoulders, centre line Z = 0, straight, runs 2.5 km into the distance |
| Traffic side | India, left-hand traffic. The hero truck uses the far lane (Z = −1.75) and turns **left** into the gate, so it never crosses oncoming traffic |
| Compound fence | X −215 → +25, Z −16 → −170, 2.4 m high. No trees inside, 6 m clear strip outside |
| Gate | Centre X = −25, on the front fence (Z = −16). 6 m clear opening, **one** boom barrier (6.5 m arm, pivot on the right post) + small security cabin |
| Warehouse | X −205 → +15 (**220 m long**), front wall Z = −60, **80 m deep**, **11 m eave / 13 m ridge** — long and low |
| Truck yard (apron) | 44 m deep concrete yard between the fence and the dock wall |
| Docks | 13 dock doors (3 m × 3.2 m) on the road-facing wall, 4.5 m apart, bay 1 at X = −35 to bay 13 at X = −89 |
| Truck (all) | Cab-over tractor + 40 ft container trailer: 16.5 m long, 2.5 m wide, about 4 m high |

### Fleet parking map (fixed forever)

Every parked truck faces the road (cab towards +Z), with its container rear at its dock door (Z = −60) and cab front at Z = −43.5.

| Bay | X | Truck |
|---|---|---|
| 1 | −35.0 | T01 |
| 2 | −39.5 | T02 |
| 3 | −44.0 | T03 |
| 4 | −48.5 | T04 |
| 5 | −53.0 | T05 |
| 6 | −57.5 | T06 |
| **7** | **−62.0** | **RESERVED — empty, for the hero truck** |
| 8 | −66.5 | T08 |
| 9 | −71.0 | T09 |
| 10 | −75.5 | T10 |
| 11 | −80.0 | T11 |
| 12 | −84.5 | T12 |
| 13 | −89.0 | T13 |

That is 12 parked trucks + 1 hero truck = 13 trucks, with 6 parked trucks on each side of the empty bay.

## 3. Diagrams

- Top view: `site-plan.png`
- Camera view: `camera-view.png`

## 4. Camera (fixed) and scroll timeline

Instead of camera moves, scroll drives a single reversible timeline (GSAP ScrollTrigger, scrubbed — no snapping unless you want it):

| Scroll | What happens (camera never moves) |
|---|---|
| 0–5 % | Empty wet road, forest, warehouse, parked fleet. Golden-hour light. Gentle "scroll" hint. |
| 5–40 % | Hero truck appears ~760 m away (a few pixels), drives towards the viewer in the far lane. It grows only because it gets closer. Wheels turn at road speed. |
| 40–50 % | Truck brakes: brake lights come on, it slows naturally. Left indicator (if approved). |
| 50–58 % | Left turn into the gate. Trailer swings behind the cab. **Brand reveal**: the container's side faces the viewer about 38 m away. |
| 58–65 % | Truck stops at the barrier → barrier lifts → truck drives through → barrier lowers behind it. |
| 65–80 % | Truck turns left inside the yard and pulls forward past bay 7. |
| 80–97 % | Reverse lights on, truck reverses into bay 7, brake lights flash on as it stops at the dock. |
| 97–100 % | Final hold: the full fleet lined up, hero in bay 7. Website content / contact section follows. |

## 5. Hero truck route (in `world-config.json → heroRoute`)

1. Start at X = −900 in the far lane, heading +X.
2. Left turn (13 m radius, which a 16.5 m rig can manage) into the gate at X = −25.
3. Straight through the gate and barrier.
4. Left turn (13 m radius) into a lane at Z = −37, running in front of the parked cabs with 5 m clearance.
5. Pull forward until the trailer rear is 23 m past bay 7.
6. Reverse: the trailer rear swings round into bay 7 and stops at the dock door.

The Phase 0 path uses a simple trailer-follow model. In Phase 1 I will replace it with a proper tractor-and-trailer simulation, including the reversing manoeuvre, and check clearance against the gate posts, the barrier and the neighbouring trucks.

## 6. Measured from the mockup (real numbers, 1080p screen)

| Check | Result |
|---|---|
| Gate, all 13 bays, reserved bay 7, road vanishing point, the whole hero route | All **inside the frame** (0 of 567 route points outside) |
| Hero truck size: at 900 m / 300 m / 150 m / 60 m | 7 px / 20 px / 39 px / 92 px tall: real perspective growth |
| "BAAZ" letters (1.3 m tall) at the brand reveal | **~45 px tall** (readable, but not a full-screen close-up) |
| Parked trucks | 48–83 px tall (they are 67–113 m from the camera) |

## 7. Technical risks and proposed solutions

| Risk | Plan |
|---|---|
| **Yard action is far away** (70–110 m), so the parking manoeuvre looks small. The dock wall is seen at a shallow angle, so the parked trucks partly overlap each other. | Can be improved in the greybox: move the compound closer to the road, put the gate nearer the camera, or narrow the lens slightly. Your call (decision 1). |
| The brand reveal is at about 38 m, not a close-up | Bigger letters (up to ~1.6 m), or a gate nearer the camera so the truck turns closer to the viewer (decision 1). |
| Wet asphalt reflections in a browser | Planar reflections on the road (drei `MeshReflectorMaterial`) plus roughness maps for puddles. Tested on real hardware in Phase 3. |
| 10,000+ trees | Instanced trees with low-detail versions and flat "impostors" in the distance. |
| Photoreal truck | Depends on the model source (decision 4). I will show actual renders, never claim photorealism without them. |
| Reversing an articulated truck looks fake if done badly | Kinematic tractor-and-trailer model with real steering angles. The path is validated in Phase 1 before any detail work. |
| Phones (portrait screen) | A fixed wide shot does not fit a tall screen (decision 9). |
| Performance | Quality modes, measured FPS on desktop and mobile, a reduced-motion version (static hero frame + text). |

## 8. Decisions needed from the client

1. **Layout / composition**: approve `camera-view.png` as the shot, or ask me to bring the yard closer / the reveal closer (see risks above).
2. **Sun direction**: **A** — low sun at the far end of the road (most cinematic, gold glints on the wet road, the truck drives out of the glow, but truck sides are in soft shade); or **B** — sun behind the viewer (branding fully sunlit, fewer reflections).
3. **Truck style**: generic Indian cab-over tractor + 40 ft container (no Tata / Ashok Leyland logos) — OK?
4. **Truck model source**: (a) you buy a licensed high-quality model and I adapt it (best result), (b) free licensed models, or (c) I build it in Blender with scripts (clean but less detailed).
5. **Fleet colours**: container colour, cab colour, BAAZ lettering colour.
6. **Fleet size**: 12 parked + 1 hero (13 bays) — OK?
7. **Security cabin** at the gate: yes / no.
8. **Lights**: headlights on at golden hour? Left indicator before turning?
9. **Mobile portrait**: (a) same fixed camera with a wider vertical lens, (b) show a "rotate your phone" prompt, or (c) a lighter mobile version.
10. **Website content**: what text/sections appear with the scroll (tagline, services, contact)? The real business address for the containers (placeholder until then).
11. **Tech stack**: I recommend **Vite + React + TypeScript + React Three Fiber + drei + GSAP ScrollTrigger** instead of Next.js. This is one page with no server, so Next.js adds weight without benefit. Approve?
12. **Git checkpoints** inside `Project 3D` (local only, never pushed): OK?

## 9. Phase plan and time estimate

| Phase | Output | Sessions |
|---|---|---|
| 0 Blueprint | This document + diagrams | done (this session) |
| 1 Greybox | Real 3D greybox in the browser, scrollable, with articulated truck simulation | 1–2 |
| 2 Assets | Truck, warehouse, docks, gate, barrier, trees, branding — renders for review | 3–5 |
| 3 Lighting & realism | Golden hour, wet road, reflections, shadows, grading | 2–3 |
| 4+5 Scroll & vehicle animation | Full timeline, steering, braking lights, barrier, reverse parking | 2–3 (camera is fixed, so this is now smaller) |
| 6 Polish | UI, loader, mobile, accessibility, measured performance, browser tests | 2 |

**Total: about 10–15 more sessions**, roughly **2.5–4 weeks** of calendar time, depending mostly on how fast approvals and revisions come back.
