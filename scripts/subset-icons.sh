#!/bin/sh
# Pakai: scripts/subset-icons.sh <font-material-symbols-lengkap.woff2>
# Butuh pyftsubset (pip install fonttools brotli). Tambahkan nama ikon baru ke scripts/icons.txt dahulu.
set -eu
cd "$(dirname "$0")/.."
out=xyzsniper/public/assets/web_icons/material-symbols-outlined.woff2
glyphs=$(paste -sd, scripts/icons.txt)
pyftsubset "$1" --glyphs="$glyphs" --unicodes=U+0020,U+0030-0039,U+005F,U+0061-007A \
  --layout-features='*' --no-layout-closure --flavor=woff2 --output-file="$out.tmp"
mv "$out.tmp" "$out"
