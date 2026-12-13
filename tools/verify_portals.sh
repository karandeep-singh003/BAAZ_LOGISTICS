#!/bin/bash
# Live security checklist for the internal portals (run while the site is up).
#   bash tools/verify_portals.sh                      -> http://127.0.0.1:8000
#   bash tools/verify_portals.sh https://xyz.trycloudflare.com
# Checks: 401 signed out · 403 cross-role · noindex headers · not in sitemap/robots/public pages · no sign-up.
# Signs in through the real form (password + emailed code; on a local demo the code is shown on the page).
set -uo pipefail
BASE="${1:-http://127.0.0.1:8000}"; BASE="${BASE%/}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
TEAM_PASS="$(grep -E '^BAAZ_TEAM_PASSWORD=' "$ROOT/.devtools/credentials.env" 2>/dev/null | cut -d= -f2 | awk '{print $1}')"; TEAM_PASS="${TEAM_PASS:-Team@2026}"
DRIVER_PASS="$(grep -E '^BAAZ_DRIVER_PASSWORD=' "$ROOT/.devtools/credentials.env" 2>/dev/null | cut -d= -f2 | awk '{print $1}')"; DRIVER_PASS="${DRIVER_PASS:-Driver@2026}"
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT
PASS=0; FAIL=0
ok()   { PASS=$((PASS+1)); printf '  \033[32m✔\033[0m %s\n' "$1"; }
bad()  { FAIL=$((FAIL+1)); printf '  \033[31m✘ %s\033[0m\n' "$1"; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
expect() { local want="$1" label="$2"; shift 2; local got; got="$(code "$@")"; [ "$got" = "$want" ] && ok "$label → $got" || bad "$label → $got (want $want)"; }

signin() { # signin <jar> <email> <password>
    local jar="$1" page token demo
    page="$(curl -s -c "$jar" -b "$jar" "$BASE/portals/login")"
    token="$(printf '%s' "$page" | sed -n 's/.*name="_token" value="\([^"]*\)".*/\1/p' | head -1)"
    curl -s -c "$jar" -b "$jar" -o /dev/null --data-urlencode "_token=$token" --data-urlencode "email=$2" --data-urlencode "password=$3" "$BASE/portals/login"
    page="$(curl -s -c "$jar" -b "$jar" "$BASE/portals/verify")"
    demo="$(printf '%s' "$page" | sed -n 's/.*<strong class="font-monospace fs-6">\([0-9]\{6\}\)<\/strong>.*/\1/p' | head -1)"
    token="$(printf '%s' "$page" | sed -n 's/.*name="_token" value="\([^"]*\)".*/\1/p' | head -1)"
    [ -z "$demo" ] && { echo "    (no demo code on page: mail is configured, enter codes manually)"; return 1; }
    curl -s -c "$jar" -b "$jar" -o /dev/null --data-urlencode "_token=$token" --data-urlencode "code=$demo" "$BASE/portals/verify"
}

SALES=(/portals/sales /portals/sales/leads /portals/sales/accounts)
MKT=(/portals/marketing /portals/marketing/campaigns /portals/marketing/funnel)
DRV=(/portals/driver /portals/driver/trips /portals/driver/pay /portals/driver/profile)
API=(/portals/api/sales/leads /portals/api/marketing/summary /portals/api/driver/trips)

echo "BAAZ portal security check · $BASE"
echo "1) Signed out → 401"
for u in "${SALES[@]}" "${MKT[@]}" "${DRV[@]}"; do expect 401 "GET $u" "$BASE$u"; done
for u in "${API[@]}"; do expect 401 "GET $u (JSON)" -H 'Accept: application/json' "$BASE$u"; done

echo "2) Cross-role → 403 (and own portal → 200)"
signin "$TMP/s" aditi.kulkarni@baazlogistics.in "$TEAM_PASS"
signin "$TMP/m" arjun.malhotra@baazlogistics.in "$TEAM_PASS"
signin "$TMP/d" harjeet.singh@baazlogistics.in "$DRIVER_PASS"
for pair in "s:${SALES[0]}:200" "s:${MKT[0]}:403" "s:${DRV[0]}:403" "s:${API[1]}:403" \
            "m:${MKT[0]}:200" "m:${SALES[0]}:403" "m:${DRV[0]}:403" "m:${API[0]}:403" \
            "d:${DRV[0]}:200" "d:${SALES[0]}:403" "d:${MKT[0]}:403" "d:${API[0]}:403" \
            "s:/admin:403" "m:/admin:403" "d:/portal:403"; do
    IFS=: read -r who url want <<<"$pair"
    expect "$want" "[$who] GET $url" -b "$TMP/$who" -H 'Accept: text/html' "$BASE$url"
done

echo "3) noindex headers"
for u in /portals/login /portals/sales /admin/login /portal/login; do
    h="$(curl -s -D - -o /dev/null "$BASE$u" | tr -d '\r' | grep -i '^x-robots-tag:' | cut -d' ' -f2-)"
    [[ "$h" == *noindex* ]] && ok "$u X-Robots-Tag: $h" || bad "$u has no X-Robots-Tag noindex"
done

echo "4) Not advertised"
curl -s "$BASE/sitemap.xml" | grep -q '/portals\|/admin' && bad "sitemap.xml mentions /portals or /admin" || ok "sitemap.xml has no /portals or /admin"
curl -s "$BASE/robots.txt" | grep -qi 'portals\|admin' && bad "robots.txt names internal paths" || ok "robots.txt does not name internal paths"
for u in / /hi /services /about /careers /contact /track /quote /branches /developers; do
    curl -s "$BASE$u" | grep -q 'href="[^"]*/portals\|href="[^"]*/admin' && bad "$u links to an internal portal" || ok "$u has no internal links"
done

echo "5) No public sign-up"
for u in /register /portals/register /portal/register /admin/register /signup; do expect 404 "GET $u" "$BASE$u"; done

echo
echo "Result: $PASS passed, $FAIL failed"
[ "$FAIL" -eq 0 ]
