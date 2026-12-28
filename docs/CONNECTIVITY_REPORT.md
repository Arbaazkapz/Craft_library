# Connectivity diagnosis and repair · 0.3.3 · 28 December 2026

## Root cause

**No Render service existed at the address built into the app.** The app was working and the server code was working, but the server had never been created there. Creating it needs the owner's Render account.

## Evidence

| Check on 28 December 2026 | Result |
|---|---|
| `/`, `/up` and `/api/v1/categories` at the configured address | Each returned only the text `Not Found` |
| An invented address that no one uses | The same `Not Found` |
| What this Laravel application returns for a missing page | JSON for `/api`, a full page elsewhere. Never that text |
| GitHub build of 0.3.2, run 4 | Succeeded, with the warning that the server gave no answer |
| Android 14 emulator start on GitHub, same run | Passed |
| App analyzer and tests on GitHub, same commit | Passed |

What this cannot show: whether a service exists under a different name, or why the setup was not finished. Only the owner can see the Render dashboard.

The old message made this hard to see. "Cannot reach the library" was shown for a missing server, a sleeping server, a database fault and a phone without internet alike.

## What was correct already

The brief asked for these to be inspected. No fault was found: `/api/v1` is added once, every address the app requests exists on the server, the catalogue needs no account, private routes do, answers match what the app reads, and the staging address uses HTTPS.

## Render configuration

| Setting | Value |
|---|---|
| Service type, plan | Web Service, **free**. Defined in `render.yaml`. Nothing is deployed yet |
| Build command | None. Render builds the `Dockerfile` |
| Start command | None. The image runs `docker/start.sh` |
| Runtime | PHP 8.4 with Apache. Not Laravel's development server |
| Port | Apache listens on all addresses at Render's `PORT` |
| Health check path | `/api/v1/health/live` |
| Database | Render PostgreSQL 17, private network only. No SQLite |
| Branch | `main`. Deploys when server files change |

Render sends its health check every few seconds and restarts a server that fails. The path is therefore "live" and not "ready". A restart cannot repair a database, and "ready" would restart the server in a loop during a database fault.

### Environment variables

| Variable | Set by |
|---|---|
| `APP_SECRET` | Render generates it. `APP_KEY` is derived from it. Never change it |
| `DB_URL` | Render, from the database |
| `APP_URL` | Taken from the address Render assigns |
| `OWNER_EMAIL`, `OWNER_PASSWORD`, `TESTER_EMAIL`, `TESTER_PASSWORD` | Owner, when creating the service |
| `APP_ENV=staging`, `APP_DEBUG=false`, session, cache, queue and log settings | `render.yaml` |
| `SAMPLE_PROJECTS=true` | `render.yaml`. Ignored when `APP_ENV=production` |
| `PUBLIC_PUBLISHING`, `PLAY_ENABLED`, `META_EMBEDS`, `ADS_ENABLED` | `render.yaml`, all `false` |
| `MAIL_*` | Owner, optional. Needed for new accounts and password resets |
| `FILESYSTEM_DISK=s3`, `AWS_*`, then `EPHEMERAL_STORAGE=false` | Owner, optional. Needed before any upload |

### Database migrations

`docker/start.sh` applies new migrations at every start and never resets anything. Version 0.3.3 adds one migration, which adds the column `projects.sample`. Do not run `migrate:fresh`, `migrate:reset` or `db:wipe` on a database you want to keep.

### Rollback

1. On Render open the service's **Deploys** page and choose **Rollback** beside the last good deploy. Render then stops automatic deploys until you switch them on again in **Settings**.
2. Leave the database as it is. Version 0.3.2 was tested reading a database upgraded by 0.3.3.
3. For the app, install the previous APK from GitHub Actions. The saved catalogue uses the existing table, so no data is lost.

A free service keeps old builds for seven days only. After that, revert the change on GitHub instead.

## API routes tested

Through Apache and PostgreSQL in a local copy of the hosted setup, with a simulated HTTPS proxy.

| Route | Normal | Database stopped |
|---|---|---|
| `GET /health/live` | 200 | 200 |
| `GET /health/ready` | 200 | 503 |
| `GET /categories` | 200, three crafts | 503, `database_unavailable` |
| `GET /projects` | 200, three samples | 503, `database_unavailable` |
| `GET /projects/40`, a sample | 200 | Not tested |
| `GET /projects/1`, a draft | 404 | Not tested |
| `GET /library` without an account | 401 | Not tested |
| Cover pictures of all three samples | 200, JPEG | Not tested |

All routes answered 200 again after the database returned, without a restart. Sign-in was tested in the 0.3.2 rehearsal and by the automated tests.

## App changes

- Ten separate causes, each with its own message and a support code. No server address is shown.
- Reads are repeated after 1, 2, 4, 8 and then 15 seconds, with a small random part, for up to two minutes. Purchases, sign-in and saves are never repeated automatically.
- The categories, the newest projects and the last 20 viewed projects are kept for seven days. They are labelled with the day they were saved and never appear under "New in the library". A project withdrawn by the library is removed.
- A saved copy has no pictures, download or purchase. Deliberate downloads are unchanged and keep their pictures.
- With no internet the app looks again after 15 seconds, then less often, up to every five minutes, and only while it is open.
- Development, staging and production settings are in `mobile/config`.

## Acceptance criteria

| # | Criterion | Status |
|---|---|---|
| 1 | Render deployment is healthy | **Blocked.** Owner must create it |
| 2 | Database connection verified | Verified locally. Blocked on Render |
| 3 | API available over HTTPS | **Blocked** by 1 |
| 4 | App shows real categories | **Blocked** by 1 |
| 5 | Published projects displayed | **Blocked** by 1. Samples only, no real project exists |
| 6 | Generic error resolved | Changed in code. Needs a build and a live server to confirm |
| 7 | Offline experience | Changed in code. Tests written, not yet run |
| 8 | Device testing recorded | Partial. See DEVICE_TEST_REPORT.md |
| 9 | No data or function lost | Accounts, drafts and older-version access confirmed locally |

No automatic visits are used to keep the free server awake. The build contacts it once.
