# 0.3.3 · 28 December 2026

| Check | Result |
|---|---|
| Backend, SQLite and PostgreSQL 16 | 46 tests, 1056 assertions, passed on each |
| Hosted setup rehearsed with Apache and PostgreSQL | Passed. Route results are in CONNECTIVITY_REPORT.md |
| Upgrade of the 0.3.2 rehearsal database | Passed. 2 accounts and 39 drafts kept, 3 samples added |
| Database stopped and restarted while serving | Passed. 503 without details, then recovered by itself |
| 0.3.2 reading the upgraded database | Passed |
| New app code | **Not compiled or run here.** Syntax checked. Eight tests added |
| Render deployment, Docker image build | **Not run.** No Render account access and no image registry here |

**From GitHub, for 0.3.2, commit 3be580c.** Build Android APK run 4: APK built, 166 MB, SHA-256 `9e011e579a03012d0c804fa7ca5d7d594f9a46a62b76081f40edd2bd9129d22a`, and started on an Android 14 emulator. Checks run 2: app analyzer and tests passed with one formatting warning. The backend job failed because the repository still has the older `checks.yml`, which needs hidden files that the web upload left out. The job log could not be read without signing in.

---

# 0.3.2 · 27 December 2026

| Check | Result |
|---|---|
| Backend, SQLite and PostgreSQL 16 | 39 tests, 851 assertions, passed on each |
| Server rehearsal | Passed. The upload without hidden files was started by `docker/start.sh` on Apache with PHP 8.4 and PostgreSQL, with a simulated HTTPS proxy |
| Rehearsal, as the phone | Three crafts returned, 0 published projects, tester sign-in, account data and progress list, all correct |
| Rehearsal, as staff | Sign-in, studio with 39 drafts, saving a creator. A request without its security token was refused |
| Restart | Accounts and data kept, no duplicates |
| Database offline at start | Retried without crashing |
| Memory | About 223 MB in total, of 512 MB available |
| Hosting on Render, Docker image build | **Not run.** Neither is reachable here. GitHub's Checks now builds the image |
| New app code | **Not compiled here.** Syntax checked. Tests added, not run |

The 0.3.1 app code compiled on GitHub, which is proven by the owner's phone screenshots.

---

# Iteration 04 · 0.3.1 · local evidence

Run on 27 December 2026 on Ubuntu 24.04 x86-64. PHP 8.4.29 built from the official source tag, Composer 2.8.12, PostgreSQL 16.16, FFmpeg installed. All 134 locked packages were installed at their locked commits from GitHub because Packagist is not reachable here.

| Check | 0.3.0 as supplied | 0.3.1 |
|---|---|---|
| Backend, SQLite in memory | 20 tests, 554 assertions, passed | 36 tests, 829 assertions, passed |
| Backend, PostgreSQL 16 | 20 tests, 554 assertions, passed | 36 tests, 829 assertions, passed |
| First seven regression tests on 0.3.0 | 7 failed, as expected | Passed |
| Pint style, Composer validation, PHP syntax | Passed | Passed |
| Old and new code on one database, then restore | n/a | Passed |
| 32 MB upload, transcode, poster, cleanup | n/a | Passed |
| Live server: health, catalogue, sign-in page | n/a | All returned 200 |
| Sign-in time, unknown email versus real | 0.11 s versus 0.31 s | 0.30 s versus 0.30 s |
| Workflow lint, shell lint, YAML | n/a | No real problems. The linter does not know the runner name or repository variables. |
| Dart and Kotlin syntax | n/a | All files parse |

~~~text
{"tool":"phpunit","result":"passed","tests":36,"passed":36,"assertions":829,"duration_ms":5397}
{"tool":"phpunit","result":"passed","tests":36,"passed":36,"assertions":829,"duration_ms":10949}
{"tool":"pint","result":"passed"}
32 MiB multipart, media worker, MP4, poster and quarantine cleanup passed
Restored rows match. Disposable databases retained on test cluster.
~~~

## Not run

- **Flutter analyzer, formatter, tests and Android build.** The hosts for the Dart SDK, Android SDK, Gradle and pub.dev are blocked here. Parsing a file proves that its grammar is valid, not that it compiles. Four app tests were added or extended and none has been executed.
- **The GitHub workflows.** The APK inspection script was tested against sample tool output only. The emulator script was linted only.
- **Composer vulnerability check.** Packagist is blocked. It runs in GitHub.
- **PostgreSQL 17**, the documented version. The GitHub checks use it.
- **Purchases, mail, Google Photos, YouTube and Instagram** were simulated or not exercised. Nothing was provider-validated.

