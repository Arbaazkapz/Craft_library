# Put the server online and build the app

The product has two halves. The **app** runs on the phone. The **server** holds the crafts, tutorials and accounts. The app shows "Cannot reach the library" until the server is online, so do Part 1 first.

## Part 1. Put the server online

This uses Render, a hosting company with a free plan. Check its current terms when you sign up.

1. Open <https://render.com/deploy?repo=https://github.com/Arbaazkapz/Craft_library> and sign in with GitHub. If that page does not work, open the Render Dashboard, choose **New > Blueprint**, and connect `Craft_library`.
2. Render reads `render.yaml` and lists one web service and one database. Fill in the four values below. Invent two different email and password pairs. Do not reuse a password from anywhere else.

| Value | What it is for |
|---|---|
| `OWNER_EMAIL`, `OWNER_PASSWORD` | Your staff sign-in on the website. At least 16 characters. |
| `TESTER_EMAIL`, `TESTER_PASSWORD` | The account you use inside the app. At least 12 characters. Use a different email from the owner. |

3. Choose **Deploy Blueprint** and wait until the service `craft-library-arbaazkapz` shows **Live**. The first build takes the longest.
4. Check these three pages in a browser:

| Page | Correct answer |
|---|---|
| <https://craft-library-arbaazkapz.onrender.com/api/v1/health/live> | `{"status":"ok"}` |
| <https://craft-library-arbaazkapz.onrender.com/api/v1/health/ready> | `ok` for both database and storage |
| <https://craft-library-arbaazkapz.onrender.com/api/v1/projects> | Text containing `SAMPLE` |

**If you see only the words "Not Found"**, Render has no service with this name. That is what this address returned on 28 December 2026, before the server was created.

If the service shows a different web address, someone already used that name. Put the real address, ending in `/api/v1`, into `mobile/config/staging.json` on GitHub.

If an account was not created, the reason is in the service's **Logs**. Correct the value under **Environment** and save. An existing account is never changed by these values.

## Part 2. Build the app

1. On GitHub open **Actions > Build Android APK**. Use the newest run, or **Run workflow** to start one. Leave the address box empty.
2. When the **APK** job is green, download the APK under **Artifacts**.
3. Install it on the phone. If Android refuses, remove the older app first. That also removes progress saved on the phone.

An app built before the server existed starts working once the server is live, as long as the address is the same.

## What you should see

- **Home** lists three crafts and three projects whose names start with **SAMPLE**. They only check that the app works and contain no craft instructions.
- After 15 idle minutes the free server sleeps. The next visit shows "The server is starting" for about a minute.
- **Profile** signs in with the tester account.
- In flight mode the last catalogue stays visible, marked with the day it was saved.

If the library cannot be shown, the app gives a support code:

| Code | Meaning | What to do |
|---|---|---|
| `no_server` | Nothing exists at the address | Finish Part 1, or correct `mobile/config/staging.json` |
| `database_unavailable` | The server runs but its database does not | Check the database on Render. A free one expires after 30 days |
| `offline` | The phone has no internet | Check Wi-Fi or mobile data. The app looks again by itself |
| `slow`, `starting`, `http-502`, `http-503` | The server is waking up or overloaded | Wait a minute and retry. If it stays, read the Render log |
| `insecure` | The secure connection failed | Check the phone's date, or try another network |
| `http-500`, `garbled` | A fault in the server | Send the Render log to engineering |

There are no real tutorials yet, on purpose. See `docs/CONTENT_PILOTS.md`.

## Limits of the free server

| Limit | Effect |
|---|---|
| The database is deleted about 30 days after creation, with no backups | Accounts and drafts are lost. Upgrade the database before entering real work. |
| Files are lost whenever it sleeps | Photo, video and PDF uploads are refused with a message until permanent storage is connected. YouTube links still work. |
| Usual email ports are blocked | **Create an account** and **Forgot password** need the email setup below. |

It is for testing, not for customers.

### Optional: switch on account emails

Create an account with an email service that accepts port 2525, such as Brevo. In Render open the service, then **Environment**, and add `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT=2525`, `MAIL_USERNAME`, `MAIL_PASSWORD` and `MAIL_FROM_ADDRESS`, using a sender address that service has verified.

## If something fails

Copy the last 40 lines from the red step on GitHub, or from **Logs** on Render. Remove any password or key before sharing them.
