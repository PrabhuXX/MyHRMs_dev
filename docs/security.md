# HRMS API Security

## Contract

The API contract of record is `docs/openapi.json`. Authentication uses short-lived opaque bearer tokens. Tokens are returned once and stored only as SHA-256 hashes. Send them only in the `Authorization: Bearer …` header over HTTPS; never put them in URLs, logs, or source control.

## Roles

- `Admin`: full API access.
- `HR`: employee/designation changes and non-financial employee reads.
- `Attendance`: employee reference reads plus attendance/overtime operations.
- `Payroll`: payroll and advance operations; employee financial fields are limited to this role and administrators.
- `User` (mapped to `reader`): limited employee/designation/attendance reads; no writes or financial records.

The server derives permissions from the stored account type. A caller cannot choose or elevate its role in request data. User-management responses omit password fields and hashes.

## Authentication and defenses

- Passwords are verified with `password_verify`. Legacy plaintext passwords are accepted only for a successful migration-on-login, then immediately replaced with a PHP password hash. New/reset passwords are hashed before storage.
- Inactive accounts, invalid credentials, expired/revoked tokens, missing tokens, and role failures are rejected.
- Login attempts are rate-limited by hashed login/IP identifiers.
- SQL uses prepared statements; JSON is size-limited and validated; errors do not disclose SQL, filesystem paths, or connection details.
- The API does not enable CORS by default and returns no-store/security headers.
- The browser session guard is tightened, and user-management pages will no longer display credentials.

## Deployment requirements

1. Use a staging copy and backup before applying `api/migrations/mysql/001_api_auth.sql`.
2. Set `HRMS_API_DSN`, `HRMS_API_DB_USER`, and `HRMS_API_DB_PASSWORD` in the server environment; do not commit a populated `.env` file. The agent did not read `connection.php`.
3. Confirm that the production table columns match the inferred schema. The included test database is minimal and does not prove production-schema compatibility.
4. Require HTTPS at the web server/reverse proxy, restrict database network access, and rotate any passwords previously stored or displayed as plaintext.
5. Review residual legacy page SQL interpolation outside the API before exposing the old web application to untrusted networks.

## Known legacy risks

The existing HRMS has other PHP pages that interpolate request data into SQL. The API added in this change uses prepared statements, but those unrelated legacy pages are not comprehensively rewritten. The old payroll flows also disagree on salary column names/formulas; the API only reads saved payroll records until the business calculation is verified.
