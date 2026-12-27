#!/usr/bin/env bash
# Usage: inspect_apk.sh file.apk. Prints identity, permissions and checksum. Fails on an unexpected result.
set -euo pipefail
apk="${1:?APK path}"
tools="${ANDROID_HOME:?Set ANDROID_HOME}/build-tools/36.0.0"
info="$("$tools/aapt2" dump badging "$apk")"
value() { sed -n "s/$1/\1/p" <<<"$info" | head -n 1; }
package="$(value "^package: name='\([^']*\)'.*")"
version="$(value "^package:.* versionName='\([^']*\)'.*")"
target="$(value "^targetSdkVersion:'\([^']*\)'.*")"
minimum="$(sed -n "s/^\(minSdkVersion\|sdkVersion\):'\([^']*\)'.*/\2/p" <<<"$info" | head -n 1)"
permissions="$(sed -n "s/^uses-permission: name='\([^']*\)'.*/\1/p" <<<"$info" | sort -u)"
echo "### $(basename "$apk")"
echo
echo "- Package: \`$package\`"
echo "- Version: $version"
echo "- Android: minimum API $minimum, target API $target"
echo "- Size: $(du -m "$apk" | cut -f1) MB"
echo "- SHA-256: \`$(sha256sum "$apk" | cut -d' ' -f1)\`"
echo "- Permissions: $(paste -sd ' ' <<<"$permissions")"
[[ "$package" == internal.studio.craft_library ]] || { echo "Unexpected package name" >&2; exit 1; }
[[ "$target" -ge 36 ]] || { echo "Target API is below 36" >&2; exit 1; }
if grep -qE 'AD_ID|READ_MEDIA|READ_EXTERNAL_STORAGE|ACCESS_FINE_LOCATION|CAMERA|RECORD_AUDIO|READ_CONTACTS' <<<"$permissions"; then
  echo "Unexpected permission. Launch builds carry no advertising and no access to personal files." >&2
  exit 1
fi
"$tools/apksigner" verify "$apk"
echo "- Signature: valid debug signature"
