#!/bin/sh
# Sync the 6 canonical twin files guarded by csl-apidev/twin-drift.yml.
# Override destination with APIDEV_DIR=/path/to/csl-apidev.
set -eu
HERE=$(cd "$(dirname "$0")" && pwd)
SRC="$HERE/makotemplates/web"

if [ -n "${APIDEV_DIR:-}" ]; then
  DEST="$APIDEV_DIR"
elif [ -d /c/xampp/htdocs/cologne/csl-apidev ]; then
  DEST=/c/xampp/htdocs/cologne/csl-apidev
elif [ -d "$HERE/../../csl-apidev" ]; then
  DEST=$(cd "$HERE/../../csl-apidev" && pwd)
else
  echo "ERROR: csl-apidev directory not found; set APIDEV_DIR" >&2
  exit 1
fi

echo "copying 6 twin files from $SRC to $DEST"
# cp "$SRC/webtc/dal.php" "$DEST/" # normally no change to make
cp "$SRC/webtc/basicadjust.php" "$DEST/"
cp "$SRC/webtc/basicdisplay.php" "$DEST/"
cp "$SRC/webtc/getword_data.php" "$DEST/"
# H7948: the data-driven link-target table consumed by basicadjust.php
# (required via __DIR__ — must ship beside basicadjust.php on BOTH sides)
cp "$SRC/webtc/link_targets.php" "$DEST/"
# H7901: the Open Graph include (canonical at makotemplates/web/, NOT webtc/)
cp "$SRC/og_meta.php" "$DEST/"
cp "$SRC/utilities/transcoder.php" "$DEST/utilities/"