The PDF fixtures in `docs/fixtures` have a different checksum when regenerated here, for both 0.3.0 and 0.3.1. The two versions match each other, so the difference comes from the environment. Never regenerate a sold guide and expect the same checksum.

---

# Iteration 03 · local evidence

Run on 26 December 2026, packaged 27 December. All results below concern isolated development data. The build attempt failed. No Android, provider, staging or production success is inferred.

| Check | Restored 0.2.0 rerun | 0.3.0 final |
|---|---|---|
| SQLite in memory | 15 tests, 465 assertions | 20 tests, 554 assertions |
| PostgreSQL disposable craft_test | 15 tests, 465 assertions | 20 tests, 554 assertions |
| Flutter test executions | 16 passed | 19 passed |
| Android debug | Missing SDK | Missing SDK, exit 1 |

Versions recorded on Debian 13 x86-64 were PHP 8.4.27, Composer 2.11.4, Laravel 13.49.0, PHPUnit 12.5.51, PostgreSQL 17.12, FFmpeg 7.1.6, OpenJDK 21.0.13.1, Flutter stable 3.50.4 fd84ba6db8 and Dart 3.14.4. The tools were provisioned outside the source tree. The initial Flutter tools cache needed an offline dependency repair. The successful run used a separate clean SDK extraction, cached packages and lockfile checks. Doctor reported missing Android tooling, desktop tooling problems, a proxy interface check crash and TLS failures during network checks.

## Backend and dependencies

Use fresh disposable databases only. PHPUnit recreates the schema. Use README setup with an isolated database role and no database URL overriding test settings. The example uses Bash and the same local database names. The fixture output directory is temporary.

~~~bash
cd backend
composer install -n
composer validate --no-check-publish
composer audit --locked
vendor/bin/pint --test app bootstrap/app.php tests config routes database
php artisan route:list --path=api --json
php artisan route:cache
php artisan route:clear
fixture_dir=$(mktemp -d)
FIXTURE_OUTPUT="$fixture_dir" vendor/bin/phpunit
php artisan migrate --seed
php artisan db:seed
psql -h 127.0.0.1 craft -c 'select state,count(*) from versions group by 1'
DB_CONNECTION=pgsql DB_DATABASE=craft_test vendor/bin/phpunit
cd ..
python scripts/pub_advisories.py
~~~

Selected raw output, SQLite first and PostgreSQL second

~~~text
./composer.json is valid
No security vulnerability advisories found.
{"tool":"pint","result":"passed"}
{"tool":"phpunit","result":"passed","tests":20,"passed":20,"assertions":554,"duration_ms":10373}
 needs_content |    39
{"tool":"phpunit","result":"passed","tests":20,"passed":20,"assertions":554,"duration_ms":19491}
105/105 feeds read. Review all printed ranges manually.
~~~

All 19 documented method/path combinations matched the Artisan API inventory after removing the /api/v1 prefix and implicit HEAD. Route caching succeeded. The pub.dev review used Python with PyYAML and curl. The only returned advisory was GHSA-4rgh-jx4f-qfcq for http before 0.13.3. The locked version is 1.6.0. These checks exclude native Gradle dependencies, OS libraries and unpublished issues. The baseline locks were unchanged.

## Flutter and Android

~~~bash
cd mobile
export CI=true BOT=true FLUTTER_SUPPRESS_ANALYTICS=true
java -version
command -v adb sdkmanager
printenv ANDROID_HOME ANDROID_SDK_ROOT
flutter --no-version-check doctor -v
flutter --no-version-check pub get --enforce-lockfile --offline
dart format --output=none --set-exit-if-changed lib test
dart analyze
flutter --no-version-check test --no-pub
flutter --no-version-check build apk --debug --no-pub --dart-define=API=http://10.0.2.2:8000/api/v1
~~~

~~~text
openjdk version "21.0.13.1" 2026-11-17
[✗] Android toolchain - develop for Android devices [26ms]
    ✗ Unable to locate Android SDK.
Got dependencies!
Formatted 9 files (0 changed) in 0.13 seconds.
Analyzing mobile...
No issues found!
00:02 +19: All tests passed!
[!] No Android SDK found. Try setting the ANDROID_HOME environment variable.
~~~

Neither executable nor SDK variable was present. adb version and sdkmanager --list could not run. The diagnostic endpoint is the emulator host loopback alias. A real staging endpoint was unavailable. No APK or AAB exists. See DEVICE_TEST_REPORT.md.

## Coverage and corrections

