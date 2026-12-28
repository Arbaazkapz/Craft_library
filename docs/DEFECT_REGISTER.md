# Defect register · 0.3.3

P0 blocks release for security, data loss, payment or launch reasons. P1 breaks a core journey. P2 has a workaround. P3 is polish.

**Reproduced** means a test failed on the untouched 0.3.0 code. **By reading** means the fault was found in the source and has not been observed running. Backend tests are in `backend/tests/Feature/HardeningTest.php`. App tests are written but have not been run, because Flutter could not be installed in this environment.

## Corrected in 0.3.1

Items marked "not run" are corrected in code but not yet proven.

| ID | Sev | Finding and impact | Cause | Correction | Evidence |
|---|---|---|---|---|---|
| PCL-001 | P1 | After about 14 API requests in one minute the server refused to verify a purchase (429). A buyer who had just browsed or synced could pay Google and be told the guide could not be verified. Loading photos also used up the catalogue allowance. | Unnamed rate limits share one counter per visitor. A limit of 15 was compared with all traffic. | Every limit has its own name. Signed photos moved to a separate 600 per minute limit. | Reproduced. Three tests, one of which rejects any future unnamed limit. Pass on SQLite and PostgreSQL. |
| PCL-002 | P1 | If the phone's saved sign-in could not be read, the app showed "Cannot open local storage" on every launch and never opened. | One unguarded secure-storage read during startup. | The app continues as a guest. Local projects are kept. | By reading. App test written, not run. |
| PCL-003 | P1 | One saved project that had since been replaced stopped all later projects from syncing, and stopped purchase history from refreshing on that phone. Replacing a project is a normal editorial action. | Any 404 ended the whole sync, and purchases were refreshed only after a successful sync. | The affected project is kept as "On this device only". Other projects and purchases continue. | Server 404 confirmed by test. App test written, not run. |
| PCL-004 | P2 | Portrait phone photos appeared sideways in the app and in paid PDFs. | Re-encoding dropped the camera's orientation flag. | Orientation applied before encoding. Needs the PHP exif extension. | Reproduced. All eight orientations tested. |
| PCL-005 | P2 | Transparent diagrams were stored on a black background, hiding dark lines. | JPEG has no transparency. | Placed on white. | Reproduced and tested. |
| PCL-006 | P3 | A damaged image caused a server error instead of a message. | Decoder warning not handled. | Clear validation message. | Reproduced and tested. |
| PCL-007 | P1 | Multi-line instructions, such as crochet rounds, ran together as one paragraph in the paid PDF. | Line breaks were not converted for HTML, and browsers submit a different line ending. | Breaks preserved and line endings normalised when saved. | Reproduced, tested and viewed as rendered pages. Guides without line breaks are byte-identical to 0.3.0 output. |
| PCL-008 | P3 | A malformed studio filter caused a server error. | Array accepted as text. | Ignored unless text. | Reproduced and tested. |
| PCL-009 | P2 | Sign-in answered unknown emails in 0.11 s and real accounts in 0.31 s, revealing who has an account. | Password work was skipped for unknown emails. | Same work in both cases. | Measured over local HTTP before and after. Now about 0.30 s for both. Two samples each. |
| PCL-010 | P2 | On a new phone, saved projects that had left the catalogue disappeared without explanation. Each saved project also cost one extra request. | The app looked up every title separately. | The progress list includes the title. | Server tested. App side by reading. |
| PCL-011 | P3 | Photo addresses changed every second, so reopened screens downloaded them again. | Expiry computed per second. | Address is stable for 15 minutes. | Tested. |
| PCL-012 | P3 | Two simultaneous checks of one purchase could return a generic server error. | Lock timeout not handled. | Returns 503, which means retry. | Tested. |
| PCL-013 | P3 | Production responses did not tell browsers to stay on HTTPS. | Header missing. | Added for production HTTPS only. | Tested. |
| PCL-014 | P3 | Dependency files allowed PHP 8.3, but the locked packages need 8.4.1. | Loose requirement. | Requirement corrected. No package version changed. | Composer validation passes. |
| PCL-015 | P3 | A damaged PDF left a file open, and a page too large for memory could close the app. | Only ordinary exceptions were caught. | Both handled, with a Retry button. | By reading. App test covers Retry, not run. |
| PCL-016 | P3 | A finished tutorial could not be started again. | No control existed. | "Start over" appears after completion. | App test written, not run. |
| PCL-017 | P3 | The phone showed Flutter's own logo as the app icon. | Template artwork. | Original placeholder icon. | Artwork viewed. Not seen on a device. |

