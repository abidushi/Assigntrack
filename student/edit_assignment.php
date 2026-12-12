<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Assignment.php';

requireLogin();

if (currentUserRole() === 'admin') {
    redirect(BASE_URL . '/admin/dashboard.php');
}

$assignmentModel = new Assignment();

$userId = currentUserId();
$assignmentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$assignmentId || $assignmentId <= 0) {
    redirect(BASE_URL . '/student/assignments.php');
}

// Get assignment belonging to the logged-in student
$assignment = $assignmentModel->getById($assignmentId, $userId);

if (!$assignment) {
    redirect(BASE_URL . '/student/assignments.php');
}

$title = $assignment['title'];
$description = $assignment['description'] ?? '';
$deadline = date('Y-m-d\TH:i', strtotime($assignment['deadline']));
$priority = $assignment['priority'];
$status = $assignment['status'];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrfIsValid()) {
        $error = 'Invalid request. Please try again.';
    } else {

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $deadlineInput = $_POST['deadline'] ?? '';
        $priority = $_POST['priority'] ?? '';
        $status = $_POST['status'] ?? '';

        if ($title === '') {
            $error = 'Assignment title is required.';
        } elseif (strlen($title) > 150) {
            $error = 'Title cannot exceed 150 characters.';
        } elseif (!$deadlineInput || !DateTime::createFromFormat('Y-m-d\TH:i', $deadlineInput)) {
            $error = 'Please enter a valid deadline.';
        } elseif (!in_array($priority, ['High', 'Medium', 'Low'], true)) {
            $error = 'Invalid priority selected.';
        } elseif (!in_array($status, ['Pending', 'In Progress', 'Completed'], true)) {
            $error = 'Invalid status selected.';
        } else {

            try {
                $updated = $assignmentModel->update(
                    $assignmentId,
                    $userId,
                    [
                        'title' => $title,
                        'description' => $description,
                        'deadline' => str_replace('T', ' ', $deadlineInput) . ':00',
                        'priority' => $priority,
                        'status' => $status,
                        'course_id' => $assignment['course_id'],
                        'category_id' => $assignment['category_id']
                    ]
                );

                if ($updated) {
                    redirect(BASE_URL . '/student/assignments.php?updated=1');
                }

                $error = 'Unable to update assignment.';
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $error = 'Something went wrong. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>

<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Assignment | AssignTrack</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body>

<div class="dashboard-container">

<main class="main-content">

    <h1>Edit Assignment</h1>
    <p>Update your assignment details below.</p>

    <?php if ($error): ?>
        <p style="color:red;">
            <?= e($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="">

        <?= csrfField() ?>

        <div>
            <label for="title">Assignment Title</label>
            <input
                type="text"
                id="title"
                name="title"
                maxlength="150"
                value="<?= e($title) ?>"
                required
            >
        </div>

        <div>
            <label for="description">Description</label>
            <textarea
                id="description"
                name="description"
                rows="5"
            ><?= e($description) ?></textarea>
        </div>

        <div>
            <label for="deadline">Deadline</label>
            <input
                type="datetime-local"
                id="deadline"
                name="deadline"
                value="<?= e($deadline) ?>"
                required
            >
        </div>

        <div>
            <label for="priority">Priority</label>
            <select id="priority" name="priority" required>
                <option value="High" <?= $priority === 'High' ? 'selected' : '' ?>>High</option>
                <option value="Medium" <?= $priority === 'Medium' ? 'selected' : '' ?>>Medium</option>
                <option value="Low" <?= $priority === 'Low' ? 'selected' : '' ?>>Low</option>
            </select>
        </div>

        <div>
            <label for="status">Status</label>
            <select id="status" name="status" required>
                <option value="Pending" <?= $status === 'Pending' ? 'selected' : '' ?>>Pending</option>
                <option value="In Progress" <?= $status === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                <option value="Completed" <?= $status === 'Completed' ? 'selected' : '' ?>>Completed</option>
            </select>
        </div>

        <br>

        <button type="submit">Update Assignment</button>

        <a href="assignments.php">Cancel</a>

    </form>

</main>

</div>

</body> </html>




