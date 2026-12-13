# BAAZ Logistics: cinematic 3D website + logistics platform

A complete, client-ready logistics website and business platform for **BAAZ Logistics**, a fictional Indian trucking, warehousing and express company headquartered in Gurugram. All data is realistic demo data: hand it to a real client by swapping the content in the admin panel.

**Contents**
- [Project parts](#project-parts)
- [Run it locally](#run-it-locally)
- [Demo logins](#demo-logins)
- [Features](#features)
- [Security](#security)
- [Repository layout](#repository-layout)
- [What is not in this repository](#what-is-not-in-this-repository)
- [Going live](#going-live)
- [Documentation](#documentation)

## Project parts

| Part | What it is | Folder |
|---|---|---|
| **Platform** | Laravel 13 site: public website in 5 languages, tracking, instant quotes, customer portal, internal team portals, REST API and the Filament admin. | [`baaz-platform/`](baaz-platform/) |
| **Cinematic film** | A Blender Cycles film of a BAAZ truck arriving at the hub and docking. It plays frame by frame on scroll as the home-page hero. | [`cinematic/`](cinematic/), [`tools/blender/`](tools/) |
| **Original 3D site** | The first real-time Three.js scroll scene (Vite + TypeScript), kept for reference. | `src/`, `index.html`, [docs](docs/STATIC-3D-SITE.md) |
| **Project memory** | An Obsidian vault with context, decisions (ADRs), session logs and gotchas. | [`.claudevault/`](.claudevault/) |

**Stack:** Laravel 13 · PHP 8.4 · MySQL 8.4 · Bootstrap 5 (Sass) · vanilla JS modules + GSAP · Filament 5 · Sanctum · spatie/laravel-translatable · dompdf · OpenSpout · Blender 5 (Cycles).

## Run it locally

The PHP, Composer and MySQL toolchain lives inside the project in `.devtools/`, which is not committed. Nothing is installed system-wide.

**Fresh clone:**
1. Install PHP 8.4, Composer, MySQL 8.4 and Node 20+ yourself, or recreate `.devtools/`.
2. Run the setup:

```bash
cd baaz-platform
cp .env.example .env            # set DB_* and BAAZ_ADMIN_PASSWORD
composer install && npm install
php artisan key:generate
php artisan migrate:fresh --seed  # full demo dataset
npm run build
php artisan serve                 # http://127.0.0.1:8000
php artisan test                  # 102 feature tests (database baaz_test)
```

**On the original machine:** `bash tools/run_site.sh`. For a shareable public link, double-click `BAAZ Live Link.command`: it starts a Cloudflare quick tunnel, prints the link, and stops when you press Enter.

## Demo logins

All demo passwords are set by the seeders and can be overridden in `.env`.

| Who | URL | Login |
|---|---|---|
| Customer | `/portal` | `demo@baazlogistics.in` / `Demo@2026` |
| Owner / admin | `/admin` | `admin@baazlogistics.in` / `BAAZ_ADMIN_PASSWORD` from `.env` |
| Sales (Head) | `/portals/login` | `vikram.sethi@baazlogistics.in` / `Team@2026` |
| Marketing | `/portals/login` | `ishita.banerjee@baazlogistics.in` / `Team@2026` |
| Driver | `/portals/login` | `harjeet.singh@baazlogistics.in` / `Driver@2026` |

Team sign-in asks for a 6-digit code by email. Until a mail server is configured, a local demo shows the code on screen.

## Features

**Public website (EN, हिन्दी, ਪੰਜਾਬੀ, मराठी, ગુજરાતી)**
- 3D scroll film hero; services, industries, case studies, network map, branch locator (33 SEO pages), fleet, about, certifications, sustainability, careers and contact.
- **Tracking:** up to 25 AWBs at once, shown on a serpentine journey of done, current and expected stops. A short link `/t/{awb}` gives a client's customers a page with only that shipment.
- **Instant quote:** itemised rates for part load, express, cold chain and full truck, including the volumetric-weight explanation.
- **Forms:** RFQ, pickup booking, vendor onboarding, driver applications and DPDP data requests. They have consent records, a honeypot and rate limits.

**Customer portal (`/portal`)**
- Dashboard and booking.
- Shipments, invoices (with Razorpay or demo checkout), e-way bills, pickups and MIS reports (XLSX/CSV).
- API keys and the account page. The name can be changed once; changing the email needs the password.
- Every record opens as a pop-up card. Bookings and pickups can be edited in place until pickup.

**Internal team portals (`/portals/*`, never linked publicly)**
- **Sales:** pipeline, follow-ups, hot leads, team scoreboard, lead activity log and accounts. A rep sees only their own leads; the Head of Sales sees the whole team.
- **Marketing:** campaigns with budget, CPL and CTR, plus the enquiry funnel, sources and landing pages. It shows aggregates only and never personal data.
- **Driver:** phone-first. Today's trips (start and complete with POD), pay and payslips, and documents with expiry alerts. It opens in the driver's own language.

**Admin (`/admin`, Filament)**
- A live dashboard: KPIs, 30-day trend, the on-the-road mix, team pulse, freight by service, top customers, and delays with expiring e-way bills.
- 26 resources with coloured badges and ₹ formatting. "View" opens a pop-up card with an Edit button.
- Multilingual CMS for all website content.
- Only the owner edits. Operations staff see the operations screens only.

**API:** REST v1 with Sanctum tokens: tracking, rates, pincodes, shipments and headless content. Documented at `/developers`.

## Security

- **Access:** role middleware on every internal page and endpoint returns **401 when signed out** and **403 for the wrong role**. Every query is scoped to the signed-in user. There is no public sign-up.
- **Sign-in:** team sign-in uses a password plus a one-time code sent by email, with attempt limits and throttling.
- **Not advertised:** private areas send `X-Robots-Tag: noindex` and are absent from the sitemap and robots.txt.
- **Browser hardening:** CSP with nonces, HSTS, `frame-ancestors`, an encrypted session and a secure cookie in production.
- **Data handling:** rich text from the admin is sanitised, and uploads go to a private disk.
- **Checks:** `php artisan test` (102 tests, including security tests) and `bash tools/verify_portals.sh [url]`, a live checklist of 401/403/noindex/discoverability (49 checks).

## Repository layout

```
baaz-platform/        Laravel platform (app, resources, database, tests, lang)
cinematic/            film step renders, final MP4 and contact sheets (.blend sources are not committed)
tools/                Blender scripts, frame/image pipeline, run/verify scripts, translation builder
scripts/              screenshot helpers (Firefox via puppeteer-core) and scene checks
docs/                 requirement coverage, deployment/security, integration and content guides, review screenshots
public/frames/        the scroll film as WebP frames
src/, index.html      original Three.js scroll site
.claudevault/         Obsidian vault: context, ADRs, logs, gotchas
HANDOFF.md            hand-over notes
```

## What is not in this repository

These are excluded on purpose (see `.gitignore`):

| Excluded | Why |
|---|---|
| `.devtools/` | PHP, Composer and MySQL binaries (about 1 GB), plus `credentials.env` with the real local passwords and keys. |
| `baaz-platform/.env` | Secrets. Use `.env.example` instead. |
| `vendor/`, `node_modules/`, build output | Reinstall with `composer install` and `npm install`. |
| Blender `.blend` sources and `tools/.cache` | 3.6 GB, several files over GitHub's 100 MB limit. Keep them on a drive or use Git LFS. |

## Going live

Set real values in `.env`:
- `PAYMENT_DRIVER=razorpay` with your keys;
- `NOTIFY_DRIVER=live` with the WhatsApp/SMS keys;
- `MAIL_*` for SMTP;
- `APP_ENV=production`;
- your domain.

Then follow `docs/platform/DEPLOYMENT.md`.

## Documentation

- `docs/platform/`: requirements coverage, deployment and security, integrations, content guide.
- `.claudevault/context.md`: project context, decisions and logs.
- `docs/STATIC-3D-SITE.md`: the original Three.js scene.

---
© BAAZ Logistics demo project. Private repository: not for redistribution.
