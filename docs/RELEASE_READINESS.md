# Release readiness · 0.3.3

| Criterion | Status | Basis |
|---|---|---|
| Original preserved, changes reviewable | Pass | Baseline checksum recorded, no migration edited |
| Backend tests, SQLite and PostgreSQL | Pass | 46 tests, 1056 assertions on each, run locally |
| Database compatibility with 0.3.0 | Pass | Local two-version drill |
| API document matches routes | Pass | Automated test |
| Publishing, payments, embeds and ads off by default | Pass | Automated test and live server response |
| No secrets in the archive | Pass | Pattern search, not a full audit |
| Upload, transcode and cleanup | Partial | Local 32 MB run. No malware scanner or isolated worker |
| Paid PDF | Partial | Generated and viewed on a desktop. Not opened on Android |
| App code | Partial | Syntax checked. Analyzer and tests not run |
| Android APK | Partial | 0.3.2 built on GitHub and started on an emulator. 0.3.3 not built yet |
| Physical phone | Partial | Launch, tabs and offline state seen on one phone |
| Accessibility on a device | Blocked | Needs a connected build |
| Test server | Partial | Rehearsed locally, including a database outage. Not deployed |
| Production server, mail, backups | Blocked | Owner approval and accounts |
| Google Play purchases | Blocked | Owner's Play Console |
| YouTube, Instagram, Google Photos | Blocked | Owner accounts and approved examples |
| Three pilot tutorials | Blocked | No content or licences supplied |
| Staff second factor | Fail | PCL-104 |
| Per-account sign-in limit | Fail | PCL-105 |
| Privacy policy, terms, retention periods | Blocked | Owner and legal adviser |
| Brand, permanent package name, signing key | Blocked | Owner |

**Recommendation: No-Go for public release.**
