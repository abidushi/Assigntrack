<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

// Load existing project helpers and User model (reuses existing DB connection)
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../classes/User.php';

// 1. Accept POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method Not Allowed. Only POST requests are accepted.',
    ]);
    exit;
}

// 2. Start session using your existing auth.php session handling
if (function_exists('startSecureSession')) {
    startSecureSession();
} elseif (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Read incoming data (supports JSON payload from Fetch API or standard form POST)
$rawInput = file_get_contents('php://input');
$jsonData = [];
if (is_string($rawInput) && trim($rawInput) !== '') {
    $decoded = json_decode($rawInput, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $jsonData = $decoded;
    }
}

$input = !empty($jsonData) ? $jsonData : $_POST;

// 3. Validate the CSRF token using your existing csrf.php helper
$csrfToken   = $input['csrf_token'] ?? '';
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
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid or expired security token. Please refresh the page and try again.',
    ]);
    exit;
}

// 4. Validate email and password
$email    = strtolower(trim((string) ($input['email'] ?? '')));
$password = (string) ($input['password'] ?? '');

if ($email === '' || $password === '') {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Email address and password are required.',
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid email address.',
    ]);
    exit;
}

// 5. Authenticate via existing User.php class (verifies password using password_verify())
try {
    $userModel = new User();
    $authResult = $userModel->login($email, $password);

    if (!$authResult['success'] || empty($authResult['user'])) {
        // Generic message prevents revealing whether the email exists
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid email or password.',
        ]);
        exit;
    }

    $authenticatedUser = $authResult['user'];

    // 6. Regenerate session ID after successful login to prevent session fixation
    session_regenerate_id(true);

    // 7. Store user ID, name, and role in the session
    $_SESSION['user_id']   = (int) $authenticatedUser['id'];
    $_SESSION['user_name'] = (string) $authenticatedUser['name'];
    $_SESSION['user_role'] = (string) ($authenticatedUser['role'] ?? 'student');
    $_SESSION['logged_in'] = true;

    // Determine destination based on normalized role
    $role = strtolower((string) $_SESSION['user_role']);
    $redirectUrl = ($role === 'admin') ? 'admin/dashboard.php' : 'student/dashboard.php';

    http_response_code(200);
    echo json_encode([
        'success'  => true,
        'message'  => 'Login successful! Redirecting...',
        'redirect' => $redirectUrl,
        'user'     => [
            'id'   => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'],
            'role' => $_SESSION['user_role'],
        ],
    ]);

} catch (Throwable $e) {
    // Log error internally without exposing sensitive details or stack traces to the client
    error_log('AssignTrack Login API Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An unexpected error occurred while signing in. Please try again later.',
    ]);
}