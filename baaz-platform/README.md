# BAAZ Logistics: website, customer portal, API and admin

Laravel 13 · PHP 8.4 · MySQL 8.4 · Bootstrap 5 · Filament 5 (admin) · GSAP (3D scroll film).
Everything here is **demo data for a fictional company**. Replace the content from the admin panel when a real client signs.

## Run it locally

```bash
bash tools/run_site.sh          # from the Project 3D root: starts MySQL + http://127.0.0.1:8000
```

| What | URL | Login |
|---|---|---|
| Website (English) | http://127.0.0.1:8000 | n/a |
| Hindi / Punjabi / Marathi / Gujarati | `/hi`, `/pa`, `/mr`, `/gu` | n/a |
| Customer portal | http://127.0.0.1:8000/portal | `demo@baazlogistics.in` / `Demo@2026` |
| Admin panel (CMS, leads, ops) | http://127.0.0.1:8000/admin | `admin@baazlogistics.in` / password in `../.devtools/credentials.env` |
| API docs | http://127.0.0.1:8000/developers | token from portal → API keys |

PHP, Composer and MySQL live in `../.devtools` (nothing installed system-wide; delete that folder to remove them).

```bash
export PATH="$PWD/../.devtools/bin:$PWD/../.devtools/mysql/bin:$PATH" PHP_INI_SCAN_DIR="$PWD/../.devtools/bin"
php artisan migrate:fresh --seed   # reset to the demo dataset
php artisan test                   # 102 feature tests against MySQL (database baaz_test)
npm run build                      # rebuild CSS/JS after changing resources/
```

## What is where

```
app/
  Http/Controllers/        PagesController (marketing), ToolsController (track, quote), FormsController (all forms),
                           Portal/ (customer portal), Api/ (REST API v1 + headless content), SeoController (sitemap, robots)
  Http/Middleware/         SetLocale (/hi …), SecurityHeaders (CSP etc.), CaptureAttribution (UTM), EnsurePortalUser
  Services/                RateCalculator, PincodeService, LeadScorer, Notifier (WhatsApp/SMS), PaymentGateway
                           (demo/Razorpay), ConsentRecorder (DPDP), Integrations/Connectors (CRM/ERP/TMS seams)
  Filament/                admin panel: resources, multilingual CMS fields, dashboard widgets
config/baaz.php            company facts, languages, rate card, integration switches
database/seeders/          the complete demo dataset (content in EN + HI)
lang/hi.json …             UI translations (lang/source/regional.json → pa/mr/gu via tools/build_lang.py)
resources/views/           Blade: layouts, pages, tools, forms, portal, pdf
resources/scss/app.scss    design system on Bootstrap 5
resources/js/modules/      hero film, quote, pincode, network map, consent, analytics, checkout …
public/frames/             the 3D film (synced from ../public/frames by tools/sync_frames.sh)
public/images/site/        WebP images made from the Blender renders (tools/web_images.py)
```

See `../docs/platform/` for the requirement-by-requirement coverage, deployment & security checklist,
integration guide and the content guide for the marketing team.
