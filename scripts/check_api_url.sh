#!/usr/bin/env bash
# Usage: check_api_url.sh debug|release [address]. Prints the address to compile into the app.
set -euo pipefail
mode="${1:?debug or release}"
address="${2:-}"
fail() { echo "Backend address rejected: $1" >&2; exit 1; }
if [[ -z "$address" ]]; then
  [[ "$mode" == debug ]] || fail "a release needs an explicit HTTPS address"
  # The emulator reaches the computer it runs on through 10.0.2.2.
  address="http://10.0.2.2:8000/api/v1"
fi
[[ "$address" =~ ^https?://[A-Za-z0-9.-]+(:[0-9]{1,5})?/api/v1$ ]] || fail "use https://your-server/api/v1 with no trailing slash, sign-in details or extra text"
[[ "$mode" == debug || "$address" == https://* ]] || fail "a release must use HTTPS"
echo "$address"
