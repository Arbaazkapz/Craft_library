# Technical audit · 0.3.1 · 27 December 2026

**Verdict: Engineering Preview. Not production ready. No-Go for release, Go for the first real APK build.**

## Baseline

- Archive `Project-Craft-Library-0.3.0.zip`, 381,476 bytes, SHA-256 `3069d24d47d4ad036c5c3f4022df9c88d8596f1ba2900843f5959c4e94aca901`.
- No Git history was supplied. The original was committed unchanged before any edit.
- No keys, signing files, service accounts or `.env` files were found by pattern search.
- The previous backend claim of 20 tests and 554 assertions was reproduced on both databases.

## Architecture

The Laravel and Flutter design is sound for this stage and was kept. One server application, PostgreSQL, private file storage, revisioned content and server-side purchase checks suit a curated library. Nothing found justifies a rewrite.

| Area | Assessment |
|---|---|
| Access control | Staff and learners are separated. Learner tokens expire, are re-checked on each request and are revoked on deletion or password change. |
| Catalogue visibility | Checked when read, so withdrawn or expired rights take effect at once. Publishing is off by default. |
| Purchases | Bound to account, package, product and quantity. Duplicates, early refunds and replays are handled in simulated tests. The rate-limit fault (PCL-001) sat outside this logic, which is why those tests missed it. |
| Media | Quarantine, scanner requirement outside development, size and duration limits, metadata removed. Worker isolation is an infrastructure task and is unproven. |
| External addresses | Google downloads are restricted to one Google host with redirects off. Provider pages in the app follow an allowlist. |
| Android project | Matches the official Flutter 3.50.4 template apart from identity and release signing. Targets API 36. |
| App size and structure | Four screens' logic sits in a few large files. Acceptable now. Split `main.dart` before adding features. |

## What the earlier review missed

The previous tests mostly checked one feature at a time. The most damaging faults appeared only when ordinary actions were combined: browse then buy, replace a project then sync, photograph on a phone then publish. Future tests should follow whole customer journeys.

The app has never been built for Android. Until that happens, everything said about the Android side is an expectation, not a result.

## Decisions

1. **Build on GitHub.** The owner has no Android toolchain, and this environment cannot download one. The workflow pins the exact Flutter commit and every third-party action by commit.
2. **Debug builds only.** They need no secrets. A release needs an approved package name and signing key.
3. **No database changes.** 0.3.0 and 0.3.1 can run against the same database. Local tests confirmed that each version reads what the other stored.
4. **New API field only.** The progress list gains `title`. Older apps ignore it.
5. **The exif extension is required, not optional.** Without it photos would silently be stored sideways.

## Security and privacy

Improved: account discovery through timing, image metadata such as location is confirmed absent from stored photos, HTTPS enforcement header, separate rate limits.

Main remaining risks before real users: staff sign-in without a second factor (PCL-104), no per-account sign-in limit (PCL-105), unproven worker isolation and malware scanning, no approved retention periods, and no real purchase or deletion test. The locked PHP packages could not be compared with the live vulnerability database here. The GitHub checks do this on every push.
