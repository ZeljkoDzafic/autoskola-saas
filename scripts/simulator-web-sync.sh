#!/bin/sh
# Kopira izgradjeni web simulator u platform/public/simulator (servira se kao /simulator/index.html).
# Upotreba: scripts/simulator-web-sync.sh [putanja-do-dist]   (zadano ../autoskola-simulator/dist)
#           SIM_BUILD=1 scripts/simulator-web-sync.sh          (prvo pokrece `VITE_BASE=/simulator/ npm run build` u repou simulatora)
# Ako dist ne postoji, skripta staje sa porukom i ne dira ništa (ostaje tracked placeholder index.html).
set -eu

cd "$(dirname "$0")/.."
SIM_REPO="${SIM_REPO:-../autoskola-simulator}"
SRC="${1:-$SIM_REPO/dist}"
DEST="platform/public/simulator"

if [ "${SIM_BUILD:-0}" = "1" ]; then
    (cd "$SIM_REPO" && VITE_BASE=/simulator/ npm run build)
fi

if [ ! -f "$SRC/index.html" ]; then
    echo "Nema builda simulatora u $SRC (ocekivan index.html). Izgradi ga: SIM_BUILD=1 $0" >&2
    exit 1
fi

mkdir -p "$DEST"
rm -rf "$DEST/assets"
cp -R "$SRC"/. "$DEST"/
echo "Simulator kopiran u $DEST ($(find "$DEST" -type f | wc -l | tr -d ' ') fajlova)."
echo "Za povratak placeholdera: git checkout -- $DEST/index.html"
