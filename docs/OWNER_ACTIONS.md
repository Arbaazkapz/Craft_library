# Owner actions · 0.3.3

## 0. This week, in this order

- [x] Build the first APK on GitHub and open it on a phone.
- [ ] Follow BUILD_APK.md to create the test server, then build 0.3.3 and fill in the phone checklist in DEVICE_TEST_REPORT.md.
- [ ] Upgrade or export the test database within 30 days if it holds anything you need.
- [ ] Decide the permanent app name and package name. The package name cannot change after the first Play upload.
- [ ] Decide whether technical review and physical test must be done by two different people (PCL-108), and which crafts launch first (PCL-109).

**Release decision remains on hold.** Keep PUBLIC_PUBLISHING, PLAY_ENABLED, META_EMBEDS and ADS_ENABLED false. Keep the Flutter PLAY flag false. Supply secrets through the hosting secret store or protected local environment only.

## 1. Establish staging

- [ ] Approve the product name, package, operator identity, countries, audience, support address, artwork and signing custodian. Keep internal.studio.craft_library for development until then.
- [ ] Provision a private HTTPS API and studio, separate PostgreSQL, cache, private versioned bucket, encryption keys, scanner and restricted workers. Use the migration and queue commands in README.md. Never replace an existing APP_KEY without migrating encrypted records and Play bindings.
- [ ] Configure APP_URL, MAIL_MAILER=smtp, MAIL_SCHEME, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD and verified MAIL_FROM_ADDRESS. Disable link rewriting and message body logging. Test inbox delivery, expired links, resend, password change and logout on two devices.
- [ ] Approve privacy, terms, support and account deletion URLs. Review data processing, creator licensing and age obligations with counsel. Set specific retention periods for finance, erasure evidence, failed jobs, media and backups before handling real data.

## 2. Validate Android and content

- [ ] Have the authorised developer review SDK licences. Follow DEVICE_TEST_REPORT.md on Linux or Windows. Capture the APK hash, merged permissions, emulator and physical device results. Redact all test identities.
- [ ] Supply exactly the three private pilot packages in CONTENT_PILOTS.md. Obtain original or licensed assets, independent build records, actual consumption, results, corrections, reviewer decisions and desktop plus Android PDF sign-off.
- [ ] Supply approved YouTube and Instagram examples. Verify playback, attribution, restrictions, fallback and network recovery. For Meta confirm the actual app entitlement, current supported version and server token before any separate opt-in.
- [ ] Create a dedicated Google OAuth web client, allow only the exact HTTPS callback, enable Picker, enrol a test user and check connection, cancellation, selection, import, expiry and revocation. Verify the scanner rejects untrusted content and private objects cannot be fetched anonymously.

## 3. Play internal testing only, after separate approval

1. Bind the permanent application ID, Play App Signing, upload key and internal track. Complete app access, privacy, deletion, Data safety, age, content rating and ads declarations.
2. Create one non-consumable SKU per approved private guide revision. Disable multi-quantity and configure markets, prices, internal tester list and licence testers. Keep live distribution closed.
3. Enable Publisher API. Grant only required app-level order access. Mount the service account file outside web root and configure PLAY_PACKAGE and PLAY_CREDENTIALS. Keep the account hashing key stable.
4. Create the RTDN topic and authenticated push subscription. Grant Play publish access and configure the push identity, OIDC audience, PUBSUB_EMAIL and full PUBSUB_SUBSCRIPTION. Point to the staging /api/v1/play/notifications endpoint. Enable one-time and voided events. Monitor retries, dead letters and hourly reconciliation.
5. Only in the authorised test environment enable the two billing gates. Install through the internal track. Use test payment instruments exclusively. Execute pending, failed, cancelled, verified, restored, interrupted completion, wrong account, wrong SKU, duplicate token and lingering pending cases.
6. Test authentic and invalid signatures, audience and subscription mismatch, duplicate and reordered delivery, missed notification recovery and refunds. Compare Play order state with server rows. Verify the signed link fails and cached PDF disappears on refresh. Record redacted timestamps, completion count and evidence. Turn test gates off afterward.

## 4. Operational sign-off

- [ ] Delete a disposable account after reauthentication. Confirm both sessions fail, local files are removed on the initiating device, pending jobs finish, notice arrives, finance fields are minimised and old backups expire. Test restored data against the erasure register.
- [ ] Connect critical logs to an alert destination. Trigger depth, failed job and space thresholds. Verify TLS including proxy spoof rejection and signed route identity. Test concurrency and near-limit media on staging. Restore DB and exact bucket versions into empty targets and compare digests. Rehearse traffic rollback and reconciliation.
- [ ] Keep ads off for V1. A future separately approved release needs the official Flutter Mobile Ads SDK, UMP consent and privacy options, test IDs, production IDs, app-ads.txt, fresh server flags, kill-switch and network tests, privacy and policy checks, and release validation. Never reserve space or request ads on protected screens.
