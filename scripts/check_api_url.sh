#!/usr/bin/env bash
# Usage: check_api_url.sh debug|release [address]. Prints the address to compile into the app.
# Without an address it uses the one in mobile/server.txt.
set -euo pipefail
mode="${1:?debug or release}"
address="${2:-}"
fail() { echo "Backend address rejected: $1" >&2; exit 1; }
if [[ -z "$address" ]]; then
  address="$(tr -d '[:space:]' < "$(dirname "$0")/../mobile/server.txt")"
fi
[[ "$address" =~ ^https?://[A-Za-z0-9.-]+(:[0-9]{1,5})?/api/v1$ ]] || fail "use https://your-server/api/v1 with no trailing slash, sign-in details or extra text"
[[ "$mode" == debug || "$address" == https://* ]] || fail "a release must use HTTPS"
if [[ -n "${GITHUB_ACTIONS:-}" && "$address" == https://* ]]; then
  # Also wakes a sleeping test server before the emulator check.
  if curl --fail --silent --output /dev/null --max-time 60 --retry 3 --retry-all-errors "$address/health"; then
    echo "::notice::The app will use $address and that server answered." >&2
  else
    echo "::warning::No answer from $address. The app will build but will show 'Cannot reach the library' until that server is online. See BUILD_APK.md." >&2
  fi
fi
echo "$address"
