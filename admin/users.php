<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Database.php';

requireLogin();

if (currentUserRole() !== 'admin') {
    redirect(BASE_URL . '/student/dashboard.php');
}

$db = Database::getInstance()->getConnection();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request token. Please try again.';
    } else {
        $targetUserId = isset($_POST['user_id']) && is_numeric($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
        $action = $_POST['action'] ?? '';

        if ($targetUserId > 0 && $targetUserId !== (int) currentUserId() && in_array($action, ['activate', 'deactivate'], true)) {
            $newStatus = ($action === 'activate') ? 1 : 0;
            $stmt = $db->prepare("UPDATE users SET is_active = :is_active WHERE id = :id AND role != 'admin'");
            $stmt->execute([
                ':is_active' => $newStatus,
                ':id'        => $targetUserId
            ]);
            $message = 'User status updated successfully.';
        } else {
            $error = 'Unable to update user status.';
        }
    }
}

$users = $db->query("SELECT id, full_name, email, role, is_active, created_at FROM users ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users | AssignTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php">AssignTrack Admin</a>
        <div class="d-flex align-items-center gap-3">
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <form action="<?= e(BASE_URL) ?>/logout.php" method="POST" class="m-0">
                <?= csrfField() ?>
                <button type="submit" class="btn btn-danger btn-sm">Logout</button>
            </form>
        </div>
    </div>
</nav>

<div class="container py-4">
    <h2 class="mb-4">User Management</h2>

    <?php if ($message !== ''): ?>
        <div class="alert alert-success"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
        <div class="card-body table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <?php $isActive = (int)($u['is_active'] ?? 1) === 1; ?>
                        <tr>
                            <td><?= (int) $u['id'] ?></td>
                            <td><?= e($u['full_name'] ?? '') ?></td>
                            <td><?= e($u['email'] ?? '') ?></td>
                            <td><span class="badge bg-secondary"><?= e($u['role'] ?? 'student') ?></span></td>
                            <td>
                                <?php if ($isActive): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (($u['role'] ?? '') !== 'admin'): ?>
                                    <form method="POST" class="d-inline">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                        <?php if ($isActive): ?>
                                            <input type="hidden" name="action" value="deactivate">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Deactivate</button>
                                        <?php else: ?>
                                            <input type="hidden" name="action" value="activate">
                                            <button type="submit" class="btn btn-sm btn-outline-success">Activate</button>
                                        <?php endif; ?>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">Protected</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>