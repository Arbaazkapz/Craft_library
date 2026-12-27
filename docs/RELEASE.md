# Deployment and release gates

## Configuration

Use separate databases, buckets, application keys, origins and provider projects for local, test, staging and production. Keep production secrets out of builds, source, logs and support tickets. The checked-in backend/.env.example is for development.

| Setting | Purpose |
|---|---|
| APP_NAME, APP_URL, APP_ENV, APP_DEBUG | Development name, canonical origin, environment and diagnostic mode. Use HTTPS, production and false on release. |
| APP_KEY, APP_PREVIOUS_KEYS | Encryption, signatures and account binding. Retain keys securely. Design a migration for Play account IDs before any rotation. |
| DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD, DB_SSLMODE | PostgreSQL connection. Restrict grants and require verified TLS in hosted environments. |
| CACHE_STORE, QUEUE_CONNECTION, REDIS_HOST, REDIS_PORT, REDIS_PASSWORD, REDIS_CLIENT | Use database locally. Use shared redis with predis, private networking, authentication and TLS in staging and production. |
| DB_QUEUE_RETRY_AFTER, REDIS_QUEUE_RETRY_AFTER | Keep above worker timeout. Template uses 960 seconds. |
| SESSION_DRIVER, SESSION_ENCRYPT, SESSION_SECURE_COOKIE, SESSION_LIFETIME | Database staff sessions, encryption, HTTPS-only cookies and lifetime in minutes. Set both protection flags true in production. |
| LOG_CHANNEL, LOG_LEVEL | Restricted operational logging. Redact bearer tokens, receipt data, signed URLs, OAuth codes and user content at every layer. |
| FILESYSTEM_DISK, AWS_*, PHOTOS_* | See OPERATIONS.md. Never expose an entire disk via a public link. |
| PLAY_ENABLED, PLAY_PACKAGE, PLAY_CREDENTIALS | Default false. Application ID and absolute protected service-account JSON path outside web root. |
| PUBSUB_AUDIENCE, PUBSUB_EMAIL, PUBSUB_SUBSCRIPTION | Exact push audience, allowed service-account email and full subscription resource name. |
| API, BRAND, TAGLINE, PRIVACY, TERMS, SUPPORT, WEBSITE, PLAY | Flutter compile-time values. API includes /api/v1. Legal and support links require HTTPS. PLAY defaults false. |

## Billing and sandbox

1. Clear the permanent package, create the Play Console app and configure Play App Signing. Create a one-time non-consumable product for each unique approved guide version. Disable multi-quantity. Set prices and markets, activate products and register licence testers. Never reuse an old revision's SKU.
2. Enable Android Publisher API for the service account, grant app-scoped order access needed for verification and acknowledgement, mount its key and set PLAY_PACKAGE to the exact application ID. Set PLAY_ENABLED=true in isolated staging and compile with PLAY=true. Test transactions are blocked in production.
3. Configure real-time developer notifications for one-time and voided purchases. Grant Play publish access to the topic. Use authenticated Pub/Sub push to /api/v1/play/notifications with matching service-account email, token audience and subscription resource. Validate signed push, replay, wrong audience and invalid issuer. Verified voids block the receipt digest immediately. Known one-time notifications recheck Google. Message IDs are deduplicated. Unmatched tokens need the signed-in user to restore. Run php artisan play:reconcile hourly via the scheduler. Alert on errors and unknown states. No subscription billing or alternative checkout.
4. Install a signed build from the internal track as a tester. Register in the app. Confirm the displayed store price, pending payment, cancellation, successful server acknowledgement, duplicate receipt, wrong account denial, signed file expiry and offline reading. Reinstall, sign in to the same app and Play accounts and restore. Refund and revoke, then verify removal after sync. Repeat with network loss and server retries. Inspect audit evidence without copying tokens. Never use production charges to test.
5. Treat chargebacks, voided purchase history, partial refunds, stale receipts, offline access expiry and interrupted callbacks as unverified until end-to-end tests pass. Purchases are stored with encrypted tokens. Offline files remain on a disconnected device until a successful refresh. A missing network response must never grant new access.

Official references

- https://developer.android.com/google/play/billing/integrate
- https://developers.google.com/android-publisher/api-ref/rest/v3/purchases.productsv2/getproductpurchasev2
- https://developer.android.com/google/play/billing/rtdn-reference
- https://cloud.google.com/pubsub/docs/authenticate-push-subscriptions

## Staging and production

Provision restricted PHP-FPM workers behind TLS, document root backend/public only. Configure trusted hosts, proxy forwarding and HTTPS origin for signed links. Run dedicated isolated media workers. Keep the worker timeout below queue visibility. Add central metrics, request IDs, database and bucket alerts, upload quotas and queue depth alarms. Set up a cron entry to run php artisan schedule:run every minute. For a fresh release directory with securely injected environment and persistent private storage run the following from backend after taking a backup.

