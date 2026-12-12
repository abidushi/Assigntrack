<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Category.php';

requireLogin();

if (currentUserRole() === 'admin') {
    header('Location: ../admin/dashboard.php');
    exit;
}

$categoryModel = new Category();
$userId = currentUserId();

$message = '';
$messageType = '';

$escape = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add') {
            $name = trim($_POST['category_name'] ?? '');

            if ($name === '' || strlen($name) > 100) {
                throw new Exception('Enter a valid category name (maximum 100 characters).');
            }

            $categoryModel->create($userId, $name);

            $message = 'Category added successfully!';
            $messageType = 'success';

        } elseif ($action === 'update') {
            $id = (int)($_POST['category_id'] ?? 0);
            $name = trim($_POST['category_name'] ?? '');

            if ($id <= 0 || $name === '' || strlen($name) > 100) {
                throw new Exception('Enter valid category information.');
            }

            if (!$categoryModel->getById($id, $userId)) {
                throw new Exception('Category not found.');
            }

            $categoryModel->update($id, $userId, $name);

            $message = 'Category updated successfully!';
            $messageType = 'success';

        } elseif ($action === 'delete') {
            $id = (int)($_POST['category_id'] ?? 0);

            if ($id <= 0 || !$categoryModel->getById($id, $userId)) {
                throw new Exception('Category not found.');
            }

            $categoryModel->delete($id, $userId);

            $message = 'Category deleted successfully!';
            $messageType = 'success';
        }

    } catch (PDOException $e) {
        error_log($e->getMessage());

        $message = 'This category may already exist. Please use a different name.';
        $messageType = 'error';

    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

// Load category for editing
$editCategory = null;

if (isset($_GET['edit'])) {
    $editCategory = $categoryModel->getById((int)$_GET['edit'], $userId);
}

// Get all categories
$categories = $categoryModel->getAllByUserId($userId);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories | AssignTrack</title>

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
                min-width: 450px;
            }
        }
    </style>
</head>

<body>
<div class="container">

    <h1>Manage Categories</h1>
    <p>Add and organize your assignment categories.</p>

    <p><a href="dashboard.php">← Back to Dashboard</a></p>

    <?php if ($message !== ''): ?>
        <div class="message <?= $escape($messageType) ?>">
            <?= $escape($message) ?>
        </div>
    <?php endif; ?>

    <div class="card">

        <h2><?= $editCategory ? 'Edit Category' : 'Add New Category' ?></h2>

        <form method="POST">

            <?= csrfField() ?>

            <input
                type="hidden"
                name="action"
                value="<?= $editCategory ? 'update' : 'add' ?>"
            >

            <?php if ($editCategory): ?>
                <input
                    type="hidden"
                    name="category_id"
                    value="<?= (int)$editCategory['id'] ?>"
                >
            <?php endif; ?>

            <label>Category Name</label>

            <input
                type="text"
                name="category_name"
                maxlength="100"
                placeholder="Example: Programming, Database, Networking"
                value="<?= $escape($editCategory['category_name'] ?? '') ?>"
                required
            >

            <button type="submit">
                <?= $editCategory ? 'Update Category' : 'Add Category' ?>
            </button>

            <?php if ($editCategory): ?>
                <a href="categories.php" class="btn cancel-btn">Cancel</a>
            <?php endif; ?>

        </form>

    </div>

    <div class="card">

        <h2>My Categories (<?= count($categories) ?>)</h2>

        <?php if (empty($categories)): ?>

            <p>No categories added yet. Add your first category above.</p>

        <?php else: ?>

            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Category Name</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($categories as $index => $category): ?>

                    <tr>
                        <td><?= $index + 1 ?></td>

                        <td>
                            <?= $escape($category['category_name']) ?>
                        </td>

                        <td>
                            <div class="actions">

                                <a
                                    class="btn"
                                    href="categories.php?edit=<?= (int)$category['id'] ?>"
                                >
                                    Edit
                                </a>

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this category?');"
                                >

                                    <?= csrfField() ?>

                                    <input type="hidden" name="action" value="delete">

                                    <input
                                        type="hidden"
                                        name="category_id"
                                        value="<?= (int)$category['id'] ?>"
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