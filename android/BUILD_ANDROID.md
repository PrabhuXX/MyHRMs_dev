# HRMS Android App — Offline-First APK Build Instructions

## Overview

The HRMS Android app is a fully offline-capable APK with:

- **Local SQLite database (Room)** — employees, attendance, overtime, advances stored locally so the app works without internet.
- **Settings screen** — enter/save the server API URL (stored encrypted in EncryptedSharedPreferences).
- **Background sync (WorkManager)** — pushes dirty local records to the server and pulls remote changes when online.
- **Encrypted storage** — auth token + server URL encrypted via AndroidX Security (EncryptedSharedPreferences).
- **Material UI** — login, employee dashboard, settings, connection test.

## Prerequisites

- Android Studio (latest stable)
- Java 17 or 21 (JDK)
- Android SDK 34 (compileSdk) and build tools
- A Linux Ubuntu server for the HRMS API (see Server Setup below)

## Step 1 — Open the project

1. Open Android Studio → **Open** → select `C:\Users\prada\Downloads\HRMS\android`
2. Wait for Gradle sync to complete.

## Step 2 — Configure the default API base URL (optional)

Edit `android/app/build.gradle`:

```groovy
buildConfigField 'String', 'DEFAULT_API_BASE_URL', '"https://your-server.com/hrms/api/v1"'
```

This is only the default. The actual server URL is set by the user in the app's **Settings** screen and saved encrypted locally. The user can change it at any time.

## Step 3 — Deploy the PHP API on Ubuntu Server

### 3.1 Install LAMP stack

```bash
sudo apt update
sudo apt install -y apache2 mysql-server php php-mysql php-curl php-json php-mbstring php-xml php-zip
sudo systemctl enable apache2
sudo systemctl enable mysql
```

### 3.2 Secure MySQL

```bash
sudo mysql_secure_installation
```

### 3.3 Create the HRMS database and user

```bash
sudo mysql -u root -p
```

```sql
CREATE DATABASE hrms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'hrms'@'localhost' IDENTIFIED BY 'STRONG_PASSWORD_HERE';
GRANT ALL PRIVILEGES ON hrms.* TO 'hrms'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 3.4 Deploy the API

Copy the `api/` folder from this HRMS repo to your web server:

```bash
sudo mkdir -p /var/www/hrms/api
sudo cp -r /path/to/HRMS/api/* /var/www/hrms/api/
sudo chown -R www-data:www-data /var/www/hrms
sudo chmod -R 755 /var/www/hrms
```

### 3.5 Configure Apache virtual host with environment variables

Create `/etc/apache2/sites-available/hrms.conf`:

```apache
<VirtualHost *:80>
    ServerName hrms.example.com
    DocumentRoot /var/www/hrms

    SetEnv HRMS_DB_SERVER "localhost"
    SetEnv HRMS_DB_USERNAME "hrms"
    SetEnv HRMS_DB_PASSWORD "STRONG_PASSWORD_HERE"
    SetEnv HRMS_DB_NAME "hrms"
    SetEnv HRMS_API_REQUIRE_HTTPS "1"
    SetEnv HRMS_API_CORS_ALLOW_ORIGIN "*"

    <Directory /var/www/hrms>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/hrms_error.log
    CustomLog ${APACHE_LOG_DIR}/hrms_access.log combined
</VirtualHost>
```

Enable the site and modules:

```bash
sudo a2ensite hrms.conf
sudo a2enmod rewrite env headers
sudo a2dissite 000-default
sudo systemctl restart apache2
```

### 3.6 Apply the API auth migration

Apply `api/migrations/mysql/001_api_auth.sql` to create `api_tokens` and `api_login_attempts` tables and add `employee_id` to `tbl_login`:

```bash
mysql -u hrms -p hrms < /path/to/HRMS/api/migrations/mysql/001_api_auth.sql
```

### 3.7 Enable HTTPS with Certbot

```bash
sudo apt install -y certbot python3-certbot-apache
sudo certbot --apache -d hrms.example.com
```

The app uses `android:usesCleartextTraffic="false"`, so HTTPS is required in production.

### 3.8 Configure UFW firewall

```bash
sudo ufw allow OpenSSH
sudo ufw allow 'Apache Full'
sudo ufw enable
```

## Step 4 — Configure the server URL in the app

1. Install the APK on your Android device.
2. Open the app → tap the three-dot menu → **Settings**.
3. Enter your server URL, e.g. `https://hrms.example.com/api/v1`.
4. Tap **Save** (saved encrypted locally).
5. Tap **Test Connection** to verify the server is reachable.

## Step 5 — Build the APK

In Android Studio:

1. **Build → Build Bundle(s) / APK(s) → Build APK(s)**
2. Find the debug output at:
   `android/app/build/outputs/apk/debug/app-debug.apk`

For a release build:

1. **Build → Generate Signed Bundle / APK**
2. Create or select a keystore, set key store and key passwords.
3. Choose release variant, output to a known folder.

## Step 6 — Install and run

- Transfer `app-debug.apk` (or release APK) to your Android device.
- Enable "Install from unknown sources" if needed, then install.
- Log in with your HRMS credentials.
- The app loads employees from the local Room DB (offline-first), then syncs with the server in the background.

## How offline-first sync works

1. **Local writes first**: Any data saved locally is flagged `dirty = 1` in Room.
2. **Background push**: WorkManager `SyncWorker` runs when the device is online and pushes dirty records to the server via the API.
3. **Background pull**: After pushing, the worker pulls the latest employees, attendance, overtime, and advances from the server and merges them into Room.
4. **Settings**: The server URL can be changed anytime in Settings; changing it recreates the Retrofit client automatically.
5. **Publish/distribute**: Share the release APK directly with users, or upload to an internal app distribution channel. There is no Google Play requirement for internal distribution.

## Project structure

```
android/app/src/main/java/com/hrms/app/
├── App.kt                          # Application class, initializes AuthStore + Repository
├── AuthStore.kt                    # EncryptedSharedPreferences (token, role, server URL)
├── LoginActivity.kt                # Login, stores token, schedules initial sync
├── MainActivity.kt                 # Employee dashboard (Room-first), refresh, logout, settings menu
├── SettingsActivity.kt             # Server URL entry, save, test connection
├── EmployeeAdapter.kt              # RecyclerView adapter for employees
├── sync/
│   └── SyncWorker.kt               # WorkManager: push dirty + pull remote
├── repository/
│   └── Repository.kt               # Room DAO wrappers + push/pull sync logic
├── db/
│   ├── AppDatabase.kt              # Room database (v2, 4 entities)
│   ├── dao/
│   │   ├── EmployeeDao.kt
│   │   ├── AttendanceDao.kt
│   │   ├── OvertimeDao.kt
│   │   └── AdvanceDao.kt
│   └── entity/
│       ├── EmployeeEntity.kt
│       ├── AttendanceEntity.kt
│       ├── OvertimeEntity.kt
│       └── AdvanceEntity.kt
└── network/
    ├── ApiClient.kt                # Retrofit with dynamic base URL from AuthStore
    └── ApiService.kt               # API endpoints + data classes
```

## Security notes

- Never hardcode real server URLs or credentials in the source code.
- Auth token and server URL are stored encrypted via `EncryptedSharedPreferences` (AES-256-GCM).
- All API calls require HTTPS in production (`android:usesCleartextTraffic="false"`).
- Room database is private to the app (`exportSchema = false`, no `allowBackup`).
- Backend credentials live only on the server as Apache `SetEnv` environment variables — never in PHP source.
