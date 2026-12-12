<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Assignment.php';

requireLogin();

if (currentUserRole() === 'admin') {
    redirect(BASE_URL . '/admin/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/student/assignments.php');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRF validation
$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit('Invalid security token. Please refresh the page and try again.');
}

// Validate assignment ID
$assignmentId = filter_input(
    INPUT_POST,
    'assignment_id',
    FILTER_VALIDATE_INT
);

if (!$assignmentId || $assignmentId <= 0) {
    http_response_code(400);
    exit('Invalid assignment ID.');
}

try {
    $assignmentModel = new Assignment();

    $deleted = $assignmentModel->delete(
        $assignmentId,
        currentUserId()
    );

    if (!$deleted) {
        http_response_code(500);
        exit('Unable to delete assignment.');
    }

    redirect(BASE_URL . '/student/assignments.php');

} catch (Throwable $e) {
    error_log('Assignment deletion failed: ' . $e->getMessage());

    http_response_code(500);
    exit('Something went wrong while deleting the assignment.');
}