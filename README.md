# Project Craft Library · engineering preview 0.3.2

**To put a test server online and get the Android app, follow [BUILD_APK.md](BUILD_APK.md).**

Read IMPLEMENTATION_STATUS.md first. For this iteration see docs/CHANGES.md and docs/TESTS.md. The owner must approve any change to the disabled publishing, payments, embed and advertising switches. This is an internal development build. The public catalogue starts empty by design. Never copy database test fixtures into it.

Start with [device setup](docs/DEVICE_TEST_REPORT.md), [owner actions](docs/OWNER_ACTIONS.md) and [provider checks](docs/PROVIDER_VALIDATION.md). Findings are in the [technical audit](docs/CTO_TECHNICAL_AUDIT.md), [defect register](docs/DEFECT_REGISTER.md) and [release matrix](docs/RELEASE_READINESS.md). No APK is included in this archive. The in-app account flow requires a canonical HTTPS APP_URL and transactional SMTP. A plain HTTP guest development server cannot send account links. On a new account, use the emailed form to choose the final password, then sign in. For existing unverified learners use Resend verification email. The prior version's register response is incompatible with this flow.

## Local setup

Use PHP 8.4.1 or newer with ctype, curl, dom, exif, fileinfo, GD (JPEG, PNG and WebP), intl, mbstring, OpenSSL, pcntl, PDO pgsql and sqlite, tokenizer, XML and zip. Install Composer 2, PostgreSQL 17, FFmpeg and FFprobe with libx264. Docker Compose can supply PostgreSQL and Redis. Keep the generated secrets local. These Bash commands assume a fresh checkout and unused local ports.

```bash
export DB_PASSWORD="$(openssl rand -hex 24)"
docker compose -f infrastructure/compose.yaml up -d
cd backend
cp .env.example .env
sed -i.bak "s/^DB_PASSWORD=.*/DB_PASSWORD=$DB_PASSWORD/" .env
rm .env.bak
composer install --prefer-dist --no-interaction
php artisan key:generate
php artisan migrate --seed
php artisan studio:user owner@example.test owner
php artisan studio:user rights@example.test rights
php artisan studio:user reviewer@example.test reviewer
php -d upload_max_filesize=200M -d post_max_size=210M artisan serve --host=127.0.0.1 --port=8000
```

The staff command prompts privately for a password. Choose distinct accounts. If using your own database instead of Compose, create an empty database and set DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD in backend/.env. The studio uses Blade and needs no Node build. Run the following in separate terminals from backend.

```bash
php artisan queue:work --queue=default --timeout=90 --tries=4
php artisan queue:work --queue=media --timeout=900 --tries=2
php artisan schedule:work
```

Open http://127.0.0.1:8000 and sign in as staff. Public checks are GET /up, /api/v1/categories and /api/v1/projects. Use the first seeded project under Designs for a real editorial run. See docs/OPERATIONS.md. The 30 titles and nine lessons have no authored instructions.

## Android

Install Flutter stable 3.50.4 with Dart 3.14.4, JDK 21 and Android Studio with Android SDK platform 36, Build Tools 36.0.0 as a setup starting point, command-line tools, platform tools and NDK 28.2.13676358 selected by Flutter. Review SDK licence terms under the organisation's authority. The Android emulator resolves the host through 10.0.2.2. Physical USB devices can use adb reverse tcp:8000 tcp:8000 with the localhost URL. Debug alone permits local HTTP.

```bash
cd mobile
flutter doctor -v
flutter pub get --enforce-lockfile
dart format --output=none --set-exit-if-changed lib test
dart analyze
flutter test
flutter run --dart-define=API=http://10.0.2.2:8000/api/v1
flutter build apk --debug --dart-define=API=http://10.0.2.2:8000/api/v1
```

The FFI persistence test uses system SQLite. On Linux install the development library providing libsqlite3.so. SDK-generated Gradle wrappers and local.properties are recreated by Flutter. For a signed build see docs/RELEASE.md.

## Tests

```bash
cd backend
composer validate --no-check-publish
composer audit --locked
vendor/bin/phpunit
createdb -h 127.0.0.1 -U craft craft_test
DB_CONNECTION=pgsql DB_DATABASE=craft_test vendor/bin/phpunit
```

Only use a dedicated disposable test database. The tests recreate its schema. Never use the main catalogue, staging or production database. The SQLite test configuration uses memory. Use a PostgreSQL admin account to create the test database if your application role lacks permission.

## Source map

- backend/app/Studio.php owns review transitions, scheduling and guide creation. Catalogue.php filters visibility. Media.php and Jobs/Transcode.php handle uploads. Photos.php owns Picker sessions.
- backend/routes/web.php serves staff tools, forms and watch pages. routes/api.php exposes the learner API. Play.php and PlayNotification.php verify purchases and notifications.
- mobile/lib/main.dart contains theme, guest discovery, account settings and the library. project.dart handles tutorials. store.dart manages SQLite, private downloads and synchronisation. payments.dart handles Play events and Android PDF pages.
- docs/BRIEF.md preserves the supplied requirements. docs/DECISIONS.md records the audit. docs/openapi.json describes the API. docs/TESTS.md gives test evidence.

## Updating an existing preview

Back up the database, private disk and APP_KEY. Keep your existing environment and key. Compare backend/.env.example with your deployed secret configuration, keeping PUBLIC_PUBLISHING, ADS_ENABLED, PLAY_ENABLED and META_EMBEDS false. From backend run composer install, php artisan migrate, php artisan config:clear and php artisan queue:restart. Existing assets need fresh evidence and licence scope before reuse. Register a replacement with the verified data and associate it with a new draft. Upgrading from 0.2.0 adds one migration. Upgrading from 0.3.0 to 0.3.1 adds none, but requires the PHP exif extension. Run the Flutter lockfile and testing steps above. Never run the automated database tests on a real catalogue.

Use the PHP configuration file for both the development server and queue worker to set upload_max_filesize=200M and post_max_size=210M. Set MEDIA_SCANNER to a scanner executable such as a provisioned clamscan worker outside development. Configure an actual transactional mail transport before testing deletion notices. The log mail driver is deliberately blocked for those notices.
