<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Course.php';

requireLogin();

if (currentUserRole() === 'admin') {
    header('Location: ../admin/dashboard.php');
    exit;
}

$courseModel = new Course();
$userId = currentUserId();

$message = '';
$messageType = '';

$escape = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};

// Handle Add, Update and Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add') {
            $code = trim($_POST['course_code'] ?? '');
            $name = trim($_POST['course_name'] ?? '');

            if ($code === '' || $name === '' || strlen($code) > 20 || strlen($name) > 150) {
                throw new Exception('Please enter a valid course code and name.');
            }

            $courseModel->create($userId, $code, $name);
            $message = 'Course added successfully!';
            $messageType = 'success';

        } elseif ($action === 'update') {
            $id = (int)($_POST['course_id'] ?? 0);
            $code = trim($_POST['course_code'] ?? '');
            $name = trim($_POST['course_name'] ?? '');

            if ($id <= 0 || $code === '' || $name === '' || strlen($code) > 20 || strlen($name) > 150) {
                throw new Exception('Please enter valid course information.');
            }

            if (!$courseModel->getById($id, $userId)) {
                throw new Exception('Course not found.');
            }

            $courseModel->update($id, $userId, $code, $name);
            $message = 'Course updated successfully!';
            $messageType = 'success';

        } elseif ($action === 'delete') {
            $id = (int)($_POST['course_id'] ?? 0);

            if ($id <= 0 || !$courseModel->getById($id, $userId)) {
                throw new Exception('Course not found.');
            }

            $courseModel->delete($id, $userId);
            $message = 'Course deleted successfully!';
            $messageType = 'success';
        }

    } catch (PDOException $e) {
        error_log($e->getMessage());
        $message = 'This course may already exist. Please check the course code.';
        $messageType = 'error';

    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

// Get course selected for editing
$editCourse = null;

if (isset($_GET['edit'])) {
    $editCourse = $courseModel->getById((int)$_GET['edit'], $userId);
}

// Get all courses
$courses = $courseModel->getAllByUserId($userId);
?>

<!DOCTYPE html>

<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Courses | AssignTrack</title>

<style>
    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        padding: 30px;
        font-family: Arial, sans-serif;
        background: #f4f6fb;
        color: #222;
    }

    .container {
        max-width: 950px;
        margin: auto;
    }

    h1 {
        color: #243b65;
    }

    .card {
        background: white;
        padding: 24px;
        margin: 22px 0;
        border-radius: 12px;
        box-shadow: 0 3px 12px rgba(0,0,0,0.06);
    }

    input {
        width: 100%;
        padding: 12px;
        margin: 8px 0 16px;
        border: 1px solid #ccc;
        border-radius: 7px;
    }

    button, .btn {
        display: inline-block;
        padding: 10px 16px;
        border: none;
        border-radius: 7px;
        cursor: pointer;
        text-decoration: none;
        background: #3157a4;
        color: white;
    }

    .delete-btn {
        background: #d93636;
    }

    .cancel-btn {
        background: #777;
    }

    .message {
        padding: 12px;
        border-radius: 7px;
        margin: 15px 0;
    }

    .success {
        background: #d9f5e2;
        color: #176b35;
    }

    .error {
        background: #ffe0e0;
        color: #a11;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th, td {
        padding: 13px;
        text-align: left;
        border-bottom: 1px solid #eee;
    }

    th {
        background: #edf1fa;
    }

    .actions {
        display: flex;
        gap: 8px;
        align-items: center;
    }

    .actions form {
        margin: 0;
    }

    @media (max-width: 600px) {
        body {
            padding: 12px;
        }

        .card {
            padding: 14px;
            overflow-x: auto;
        }

        table {
            min-width: 550px;
        }
    }
</style>

</head>

<body>
<div class="container">

<h1>Manage Courses</h1>
<p>Add and manage your courses in AssignTrack.</p>

<p><a href="dashboard.php">← Back to Dashboard</a></p>

<?php if ($message !== ''): ?>
    <div class="message <?= $escape($messageType) ?>">
        <?= $escape($message) ?>
    </div>
<?php endif; ?>

<div class="card">
    <h2><?= $editCourse ? 'Edit Course' : 'Add New Course' ?></h2>

    <form method="POST">
        <?= csrfField() ?>

        <input
            type="hidden"
            name="action"
            value="<?= $editCourse ? 'update' : 'add' ?>"
        >

        <?php if ($editCourse): ?>
            <input
                type="hidden"
                name="course_id"
                value="<?= (int)$editCourse['id'] ?>"
            >
        <?php endif; ?>

        <label>Course Code</label>
        <input
            type="text"
            name="course_code"
            maxlength="20"
            placeholder="Example: SWE-231"
            value="<?= $escape($editCourse['course_code'] ?? '') ?>"
            required
        >

        <label>Course Name</label>
        <input
            type="text"
            name="course_name"
            maxlength="150"
            placeholder="Enter course name"
            value="<?= $escape($editCourse['course_name'] ?? '') ?>"
            required
        >

        <button type="submit">
            <?= $editCourse ? 'Update Course' : 'Add Course' ?>
        </button>

        <?php if ($editCourse): ?>
            <a class="btn cancel-btn" href="courses.php">Cancel</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <h2>My Courses (<?= count($courses) ?>)</h2>

    <?php if (empty($courses)): ?>
        <p>No courses added yet. Add your first course above.</p>
    <?php else: ?>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Course Code</th>
                    <th>Course Name</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($courses as $index => $course): ?>
                <tr>
                    <td><?= $index + 1 ?></td>
                    <td><?= $escape($course['course_code']) ?></td>
                    <td><?= $escape($course['course_name']) ?></td>

                    <td>
                        <div class="actions">

                            <a class="btn"
                               href="courses.php?edit=<?= (int)$course['id'] ?>">
                                Edit
                            </a>

                            <form method="POST"
                                  onsubmit="return confirm('Are you sure you want to delete this course?');">

                                <?= csrfField() ?>

                                <input type="hidden" name="action" value="delete">
                                <input
                                    type="hidden"
                                    name="course_id"
                                    value="<?= (int)$course['id'] ?>"
                                >

                                <button type="submit" class="delete-btn">
                                    Delete
                                </button>
                            </form>

                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

    <?php endif; ?>
</div>

</div>
</body>
</html>