#!/usr/bin/env bash
# Yayın paketi üretir: deploy/morfik-<tarih>-<hash>-<a|b>.zip
# Kullanım: DEPLOY_LAYOUT=b scripts/build-package.sh   (a: tek klasör, b: morfik/ + public_html/)
set -euo pipefail
cd "$(dirname "$0")/.."
export DEPLOY_LAYOUT="${DEPLOY_LAYOUT:-b}"
exec php scripts/build-package.php
