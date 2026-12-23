#!/usr/bin/env bash
# Builds dist/akeda.zip, ready for the WordPress theme uploader.
set -euo pipefail
cd "$(dirname "$0")/.."

stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT
cp -R theme "$stage/akeda"
find "$stage" -name .DS_Store -delete
mkdir -p dist
rm -f dist/akeda.zip
(cd "$stage" && zip -qr -X akeda.zip akeda)
mv "$stage/akeda.zip" dist/akeda.zip
echo "Built $PWD/dist/akeda.zip"
