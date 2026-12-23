# HRMS REST API v1

The new API is additive; existing PHP pages remain in place. The versioned entry point is `api/v1/index.php`, with the contract in `docs/openapi.json`.

Base URL: `/api/v1`

Public routes: `GET /health`, `POST /auth/token`.
All other routes require `Authorization: Bearer <token>`.

The API uses environment-based PDO configuration and does not read credentials from the legacy `connection.php` file:

- `HRMS_API_DSN` (for example, a MySQL DSN for the HRMS database)
- `HRMS_API_DB_USER`
- `HRMS_API_DB_PASSWORD`
- Set `HRMS_API_REQUIRE_HTTPS=1` in deployment to reject plain HTTP.

For isolated development tests, the suite uses an in-memory SQLite schema at `tests/fixtures/minimal_hrms.sql`; it contains synthetic data only and is inferred from PHP references. It is not a production schema export.

Run the standalone checks with:

```text
E:\XAMPP\php\php.exe tests\run.php
```

The API does not enable CORS by default. Deploy behind HTTPS. Do not apply `api/migrations/mysql/001_api_auth.sql` to production until its DDL has been reviewed against a sanitized authoritative schema and a backup exists.
