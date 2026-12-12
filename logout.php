<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

// Start secure session.
if (function_exists('startSecureSession')) {
    startSecureSession();
} elseif (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Accept POST requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php', true, 303);
    exit;
}

// Check authentication.
if (!function_exists('isLoggedIn') || !isLoggedIn()) {
    header('Location: login.php', true, 303);
    exit;
}

// Verify CSRF token using your existing helper.
if (!csrfIsValid()) {
    http_response_code(403);
    exit('Invalid CSRF token. Please refresh the page.');
}

// Clear session data.
$_SESSION = [];

// Remove session cookie.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $params['path'] ?: '/',
        'domain'   => $params['domain'] ?: '',
        'secure'   => (bool) $params['secure'],
        'httponly' => (bool) $params['httponly'],
        'samesite' => $params['samesite'] ?: 'Lax',
    ]);
}

// Destroy session.
session_destroy();

// Redirect to login.
header('Location: login.php', true, 303);
exit;