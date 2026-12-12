<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Database.php';

requireLogin();

if (currentUserRole() !== 'admin') {
    redirect(BASE_URL . '/student/dashboard.php');
}

$db = Database::getInstance()->getConnection();

$totalUsers = (int) $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalAssignments = (int) $db->query("SELECT COUNT(*) FROM assignments")->fetchColumn();
$pendingAssignments = (int) $db->query("SELECT COUNT(*) FROM assignments WHERE status = 'Pending'")->fetchColumn();
$completedAssignments = (int) $db->query("SELECT COUNT(*) FROM assignments WHERE status = 'Completed'")->fetchColumn();

$adminName = $_SESSION['full_name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | AssignTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php">AssignTrack Admin</a>
        <div class="d-flex align-items-center gap-3">
            <a href="users.php" class="btn btn-outline-light btn-sm">Manage Users</a>
            <form action="<?= e(BASE_URL) ?>/logout.php" method="POST" class="m-0">
                <?= csrfField() ?>
                <button type="submit" class="btn btn-danger btn-sm">Logout</button>
            </form>
        </div>
    </div>
</nav>

<div class="container py-4">
    <h2 class="mb-1">Welcome, <?= e($adminName) ?>!</h2>
    <p class="text-muted mb-4">System-wide overview of users and assignments.</p>

    <div class="row g-3">
        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted small">Total Users</div>
                    <div class="fs-2 fw-bold text-primary"><?= $totalUsers ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted small">Total Assignments</div>
                    <div class="fs-2 fw-bold text-dark"><?= $totalAssignments ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted small">Pending Assignments</div>
                    <div class="fs-2 fw-bold text-warning"><?= $pendingAssignments ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted small">Completed Assignments</div>
                    <div class="fs-2 fw-bold text-success"><?= $completedAssignments ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>