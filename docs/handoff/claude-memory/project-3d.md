---
name: project-3d
description: Project 3D folder on Desktop — all work for it must be saved only inside that folder
metadata:
  node_type: memory
  type: project
  originSessionId: e758ff6e-022f-48a4-bf6f-646e728a0059
  modified: 2026-12-11T05:46:23.030Z
---

User created `C:\Users\Karandeep Singh\OneDrive\Desktop\Project 3D` on 2026-12-11 and wants everything for that project saved only inside it (nothing in the CLAUDE folder or elsewhere).

Project = BAAZ LOGISTICS cinematic scroll-driven 3D site (client brief pasted 2026-12-11). User is creative director; phase-by-phase with approval gates.
Key decisions (2026-12-11): CAMERA NEVER MOVES (fixed eye-level shot). Site opens on jungle + empty road; scroll brings the hero truck. Warehouse + gate + parked fleet ARE in the same fixed frame across the road; truck turns in, barrier lifts, it reverse-parks — all seen from the one spot. Original brief's camera turns / rear-dock view are cancelled.

2026-12-11 later: user handed over FULL AUTONOMY — "no need to ask me anywhere, make it end-client ready, JUST DONT STOP", only send an update after every major step/phase. Do not stop for approvals on this project; make the creative calls yourself (defaults in phase-0/BLUEPRINT.md) and report them.

State 2026-12-11: site WORKING + committed (git in Project 3D). Vite+React+R3F+GSAP; single truth src/config/world.json; docs/STATUS.md = status report; QA via scripts/screens.mjs (use ?quality=high — headless auto-detects low) and ?debug=top/clean/no<feature>. User's GPU = Intel Iris Xe (High tier ~35fps). Placeholders (address/phone/email/colours) in src/config/content.ts await client.

2026-12-11 pivot: user rejected the real-time WebGL look ("game jaisa", not smooth). Switched to Blender Cycles film-quality renders (fixed camera -> scroll-scrubbed frame sequence later). Working step by step: Step 1 = environment frame (tools/blender/cinematic/step1_environment.py, sky kloppenheim_06_puresky, sun variant A, stony asphalt_02 road) — APPROVED by user ("yaha tak OK"). Next: Step 2 warehouse + gate, then truck, then animation, then website. User likes watching renders live in the Blender app (BAAZ_GUI=1 mode).

**Why:** User explicitly asked to keep all Project 3D work contained in that folder.
**How to apply:** Use absolute paths under that folder for every file/script/output; sessions launched from Desktop\CLAUDE can't cd there persistently, so always write by full path.
