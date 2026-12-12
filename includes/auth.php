<?php
/**
 * includes/auth.php
 * Session and access-control helpers for AssignTrack.
 *
 * Put this at the very top of every protected page or API file, BEFORE any
 * HTML output:   require_once __DIR__ . '/../includes/auth.php';
 */

declare(strict_types=1);

// csrf.php also loads functions.php (e(), redirect(), jsonResponse()) and config.php.
require_once __DIR__ . '/csrf.php';

/**
 * Start the PHP session with secure cookie settings.
 * This is the ONE place where session settings live (csrf.php uses it too).
 */
function startSecureSession(): void
{
    // Already running? Then there is nothing to do.
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // The "Secure" cookie flag only works over HTTPS. XAMPP on localhost uses
    // plain http://, so we turn it on only when the request really is HTTPS.
    // (On a real server with HTTPS this switches on automatically.)
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');

    ini_set('session.use_strict_mode', '1');   // Reject session IDs the server never created.
    ini_set('session.use_only_cookies', '1');  // Never accept a session ID from the URL.
    ini_set('session.use_trans_sid', '0');     // Never put the session ID into links.

    session_set_cookie_params([
        'lifetime' => 0,          // Cookie disappears when the browser closes.
        'path'     => '/',
        'secure'   => $isHttps,   // false on http://localhost, true on HTTPS.
        'httponly' => true,       // JavaScript cannot read the cookie (limits XSS damage).
        'samesite' => 'Lax',      // Cookie is not sent on cross-site POST requests.
    ]);

    session_start();
}

/** Is a user logged in? */
function isLoggedIn(): bool
{
    startSecureSession();
    return isset($_SESSION['user_id']) && is_int($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
}

/** ID of the logged-in user, or null if nobody is logged in. */
function currentUserId(): ?int
{
    return isLoggedIn() ? $_SESSION['user_id'] : null;
}

/** Role ('student' or 'admin') of the logged-in user, or null. */
function currentUserRole(): ?string
{
    return isLoggedIn() ? (string) ($_SESSION['role'] ?? 'student') : null;
}

/** Where each role lands after login. */
function dashboardUrlForRole(?string $role): string
{
    return $role === 'admin'
        ? BASE_URL . '/admin/dashboard.php'
        : BASE_URL . '/student/dashboard.php';
}

/**
 * Log a user in. Call this from login.php ONLY AFTER:
 *   1) requireCsrf() passed, and
 *   2) password_verify() succeeded, and
 *   3) the account was checked to be active.
 *
 * $user needs the keys: id, full_name, role (from the users table).
 * Never put password_hash in the session.
 */
function loginUser(array $user): void
{
    startSecureSession();

    // IMPORTANT: create a NEW session ID now that the user is authenticated.
    // This stops "session fixation" (an attacker planting a known session ID
    // before login). "true" deletes the old session file.
    session_regenerate_id(true);

    $_SESSION['user_id']   = (int) $user['id'];
    $_SESSION['full_name'] = (string) $user['full_name'];
    $_SESSION['role']      = ($user['role'] ?? 'student') === 'admin' ? 'admin' : 'student';

    // Give the new login a fresh CSRF token too.
    csrfRegenerateToken();
}

/** Log the user out completely. Call this from logout.php. */
function logoutUser(): void
{
    startSecureSession();

    // 1) Empty the session data.
    $_SESSION = [];

    // 2) Tell the browser to delete the session cookie.
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?: 'Lax',
        ]);
    }

    // 3) Destroy the session on the server.
    session_destroy();
}

/**
 * For login.php, signup.php and index.php:
 * if the user is already logged in, send them to their dashboard.
 */
function redirectIfLoggedIn(): void
{
    if (isLoggedIn()) {
        redirect(dashboardUrlForRole(currentUserRole()));
    }
}

/**
 * Protect a student page or API endpoint (any logged-in user passes).
 *   Pages:         requireLogin();
 *   API endpoints: requireLogin(true);   // answers in JSON with HTTP 401
 *
 * NEVER call this in login.php, signup.php or logout.php, or you create
 * a redirect loop (login page -> requires login -> login page ...).
 */
function requireLogin(bool $asJson = false): void
{
    if (isLoggedIn()) {
        return;
    }

    if ($asJson) {
        jsonResponse(['success' => false, 'message' => 'Please log in to continue.'], 401);
    }

    redirect(BASE_URL . '/login.php');
}

/**
 * Protect an admin-only page or API endpoint.
 *   Pages:         requireAdmin();
 *   API endpoints: requireAdmin(true);   // JSON with 401 or 403
 *
 * Not logged in  -> login page (or 401 JSON).
 * Logged in, but not an admin -> a plain 403 "forbidden" message.
 * We do NOT redirect non-admins anywhere, so a redirect loop is impossible.
 */
function requireAdmin(bool $asJson = false): void
{
    requireLogin($asJson);

    if (currentUserRole() === 'admin') {
        return;
    }

    $message = 'Access denied. Administrator permission is required.';

    if ($asJson) {
        jsonResponse(['success' => false, 'message' => $message], 403);
    }

    http_response_code(403);
    exit($message);
}

// Start the session as soon as this file is included, so every page that
// includes auth.php has a working, secure session.
startSecureSession();