```bash
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer audit --locked --no-dev
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

Never run development seeders automatically on production. Check /up and /api/v1/categories, staff sign-in and public visibility before routing traffic. Keep the previous code and storage configuration. Use backward-compatible migrations. On failure, pause imports, publishing and billing, drain writes, roll traffic back to the prior release, reset workers and caches and verify existing receipts. Restore to a new database only after assessing intervening transactions. Replay billing events and reconcile with Google before resuming sales.

## Backup and recovery

Use encrypted point-in-time database backups plus independent object versioning. Back up signing and encryption keys separately with restricted recovery access. Test restoration to an empty, isolated target and use protected PostgreSQL service definitions. Example commands assume configured source and recovery services. Do not restore over live data.

```bash
umask 077
pg_dump --dbname=service=craft_source --format=custom --file=craft.dump
sha256sum craft.dump > craft.dump.sha256
sha256sum -c craft.dump.sha256
pg_restore --list craft.dump
pg_restore --exit-on-error --no-owner --dbname=service=craft_recovery craft.dump
psql service=craft_recovery -c 'select state,count(*) from versions group by state'
```

Match revision counts, step ordering, purchase digests, audit history, private media and PDF hashes. Restore matching bucket versions, decrypt a known staging record, verify database permissions and check signed access. Keep outbound providers disconnected during rehearsals. Record elapsed time, data loss window, discrepancies and owner sign-off.

## Signed Android release

Replace internal.studio.craft_library consistently in Gradle, activity package and source directory. Replace the development launcher resources and strings.xml, update brand values, version and build number. Set UPLOAD_STORE to an absolute keystore path plus UPLOAD_ALIAS, UPLOAD_STORE_PASSWORD and UPLOAD_KEY_PASSWORD in protected CI. Never sign a release with debug keys. Replace the variables below with reviewed release values. Keep PLAY false until verification has passed.

```bash
cd mobile
flutter pub get --enforce-lockfile
dart analyze
flutter test
flutter build appbundle --release --dart-define=API="$API" --dart-define=BRAND="$BRAND" --dart-define=PRIVACY="$PRIVACY" --dart-define=TERMS="$TERMS" --dart-define=SUPPORT="$SUPPORT" --dart-define=WEBSITE="$WEBSITE" --dart-define=PLAY=false
jarsigner -verify build/app/outputs/bundle/release/app-release.aab
```

Verify current target API, 16 KB page support, permissions and Billing Library eligibility in Play Console. Test real devices at minimum and current API levels, low memory, text scaling, TalkBack, rotation, poor networks, interrupted downloads and multiple accounts. Prepare original storefront icon, feature graphic, screenshots of cleared tutorials, short and full description, contact, privacy and external deletion URL, content rating, target audience, Data safety, ads declaration and app access instructions. No final age declaration or public name is chosen.

- https://docs.flutter.dev/deployment/android
- https://developer.android.com/google/play/requirements/target-sdk

## Privacy and policy draft outline

Before collecting production data the owner and counsel must supply the operator identity, contact and applicable jurisdictions, purposes and lawful grounds for account, progress, purchase, support, log and optional analytics data, storage locations, processors, retention, export and erasure deadlines, international transfers, complaints and age review. A deletion request disables access and revokes tokens. The encrypted queue job removes or pseudonymises the learner. An operator must investigate failures, reconcile retention and confirm delivery. Provide a public request path. Terms must cover personal guide use, attribution, licence restrictions, safety, offline limits, updates, refunds, discontinuation and statutory rights. These notes are internal and must not be posted as final policies.

No advertising SDK is included. Before any future activation, reassess age and regional eligibility, policy disclosures and consent. Configure UMP messages, update consent status at launch, provide privacy options, require permission to request ads, and use test IDs on test devices. Keep ads out of tutorial, safety and purchase flows. Require separate product approval before changing the disabled default.

## Iteration 03 · stop before signing

No signing was authorised. Keep the signed release instructions above for a later owner-approved release. No public DNS name, Play product, provider access or legal text was supplied.

### Android owner setup

Install the SDK command-line tools under the chosen Android SDK directory. With an authorised developer, review the licence prompts individually. Use the path shown in Android Studio SDK Manager. See DEVICE_TEST_REPORT.md for PowerShell and Linux steps. Android Studio on Windows typically uses the Android/Sdk folder under LOCALAPPDATA and the .bat command-line wrappers.

```bash
read -r -p "Installed SDK directory " ANDROID_HOME
export ANDROID_HOME
export PATH="$ANDROID_HOME/cmdline-tools/latest/bin:$ANDROID_HOME/platform-tools:$ANDROID_HOME/emulator:$PATH"
# The authorised developer reviews the licence terms interactively in SDK Manager first.
sdkmanager "platform-tools" "platforms;android-36" "build-tools;36.0.0" "ndk;28.2.13676358"
flutter config --android-sdk "$ANDROID_HOME"
cd mobile
flutter doctor -v
flutter pub get --enforce-lockfile
dart analyze
flutter test
flutter build apk --debug --dart-define=API=http://10.0.2.2:8000/api/v1
flutter devices
adb devices -l
```

For an x86-64 developer machine with virtualisation, install the emulator and an authorised system image. For other hosts choose an image matching the host architecture.

```bash
sdkmanager "emulator" "system-images;android-36;google_apis;x86_64"
avdmanager create avd -n CraftQA -k "system-images;android-36;google_apis;x86_64"
emulator -avd CraftQA
```

In another terminal run flutter run -d DEVICE_ID using the emulator ID. For a physical USB device, enable debugging and approve the host. Run adb -s DEVICE_ID reverse tcp:8000 tcp:8000, then flutter run -d DEVICE_ID --dart-define=API=http://127.0.0.1:8000/api/v1. Use isolated staging data with permission. Confirm navigation, account switching, session expiry, offline progress, interrupted downloads, storage exhaustion, resume and screen rotation, device text scaling and TalkBack, PDF paging, native and provider playback and error recovery. Record versions and pass/fail outcomes without identifiers. The debug build uses Flutter-managed Gradle 9.5.0 and Android plugin 9.3.1. Confirm current Play requirements separately before any release.

### Blocking checklist

- [ ] Configure real TLS, private media, isolated workers, scanner and transactional mail. Check erasure on a disposable account including completion notice, transaction policy, other-device handling and backup expiry. Only then register the real HTTPS /delete-account URL in Play Console. Review account verification and recovery before authentication release.
- [ ] Keep public catalogue visibility off until owner approval. Check all actual authored content, creator permissions, licences, safety and physical evidence. Replace development identity, conduct legal review and supply both policies.
- [ ] Confirm YouTube embeds and fallback on device, Meta token and feature eligibility, and staff Photos success, disconnect, expiry and cancellation using a dedicated credentialed account. Keep Meta off pending approval.
- [ ] Keep billing off. With separate authorisation run the sandbox steps above. Test the first verification returning requires_completion, acknowledgement by the client and second verification returning active. If Play has already acknowledged, skip client completion. Disconnect before and after acknowledgement and restore. Check wrong user, SKU, pending, duplicate, failure, cancellation, refund, revocation and reconciliation. Verify authenticated push using a genuine signed Pub/Sub test, expired and wrong-audience tokens, wrong subscription, out-of-order events and duplicate deliveries. Check the old PDF URL fails after revocation. Record redacted evidence.
- [ ] Perform real bucket and database recovery, queue crash recovery, concurrency and large-media tests, accessibility and security review, policy and signing review. No production switch changes in this iteration.
- [ ] Keep ADS_ENABLED false. Only Home, Explore and Category can be eligible. The default service always returns no widget. GET /api/v1/placements exposes the fail-closed master and individual flags. The owner kill switch is audited. The app currently has no adapter, remote refresh or UMP SDK. Before a future approved build, add separate environment configuration, official test IDs only in development and staging, and verified production IDs only in production. Fetch fresh remote flags, fail closed on expiry, refresh UMP consent on launch, show required forms, expose privacy options and require canRequestAds before loading. Recheck on every request and dispose on consent withdrawal or kill switch. Never reserve empty layout space. Validate prohibited screens and network silence after every SDK change.

## 0.3.0 upgrade and rollback drill

Back up data, private object versions and encryption keys before upgrade. Use new release directories. Apply the additive migration, rebuild caches and restart both default and media consumers. Require successful health, permissions, account, queue and signed-link checks before shifting traffic.

If a gate fails, enter maintenance, stop writes and worker intake, retain incoming notification retries and record the last committed serial and order event. Switch the release pointer to the previous immutable checkout with the same secrets, database and storage. Leave the expanded schema intact. Keep auth, downloads, notifications, sales and publication isolated at ingress because 0.2.0 cannot enforce withdrawal, verification or void tombstones. Clear stale config and route caches and restart only compatible workers. Compare purchases, progress serials, withdrawal and erasure state and object hashes against the captured state. Deploy the corrected forward version, reconcile store events and retest before reopening. Never restore an older snapshot over new writes.

The local drill in scripts/rollback_drill.sh checks old-code reads before and after the additive migration and after simulated new writes, then restores to a separate database. It does not switch production traffic or prove compatibility with historical client sessions. See TESTS.md for evidence.
