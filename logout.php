<?php
/**
 * HRMS — Logout.
 * Destroys the session securely and redirects to the login page.
 */

declare(strict_types=1);

session_start();
require_once 'security.php';

// Clear all session data.
$_SESSION = [];

// Kill the session cookie.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $secure, true);
}

// Invalidate the server-side session.
session_destroy();

// Regenerate a fresh id so no residual session state remains.
session_regenerate_id(true);

header("Location: index.php");
exit;
