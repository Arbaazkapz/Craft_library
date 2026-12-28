# Project Craft Library 0.3.3 · engineering preview

Packaged 28 December 2026. **Engineering Preview. Not production ready.** Public release remains blocked. No APK is included. GitHub builds it, see BUILD_APK.md.

## Status definitions

- **Implemented:** Code exists and local tests exercise its core logic.
- **Verified locally:** The named test was actually run in this environment.
- **Provider-validated:** A real provider account / sandbox was used and the relevant interaction succeeded.
- **Device-validated:** The exact flow was tested on an Android emulator or physical device.
- **Blocked:** The dependency, approval, SDK, account or credential is unavailable.

No interaction is classified as Provider-validated or Device-validated.

## Completed

| Area | Evidence and boundary |
|---|---|
| Source preservation | 0.3.0 checksum recorded and committed unchanged before editing. Same architecture and package versions. No migration added or edited in 0.3.1. |
| Backend tests | Verified locally on SQLite and PostgreSQL separately, each 46 tests and 1056 assertions. Pint and Composer validation passed. See docs/TESTS.md. |
| Customer-journey faults | Seventeen findings corrected in code. Eleven are proven by backend tests. The five that concern the app or its icon still need a build. See docs/DEFECT_REGISTER.md. |
| Account links | Implemented verified-only login, 30-day tokens, resend, expiry, reset, link rotation and session revocation. Registration returns 202 and no token. Final password is chosen in the emailed form. Existing unverified users must verify. |
| Offline integrity | Implemented SHA-256 rechecks, temporary file replacement, interrupted-write cleanup, account checks, guide availability and revocation handling after successful refresh. |
| Editorial safeguards | Implemented asset withdrawal with role check and audit trail. Affected versions are suppressed dynamically. Tests cover missing alt text, incomplete reviews, expiry and private access. All 39 entries remain unpublished. |
| PDF fixture | Verified locally with two renders at a fixed timestamp, a desktop page overview, image count, text markers and bounding boxes. Synthetic only. |
| Local recovery | PostgreSQL dump/restore and two-code-version read checks passed with synthetic progress and purchase rows. Local 32 MiB multipart and six-way read smoke checks passed. |

## Partial

| Area | Work completed | Remaining risk |
|---|---|---|
| App code | Version 0.3.3+6. Resilience fixes, new tests, syntax checked | The 0.3.0 app code passed its tests in the previous iteration. 0.3.2 passed the analyzer and tests on GitHub. The 0.3.3 edits have not been compiled. |
| Android build | GitHub workflow for a debug APK and an emulator start, linted | The workflow produced working APKs for 0.3.1 and 0.3.2. Memory, real accessibility and runtime behaviour remain unknown. |
| Test server | Hosting files, first accounts and startup rehearsed locally | Not deployed. The free plan loses its database after about 30 days. |
| Video | Restricted Watch navigation, CSP, external fallback, pause and resume handling | Real player, cookie, redirect, restriction and referring-origin behaviour remain untested. Third-party player errors may appear inside the iframe. |
| Play | Receipt ownership, acknowledgement reservation, confirmation retry, authenticated push checks and early void handling exercised with fakes | Store-side exactly-once behaviour, restart races, missed events and refunds need a real internal track. Reconciliation must be monitored. |
| Privacy | Two-token revocation, queue dispatch, synchronous erasure, anonymisation and array mail tested separately | SMTP, background delivery failure recovery, remote device cleanup, legal retention and backup expiry unverified. Local logout preserves account-scoped state. Offline copies cannot be recalled immediately. |
| Media | Picker lifecycle tested with fake HTTP. Real FFmpeg ran locally. Dedicated media queue and scanner requirement outside local/test. | No live OAuth, scanner service, restricted worker infrastructure or real object lifecycle. A broker failure after import commit may require manual requeue. |
| Operations | Request IDs, exception logging, service probes, queue, failed job and local storage thresholds | No alert delivery, hosted TLS, storage capacity service, load target, production restore or staging rollback proof. |
| Ads | Existing shared placement guard and NoAds retained. Disabled/protected cases tested with a probe. | No SDK, UMP, live flags or network trace. Activation excluded. |

## Blocked

1. Android SDK, authorised licence decisions, emulator, physical device and private HTTPS staging endpoint.
2. Approved public video examples, Meta app configuration, Google Photos test account, Play Console app and testers, Publisher credentials, authenticated Pub/Sub and real SMTP.
3. Three real beginner pilots. No licensed assets, physical builds or independent evidence were provided. No pilot was created.
4. Staging storage, scanner, isolation, backup and recovery evidence, legal policies, final branding, package and signing decisions.

Publishing, Play, Meta embeds and ads remain off. See docs/OWNER_ACTIONS.md for the order of work, docs/DEVICE_TEST_REPORT.md for Windows and Linux steps, docs/PROVIDER_VALIDATION.md for provider boundaries and docs/CONTENT_PILOTS.md for intake. Start development with README.md. No APK, AAB or screenshots were generated. Open work is ranked in docs/DEFECT_REGISTER.md and docs/RELEASE_READINESS.md.
