<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/ActivityLog.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

$input = json_decode(file_get_contents('php://input') ?: '', true);
$data = is_array($input) ? $input : $_POST;

$csrfToken = (string) ($data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
if (!verifyCsrfToken($csrfToken)) {
    jsonResponse(['success' => false, 'message' => 'Invalid CSRF token'], 403);
}

$id = isset($data['id']) ? (int) $data['id'] : 0;
$status = trim((string) ($data['status'] ?? ''));

if ($id <= 0 || !in_array($status, ['Pending', 'In Progress', 'Completed'], true)) {
    jsonResponse(['success' => false, 'message' => 'Invalid assignment ID or status'], 422);
}

$userId = (int) currentUserId();
$db = Database::getInstance()->getConnection();

try {
    $check = $db->prepare("SELECT id, title FROM assignments WHERE id = :id AND user_id = :user_id");
    $check->execute([':id' => $id, ':user_id' => $userId]);
    $assignment = $check->fetch(PDO::FETCH_ASSOC);

    if (!$assignment) {
        jsonResponse(['success' => false, 'message' => 'Assignment not found'], 404);
    }

    $stmt = $db->prepare(
        "UPDATE assignments
         SET status = :status,
             completed_at = CASE WHEN :status = 'Completed' THEN COALESCE(completed_at, NOW()) ELSE NULL END
         WHERE id = :id AND user_id = :user_id"
    );
    $stmt->execute([
        ':status'  => $status,
        ':id'      => $id,
        ':user_id' => $userId,
    ]);

    try {
        $logger = new ActivityLog();
        $logger->log($userId, 'status_change', "Changed assignment #{$id} ({$assignment['title']}) status to {$status}");
    } catch (Throwable $e) {
        error_log('ActivityLog failed in status.php: ' . $e->getMessage());
    }

    jsonResponse(['success' => true, 'id' => $id, 'status' => $status, 'message' => 'Status updated']);
} catch (Throwable $e) {
    error_log('api/status.php error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Server error'], 500);
}