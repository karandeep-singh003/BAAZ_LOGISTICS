# BAAZ platform: notes for developers and AI agents

- PHP, Composer and MySQL are **local to the project** in `../.devtools` (no system install, no shell-profile changes).
  Use them per command: `PATH="$PWD/../.devtools/bin:$PATH" PHP_INI_SCAN_DIR="$PWD/../.devtools/bin" php artisan …`.
  Start MySQL with `bash ../.devtools/start.sh`. Do not run `php.new` installers or `laravel/boost`.
- Stack: Laravel 13, MySQL 8.4, Bootstrap 5 (Sass) + vanilla JS modules, Filament 5 admin, Sanctum API.
- Content is translatable JSON (spatie/laravel-translatable); UI strings in `lang/*.json`
  (`tools/extract_strings.py`, `tools/build_lang.py`, `tools/check_lang.py`).
- The cache store refuses to unserialize objects (`cache.serializable_classes = false`): cache arrays only.
- Filament closures receive parameters **by name** (`$query`, `$record`, `$state`, `$get`).
- Every change: `php artisan test` (72 feature tests, MySQL database `baaz_test`) and `npm run build`.
- Integrations (Razorpay, WhatsApp, SMS, CRM/ERP/TMS) are placeholders driven by `.env`: see `../docs/platform/INTEGRATIONS.md`.
