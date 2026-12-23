# HRMS REST API — Deployment Guide

This guide covers deploying the HRMS REST API (`api/v1/index.php`) on **Android**, **Linux**, and **Windows**. The API is additive — existing legacy PHP pages remain untouched.

## Prerequisites

- PHP 8.1+
- PDO extension (`pdo_sqlite` for local dev, `pdo_mysql` for production)
- A database (`tbl_login`, `tbl_employeemaster`, `tbl_designation`, etc.) matching the schema
- Environment variables set before starting PHP

> **Security note:** `docs/security.md` says the agent must not read `connection.php`. Legacy non-API pages may interpolate SQL. Keep them behind a firewall and do not expose them to untrusted networks.

## 1. Environment Configuration

Configure these variables on the server, **never commit them**:

| Variable | Purpose | Example |
|---|---|---|
| `HRMS_API_DSN` | PDO DSN for the HRMS database | `mysql:host=127.0.0.1;dbname=hrms;charset=utf8mb4` |
| `HRMS_API_DB_USER` | Database username | `hrms_api` |
| `HRMS_API_DB_PASSWORD` | Database password | `change-me-in-production` |
| `HRMS_API_REQUIRE_HTTPS` | Reject plain HTTP when `1` | `1` |
| `HRMS_API_CORS_ALLOW_ORIGIN` | Enable CORS for a specific origin | `https://hrms.example.com` |

Android apps call the API from a browser/WebView — set `HRMS_API_CORS_ALLOW_ORIGIN` to your app's origin or `*` for local testing.

Example `.env` (for local dev only — **do not commit**):

```
HRMS_API_DSN=mysql:host=127.0.0.1;dbname=hrms;charset=utf8mb4
HRMS_API_DB_USER=hrms_api
HRMS_API_DB_PASSWORD=change-me
HRMS_API_REQUIRE_HTTPS=1
HRMS_API_CORS_ALLOW_ORIGIN=https://hrms.example.com
```

## 2. Database Migration (Production MySQL only)

Review and apply `api/migrations/mysql/001_api_auth.sql` **after taking a backup**:

```
mysql -u hrms_api -p hrms < api/migrations/mysql/001_api_auth.sql
```

This migration:
- Widens `tbl_login.password` to `VARCHAR(255)`
- Adds `tbl_login.employee_id` FK → `tbl_employeemaster.empid` (enables per-user `/employees/me`)
- Creates `api_tokens` (bearer tokens stored as SHA-256 hashes)
- Creates `api_login_attempts` (rate limiting)

The migration is intentionally separate from the test-only SQLite schema — never run `tests/fixtures/minimal_hrms.sql` against production.

## 3. Platform Deployment

### Windows (XAMPP / IIS / WAMP)

**XAMPP (recommended for local dev):**

1. Install XAMPP (Apache + PHP + MySQL).
2. Copy `api/v1/` into `htdocs/hrms/api/v1/` (or a virtual host pointing at `api/v1/`).
3. Set environment variables in Apache:

   ```apache
   SetEnv HRMS_API_DSN "mysql:host=127.0.0.1;dbname=hrms;charset=utf8mb4"
   SetEnv HRMS_API_DB_USER "hrms_api"
   SetEnv HRMS_API_DB_PASSWORD "change-me"
   SetEnv HRMS_API_REQUIRE_HTTPS "1"
   ```

   Add these to `httpd-vhosts.conf` inside your `<VirtualHost>` block, or to `.htaccess` if `mod_env` is enabled.
4. Enable the rewrite module so `index.php` handles all routes:
   - `.htaccess` in `api/v1/` already routes non-file requests to `index.php`.
5. Point your browser/Android emulator at `http://localhost/hrms/api/v1/health`.
6. For production, terminate HTTPS at IIS or a reverse proxy and set `HRMS_API_REQUIRE_HTTPS=1`.

**IIS:**

- Install PHP via Web Platform Installer or manually.
- Use `web.config` URL rewrite rules equivalent to `api/v1/.htaccess`.
- Set environment variables via IIS Manager → Configuration Editor → `system.webServer` → `aspNetCore`/`environmentVariables` (or `FastCgiEnvironmentVariables`).

### Linux (Apache / Nginx / PHP-FPM)

**Apache + mod_php:**

1. Install `php`, `php-pdo`, `php-pdo_mysql`, `libapache2-mod-php`.
2. Copy `api/v1/` to `/var/www/hrms/api/v1/`.
3. Enable mod_rewrite:

   ```bash
   sudo a2enmod rewrite
   sudo systemctl restart apache2
   ```

