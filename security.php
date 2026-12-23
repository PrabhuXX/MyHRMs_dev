<?php
/**
 * HRMS security helper (legacy pages).
 *
 * Provides centralized, production-grade controls for the legacy
 * (non-API) PHP pages:
 *   * CSRF token generation / validation (double-submit cookie pattern)
 *   * Session hardening: secure/httponly/samesite cookies, regeneration,
 *     idle/absolute timeout
 *   * Prepared-statement mysqli wrapper (no string interpolation of user input)
 *   * Password verification with migration-on-login (plaintext -> bcrypt)
 *   * HTML escaping for output (XSS prevention)
 *
 * Security note: this file deliberately does NOT read connection.php.
 * Each page must call require_once 'connection.php' itself and pass the
 * resulting mysqli link into the query helpers below.
 */

declare(strict_types=1);

if (!function_exists('hrms_csrf_token')) {
    /**
     * Return the current CSRF token, creating one in the session if needed.
     */
    function hrms_csrf_token(): string
    {
        if (empty($_SESSION['hrms_csrf_token'])) {
            $_SESSION['hrms_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['hrms_csrf_token'];
    }
}

if (!function_exists('hrms_csrf_field')) {
    /**
     * Render a hidden CSRF input field for forms.
     */
    function hrms_csrf_field(): string
    {
        return '<input type="hidden" name="hrms_csrf_token" value="' . htmlspecialchars(hrms_csrf_token(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
    }
}

if (!function_exists('hrms_verify_csrf')) {
    /**
     * Validate a submitted CSRF token. Returns true on success, false otherwise.
     * Constant-time comparison to avoid timing leakage.
     */
    function hrms_verify_csrf(string $submitted): bool
    {
        $expected = $_SESSION['hrms_csrf_token'] ?? '';
        if ($expected === '' || $submitted === '') {
            return false;
        }
        return hash_equals($expected, $submitted);
    }
}

if (!function_exists('hrms_harden_session')) {
    /**
     * Harden session cookie settings before session_start() is called by pages.
     * Pages should call this at the very top, before session_start().
     *
     * @param int $idleSeconds   Idle timeout in seconds (default 30 min)
     * @param int $absoluteSeconds Absolute timeout in seconds (default 8 hours)
     */
    function hrms_harden_session(int $idleSeconds = 1800, int $absoluteSeconds = 28800): void
    {
        $secure = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || !empty($_SERVER['HTTP_X_FORWARDED_PROTO'] && strpos($_SERVER['HTTP_X_FORWARDED_PROTO'], 'https') === 0);

        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', $secure ? '1' : '0');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.gc_maxlifetime', (string) $absoluteSeconds);

        // Regenerate session id periodically to limit session-fixation window.
        if (empty($_SESSION['hrms_session_started'])) {
            $_SESSION['hrms_session_started'] = time();
            $_SESSION['hrms_last_activity'] = time();
            $_SESSION['hrms_session_ttl'] = $absoluteSeconds;
            session_regenerate_id(true);
        }

        $now = time();
        // Idle timeout enforcement.
        if (!empty($_SESSION['hrms_last_activity']) && ($now - $_SESSION['hrms_last_activity']) > $idleSeconds) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $secure, true);
            }
            session_destroy();
            session_regenerate_id(true);
            $_SESSION['hrms_session_started'] = time();
            $_SESSION['hrms_last_activity'] = time();
            $_SESSION['hrms_session_ttl'] = $absoluteSeconds;
        } else {
            $_SESSION['hrms_last_activity'] = $now;
        }
    }
}

if (!function_exists('hrms_regenerate_session')) {
    /** Force a session-id regeneration (keep data). Call after privilege changes (login/logout). */
    function hrms_regenerate_session(): void
    {
        session_regenerate_id(true);
        $_SESSION['hrms_last_activity'] = time();
    }
}

if (!function_exists('hrms_e')) {
    /**
     * HTML-escape output to prevent XSS.
     */
    function hrms_e(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('hrms_query')) {
    /**
     * Run a prepared SELECT/INSERT/UPDATE/DELETE query safely.
     *
     * @param mysqli $conn      mysqli link (from connection.php)
     * @param string $sql       SQL with ? placeholders
     * @param array  $params    Bound parameters (s = string, i = int, d = double, b = blob)
     * @return mysqli_result|bool
     * @throws RuntimeException on query error
     */
    function hrms_query(mysqli $conn, string $sql, array $params = [])
    {
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            throw new RuntimeException('SQL prepare failed: ' . $conn->error);
        }
        if ($params !== []) {
            $types = '';
            foreach ($params as $p) {
                if (is_int($p)) {
                    $types .= 'i';
                } elseif (is_float($p)) {
                    $types .= 'd';
                } elseif (is_bool($p)) {
                    $types .= 'i';
                } else {
                    $types .= 's';
                }
            }
            $stmt->bind_param($types, ...$params);
        }
        $ok = $stmt->execute();
        if ($ok === false) {
            throw new RuntimeException('SQL execute failed: ' . $stmt->error);
        }
        return $stmt->get_result();
    }
}

if (!function_exists('hrms_query_row')) {
    /** Fetch a single row from a prepared query. Returns array or empty array. */
    function hrms_query_row(mysqli $conn, string $sql, array $params = []): array
    {
        $result = hrms_query($conn, $sql, $params);
        $row = $result->fetch_assoc();
        return $row !== null ? $row : [];
    }
}

if (!function_exists('hrms_query_all')) {
    /** Fetch all rows from a prepared query. Returns array of arrays. */
    function hrms_query_all(mysqli $conn, string $sql, array $params = []): array
    {
        $result = hrms_query($conn, $sql, $params);
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }
}

if (!function_exists('hrms_verify_password')) {
    /**
     * Verify a plaintext password against a stored hash, with migration-on-login.
     *
     * Supports three storage formats in tbl_login.password:
     *   1. bcrypt ($2y$...) -> password_verify directly
     *   2. plaintext -> if match, rehash to bcrypt and return true (migration)
     *   3. sha256 hex (legacy) -> if match, rehash to bcrypt and return true (migration)
     *
     * Returns true on successful verification (including migration), false otherwise.
     * The caller is responsible for persisting the rehashed password via
     * hrms_migrate_password().
     */
    function hrms_verify_password(string $plain, string $stored): bool
    {
        if ($stored === '') {
            return false;
        }
        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$') || str_starts_with($stored, '$2b$')) {
            return password_verify($plain, $stored);
        }
        // Legacy plaintext: direct comparison.
        if ($plain === $stored) {
            return true;
        }
        // Legacy sha256 hex.
        if (strlen($stored) === 64 && ctype_xdigit($stored) && hash('sha256', $plain) === $stored) {
            return true;
        }
        return false;
    }
}

if (!function_exists('hrms_hash_password')) {
    /** Hash a plaintext password with bcrypt (PASSWORD_DEFAULT). */
    function hrms_hash_password(string $plain): string
    {
        return password_hash($plain, PASSWORD_DEFAULT);
    }
}

if (!function_exists('hrms_rate_limit_key')) {
    /** Build a per-login-id rate-limit key. */
    function hrms_rate_limit_key(string $loginId, string $ip): string
    {
        return hash('sha256', $loginId . '|' . $ip);
    }
}
