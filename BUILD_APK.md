# Get the Android app (APK) from GitHub

GitHub builds the app for you. You do not need Android Studio, Flutter or Java on your computer.

## 1. Put the project on GitHub

Use the free GitHub Desktop app. Uploading through the GitHub web page accepts only 100 files at a time and can leave out files whose names start with a dot, including the build instructions in `.github`.

1. Extract the ZIP. You get a folder named `project-craft-library`. The folder must contain `README.md` and `.github` directly inside it.
2. Install [GitHub Desktop](https://desktop.github.com) and sign in.
3. Choose **File > Add local repository** and select the `project-craft-library` folder. When it says this is not a repository yet, choose **create a repository** and confirm.
4. Choose **Publish repository**. Leave **Keep this code private** ticked.

## 2. Download the APK

1. Open the repository on github.com and select the **Actions** tab.
2. Open the newest **Build Android APK** run. The first build is the slowest because it downloads the whole Android toolchain.
3. When the **APK** job has a green tick, scroll down to **Artifacts** and select `Project-Craft-Library-0.3.1-debug.apk`.

The same page shows the package name, permissions and SHA-256 checksum. A second job starts the app on an Android 14 emulator and saves screenshots as `emulator-evidence`. If only that job is red, the APK is still there, but read the log before trusting it.

## 3. Install it on a phone

Copy the APK to the phone and open it. Android asks you to allow installs from that app. If Android says the app is not installed, remove an older copy first. That also removes progress saved on the phone.

This is a test build. It is larger and slower than a store release, and it cannot be uploaded to Google Play.

## 4. Connect it to a server

The app is only one half of the product. Tutorials, accounts and purchases come from the Laravel server in `backend`. Until a server is reachable, the app opens and shows **Cannot reach the library**. That is expected.

| Where the server runs | Address to use |
|---|---|
| Android emulator on the same computer | Leave empty. The default is `http://10.0.2.2:8000/api/v1` |
| Your computer, with a phone on the same Wi-Fi | `http://YOUR-COMPUTER-IP:8000/api/v1`. Start the server with `--host=0.0.0.0` and allow port 8000 on a private network only |
| A hosted test server | `https://your-server/api/v1` |

To build with an address, open **Actions > Build Android APK > Run workflow** and enter it. To make it permanent, add a repository variable named `API_URL` under **Settings > Secrets and variables > Actions > Variables**. The address is visible to anyone who has the APK, so never put a password in it.

Browsing works over plain HTTP on a private network. Creating accounts does not, because sign-up emails need a server with HTTPS and a mail service.

Once connected, the library is still empty. That is deliberate. No tutorial has been written, licensed and physically tested yet. See `docs/CONTENT_PILOTS.md`.

## If the build fails

Open the red step and copy its last 40 lines. This workflow has been checked for mistakes but had not yet run on GitHub when it was packaged, so the first run is its first real test.
