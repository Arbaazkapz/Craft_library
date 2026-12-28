# Changes from 0.3.2 to 0.3.3

Reasons and evidence are in CONNECTIVITY_REPORT.md.

**Server**
- New `GET /api/v1/health/live` and `GET /api/v1/health/ready`. The older `/api/v1/health` still works.
- A database fault returns 503 with the code `database_unavailable`. Other faults still return 500 without details.
- Three labelled sample projects for test servers. They need `SAMPLE_PROJECTS=true`, are never visible in production, and do not switch on publishing.
- One additive migration, `projects.sample`. The project list and detail gain the field `sample`.

**App 0.3.3+6**
- Separate message and support code for each connection problem. The server address is no longer shown.
- Growing pauses between repeated reads. Saved catalogue for offline use.
- Settings per environment in `mobile/config`. `mobile/server.txt` is no longer used and can be deleted.

**Build**
- The build says whether the server is missing, not ready or ready.
- Checks start the server image and look for the sample projects.

# Changes from 0.3.1 to 0.3.2

The phone test showed that the app had no server to talk to. The default address existed only inside an emulator.

- **Hosted test server.** `render.yaml`, `Dockerfile` and `docker/` start the server, database, queue and scheduler on Render's free plan. All launch switches stay off.
- **One place for the address.** `mobile/server.txt` is compiled into the app unless a build supplies another address. The build warns when that server does not answer.
- **Waking up.** The app waits up to two minutes for a sleeping server and says so. Having no internet is still reported at once.
- **First accounts.** `studio:prepare` creates one owner and one tester from hosting settings. It never changes an existing account and never logs a password.
- **No silent data loss.** A server without permanent storage refuses uploads.
- **Browser uploads.** The server and checks now work without the hidden files that GitHub's web upload leaves out.
- App 0.3.2+5: clearer message when account emails are unavailable, and spacing above the sign-in button.

No migration and no package change. A server's own `TRUSTED_PROXY_IPS` may now contain `REMOTE_ADDR`, which trusts whichever machine connects. Use it only where nothing but the host's proxy can reach the server.

# Changes from 0.3.0 to 0.3.1

Reasons and evidence for each item are in DEFECT_REGISTER.md.

## Upgrade impact

- Install the PHP exif extension before deploying. PHP 8.4.1 or newer is required, as the locked packages already demanded.
- No migration, no changed package version and no changed setting. Three settings that already existed are now shown in `.env.example`.
- Photos uploaded before 0.3.1 are not corrected. Upload sideways or black-background images again.
- PDFs already generated are not changed. A guide with multi-line steps needs a new revision to gain its line breaks.

## Server

- Each rate limit has its own counter. Signed photos have a separate limit.
- Photos are stored upright, on white, and damaged files are rejected with a message.
- Line breaks survive in PDFs. Line endings are normalised when a draft is saved.
- Sign-in and web deletion do the same work for unknown emails.
- The progress list includes titles. Photo links stay the same for 15 minutes.
- A busy purchase lock returns 503. Production HTTPS responses set transport security.

## Android app 0.3.1+4

- Opens as a guest when the saved sign-in cannot be read.
- One unavailable project no longer stops sync or purchase refresh.
- PDF reader handles damaged files and low memory and offers Retry.
- Start over after finishing a tutorial. Test builds show the server address on connection errors.
- Original placeholder icon replaces the Flutter logo.

## Build and checks

- `main.yml` builds a debug APK, reports its identity and checksum, then starts it on an emulator.
- `checks.yml` runs backend tests on both databases, the vulnerability check, and the app analyzer and tests.
- New helper scripts for the server address, APK inspection and emulator start. BUILD_APK.md explains the owner's steps.

# Changes from 0.2.0 to 0.3.0

The starting archive Project-Craft-Library-0.2.0.zip had SHA-256
a96b954cc8140d14d9987d805d965a1262746109115a98214f404d4a4ecf9304.
It supplied no Git history. Local baseline 9a92a8698913debe8c05dd40950b1d117a235b09 is preserved on baseline-0.2.0. Work proceeded on iteration-03.

## Upgrade impact

- Flutter build 0.3.0+3, same internal package. Neither dependency lock changed.
- Add migration 2026_12_26_120000_iteration_three for hashed learner links, voided receipt digests, Picker session digests and media.withdrawn_at. No migration was replaced. Run migrate before serving either new API or workers. Do not reverse this migration to roll back code.
- Registration now returns 202. Upgrade client and server together. Configure SMTP and HTTPS, then verify existing learner addresses. No automatic verification or social sign-in.
- Run separate default and media queue consumers. The monitor checks their combined depth. Add trusted proxy IPs only at known ingress points. Added example environment variables for the Graph version and capacity thresholds.
- OpenAPI now describes the four auth modes, confirmation responses, guide availability, signed URL lifetime, receipt completion and notification handling.

## Application changes

- Learner signup, verification and reset use random single-use hashed secrets, browser fragment delivery, explicit CSRF-protected confirmation and a new password. Resend replaces the old link. Reset revokes all tokens. Deletion clears outstanding links. Middleware rechecks learner and token status. Library and preference writes check deletion under lock. Flutter exposes resend and reset and handles expired sessions.
- Watch pins the application path and exact media pair, limits provider origins, routes permitted external navigation out of the WebView, recreates failed views on resume and times out stalled loads. Server watch HTML has a frame/script policy, minimum player size and safe attribution links. Meta now needs an explicitly pinned version and opt-in.
- Receipts in client completion are persisted without access. A short reservation reduces duplicate acknowledgement. Flutter remembers completed tokens within a session and checks the returned product ID and account. Authenticated early voids block later reuse. Package, SKU and quantity checks tightened. Reconciliation includes completing rows.
- Staff rights withdrawal is audited. Listing, detail, watch, signed asset access, guide availability, issue and redemption account for withdrawal and expiry. Creator credit and asset alt text are checked at review. Financial history is retained separately from current file availability.
- Offline guides are checked against active history and the expected digest on reopen. Duplicate receipts are considered together. Damaged images leave written text usable. Writes use temporary files and rename, with stale part cleanup. Reader controls wrap. PDF metadata now fixes both creation and modification times. Added 15-page synthetic fixture.
- Photos now bounds access by provider expiry, checks cancellation and redirects, rejects duplicate selections, reserves committed sessions, checks download type and attempts grant revocation after import. Transcoding bounds the input copy, validates dimensions and duration and separates quarantine cleanup errors from completed output.
- Added redacted exception classification outside local/test, explicit proxy trust, scheduled link cleanup and studio:monitor. Added hosted Dart advisory inventory, a local multipart smoke test and a two-version database rollback drill. Updated setup, owner, pilot, validation and test records.

No live switches, sales, external messaging, publication, real tutorial fabrication or signing. No new advertising SDK. The original brief and earlier design decisions remain historical references.
