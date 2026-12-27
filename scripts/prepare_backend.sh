#!/usr/bin/env bash
# Recreates the folders and test settings that a browser upload to GitHub leaves out.
set -euo pipefail
cd "$(dirname "$0")/../backend"
mkdir -p bootstrap/cache storage/logs storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/framework/testing
if [[ ! -f .env ]]; then
  if [[ -f .env.example ]]; then cp .env.example .env; else printf 'APP_ENV=local\nAPP_KEY=\n' > .env; fi
fi
