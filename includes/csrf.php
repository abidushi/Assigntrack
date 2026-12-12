<?php
/**
 * includes/csrf.php
 * CSRF protection helpers for AssignTrack.
 *
 * CSRF = a malicious site tricking a logged-in user's browser into sending a
 * request to our app. A secret token (known only to our pages) stops this.
 *
 * Load with: require_once __DIR__ . '/../includes/csrf.php';
 */

declare(strict_types=1);

// Needed for e() and jsonResponse().
require_once __DIR__ . '/functions.php';

// Name of the session key that stores the token.
const CSRF_SESSION_KEY = 'csrf_token';

/**
 * Make sure a session is running.
 * - If auth.php already started one, do nothing.
 * - If auth.php defines startSecureSession(), use it, so there is ONE place
 *   for session settings.
 * - Otherwise start a session with the same secure settings (fallback).
 */
function csrfEnsureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (function_exists('startSecureSession')) {
        startSecureSession();
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    ini_set('session.use_strict_mode', '1');   // Reject unknown session IDs.
    ini_set('session.use_only_cookies', '1');  // Never accept IDs from the URL.

    session_set_cookie_params([
        'lifetime' => 0,          // Cookie ends when the browser closes.
        'path'     => '/',
        'secure'   => $isHttps,   // Secure flag only works over HTTPS.
        'httponly' => true,       // JavaScript cannot read the cookie.
        'samesite' => 'Lax',      // Not sent on cross-site POST requests.
    ]);

    session_start();
}

/**
 * Get the CSRF token for this session (creates one if needed).
 */
function csrfToken(): string
{
    csrfEnsureSession();

    $token = $_SESSION[CSRF_SESSION_KEY] ?? null;

    if (!is_string($token) || $token === '') {
        // 32 random bytes from the operating system's secure generator,
        // written as 64 hex characters.
        $token = bin2hex(random_bytes(32));
        $_SESSION[CSRF_SESSION_KEY] = $token;
    }

    return $token;
}

/**
 * Create a brand-new token. Call this right after a successful login.
 */
function csrfRegenerateToken(): string
{
    csrfEnsureSession();
    $_SESSION[CSRF_SESSION_KEY] = bin2hex(random_bytes(32));
    return $_SESSION[CSRF_SESSION_KEY];
}

/**
 * Hidden input for normal HTML forms.
 * Usage inside a form: <?= csrfField() ?>
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Meta tag that lets JavaScript (Fetch API) read the token.
 * Usage inside <head>: <?= csrfMeta() ?>
 */
function csrfMeta(): string
{
    return '<meta name="csrf-token" content="' . e(csrfToken()) . '">';
}

/**
 * Find the token the browser sent:
 * 1) the X-CSRF-Token header (Fetch API), or
 * 2) the csrf_token form field (normal forms).
 */
function csrfSubmittedToken(): ?string
{
    $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (is_string($header) && $header !== '') {
        return $header;
    }

    $field = $_POST['csrf_token'] ?? null;
    if (is_string($field) && $field !== '') {
        return $field;
    }

    return null;
}

/**
 * Check a token against the one stored in the session.
 * hash_equals() compares in constant time, so attackers cannot guess the
 * token by measuring how long the comparison takes.
 */
function csrfIsValid(?string $submitted = null): bool
{
    csrfEnsureSession();

    $submitted ??= csrfSubmittedToken();
    $stored = $_SESSION[CSRF_SESSION_KEY] ?? null;

    if (!is_string($stored) || $stored === '' || !is_string($submitted) || $submitted === '') {
        return false;
    }

    return hash_equals($stored, $submitted);
}

/**
 * Guard for pages and endpoints that change data.
 * - GET, HEAD and OPTIONS are ignored (they must never change data).
 * - Any other method needs a valid token, otherwise we stop with HTTP 403.
 *
 * Forms:     requireCsrf();
 * API files: requireCsrf(true);   // answers in JSON
 */
function requireCsrf(bool $asJson = false): void
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
        return;
    }

    if (csrfIsValid()) {
        return;
    }

    // Log the failure, but never the tokens themselves.
    error_log('CSRF check failed: ' . $method . ' ' . ($_SERVER['REQUEST_URI'] ?? ''));

    $message = 'Invalid or missing security token. Please refresh the page and try again.';

    if ($asJson) {
        jsonResponse(['success' => false, 'message' => $message], 403);
    }

    http_response_code(403);
    exit($message);
}