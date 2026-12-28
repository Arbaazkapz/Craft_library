# 0.3.2+5 on an emulator · 27 December 2026

GitHub installed the APK on an Android 14 emulator, opened it, closed it and opened it again without a crash. No server existed, so only the offline state was reached. The screenshots are in the `emulator-evidence` download of run 4 and were not viewed here.

## 0.3.3 on a phone · to be completed by the owner

Record the phone model, Android version, date and the checksum shown on the GitHub build page.

| Step | Expected | Actual |
|---|---|---|
| Wi-Fi, server awake | Three crafts and three SAMPLE projects | |
| Mobile data | The same | |
| Open a SAMPLE, complete two steps, close and reopen the app | Progress kept | |
| Download a SAMPLE, then flight mode, then open it from My projects | Text and pictures open | |
| Flight mode, open Home | "You're offline" with the saved catalogue and its date | |
| Leave flight mode and wait | Home refreshes by itself | |
| After 15 idle minutes | "The server is starting", then the library | |
| Home, Explore, My projects, Profile | All four open | |
| Sign in with the tester account | Email shown, Sync now works | |

---

# Physical phone · 0.3.1+4 · 27 December 2026

Reported by the owner with four screenshots taken at 12:33 and 12:34. Phone model, Android version and APK checksum were not recorded.

| Flow | Expected | Actual | Result |
|---|---|---|---|
| Install and launch | Home opens | Home opened | Pass |
| Tabs | Home, Explore and Profile open | All three opened | Pass |
| Pull to refresh | Loading indicator | Shown | Pass |
| Library without a server | Offline message, server address, Retry | Shown as designed | Pass |
| Library with a server | Crafts listed | No server existed | Not tested, see 0.3.2 |
| Accounts, tutorials, downloads, PDF, video | | | Not tested |

---

# Android runtime report · 0.3.1+4 · 27 December 2026

**Blocked.** No APK, emulator run or phone test exists for 0.3.1. The Android and Flutter download hosts are not reachable from this environment and it has no hardware virtualisation.

The GitHub workflow **Build Android APK** is now the shortest route. It builds the APK and starts it on an Android 14 emulator. That covers installation, first launch and relaunch without a server. It does not cover any other row of the matrix below. When it has run, copy `result.txt` from the `emulator-evidence` download into this file.

| Field | Value |
|---|---|
| Device and Android version | |
| APK SHA-256 | |
| Date | |
| Result | |

Windows and Linux steps for a local build, and the full device matrix, remain below and still apply.

---

# Android runtime report · 0.3.0+3 · 26 December 2026

**Blocked** for both emulator and physical hardware. No device model, Android version, WebView version, APK, artifact hash, installed manifest, recording, screenshot or device log exists for this run. No licences were accepted. No staging origin or signing identity was supplied.

## Environment and build

Flutter stable 3.50.4 (fd84ba6db8), Dart 3.14.4, Debian 13 x86-64, OpenJDK 21.0.13.1. Only Linux desktop appeared in Flutter Doctor. Neither ANDROID_HOME nor ANDROID_SDK_ROOT was set. No adb, sdkmanager, emulator, Android SDK or /dev/kvm was available. Doctor also reported missing desktop tooling, a proxy interface check failure and TLS errors for network checks. Dependency resolution used the verified local cache. The local-emulator URL was used only for a diagnostic debug build attempt. It exited 1 before Android packaging.

Source settings are internal.studio.craft_library, versionName 0.3.0 and versionCode 3. FlutterExtension.kt specifies min 24, target and compile 36 and NDK 28.2.13676358. The locked Android WebView, video, SQL, URL and billing plugins inspected follow Flutter's compile SDK. Gradle wrapper properties select 9.5.0, AGP 9.3.1, JVM bytecode 17. Build Tools 36.0.0 is a provisioning starting point. Confirm AGP's resolved tools on the licensed host. The source manifest requests INTERNET and disables backup. Verify merged permissions independently.

## Prepare the authorised workstation

Install the same stable Flutter release, JDK 21 and Android Studio. Use SDK Manager to locate the actual SDK directory and install command-line tools. The authorised developer must review and decide each licence prompt. Install platform 36, Build Tools 36.0.0, Platform Tools, NDK 28.2.13676358 and the emulator. Configure virtualisation and create a Google APIs AVD matching host architecture. Set the staging API to the owner's HTTPS origin ending in /api/v1, with matching backend APP_URL origin and no embedded credentials.

