<?php
/**
 * HRMS — Session guard for legacy pages.
 *
 * Include this at the top of every page that requires authentication.
 * It:
 *   * Starts/hardens the session (secure/httponly/samesite cookies, regeneration)
 *   * Enforces idle + absolute timeouts
 *   * Redirects unauthenticated users to index.php (login)
 *
 * Pages must not output anything before this include.
 */

declare(strict_types=1);

session_start();
require_once 'security.php';
hrms_harden_session(idleSeconds: 1800, absoluteSeconds: 28800);

if (empty($_SESSION['loginid']) || empty($_SESSION['user_id'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'],
                  !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', true);
    }
    session_destroy();
    header("Location: index.php");
    exit;
}
