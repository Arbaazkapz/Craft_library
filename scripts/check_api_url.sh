#!/usr/bin/env bash
# Usage: check_api_url.sh debug|release [address]. Prints the server address to compile into the app.
# Without an address it reads mobile/config. Debug uses staging.json, release uses production.json.
# Set APP_CONFIG=development for a server on your own computer.
set -euo pipefail
mode="${1:?debug or release}"
address="${2:-}"
fail() { echo "Server address rejected: $1" >&2; exit 1; }
if [[ -z "$address" ]]; then
  name="${APP_CONFIG:-$([[ "$mode" == release ]] && echo production || echo staging)}"
  file="$(dirname "$0")/../mobile/config/$name.json"
  [[ -f "$file" ]] || fail "no configuration named $name"
  address="$(sed -n 's/.*"API": *"\([^"]*\)".*/\1/p' "$file")"
  [[ -n "$address" ]] || fail "mobile/config/$name.json has no address yet"
fi
[[ "$address" =~ ^https?://[A-Za-z0-9.-]+(:[0-9]{1,5})?/api/v1$ ]] || fail "use https://your-server/api/v1 with no trailing slash, sign-in details or extra text"
[[ "$mode" == debug || "$address" == https://* ]] || fail "a release must use HTTPS"
if [[ -n "${GITHUB_ACTIONS:-}" && "$address" == https://* ]]; then
  # One check at build time. It also wakes a sleeping test server before the emulator opens the app.
  status="$(curl --silent --output reply.txt --write-out '%{http_code}' --max-time 90 --retry 2 --retry-all-errors "$address/health/ready" || true)"
  if [[ "$status" == 200 ]]; then
    echo "::notice::The server answered and its database is ready." >&2
  elif [[ "$status" == 404 ]] && ! grep -q '{' reply.txt; then
    echo "::warning::No server exists at this address yet. Create it on Render first, see BUILD_APK.md part 1. The app will build but cannot show projects." >&2
  else
    echo "::warning::The server is not ready (status $status). Check its log on Render. The app will build but cannot show projects." >&2
  fi
  rm -f reply.txt
fi
echo "$address"