### Linux Bash

~~~bash
read -r -p "Installed SDK directory " ANDROID_HOME
export ANDROID_HOME
export PATH="$ANDROID_HOME/cmdline-tools/latest/bin:$ANDROID_HOME/platform-tools:$ANDROID_HOME/emulator:$PATH"
flutter config --android-sdk "$ANDROID_HOME"
sdkmanager --list
adb version
java -version
flutter doctor -v
cd mobile
flutter pub get --enforce-lockfile
dart format --output=none --set-exit-if-changed lib test
dart analyze
flutter test --no-pub
read -r -p "HTTPS staging API including /api/v1 " STAGING_API
[[ "$STAGING_API" == https://*/api/v1 ]] && flutter build apk --debug --no-pub --dart-define="API=$STAGING_API"
apk=build/app/outputs/flutter-apk/app-debug.apk
test -s "$apk" && sha256sum "$apk"
apkanalyzer apk summary "$apk"
apkanalyzer manifest target-sdk "$apk"
apkanalyzer manifest permissions "$apk"
apkanalyzer manifest print "$apk"
adb devices -l
~~~

### Windows PowerShell

~~~powershell
$env:ANDROID_HOME = Read-Host 'SDK Manager installation directory'
$env:Path = "$env:ANDROID_HOME\cmdline-tools\latest\bin;$env:ANDROID_HOME\platform-tools;$env:ANDROID_HOME\emulator;$env:Path"
flutter config --android-sdk $env:ANDROID_HOME
sdkmanager.bat --list
adb version
java -version
flutter doctor -v
Set-Location mobile
flutter pub get --enforce-lockfile
dart format --output=none --set-exit-if-changed lib test
dart analyze
flutter test --no-pub
$api = Read-Host 'HTTPS staging API including /api/v1'
if ($api -notmatch '^https://[^/]+/api/v1$') { throw 'Invalid origin' }
flutter build apk --debug --no-pub "--dart-define=API=$api"
$apk = 'build/app/outputs/flutter-apk/app-debug.apk'
Get-FileHash $apk -Algorithm SHA256
apkanalyzer.bat apk summary $apk
apkanalyzer.bat manifest target-sdk $apk
apkanalyzer.bat manifest permissions $apk
apkanalyzer.bat manifest print $apk
adb devices -l
~~~

Stop on any failed command. Use a clean build folder. On each target replace DEVICE_ID and use the APK variable above.

~~~text
adb -s DEVICE_ID install -r "$apk"
adb -s DEVICE_ID shell getprop ro.product.model
adb -s DEVICE_ID shell getprop ro.build.version.release
adb -s DEVICE_ID shell dumpsys package internal.studio.craft_library
adb -s DEVICE_ID shell am start -n internal.studio.craft_library/.MainActivity
adb -s DEVICE_ID shell dumpsys meminfo internal.studio.craft_library
~~~

## Matrix

Every row is **Blocked** on both targets. No mobile pass is inferred from a widget test. Use a restricted fixture environment without enabling public distribution.

| Flow | Evidence required on each target |
|---|---|
| Launch and discovery | Guest empty state, approved private fixture, categories, details, combinations of search and filters, pagination and checklist |
| Tutorial | Start, pause, resume, counters and finish. Force-stop and restart, then reboot and compare saved progress |
| Accessibility | Rotate all screens, 150% and 200% text, TalkBack focus, alt text, controls and reachable fallback links |
| Account | Registration, verification, recovery, logout, two accounts, stale token, second-device deletion and cache isolation |
| Downloads | Interrupt transfer, simulate insufficient storage, corrupt an image and PDF, retry and reopen offline. Confirm video stays online |
| Guide | Load the exact long.pdf fixture via private QA tooling into app-private files. Compare all 15 pages, 1/15 and 15/15 controls, zoom, rotation, Unicode, memory before and after repeated paging, damaged bytes and revoked access |
| Video | Approved provider examples and scanned native MP4. Pause, resume, rotate, deny cookies, restrict embedding, remove source and lose network |
| Network | Timeout, airplane mode, 401, 403, 409, 429, 5xx, retry and restore without duplicate completion |

Record build SHA-256, model, OS, WebView, test time, expected versus actual result and redacted evidence per case. Remove identifiers, email, links, tokens and media from logs. No release signing or AAB is part of this run.
