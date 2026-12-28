#!/usr/bin/env bash
# Usage: device_smoke.sh folder-with-one-apk. Needs one running emulator or connected device.
# Installs the app, opens it twice and checks that the home screen is drawn without a crash.
# Passes when the library answered or when the offline message is shown. The result says which.
set -euo pipefail
apk="$(find "${1:?Folder}" -name '*.apk' | head -n 1)"
package=internal.studio.craft_library
mkdir -p evidence
finish() { adb logcat -d > evidence/logcat.txt || true; }
trap finish EXIT
adb logcat -c || true
adb install -r "$apk"
open_and_check() {
  adb shell am start -W -n "$package/.MainActivity"
  for _ in $(seq 1 50); do
    screen="$(adb exec-out uiautomator dump /dev/tty 2>/dev/null || true)"
    state=
    # Project cards can be below the visible part of the screen, so the crafts are the sign of a connection.
    if grep -q 'Pipe Cleaner Art' <<<"$screen" && ! grep -q 'Connecting to\|server is starting' <<<"$screen"; then state="connected, crafts shown"; fi
    if grep -q 'You are connected' <<<"$screen"; then state="connected, no projects published"; fi
    if grep -q 'Support code' <<<"$screen"; then state="not connected, $(grep -o 'Support code: [a-z_0-9-]*' <<<"$screen" | head -n 1)"; fi
    if grep -q 'Explore a craft' <<<"$screen" && [[ -n "$state" ]]; then
      adb exec-out screencap -p > "evidence/$1.png"
      return
    fi
    sleep 4
  done
  adb exec-out screencap -p > "evidence/$1-failed.png" || true
  echo "The home screen did not appear" >&2
  return 1
}
open_and_check first-launch
adb shell am force-stop "$package"
open_and_check second-launch
if adb logcat -d | grep -A 3 'FATAL EXCEPTION' | grep -q "$package"; then
  echo "The app crashed" >&2
  exit 1
fi
{
  echo "Device: $(adb shell getprop ro.product.model | tr -d '\r')"
  echo "Android: $(adb shell getprop ro.build.version.release | tr -d '\r')"
  echo "App: $(basename "$apk")"
  echo "SHA-256: $(sha256sum "$apk" | cut -d' ' -f1)"
  echo "Date: $(date -u +%FT%TZ)"
  echo "Library: $state"
  echo "Result: installed, first launch and relaunch reached the home screen, no fatal exception"
} | tee evidence/result.txt
