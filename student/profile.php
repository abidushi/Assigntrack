<?php

require_once __DIR__ . '/../includes/auth.php';
requireLogin();

require_once __DIR__ . '/../classes/User.php';

$userId = currentUserId();
$userModel = new User();

$message = '';
$messageType = '';

$user = $userModel->getProfile($userId);

if (!$user) {
    http_response_code(404);
    exit('User profile not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');

        if ($name === '') {
            $message = 'Name is required.';
            $messageType = 'error';
        } elseif (strlen($name) > 100) {
            $message = 'Name cannot exceed 100 characters.';
            $messageType = 'error';
        } else {
            try {
                if ($userModel->updateProfile($userId, $name)) {
                    $_SESSION['full_name'] = $name;

                    $message = 'Profile updated successfully!';
                    $messageType = 'success';

                    $user = $userModel->getProfile($userId);
                } else {
                    $message = 'Unable to update profile.';
                    $messageType = 'error';
                }
            } catch (Throwable $e) {
                error_log('Profile Update Error: ' . $e->getMessage());
                $message = 'Something went wrong. Please try again.';
                $messageType = 'error';
            }
        }
    }

    if ($action === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($newPassword !== $confirmPassword) {
            $message = 'New passwords do not match.';
            $messageType = 'error';
        } else {
            try {
                $result = $userModel->changePassword(
                    $userId,
                    $currentPassword,
                    $newPassword
                );

                $message = $result['message'];
                $messageType = $result['success'] ? 'success' : 'error';

            } catch (Throwable $e) {
                error_log('Password Change Error: ' . $e->getMessage());
                $message = 'Unable to change password.';
                $messageType = 'error';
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
    <title>My Profile | AssignTrack</title>

<style>
    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        padding: 30px 15px;
        font-family: Arial, sans-serif;
        background: #f3f4f6;
        color: #1f2937;
    }

    .container {
        max-width: 750px;
        margin: auto;
    }

    .card {
        background: white;
        padding: 25px;
        margin-bottom: 22px;
        border-radius: 12px;
        box-shadow: 0 3px 12px rgba(0,0,0,0.06);
    }

    h1, h2 {
        margin-top: 0;
    }

    h1 {
        color: #2563eb;
    }

    label {
        display: block;
        margin: 15px 0 7px;
        font-weight: bold;
    }

    input {
        width: 100%;
        padding: 12px;
        border: 1px solid #d1d5db;
        border-radius: 7px;
    }

    input:focus {
        outline: 2px solid #93c5fd;
        border-color: #2563eb;
    }

    button {
        margin-top: 18px;
        padding: 12px 20px;
        background: #2563eb;
        color: white;
        border: none;
        border-radius: 7px;
        cursor: pointer;
    }

    button:hover {
        background: #1d4ed8;
    }

    .message {
        padding: 13px;
        margin-bottom: 20px;
        border-radius: 7px;
    }

    .success {
        background: #dcfce7;
        color: #166534;
    }

    .error {
        background: #fee2e2;
        color: #991b1b;
    }

    .back {
        display: inline-block;
        margin-bottom: 20px;
        color: #2563eb;
        text-decoration: none;
    }

    .info {
        line-height: 1.9;
    }
</style>

</head>

<body>

<div class="container">

<a class="back" href="<?= e(BASE_URL) ?>/student/dashboard.php">
    &larr; Back to Dashboard
</a>

<h1>My Profile</h1>

<?php if ($message !== ''): ?>
    <div class="message <?= $messageType ?>">
        <?= e($message) ?>
    </div>
<?php endif; ?>

<div class="card">
    <h2>Profile Information</h2>

    <div class="info">
        <strong>Email:</strong> <?= e($user['email']) ?><br>
        <strong>Role:</strong> <?= e($user['role']) ?><br>
        <strong>Account ID:</strong> <?= (int) $user['id'] ?>
    </div>
</div>

<div class="card">
    <h2>Edit Profile</h2>

    <form method="POST">
        <?= csrfField() ?>

        <input type="hidden" name="action" value="update_profile">

        <label for="name">Full Name</label>

        <input
            type="text"
            id="name"
            name="name"
            maxlength="100"
            value="<?= e($user['name']) ?>"
            required
        >

        <button type="submit">Update Profile</button>
    </form>
</div>

<div class="card">
    <h2>Change Password</h2>

    <form method="POST">
        <?= csrfField() ?>

        <input type="hidden" name="action" value="change_password">

        <label for="current_password">Current Password</label>
        <input
            type="password"
            id="current_password"
            name="current_password"
            required
        >

        <label for="new_password">New Password</label>
        <input
            type="password"
            id="new_password"
            name="new_password"
            minlength="8"
            required
        >

        <label for="confirm_password">Confirm New Password</label>
        <input
            type="password"
            id="confirm_password"
            name="confirm_password"
            minlength="8"
            required
        >

        <button type="submit">Change Password</button>
    </form>
</div>

</div>

</body>
</html>