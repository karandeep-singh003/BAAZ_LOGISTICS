#!/bin/bash
# Start the BAAZ platform locally: MySQL (localhost only) + Laravel on http://127.0.0.1:8000
# Usage: bash tools/run_site.sh        (Ctrl+C stops the web server; MySQL keeps running: bash .devtools/stop.sh)
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
export PATH="$ROOT/.devtools/bin:$ROOT/.devtools/mysql/bin:$PATH"
export PHP_INI_SCAN_DIR="$ROOT/.devtools/bin"
cd "$ROOT/baaz-platform"

bash "$ROOT/.devtools/start.sh"
[ -d vendor ] || composer install --no-interaction
[ -d node_modules ] || npm install
[ -f public/build/manifest.json ] || npm run build
[ -f public/frames/manifest.json ] || bash "$ROOT/tools/sync_frames.sh"
rm -f public/hot

echo
echo "  Website        http://127.0.0.1:8000"
echo "  Hindi          http://127.0.0.1:8000/hi"
echo "  Customer portal http://127.0.0.1:8000/portal   (demo@baazlogistics.in / Demo@2026)"
echo "  Admin panel    http://127.0.0.1:8000/admin    (admin@baazlogistics.in / see .devtools/credentials.env)"
echo
PHP_CLI_SERVER_WORKERS=4 php artisan serve --host=127.0.0.1 --port=8000
