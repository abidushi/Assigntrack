<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    if (currentUserRole() === 'admin') {
        redirect(BASE_URL . '/admin/dashboard.php');
    }
    redirect(BASE_URL . '/student/dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AssignTrack | Student Assignment & Deadline Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #eff6ff 0%, #f8fafc 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .hero-box {
            max-width: 780px;
            margin: 70px auto 40px;
            background: #ffffff;
            padding: 45px 35px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
            text-align: center;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="hero-box">
        <span class="badge bg-primary-subtle text-primary mb-3 px-3 py-2 rounded-pill">Academic Task Manager</span>
        <h1 class="fw-bold mb-3">Welcome to AssignTrack</h1>
        <p class="text-muted fs-5 mb-4">
            Organize your courses, track assignment deadlines, monitor completion progress, and never miss a submission.
        </p>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <a href="login.php" class="btn btn-primary btn-lg px-4">Login</a>
            <a href="signup.php" class="btn btn-outline-primary btn-lg px-4">Create Account</a>
        </div>
    </div>
</div>

<footer class="mt-auto text-center py-3 text-muted small">
    &copy; <?= date('Y') ?> AssignTrack. All rights reserved.
</footer>

</body>
</html>