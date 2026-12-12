<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Assignment.php';

requireLogin();

if (currentUserRole() === 'admin') {
    redirect(BASE_URL . '/admin/dashboard.php');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$assignmentModel = new Assignment();
$db = Database::getConnection();
$userId = currentUserId();

// Fetch user's courses and categories for filter dropdowns
$stmtCourses = $db->prepare("SELECT id, course_code, course_name FROM courses WHERE user_id = :uid ORDER BY course_code ASC");
$stmtCourses->execute([':uid' => $userId]);
$courses = $stmtCourses->fetchAll(PDO::FETCH_ASSOC);

$stmtCategories = $db->prepare("SELECT id, category_name FROM categories WHERE user_id = :uid ORDER BY category_name ASC");
$stmtCategories->execute([':uid' => $userId]);
$categories = $stmtCategories->fetchAll(PDO::FETCH_ASSOC);

$assignments = $assignmentModel->getAllByUserId($userId);

// Escape output helper
function escapeValue($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Search and filter values
$search = trim($_GET['search'] ?? '');
$courseFilter = isset($_GET['course']) && is_numeric($_GET['course']) ? (int) $_GET['course'] : 0;
$categoryFilter = isset($_GET['category']) && is_numeric($_GET['category']) ? (int) $_GET['category'] : 0;
$statusFilter = $_GET['status'] ?? '';
$priorityFilter = $_GET['priority'] ?? '';
$sort = $_GET['sort'] ?? 'deadline_asc';

$allowedStatuses = ['Pending', 'In Progress', 'Completed'];
$allowedPriorities = ['High', 'Medium', 'Low'];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

if (!in_array($priorityFilter, $allowedPriorities, true)) {
    $priorityFilter = '';
}

// Apply Search
if ($search !== '') {
    $assignments = array_filter($assignments, function ($assignment) use ($search) {
        $title = strtolower(trim((string)($assignment['title'] ?? '')));
        $description = strtolower(trim((string)($assignment['description'] ?? '')));
        $keyword = strtolower(trim($search));

        return strpos($title, $keyword) !== false
            || strpos($description, $keyword) !== false;
    });
}

// Apply Course Filter
if ($courseFilter > 0) {
    $assignments = array_filter($assignments, function ($assignment) use ($courseFilter) {
        return (int)($assignment['course_id'] ?? 0) === $courseFilter;
    });
}

// Apply Category Filter
if ($categoryFilter > 0) {
    $assignments = array_filter($assignments, function ($assignment) use ($categoryFilter) {
        return (int)($assignment['category_id'] ?? 0) === $categoryFilter;
    });
}

// Apply Status Filter
if ($statusFilter !== '') {
    $assignments = array_filter($assignments, function ($assignment) use ($statusFilter) {
        return ($assignment['status'] ?? '') === $statusFilter;
    });
}

// Apply Priority Filter
if ($priorityFilter !== '') {
    $assignments = array_filter($assignments, function ($assignment) use ($priorityFilter) {
        return ($assignment['priority'] ?? '') === $priorityFilter;
    });
}

// Sorting
$allowedSorts = ['deadline_asc', 'deadline_desc', 'created_desc', 'title_asc', 'priority_desc'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'deadline_asc';
}

$priorityOrder = ['High' => 3, 'Medium' => 2, 'Low' => 1];

usort($assignments, function ($a, $b) use ($sort, $priorityOrder) {
    switch ($sort) {
        case 'deadline_desc':
            return strtotime($b['deadline']) <=> strtotime($a['deadline']);
        case 'created_desc':
            return strtotime($b['created_at']) <=> strtotime($a['created_at']);
        case 'title_asc':
            return strcasecmp($a['title'], $b['title']);
        case 'priority_desc':
            return ($priorityOrder[$b['priority']] ?? 0) <=> ($priorityOrder[$a['priority']] ?? 0);
        case 'deadline_asc':
        default:
            return strtotime($a['deadline']) <=> strtotime($b['deadline']);
    }
});

// Pagination
$perPage = 10;
$totalAssignments = count($assignments);
$totalPages = max(1, (int) ceil($totalAssignments / $perPage));
$currentPage = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
$currentPage = max(1, min($currentPage, $totalPages));

$offset = ($currentPage - 1) * $perPage;
$paginatedAssignments = array_slice($assignments, $offset, $perPage);

$startNumber = $totalAssignments > 0 ? $offset + 1 : 0;
$endNumber = min($offset + $perPage, $totalAssignments);

// Build query string helper for pagination & CSV export
function buildQueryString(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    return http_build_query(array_filter($params, fn($v) => $v !== '' && $v !== null && $v !== 0));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Assignments | AssignTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        body {
            background: #f1f5f9;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .main-card {
            max-width: 1180px;
            margin: 35px auto;
            padding: 25px;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,.06);
        }
        .filter-box {
            background: #f8fafc;
            padding: 18px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            margin-bottom: 24px;
        }
        .priority-high { color: #dc2626; font-weight: 600; }
        .priority-medium { color: #d97706; font-weight: 600; }
        .priority-low { color: #16a34a; font-weight: 600; }
        .badge-overdue { background-color: #fee2e2; color: #b91c1c; font-size: 0.75rem; }
        .badge-duesoon { background-color: #fef3c7; color: #b45309; font-size: 0.75rem; }
        .status-select { min-width: 135px; }
    </style>
</head>
<body>

<div class="container main-card">
    <div class="mb-3">
        <a href="dashboard.php" class="text-decoration-none fw-medium">&larr; Back to Dashboard</a>
    </div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="mb-1 fw-bold">My Assignments</h2>
            <p class="text-muted mb-0">Manage and track your academic tasks, deadlines, and progress.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="../api/export.php?<?= escapeValue(buildQueryString(['page' => null])) ?>" class="btn btn-outline-success">
                Export CSV
            </a>
            <a href="add_assignment.php" class="btn btn-primary">
                + Add Assignment
            </a>
        </div>
    </div>

    <!-- Alert container for Fetch API messages -->
    <div id="ajaxAlert" class="alert d-none" role="alert"></div>

    <!-- Search, Filter and Sort -->
    <div class="filter-box">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control" placeholder="Search title or description..." value="<?= escapeValue($search) ?>">
            </div>

            <div class="col-md-2">
                <select name="course" class="form-select">
                    <option value="">All Courses</option>
                    <?php foreach ($courses as $course): ?>
                        <option value="<?= (int)$course['id'] ?>" <?= $courseFilter === (int)$course['id'] ? 'selected' : '' ?>>
                            <?= escapeValue($course['course_code']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <select name="category" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= $categoryFilter === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= escapeValue($cat['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <?php foreach ($allowedStatuses as $status): ?>
                        <option value="<?= escapeValue($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>>
                            <?= escapeValue($status) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-1">
                <select name="priority" class="form-select">
                    <option value="">Priority</option>
                    <?php foreach ($allowedPriorities as $priority): ?>
                        <option value="<?= escapeValue($priority) ?>" <?= $priorityFilter === $priority ? 'selected' : '' ?>>
                            <?= escapeValue($priority) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <select name="sort" class="form-select">
                    <option value="deadline_asc" <?= $sort === 'deadline_asc' ? 'selected' : '' ?>>Deadline: Earliest</option>
                    <option value="deadline_desc" <?= $sort === 'deadline_desc' ? 'selected' : '' ?>>Deadline: Latest</option>
                    <option value="created_desc" <?= $sort === 'created_desc' ? 'selected' : '' ?>>Recently Added</option>
                    <option value="title_asc" <?= $sort === 'title_asc' ? 'selected' : '' ?>>Title (A–Z)</option>
                    <option value="priority_desc" <?= $sort === 'priority_desc' ? 'selected' : '' ?>>Priority: High–Low</option>
                </select>
            </div>

            <div class="col-12 d-flex justify-content-end gap-2 mt-2">
                <a href="assignments.php" class="btn btn-secondary btn-sm">Reset</a>
                <button type="submit" class="btn btn-primary btn-sm px-3">Apply Filters</button>
            </div>
        </form>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2 text-muted small">
        <span>Showing <?= $startNumber ?>–<?= $endNumber ?> of <?= $totalAssignments ?> assignments</span>
    </div>

    <!-- Assignments Table -->
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Title</th>
                    <th>Course</th>
                    <th>Category</th>
                    <th>Deadline</th>
                    <th>Priority</th>
                    <th>Status (Quick Update)</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($paginatedAssignments)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            No assignments found matching your criteria. <a href="add_assignment.php">Create one now</a>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php
                    $now = time();
                    $twoDaysLater = $now + (2 * 86400);
                    ?>
                    <?php foreach ($paginatedAssignments as $item): ?>
                        <?php
                        $deadlineTs = strtotime($item['deadline']);
                        $isCompleted = ($item['status'] === 'Completed');
                        $isOverdue = (!$isCompleted && $deadlineTs < $now);
                        $isDueSoon = (!$isCompleted && !$isOverdue && $deadlineTs <= $twoDaysLater);

                        $priorityClass = match ($item['priority']) {
                            'High'   => 'priority-high',
                            'Low'    => 'priority-low',
                            default  => 'priority-medium',
                        };
                        ?>
                        <tr>
                            <td>
                                <a href="assignment.php?id=<?= (int)$item['id'] ?>" class="fw-semibold text-decoration-none text-dark">
                                    <?= escapeValue($item['title']) ?>
                                </a>
                                <?php if ($isOverdue): ?>
                                    <span class="badge badge-overdue ms-1">Overdue</span>
                                <?php elseif ($isDueSoon): ?>
                                    <span class="badge badge-duesoon ms-1">Due Soon</span>
                                <?php endif; ?>
                                <?php if (!empty($item['description'])): ?>
                                    <div class="text-muted small text-truncate" style="max-width: 260px;">
                                        <?= escapeValue($item['description']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($item['course_code'])): ?>
                                    <span class="badge bg-light text-dark border"><?= escapeValue($item['course_code']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= !empty($item['category_name']) ? escapeValue($item['category_name']) : '<span class="text-muted small">—</span>' ?>
                            </td>
                            <td class="small">
                                <?= date('M d, Y h:i A', $deadlineTs) ?>
                            </td>
                            <td>
                                <span class="<?= $priorityClass ?>"><?= escapeValue($item['priority']) ?></span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <select class="form-select form-select-sm status-select"
                                            data-id="<?= (int)$item['id'] ?>"
                                            aria-label="Change status">
                                        <?php foreach ($allowedStatuses as $st): ?>
                                            <option value="<?= escapeValue($st) ?>" <?= $item['status'] === $st ? 'selected' : '' ?>>
                                                <?= escapeValue($st) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="spinner-border spinner-border-sm text-primary d-none status-spinner" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                </div>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="edit_assignment.php?id=<?= (int)$item['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <form method="POST" action="delete_assignment.php" class="d-inline" onsubmit="return confirm('Delete this assignment?');">
                                        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                        <input type="hidden" name="csrf_token" value="<?= escapeValue($_SESSION['csrf_token']) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <nav aria-label="Assignment pagination" class="mt-4">
            <ul class="pagination justify-content-center mb-0">
                <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?<?= escapeValue(buildQueryString(['page' => $currentPage - 1])) ?>">Previous</a>
                </li>
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
                        <a class="page-link" href="?<?= escapeValue(buildQueryString(['page' => $p])) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?<?= escapeValue(buildQueryString(['page' => $currentPage + 1])) ?>">Next</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<script>
const CSRF_TOKEN = <?= json_encode($_SESSION['csrf_token']) ?>;

function showAlert(message, type = 'success') {
    const alertBox = document.getElementById('ajaxAlert');
    alertBox.className = `alert alert-${type}`;
    alertBox.textContent = message;
    alertBox.classList.remove('d-none');
    setTimeout(() => alertBox.classList.add('d-none'), 3000);
}

document.querySelectorAll('.status-select').forEach(select => {
    select.dataset.prevValue = select.value;

    select.addEventListener('change', async function () {
        const assignmentId = this.dataset.id;
        const newStatus = this.value;
        const prevStatus = this.dataset.prevValue;
        const spinner = this.parentElement.querySelector('.status-spinner');

        this.disabled = true;
        spinner.classList.remove('d-none');

        try {
            const response = await fetch('../api/status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': CSRF_TOKEN
                },
                body: JSON.stringify({
                    id: assignmentId,
                    status: newStatus,
                    csrf_token: CSRF_TOKEN
                })
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Failed to update status.');
            }

            this.dataset.prevValue = newStatus;
            showAlert(`Status updated to "${newStatus}".`, 'success');
        } catch (error) {
            this.value = prevStatus;
            showAlert(error.message || 'Something went wrong, try again.', 'danger');
        } finally {
            this.disabled = false;
            spinner.classList.add('d-none');
        }
    });
});
</script>

</body>
</html>