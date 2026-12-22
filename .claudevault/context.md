# Project Context

parent:: (root)

## Overview
**BAAZ Logistics**: a client-ready logistics website + platform for a fictional Indian logistics company
(HQ Gurugram), built as a demo/portfolio piece that can be handed to a real client by swapping the data.
1. **Cinematic 3D film**: a Blender Cycles render of a BAAZ truck arriving at the hub and docking in Bay 03,
   played on scroll as the home-page hero. See [[decisions/001-blender-scroll-film]].
2. **Platform** (`baaz-platform/`): public site, tracking, instant quote, RFQ, pickup, vendor onboarding, driver
   careers, customer portal, REST API and admin CMS. See [[decisions/002-laravel-platform-stack]].

Folder: `~/Desktop/WEB_PROJECTS/Project3D`. This is the only copy; the earlier worktree and duplicates are gone. To run it, see
[[knowledge/references/runbook]].

## Stack
- **Film:** Blender 5.3 Cycles (Metal), Python step scripts in `tools/blender/cinematic/`. Frames are graded and exported
  to WebP (`tools/finish_step4.sh`, `tools/sync_frames.sh`).
- **Platform:** Laravel 13, PHP 8.4, MySQL 8.4, Bootstrap 5 (Sass) with vanilla JS modules and GSAP, the Filament 5 admin,
  the Sanctum API, spatie/laravel-translatable, dompdf and OpenSpout.
- **Toolchain:** kept inside the project in `.devtools/`, with no system install. See [[decisions/003-local-devtools]].
- **Sharing:** a Cloudflare quick tunnel started from `BAAZ Live Link.command`. See [[knowledge/references/runbook]].

## Goals
- A final-look, client-ready demo with realistic demo data, so only the data changes for a real client.
- Client requirements: see [[knowledge/references/requirements-coverage]] (full table in `docs/platform/REQUIREMENTS.md`).

## Key People / Teams
See [[knowledge/people-and-teams/overview]]

---

## Decisions
- [[decisions/001-blender-scroll-film]]
- [[decisions/002-laravel-platform-stack]]
- [[decisions/003-local-devtools]]
- [[decisions/004-integrations-as-placeholders]]
- [[decisions/005-multilingual-strategy]]
- [[decisions/006-image-sourcing]]
- [[decisions/007-short-tracking-link]]
- [[decisions/008-soft-theme]]
- [[decisions/009-background-isolation-off]]
- [[decisions/010-internal-team-portals]]

## Session Logs
- [[logs/2026-12-12]]
- [[logs/2026-12-13]]
- [[logs/2026-12-22]]

## Knowledge
- [[knowledge/references/runbook]]
- [[knowledge/references/requirements-coverage]]
- [[knowledge/references/gotchas]]
- [[knowledge/people-and-teams/overview]]

## Raw Intake
_[[raw/]]: unprocessed material waiting to be sorted_

## Outputs
_[[outputs/]]: AI-generated reports and analyses_
