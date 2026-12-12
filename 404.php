<?php
declare(strict_types=1);

http_response_code(404);
require_once __DIR__ . '/config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 Not Found | AssignTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .error-card {
            max-width: 520px;
            background: #ffffff;
            padding: 40px 30px;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
            text-align: center;
        }
    </style>
</head>
<body>

<div class="error-card">
    <h1 class="display-3 fw-bold text-primary mb-2">404</h1>
    <h3 class="fw-semibold mb-2">Page Not Found</h3>
    <p class="text-muted mb-4">
        The page you are looking for might have been moved, renamed, or does not exist.
    </p>
    <a href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>/index.php" class="btn btn-primary px-4">
        Go Back Home
    </a>
</div>

</body>
</html>