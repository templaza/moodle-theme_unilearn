#!/usr/bin/env bash
# Build the UniLearn sales package (UniLearn-v<release>.zip).
#
#   tools/package/build.sh [--moon-ref=main | --moon-zip=FILE] [--out=dist]
#
# - theme_unilearn.zip: this repository at HEAD (commit your changes first).
# - local_moon.zip: templaza/moodle-local_moon at --moon-ref (branch or tag, default main).
# - 2-Documentation: docs/documentation.md as HTML (needs pandoc) and Markdown.
# - Licensing.txt, Credits.txt, Changelog.txt.
#
# Needs: git, zip, pandoc, python3. Works in Git Bash on Windows, Linux and macOS.
set -euo pipefail
HERE=$(cd "$(dirname "$0")" && pwd)
THEME=$(git -C "$HERE" rev-parse --show-toplevel)
MOON_REF=main
MOON_ZIP=
OUT="$THEME/dist"
for arg in "$@"; do
  case "$arg" in
    --moon-ref=*) MOON_REF=${arg#*=} ;;
    --moon-zip=*) MOON_ZIP=${arg#*=} ;;
    --out=*) OUT=${arg#*=} ;;
    -h|--help) sed -n '2,12p' "$0"; exit 0 ;;
    *) echo "Unknown option: $arg" >&2; exit 1 ;;
  esac
done
for cmd in git zip pandoc python3; do
  command -v "$cmd" >/dev/null || { echo "Missing: $cmd" >&2; exit 1; }
done
mkdir -p "$OUT"; OUT=$(cd "$OUT" && pwd)
TMP=$(mktemp -d); trap 'rm -rf "$TMP"' EXIT

if [ -n "$MOON_ZIP" ]; then
  # A locked build of local_moon is shipped as it is (root folder "moon").
  MOON_ZIP=$(cd "$(dirname "$MOON_ZIP")" && pwd)/$(basename "$MOON_ZIP")
  mkdir "$TMP/locked"; unzip -q "$MOON_ZIP" -d "$TMP/locked"
  MOON_VERSION_PHP="$TMP/locked/moon/version.php"
  MOON_SOURCE="zip $(sha256sum "$MOON_ZIP" | cut -c1-12)"
else
  echo "Fetching local_moon ($MOON_REF)..."
  git clone -q --depth 1 --branch "$MOON_REF" https://github.com/templaza/moodle-local_moon.git "$TMP/moodle-local_moon"
  MOON_VERSION_PHP="$TMP/moodle-local_moon/version.php"
  MOON_SOURCE=$(git -C "$TMP/moodle-local_moon" rev-parse --short HEAD)
fi

rel() { sed -nE "s/.*\\\$plugin->release *= *'([^']+)'.*/\1/p" "$1"; }
THEME_RELEASE=$(rel "$THEME/version.php")
MOON_RELEASE=$(rel "$MOON_VERSION_PHP")
NAME="UniLearn-v$THEME_RELEASE"; PKG="$TMP/$NAME"
mkdir -p "$PKG/1-Plugins" "$PKG/2-Documentation"

# Moodle-installable zips: root folder "moon" and "unilearn".
pack() { # repo-dir folder zipname
  git -C "$1" archive --format=tar --prefix="$2/" HEAD | tar -x -C "$TMP"
  rm -rf "$TMP/$2/.github" "$TMP/$2/CLAUDE.md" "$TMP/$2/.gitignore" "$TMP/$2/.gitattributes" "$TMP/$2/tools/package"
  rmdir "$TMP/$2/tools" 2>/dev/null || true
  (cd "$TMP" && zip -qr -X "$PKG/1-Plugins/$3" "$2")
}
if [ -n "$MOON_ZIP" ]; then cp "$MOON_ZIP" "$PKG/1-Plugins/local_moon.zip"; else pack "$TMP/moodle-local_moon" moon local_moon.zip; fi
pack "$THEME" unilearn theme_unilearn.zip

fill() {
  sed -e "s|{{THEME_RELEASE}}|$THEME_RELEASE|g" -e "s|{{MOON_RELEASE}}|$MOON_RELEASE|g" \
      -e "s|{{DATE}}|$(date +%Y-%m-%d)|g" "$1"
}
fill "$HERE/docs/documentation.md" > "$PKG/2-Documentation/documentation.md"
pandoc "$PKG/2-Documentation/documentation.md" -s --toc --toc-depth=2 --embed-resources \
  --css "$HERE/docs/style.css" --metadata title="UniLearn – Moodle Theme Documentation" \
  -o "$PKG/2-Documentation/index.html"
# pandoc adds its own title: drop the duplicated H1 of the markdown.
python3 - "$PKG/2-Documentation/index.html" <<'PY'
import re, sys
p = sys.argv[1]
s = open(p, encoding='utf-8').read()
s = re.sub(r'<h1 id="unilearn-moodle-theme-documentation">.*?</h1>\s*', '', s, count=1, flags=re.S)
open(p, 'w', encoding='utf-8').write(s)
PY
for f in Licensing.txt Credits.txt Changelog.txt; do fill "$HERE/docs/$f" | sed 's/$/\r/' > "$PKG/$f"; done
cp "$THEME/pix/screenshot.png" "$PKG/2-Documentation/screenshot.png"

rm -f "$OUT/$NAME.zip"
(cd "$TMP" && zip -qr -X "$OUT/$NAME.zip" "$NAME")
echo "Built $OUT/$NAME.zip (theme $THEME_RELEASE $(git -C "$THEME" rev-parse --short HEAD), local_moon $MOON_RELEASE $MOON_SOURCE)"
