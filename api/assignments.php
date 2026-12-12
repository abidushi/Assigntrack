<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/ActivityLog.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

$userId = (int) currentUserId();
$db = Database::getInstance()->getConnection();
$logger = new ActivityLog();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function logAssignmentActivity(ActivityLog $logger, int $userId, string $action, string $details): void
{
    try {
        $logger->log($userId, $action, $details);
    } catch (Throwable $e) {
        error_log('ActivityLog failed: ' . $e->getMessage());
    }
}

try {
    if ($method === 'GET') {
        $search = trim((string) ($_GET['search'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));

        $sql = "SELECT id, user_id, course_id, category_id, title, description, deadline, priority, status, completed_at, created_at, updated_at
                FROM assignments
                WHERE user_id = :user_id";
        $params = [':user_id' => $userId];

        if ($search !== '') {
            $sql .= " AND title LIKE :search";
            $params[':search'] = '%' . $search . '%';
        }

        if ($status !== '' && in_array($status, ['Pending', 'In Progress', 'Completed'], true)) {
            $sql .= " AND status = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY deadline ASC, id DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        jsonResponse(['success' => true, 'data' => $rows]);
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input') ?: '', true);
        $data = is_array($input) ? $input : $_POST;

        $csrfToken = (string) ($data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        if (!verifyCsrfToken($csrfToken)) {
            jsonResponse(['success' => false, 'message' => 'Invalid CSRF token'], 403);
        }

        $title = trim((string) ($data['title'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $deadline = trim((string) ($data['deadline'] ?? ''));
        $priority = trim((string) ($data['priority'] ?? 'Medium'));
        $status = trim((string) ($data['status'] ?? 'Pending'));

        if ($title === '') {
            jsonResponse(['success' => false, 'message' => 'Title is required'], 422);
        }

        if (!in_array($priority, ['Low', 'Medium', 'High'], true)) {
            $priority = 'Medium';
        }
        if (!in_array($status, ['Pending', 'In Progress', 'Completed'], true)) {
            $status = 'Pending';
        }

        $stmt = $db->prepare(
            "INSERT INTO assignments (user_id, title, description, deadline, priority, status)
             VALUES (:user_id, :title, :description, :deadline, :priority, :status)"
        );
        $stmt->execute([
            ':user_id'     => $userId,
            ':title'       => $title,
            ':description' => $description !== '' ? $description : null,
            ':deadline'    => $deadline !== '' ? $deadline : null,
            ':priority'    => $priority,
            ':status'      => $status,
        ]);

        $newId = (int) $db->lastInsertId();
        logAssignmentActivity($logger, $userId, 'create_assignment', "Created assignment #{$newId}: {$title}");

        jsonResponse(['success' => true, 'id' => $newId, 'message' => 'Assignment created'], 201);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $input = json_decode(file_get_contents('php://input') ?: '', true);
        $data = is_array($input) ? $input : [];

        $csrfToken = (string) ($data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        if (!verifyCsrfToken($csrfToken)) {
            jsonResponse(['success' => false, 'message' => 'Invalid CSRF token'], 403);
        }

        $id = isset($data['id']) ? (int) $data['id'] : 0;
        if ($id <= 0) {
            jsonResponse(['success' => false, 'message' => 'Valid assignment ID is required'], 422);
        }

        $check = $db->prepare("SELECT id, title FROM assignments WHERE id = :id AND user_id = :user_id");
        $check->execute([':id' => $id, ':user_id' => $userId]);
        $existing = $check->fetch(PDO::FETCH_ASSOC);

        if (!$existing) {
            jsonResponse(['success' => false, 'message' => 'Assignment not found'], 404);
        }

        $title = trim((string) ($data['title'] ?? $existing['title']));
        $description = array_key_exists('description', $data) ? trim((string) $data['description']) : null;
        $deadline = array_key_exists('deadline', $data) ? trim((string) $data['deadline']) : null;
        $priority = trim((string) ($data['priority'] ?? 'Medium'));
        $status = trim((string) ($data['status'] ?? 'Pending'));

        if ($title === '') {
            jsonResponse(['success' => false, 'message' => 'Title cannot be empty'], 422);
        }

        if (!in_array($priority, ['Low', 'Medium', 'High'], true)) {
            $priority = 'Medium';
        }
        if (!in_array($status, ['Pending', 'In Progress', 'Completed'], true)) {
            $status = 'Pending';
        }

        $stmt = $db->prepare(
            "UPDATE assignments
             SET title = :title,
                 description = COALESCE(:description, description),
                 deadline = COALESCE(:deadline, deadline),
                 priority = :priority,
                 status = :status,
                 completed_at = CASE WHEN :status = 'Completed' THEN COALESCE(completed_at, NOW()) ELSE NULL END
             WHERE id = :id AND user_id = :user_id"
        );
        $stmt->execute([
            ':title'       => $title,
            ':description' => $description === '' ? null : $description,
            ':deadline'    => $deadline === '' ? null : $deadline,
            ':priority'    => $priority,
            ':status'      => $status,
            ':id'          => $id,
            ':user_id'     => $userId,
        ]);

        logAssignmentActivity($logger, $userId, 'update_assignment', "Updated assignment #{$id}: {$title}");

        jsonResponse(['success' => true, 'message' => 'Assignment updated']);
    }

    if ($method === 'DELETE') {
        $input = json_decode(file_get_contents('php://input') ?: '', true);
        $data = is_array($input) ? $input : $_GET;

        $csrfToken = (string) ($data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        if (!verifyCsrfToken($csrfToken)) {
            jsonResponse(['success' => false, 'message' => 'Invalid CSRF token'], 403);
        }

        $id = isset($data['id']) ? (int) $data['id'] : 0;
        if ($id <= 0) {
            jsonResponse(['success' => false, 'message' => 'Valid assignment ID is required'], 422);
        }

        $check = $db->prepare("SELECT id, title FROM assignments WHERE id = :id AND user_id = :user_id");
        $check->execute([':id' => $id, ':user_id' => $userId]);
        $existing = $check->fetch(PDO::FETCH_ASSOC);

        if (!$existing) {
            jsonResponse(['success' => false, 'message' => 'Assignment not found'], 404);
        }

        $stmt = $db->prepare("DELETE FROM assignments WHERE id = :id AND user_id = :user_id");
        $stmt->execute([':id' => $id, ':user_id' => $userId]);

        logAssignmentActivity($logger, $userId, 'delete_assignment', "Deleted assignment #{$id}: {$existing['title']}");

        jsonResponse(['success' => true, 'message' => 'Assignment deleted']);
    }

    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
} catch (Throwable $e) {
    error_log('api/assignments.php error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Server error'], 500);
}