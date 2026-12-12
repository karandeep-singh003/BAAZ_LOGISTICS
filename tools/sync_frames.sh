#!/bin/bash
# Copy the rendered film frames (public/frames, made by tools/finish_step4.sh) into the Laravel app,
# where the home-page hero plays them. Run after every new render.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
SRC="$ROOT/public/frames"
DST="$ROOT/baaz-platform/public/frames"
[ -f "$SRC/manifest.json" ] || { echo "No frames in $SRC: run tools/finish_step4.sh first"; exit 1; }
mkdir -p "$DST"
rsync -a --delete "$SRC/" "$DST/"
echo "frames synced: $(ls "$DST/lg" | wc -l | tr -d ' ') large + $(ls "$DST/sm" | wc -l | tr -d ' ') small -> $DST"
