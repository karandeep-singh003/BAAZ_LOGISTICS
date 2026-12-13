#!/bin/bash
# BAAZ Logistics: double-click to put the website online with a shareable link.
# Starts MySQL + the website (if not already running), opens a Cloudflare tunnel,
# shows the public link (also copied to the clipboard). Press Enter to stop everything.

ROOT="$(cd "$(dirname "$0")" && pwd)"
TOOLS="$ROOT/.devtools"
APP="$ROOT/baaz-platform"
LOG="$TOOLS/logs"
mkdir -p "$LOG"
export PATH="$TOOLS/bin:$TOOLS/mysql/bin:$PATH"
export PHP_INI_SCAN_DIR="$TOOLS/bin"

AMBER=$'\033[38;5;214m'; GREEN=$'\033[32m'; RED=$'\033[31m'; BOLD=$'\033[1m'; RESET=$'\033[0m'
clear
echo "${AMBER}${BOLD}  BAAZ LOGISTICS · live link${RESET}"
echo

# 1. keep the config pointing at wherever this folder now lives (survives renames / moves)
sed -i '' -E "s#^(basedir|datadir|pid-file|log-error)=.*/\.devtools/#\1=$TOOLS/#" "$TOOLS/my.cnf"
sed -i '' -E "s#^(curl\.cainfo|openssl\.cafile)=\".*/\.devtools/#\1=\"$TOOLS/#" "$TOOLS/bin/php.ini"

# 2. database
STARTED_DB=0
if mysqladmin --defaults-file="$TOOLS/my.cnf" -uroot ping >/dev/null 2>&1; then
    echo "  [1/3] Database already running"
else
    echo "  [1/3] Starting database…"
    bash "$TOOLS/start.sh" >/dev/null || { echo "${RED}  MySQL did not start. See $LOG/mysql.err${RESET}"; read -r; exit 1; }
    STARTED_DB=1
fi

# 3. website (reuse it if it is already running)
STARTED_SITE=0
if curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:8000/ | grep -q 200; then
    echo "  [2/3] Website already running"
else
    echo "  [2/3] Starting website…"
    rm -f "$APP/public/hot"
    (cd "$APP" && php artisan config:clear >/dev/null 2>&1; PHP_CLI_SERVER_WORKERS=4 nohup php artisan serve --host=127.0.0.1 --port=8000 >"$LOG/site.log" 2>&1 &)
    STARTED_SITE=1
    for i in $(seq 1 30); do
        curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:8000/ | grep -q 200 && break
        sleep 1
    done
fi

# 4. tunnel
echo "  [3/3] Creating the public link…"
URL=""
TUNNEL_PID=""
for attempt in 1 2 3 4; do
    : >"$LOG/tunnel.log"
    "$TOOLS/cloudflared" tunnel --no-autoupdate --url http://127.0.0.1:8000 >"$LOG/tunnel.log" 2>&1 &
    TUNNEL_PID=$!
    for i in $(seq 1 45); do
        URL=$(grep -o "https://[a-z0-9-]*\.trycloudflare\.com" "$LOG/tunnel.log" | head -1)
        [ -n "$URL" ] && break 2
        kill -0 "$TUNNEL_PID" 2>/dev/null || break   # cloudflared gave up (e.g. rate limit)
        sleep 1
    done
    kill "$TUNNEL_PID" 2>/dev/null
    if grep -q "429" "$LOG/tunnel.log"; then
        echo "        Cloudflare says: too many links too fast. Waiting 30 s, then retry $((attempt + 1))/4…"
    else
        echo "        No link yet. Retrying in 30 s ($((attempt + 1))/4)…"
    fi
    [ "$attempt" -lt 4 ] && sleep 30
done

stop_all() {
    echo
    echo "  Stopping…"
    kill "$TUNNEL_PID" 2>/dev/null
    if [ "$STARTED_SITE" = 1 ]; then pkill -f "php -S 127.0.0.1:8000" 2>/dev/null; fi
    if [ "$STARTED_DB" = 1 ]; then bash "$TOOLS/stop.sh" >/dev/null 2>&1; fi
    echo "${GREEN}  Session ended. The link no longer works.${RESET}"
    sleep 1
}
trap stop_all EXIT

if [ -z "$URL" ]; then
    echo "${RED}  Could not create the link (check the internet connection). Details: $LOG/tunnel.log${RESET}"
    read -r -p "  Press Enter to close… "
    exit 1
fi

printf '%s' "$URL" | pbcopy
echo
echo "  ${GREEN}${BOLD}Your website is LIVE:${RESET}"
echo
echo "      ${AMBER}${BOLD}$URL${RESET}"
echo
echo "  • Link copied: just paste it (Cmd + V) in WhatsApp / email."
echo "  • Give it 1–2 minutes if it does not open immediately."
echo "  • Keep this window open and the Mac awake while people use it."
echo
caffeinate -i -w "$TUNNEL_PID" &   # keep the Mac awake while the link is live
read -r -p "  Press ENTER to stop the website and end the session… "
