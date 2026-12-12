<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Assignment.php';

requireLogin();

if (currentUserRole() === 'admin') {
    redirect(BASE_URL . '/admin/dashboard.php');
}

$assignmentModel = new Assignment();
$userId = (int) currentUserId();
$assignments = $assignmentModel->getAllByUserId($userId);

// Filter parameters (matching assignments.php)
$search = trim($_GET['search'] ?? '');
$courseFilter = isset($_GET['course']) && is_numeric($_GET['course']) ? (int) $_GET['course'] : 0;
$categoryFilter = isset($_GET['category']) && is_numeric($_GET['category']) ? (int) $_GET['category'] : 0;
$statusFilter = $_GET['status'] ?? '';
$priorityFilter = $_GET['priority'] ?? '';

$allowedStatuses = ['Pending', 'In Progress', 'Completed'];
$allowedPriorities = ['High', 'Medium', 'Low'];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}
if (!in_array($priorityFilter, $allowedPriorities, true)) {
    $priorityFilter = '';
}

if ($search !== '') {
    $assignments = array_filter($assignments, function ($assignment) use ($search) {
        $title = strtolower(trim((string)($assignment['title'] ?? '')));
        $description = strtolower(trim((string)($assignment['description'] ?? '')));
        $keyword = strtolower(trim($search));
        return strpos($title, $keyword) !== false || strpos($description, $keyword) !== false;
    });
}

if ($courseFilter > 0) {
    $assignments = array_filter($assignments, fn($a) => (int)($a['course_id'] ?? 0) === $courseFilter);
}

if ($categoryFilter > 0) {
    $assignments = array_filter($assignments, fn($a) => (int)($a['category_id'] ?? 0) === $categoryFilter);
}

if ($statusFilter !== '') {
    $assignments = array_filter($assignments, fn($a) => ($a['status'] ?? '') === $statusFilter);
}

if ($priorityFilter !== '') {
    $assignments = array_filter($assignments, fn($a) => ($a['priority'] ?? '') === $priorityFilter);
}

$filename = 'assignments_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// UTF-8 BOM so Excel opens text cleanly
fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'ID',
    'Title',
    'Description',
    'Course Code',
    'Course Name',
    'Category',
    'Deadline',
    'Priority',
    'Status'
]);

foreach ($assignments as $row) {
    fputcsv($output, [
        $row['id'] ?? '',
        $row['title'] ?? '',
        $row['description'] ?? '',
        $row['course_code'] ?? '',
        $row['course_name'] ?? '',
        $row['category_name'] ?? '',
        $row['deadline'] ?? '',
        $row['priority'] ?? '',
        $row['status'] ?? ''
    ]);
}

fclose($output);
exit;