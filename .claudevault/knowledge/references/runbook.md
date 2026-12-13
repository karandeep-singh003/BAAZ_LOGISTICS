# Runbook: run, share, log in

parent:: [[context]]
source:: project scripts (tools/run_site.sh, BAAZ Live Link.command, .devtools/*)
date:: 2026-12-13
saved-because:: Asked for repeatedly; easy to forget which script does what.

## Summary
- **Run locally:** `bash ~/Desktop/WEB_PROJECTS/Project3D/tools/run_site.sh` starts MySQL and serves http://127.0.0.1:8000 (Ctrl+C stops the web server).
- **Share publicly:** double-click `Project3D/BAAZ Live Link.command`. It starts the DB and site if needed, opens a Cloudflare quick tunnel, prints the `https://…trycloudflare.com` link and copies it, and Enter ends the session. It retries on Cloudflare 429. The link only works while the Mac is awake and the window is open.
- **MySQL:** `.devtools/start.sh` / `.devtools/stop.sh`; the database is `baaz` (tests use `baaz_test`).
- **Logins:** portal `demo@baazlogistics.in` / `Demo@2026` (fake data). The admin is `admin@baazlogistics.in`; its password is in `.devtools/credentials.env` and is never written here.
- **Reset demo data:** `php artisan migrate:fresh --seed`. **Tests:** `php artisan test`. **Assets:** `npm run build`. Run each with `PATH=../.devtools/bin:$PATH PHP_INI_SCAN_DIR=../.devtools/bin`.
- **Film to site:** `tools/finish_step4.sh`, then `tools/sync_frames.sh`. **Photos:** `tools/fetch_unsplash.py`, then `tools/web_images.py`.

## Relevance to this project
This is the whole operating manual for the demo; see [[decisions/003-local-devtools]].

## Used in
- [[decisions/001-blender-scroll-film]]
- [[decisions/003-local-devtools]]
- [[logs/2026-12-12]]


## GitHub
- **Remote:** private repo `baaz-logistics` (owner `karandeep-singh003`), pushed over SSH.
- **Old remote:** the earlier `origin` pointed to a local path (`../Project 3D`) that no longer exists.
- **Tests and checks:** `php artisan test` (102), `bash tools/verify_portals.sh` (49).