- Real SQLite, PostgreSQL, Laravel HTTP tests, browser form rendering, hashed password checks, link rotation, expiry, single use, password reset, two-token revocation and blocked pending erasure. Mail used the array transport. Queue dispatch was faked for the pending-state case. Synchronous jobs exercised erasure and pseudonymisation separately.
- Tests include editorial roles, invalid quantities and incomplete content gates in code, explicit missing alt rejection, approval, schedule, expiry, withdrawal, membership, signed URL expiry and revocation. Editorial evidence and purchases are synthetic. No actual project or SKU was published.
- Fake HTTP and mocked identity verification cover malformed or mismatched identities, package, SKU, early void, duplicate push, pending and acknowledgement. Flutter tests use synthetic purchase events, including lost confirmation. These cannot establish real JWT verification or store completion counts.
- Real host SQLite FFI and temporary files exercise owner separation, offline reopen, altered PDF/image bytes, receipt conflicts, withdrawal, missing purchases and part cleanup. Flutter widget rotation and text scaling are simulated. No Android PdfRenderer or native video test ran.
- Intermediate failures identified a variable PDF modification date, middleware bootstrap configuration timing, test rate-limit overlap and cached fixture assumptions. Corrections preceded the final green runs. The original test-only placeholder bearer was replaced with a real local Sanctum token.

## PDF inspection

~~~bash
pdfinfo "$fixture_dir/long.pdf"
sha256sum "$fixture_dir/long.pdf"
pdftotext -bbox "$fixture_dir/long.pdf" "$fixture_dir/long.html"
pdfimages -list "$fixture_dir/long.pdf"
pdftoppm -scale-to 158 -png "$fixture_dir/long.pdf" "$fixture_dir/check"
montage "$fixture_dir"/check*.png -tile 6x -geometry +1+1 "$fixture_dir/thumb.jpg"
~~~

The included docs/fixtures/long.pdf is synthetic version ID 43, revision 1, timestamp 2026-12-26 08:00:00 UTC. SHA-256 is 2d3a8fc5f3576abd3e4a6fbae8fa041e5c5bd6a40ebfd46a8e07f6a6c3e32c2b. The test compared repeated renders and stored digest in one environment. Reproducibility across rendering stacks is unproven.

~~~text
Pages:           15
Page size:       595.28 x 841.89 pts (A4)
File size:       45391 bytes
MAT 32
START 18
END 18
Layout check · 12½ × 3.75 mm ± 0.2 mm
Safety · SAFETY CHECK · Synthetic document only. Do not use as a tutorial.
~~~

All expected numbered material and instruction markers were present. Nineteen image placements, attribution, revision and end marker were found. Maximum word x/y extents were 546.424 and 816.32 pt. The page overview showed scaled diagrams and table continuation without obvious page-edge clipping. Text splits across pages. This was a desktop overview and extraction check, not a glyph-by-glyph proof or Android inspection.

## Local restore, compatibility and transport

The cluster was private to the test shell. Use an empty test cluster with CREATEDB permission and a prepared 0.2.0 backend containing its locked Composer dependencies. Set OLD_BACKEND to the absolute directory. Both backends must be free of cached production configuration. Run from the source root.

~~~bash
dump=$(mktemp)
pg_dump -h 127.0.0.1 -Fc -f "$dump" craft
target=restore_$$
createdb -h 127.0.0.1 "$target"
pg_restore --exit-on-error -h 127.0.0.1 -d "$target" "$dump"
for table in projects versions categories subcategories; do
  diff <(psql -h 127.0.0.1 craft -Atc "select * from $table order by id") <(psql -h 127.0.0.1 "$target" -Atc "select * from $table order by id")
done
bash scripts/rollback_drill.sh
bash scripts/upload_smoke.sh
cd backend
php artisan studio:monitor
PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8100 -t public public/index.php > /dev/null 2>&1 &
server=$!
sleep 2
seq 24 | xargs -P 6 -I@ curl -sS -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8100/api/v1/projects | sort | uniq -c
kill "$server"
~~~

~~~text
Four restored tables match
Both versions read matching purchase and progress rows before and after writes: 862a9631f2d3f92ea2b0918ccd4a370541a33562dd5d2c40d5ab4e8086da10f1
Restored rows match. Disposable databases retained on test cluster.
{"queued":0,"failed":0,"free_mb":1357}
     24 200
32 MiB multipart, media worker, MP4, poster and quarantine cleanup passed
~~~

The rollback drill switches code paths on an expanded schema, changes synthetic progress and receipt state and compares hashes before and after a separate restore. The multipart drill used a padded short FFmpeg clip, loopback HTTP with staff login, an isolated SQLite database and a real queue consumer. No antivirus ran locally. The concurrent test is 24 empty-catalogue reads with up to six clients, not a throughput benchmark. No staging test, live object comparison, backup expiry or production rollback ran. The previously reported 0.2.0 Moto exercise was not rerun.