4. Add environment variables to the Apache virtual host:

   ```apache
   <VirtualHost *:80>
       ServerName hrms.example.com
       DocumentRoot /var/www/hrms
       SetEnv HRMS_API_DSN "mysql:host=127.0.0.1;dbname=hrms;charset=utf8mb4"
       SetEnv HRMS_API_DB_USER "hrms_api"
       SetEnv HRMS_API_DB_PASSWORD "change-me"
       SetEnv HRMS_API_REQUIRE_HTTPS "1"
       SetEnv HRMS_API_CORS_ALLOW_ORIGIN "https://hrms.example.com"

       <Directory /var/www/hrms/api/v1>
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

5. Enable HTTPS with certbot:

   ```bash
   sudo certbot --apache -d hrms.example.com
   ```

**Nginx + PHP-FPM:**

```nginx
server {
    listen 443 ssl;
    server_name hrms.example.com;
    root /var/www/hrms;

    location /api/v1/ {
        try_files $uri /api/v1/index.php$is_args$args;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php-fpm.sock;
        fastcgi_param HRMS_API_DSN "mysql:host=127.0.0.1;dbname=hrms;charset=utf8mb4";
        fastcgi_param HRMS_API_DB_USER "hrms_api";
        fastcgi_param HRMS_API_DB_PASSWORD "change-me";
        fastcgi_param HRMS_API_REQUIRE_HTTPS "1";
        fastcgi_param HRMS_API_CORS_ALLOW_ORIGIN "https://hrms.example.com";
    }
}
```

Restart PHP-FPM and Nginx after changes.

### Android

Android devices cannot run the PHP server themselves — they are **clients** calling the API over HTTPS from a Kotlin/Java/Flutter/React Native app.

1. **Deploy the API** to a reachable HTTPS server (Linux/Windows above).
2. **Set CORS** so the Android app's origin is allowed:

   ```
   HRMS_API_CORS_ALLOW_ORIGIN=https://your-app-domain.com
   ```

   For local emulator testing against `10.0.2.2` (Android emulator's alias for host localhost), use `*` temporarily, but restrict to your production origin.

3. **Auth flow from Android:**

   ```
   POST /api/v1/auth/token
   Body: {"loginId": "...", "password": "..."}
   Response: {"accessToken": "...", "tokenType": "Bearer", "expiresAt": "...", "role": "admin"}
   ```

   Store the token in `EncryptedSharedPreferences` (AndroidX Security), never in a URL or plain `SharedPreferences`.

4. **Per-user profile:**

   ```
   GET /api/v1/employees/me
   Authorization: Bearer <token>
   ```

   Requires `tbl_login.employee_id` to be set for the user (via migration + DB backfill).

5. **Certificate pinning:** Use OkHttp certificate pinning or Android Network Security Config to pin the server cert.

Example Kotlin (OkHttp):

```kotlin
val client = OkHttpClient.Builder()
    .addInterceptor(chain -> {
        val request = chain.request().newBuilder()
            .addHeader("Authorization", "Bearer $token")
            .build()
        chain.proceed(request)
    })
    .build()

val response = client.newCall(Request.Builder()
    .url("https://hrms.example.com/api/v1/employees/me")
    .header("Authorization", "Bearer $token")
    .build()).execute()
```

## 4. Verification

Run the test suite from the project root:

```bash
E:\XAMPP\php\php.exe tests\run.php   # Windows
php tests/run.php                    # Linux / macOS with php on PATH
```

Expected output:

```
PASS: 12 API/security test groups
```

Also verify these endpoints manually:

- `GET /api/v1/health` → `{"status":"ok"}` (public)
- `POST /api/v1/auth/token` → issues a bearer token
- `GET /api/v1/employees` → `401` without token, `200` with valid token
- `GET /api/v1/employees/me` → own profile (requires `employee_id` on the login row)
- `POST /api/v1/auth/revoke` → invalidates the token

## 5. Security Checklist

- [ ] `HRMS_API_REQUIRE_HTTPS=1` set in production
- [ ] HTTPS terminated at the reverse proxy / web server
- [ ] No populated `.env` committed to source control
- [ ] `api/migrations/mysql/001_api_auth.sql` reviewed against production schema before applying
- [ ] Database network access restricted to the app server only
- [ ] CORS origin restricted (not `*` in production)
- [ ] Legacy PHP pages (outside `api/v1/`) not exposed to untrusted networks — they interpolate SQL
- [ ] API tokens stored as SHA-256 hashes only, never logged or placed in URLs
- [ ] Passwords verified via `password_verify`; legacy plaintext upgraded on login

## 6. API Contract

The authoritative contract is `docs/openapi.json`. Routes:

| Method | Path | Auth | Roles |
|---|---|---|---|
| GET | `/health` | none | — |
| POST | `/auth/token` | none | — |
| POST | `/auth/revoke` | Bearer | all |
| GET | `/employees/me` | Bearer | all (own profile only) |
| GET/POST | `/employees` | Bearer | admin/hr (write), all (read) |
| GET/PATCH/DELETE | `/employees/{id}` | Bearer | admin/hr (write), all (read) |
| GET/POST/PATCH/DELETE | `/designations` | Bearer | admin/hr (write), all (read) |
| GET | `/principal-employers` | Bearer | all |
| GET/PUT | `/attendance` | Bearer | admin/attendance (write), all (read) |
| GET/PUT | `/overtime` | Bearer | admin/attendance/payroll (write), all (read) |
| GET/POST | `/advances` | Bearer | admin/payroll (write), read: admin/payroll |
| GET | `/payroll` | Bearer | admin/payroll |
| GET/POST/PATCH | `/users` | Bearer | admin |