## Corrected in 0.3.3

| ID | Sev | Finding | Correction | Evidence |
|---|---|---|---|---|
| PCL-117 | P1 | One message covered every connection problem, which hid the missing server. | Ten causes with support codes. | App tests written, not run |
| PCL-118 | P2 | A database fault returned a general server error. | 503 with a clear code. | Tested, and rehearsed by stopping the database |
| PCL-119 | P2 | The app was empty whenever the library could not answer. | Saved catalogue, dated and limited to seven days. | App tests written, not run |
| PCL-120 | P2 | A connected test server looked empty, so success could not be recognised. | Labelled samples on test servers only. | Tested on both databases |

## Open

| ID | Sev | Finding and impact | Needed | Owner |
|---|---|---|---|---|
| PCL-101 | P1 | The app has been built and opens on one phone. Only launch, tabs and the offline state were seen. | Complete the device matrix with a server. | Owner and engineering |
| PCL-102 | P0 | No server exists at the app's address. Confirmed on 28 December 2026. See CONNECTIVITY_REPORT.md. | Owner creates it on Render. Real users need a paid server, backups and a domain. | Owner |
| PCL-116 | P2 | On the test server all visitors may be counted as one for rate limits, because the host's proxy layout is unconfirmed. | Check the address seen in staging and narrow the setting. | Engineering |
| PCL-103 | P0 | Google Play purchases have only been tested with simulated answers. | Play Console, internal track and test accounts. | Owner |
| PCL-104 | P1 | Staff sign in with a password alone. One stolen password could publish or withdraw content once publishing is on. | Second factor or restricted network access before launch. | Engineering, owner chooses method |
| PCL-105 | P1 | No limit on failed sign-ins per account. The limit is per IP address, so an attacker with many addresses is not slowed. | Per-account limit. It must not let strangers lock out a real user. | Engineering |
| PCL-106 | P1 | No tutorial exists. All 39 entries are titles only. | Three pilots with licence, physical build and second review. | Owner |
| PCL-107 | P2 | When a project is corrected, people part-way through the old version are not moved to or told about the new one. A safety correction would not reach downloaded copies. | Product decision, then a notice in the app. | Owner and engineering |
| PCL-108 | P2 | One reviewer can approve both the technical review and the physical test, and the owner role can do every review on a project they did not write. | Decide whether two different people are required. | Owner |
| PCL-109 | P2 | Only crochet, pipe-cleaner and bead categories exist, and staff cannot add a craft. Knitting and nail art are in the agreed scope. | Confirm the launch list and define each craft's required fields. | Owner |
| PCL-110 | P2 | Unverified sign-ups are never removed. | Approve a period, then schedule deletion. | Owner and engineering |
| PCL-111 | P2 | Verification and reset emails are sent during the request, so timing can still reveal whether an address is registered. | Queue the emails. | Engineering |
| PCL-112 | P2 | Guests behind one mobile carrier address share 100 catalogue requests per minute. | Measure on staging and adjust, or cache at the edge. | Engineering |
| PCL-113 | P2 | The package name `internal.studio.craft_library` is a placeholder and cannot change after the first Play upload. | Approve the permanent name. | Owner |
| PCL-114 | P3 | An interrupted project download can leave unused photos on the phone. Photo links on a screen left open for over an hour expire. Found by reading. | Clean up, and refresh links before download. | Engineering |
| PCL-115 | P3 | Unused starter files remain (`welcome.blade.php`, Vite configuration), and `composer run setup` calls a build that is not needed. | Remove in a separate change. | Engineering |
