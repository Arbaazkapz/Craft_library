# Architecture and audit
On 26 December 2026 the workspace contained the brief alone, no Git history or app credentials. Java 21, Python 3.12, Node 24 and FFmpeg 7 were on PATH. PHP, Composer, PostgreSQL, Docker, Android and Flutter tools were absent. Local tools run from a disposable directory outside the repository.
 
1. Keep one Laravel monolith. Use a Laravel-native Blade studio for linear, role-restricted reviews with no second JS build. Filament is optional. Session authentication for staff and separate expiring bearer tokens for learners prevent API credentials from authorising staff actions.
2. Use PHP 8.4 with Laravel 13 (minimum 8.3), PostgreSQL 17 for constraints, JSONB and locks, Flutter stable 3.50.4 with bundled Dart 3.14.4. Resolve packages in lockfiles. Verify updates against https://laravel.com/docs/13.x/releases, https://www.postgresql.org/support/versioning/ and https://docs.flutter.dev/install/archive before upgrading.
3. Each save creates a new revision. Keep existing published work available during review. Gate visibility at read time for expired rights. Never seed editorial assertions. Keep media private and isolate PDF rights from free viewing.
4. Keep the development identifier internal. Release branding, target age and permanent Android package require owner clearance before store configuration.

## Iteration 02 · 26 December 2026

1. Start from the recovered 122-file preview archive. Retain the original architecture, seed list, Android identity and signing boundary. Use an additive migration. Catalogue visibility and publishing require explicit configuration even in the review workflow.
2. Use the Flutter-maintained webview_flutter 4.14.1 and video_player 2.14.1 with the existing stable SDK. Keep third-party content in official players with links to original sources. No downloader or paid gate. Video stays online.
3. The Android in_app_purchase plugin acknowledges through completePurchase. An unacknowledged transaction with a pending client callback takes a two-stage verification path. A server that sees an acknowledged transaction never asks for client acknowledgement. Ordinary server rechecks may acknowledge when client completion has not been requested.
4. The approved brief describes Google Sign-In IDs only if used. Email/password remains the learner method. OAuth for staff Photos access is a separate permission. There is no Google learner identity linking. Recovery and email verification remain gaps.
5. Keep rights clearance manual. The new required craft fields are editorial defaults and require owner validation, especially for introductory lessons. Scope text and review evidence do not establish legal rights by themselves. The earlier date of an asset expiry and a version expiry limits the version.

## Iteration 04 · 27 December 2026

1. GitHub Actions is the build route for test APKs. Flutter is checked out at the commit in mobile/.metadata and third-party actions are pinned by commit.
2. A rate limit must have a name. Tests enforce this because unnamed limits silently share one counter.
3. Progress the server cannot store stays on the phone and is retried. It is never discarded.
4. The PHP exif extension is a hard requirement so that a missing extension fails at installation and not in a customer's PDF.
