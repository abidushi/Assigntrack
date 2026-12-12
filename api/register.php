<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

// Load existing project helpers and User model (reuses existing DB connection)
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../classes/User.php';

/**
 * Helper to send a standardized JSON response with an HTTP status code and exit.
 */
function sendJsonResponse(int $statusCode, bool $success, string $message, array $extra = []): void
{
    http_response_code($statusCode);
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message,
    ], $extra));
    exit;
}

// 1. Accept POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(405, false, 'Method Not Allowed. Only POST requests are accepted.');
}

// 2. Start the session using your existing auth.php
if (function_exists('startSecureSession')) {
    startSecureSession();
} elseif (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 3. Validate the CSRF token using your existing csrf.php
$csrfToken = $_POST['csrf_token'] ?? '';
$isValidCsrf = false;

if (function_exists('verifyCsrfToken')) {
    $isValidCsrf = verifyCsrfToken($csrfToken);
} elseif (function_exists('validateCsrfToken')) {
    $isValidCsrf = validateCsrfToken($csrfToken);
} elseif (function_exists('verify_csrf_token')) {
    $isValidCsrf = verify_csrf_token($csrfToken);
} elseif (!empty($_SESSION['csrf_token']) && is_string($csrfToken)) {
    $isValidCsrf = hash_equals($_SESSION['csrf_token'], $csrfToken);
}

if (!$isValidCsrf) {
    sendJsonResponse(403, false, 'Invalid or expired security token. Please refresh the page and try again.');
}

// 4. Retrieve and sanitize inputs (Explicitly ignore any 'role' from $_POST)
$name            = trim((string) ($_POST['name'] ?? ''));
$email           = strtolower(trim((string) ($_POST['email'] ?? '')));
$password        = (string) ($_POST['password'] ?? '');
$confirmPassword = (string) ($_POST['confirm_password'] ?? '');

// 5. Server-side validation (Name, Email, Password, and Confirmation)
if ($name === '' || $email === '' || $password === '' || $confirmPassword === '') {
    sendJsonResponse(422, false, 'All fields are required.');
}

if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    sendJsonResponse(422, false, 'Full name must be between 2 and 100 characters.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJsonResponse(422, false, 'Please enter a valid email address.');
}

if (strlen($password) < 8) {
    sendJsonResponse(422, false, 'Password must be at least 8 characters long.');
}

if ($password !== $confirmPassword) {
    sendJsonResponse(422, false, 'Passwords do not match.');
}

// 6. Process registration via existing User.php class
try {
    $user = new User();

    // Check duplicate email explicitly for a 409 Conflict status
    if ($user->emailExists($email)) {
        sendJsonResponse(409, false, 'This email address is already registered.');
    }

    // Assign default role strictly as 'student' on the server
    // User::register() hashes the password with password_hash() and uses prepared statements
    $result = $user->register($name, $email, $password, 'student');

    if ($result['success']) {
        sendJsonResponse(201, true, 'Account created successfully! Redirecting to login...', [
            'redirect' => 'login.php',
        ]);
    }

    sendJsonResponse(400, false, $result['message'] ?? 'Registration could not be completed.');

} catch (Throwable $e) {
    // Log internal details safely without exposing stack traces or DB info to the client
    error_log('AssignTrack Register API Error: ' . $e->getMessage());
    sendJsonResponse(500, false, 'An internal server error occurred. Please try again later.');
}