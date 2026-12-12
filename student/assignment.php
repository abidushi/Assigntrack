```php
<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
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
$assignments = $assignmentModel->getAllByUserId(currentUserId());

function escapeValue($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Assignments | AssignTrack</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>
        body {
            background: #f1f5f9;
            font-family: Arial, sans-serif;
        }

        .container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 25px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,.06);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .btn {
            display: inline-block;
            background: #2563eb;
            color: white;
            padding: 12px 18px;
            text-decoration: none;
            border-radius: 7px;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            color: #2563eb;
            text-decoration: none;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }

        th {
            background: #f8fafc;
        }

        .priority-high {
            color: #dc2626;
            font-weight: bold;
        }

        .priority-medium {
            color: #d97706;
            font-weight: bold;
        }

        .priority-low {
            color: #16a34a;
            font-weight: bold;
        }

        .status {
            background: #e2e8f0;
            padding: 5px 10px;
            border-radius: 15px;
        }

        .empty {
            text-align: center;
            padding: 40px;
            color: #64748b;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .edit-btn, .delete-btn {
            display: inline-block;
            padding: 8px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            border: none;
            cursor: pointer;
        }

        .edit-btn {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .delete-btn {
            background: #fee2e2;
            color: #b91c1c;
        }

        .delete-form {
            display: inline;
            margin: 0;
        }
    </style>
</head>

<body>

<div class="container">

    <a href="dashboard.php" class="back">
        &larr; Back to Dashboard
    </a>

    <div class="header">
        <div>
            <h2>My Assignments</h2>
            <p>Manage and track your academic assignments.</p>
        </div>

        <a href="add_assignment.php" class="btn">
            + Add Assignment
        </a>
    </div>

    <?php if (empty($assignments)): ?>

        <div class="empty">
            <h3>No Assignments Yet</h3>
            <p>Add your first assignment to get started.</p>
        </div>

    <?php else: ?>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Assignment</th>
                        <th>Deadline</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($assignments as $assignment): ?>

                    <tr>
                        <td>
                            <strong>
                                <?= escapeValue($assignment['title']) ?>
                            </strong>

                            <br>

                            <small>
                                <?= escapeValue($assignment['description']) ?>
                            </small>
                        </td>

                        <td>
                            <?= escapeValue(date(
                                'd M Y, h:i A',
                                strtotime($assignment['deadline'])
                            )) ?>
                        </td>

                        <td>
                            <span class="priority-<?= strtolower(escapeValue($assignment['priority'])) ?>">
                                <?= escapeValue($assignment['priority']) ?>
                            </span>
                        </td>

                        <td>
                            <span class="status">
                                <?= escapeValue($assignment['status']) ?>
                            </span>
                        </td>

                        <td>
                            <?= escapeValue(date(
                                'd M Y',
                                strtotime($assignment['created_at'])
                            )) ?>
                        </td>

                        <td>
                            <div class="action-buttons">

                                <a
                                    href="edit_assignment.php?id=<?= (int)$assignment['id'] ?>"
                                    class="edit-btn">
                                    Edit
                                </a>

                                <form
                                    action="delete_assignment.php"
                                    method="POST"
                                    class="delete-form"
                                    onsubmit="return confirm('Are you sure you want to delete this assignment?');">

                                    <input
                                        type="hidden"
                                        name="assignment_id"
                                        value="<?= (int)$assignment['id'] ?>">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= escapeValue($_SESSION['csrf_token']) ?>">

                                    <button
                                        type="submit"
                                        class="delete-btn">
                                        Delete
                                    </button>

                                </form>

                            </div>
                        </td>
                    </tr>

                <?php endforeach; ?>

                </tbody>
            </table>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
```