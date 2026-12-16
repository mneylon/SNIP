#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
test -f package-lock.json || { echo "Missing reviewed package-lock.json"; exit 1; }
npm ci --ignore-scripts --no-audit --no-fund
npm audit --omit=dev
dest=../htdocs/static/altcha
mkdir -p "$dest"
install -m 0644 node_modules/altcha/dist/main/altcha.js "$dest/altcha.js"
test -s "$dest/altcha.js"
install -m 0644 node_modules/altcha/LICENSE.txt "$dest/LICENSE.altcha"
