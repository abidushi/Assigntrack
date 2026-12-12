<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Assignment.php';

// Login check
requireLogin();

// Admin redirect
if (currentUserRole() === 'admin') {
    redirect(BASE_URL . '/admin/dashboard.php');
}

// Form values
$title = '';
$description = '';
$deadlineInput = '';
$priority = 'Medium';

$error = '';
$success = '';

// Form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF validation
    if (!csrfIsValid()) {
        $error = 'Invalid request. Please refresh the page and try again.';
    } else {

        // Get form data
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $deadlineInput = trim($_POST['deadline'] ?? '');
        $priority = $_POST['priority'] ?? 'Medium';

        // Validate title
        if ($title === '') {
            $error = 'Assignment title is required.';
        } elseif (mb_strlen($title) > 150) {
            $error = 'Assignment title cannot exceed 150 characters.';
        }

        // Validate deadline
        elseif ($deadlineInput === '') {
            $error = 'Please select a deadline.';
        }

        // Validate priority
        elseif (!in_array($priority, ['High', 'Medium', 'Low'], true)) {
            $error = 'Please select a valid priority.';
        }

        // Save assignment
        else {
            $deadline = DateTime::createFromFormat(
                'Y-m-d\TH:i',
                $deadlineInput
            );

            if (!$deadline || $deadline->format('Y-m-d\TH:i') !== $deadlineInput) {
                $error = 'Please enter a valid deadline.';
            } else {

                try {
                    $assignment = new Assignment();

                    $assignment->create([
                        'user_id' => currentUserId(),
                        'course_id' => null,
                        'category_id' => null,
                        'title' => $title,
                        'description' => $description,
                        'deadline' => $deadline->format('Y-m-d H:i:s'),
                        'priority' => $priority,
                        'status' => 'Pending'
                    ]);

                    // Redirect after successful save
                    redirect(BASE_URL . '/student/assignments.php?success=1');

                } catch (Throwable $e) {

                    error_log('AssignTrack Add Assignment Error: ' . $e->getMessage());

                    $error = 'Database Error: ' . $e->getMessage();
                }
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

    <title>Add Assignment | AssignTrack</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>
        .form-container {
            max-width: 750px;
            margin: 30px auto;
            background: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
        }

        .form-container h2 {
            margin-bottom: 10px;
            color: #1e293b;
        }

        .form-description {
            color: #64748b;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #334155;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 15px;
            box-sizing: border-box;
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }

        .submit-btn {
            background: #2563eb;
            color: white;
            border: none;
            padding: 13px 24px;
            border-radius: 7px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
        }

        .submit-btn:hover {
            background: #1d4ed8;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 15px;
            color: #2563eb;
            text-decoration: none;
        }

        .message {
            padding: 12px 15px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .error-message {
            background: #fee2e2;
            color: #991b1b;
        }

        .success-message {
            background: #dcfce7;
            color: #166534;
        }
    </style>
</head>

<body>

    <div class="form-container">

        <a href="dashboard.php" class="back-link">
            &larr; Back to Dashboard
        </a>

        <h2>Add New Assignment</h2>

        <p class="form-description">
            Enter your assignment details and set a deadline.
        </p>

        <?php if ($error !== ''): ?>
            <div class="message error-message">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="message success-message">
                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <?= csrfField() ?>

            <div class="form-group">
                <label for="title">Assignment Title *</label>

                <input
                    type="text"
                    id="title"
                    name="title"
                    maxlength="150"
                    value="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Enter assignment title"
                    required
                >
            </div>

            <div class="form-group">
                <label for="description">Description</label>

                <textarea
                    id="description"
                    name="description"
                    placeholder="Enter assignment details"
                ><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="form-group">
                <label for="deadline">Deadline *</label>

                <input
                    type="datetime-local"
                    id="deadline"
                    name="deadline"
                    value="<?= htmlspecialchars($deadlineInput, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="priority">Priority</label>

                <select id="priority" name="priority">
                    <option value="High" <?= $priority === 'High' ? 'selected' : '' ?>>
                        High
                    </option>

                    <option value="Medium" <?= $priority === 'Medium' ? 'selected' : '' ?>>
                        Medium
                    </option>

                    <option value="Low" <?= $priority === 'Low' ? 'selected' : '' ?>>
                        Low
                    </option>
                </select>
            </div>

            <button type="submit" class="submit-btn">
                Save Assignment
            </button>

        </form>

    </div>

</body>
</html>