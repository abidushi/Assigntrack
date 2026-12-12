<?php
declare(strict_types=1);

// Load existing auth and CSRF helpers from includes/
if (file_exists(__DIR__ . '/includes/auth.php')) {
    require_once __DIR__ . '/includes/auth.php';
}
require_once __DIR__ . '/includes/csrf.php';

// Start session using existing auth helper if available
if (function_exists('startSecureSession')) {
    startSecureSession();
} elseif (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Retrieve or generate CSRF token using your existing csrf.php helper
if (function_exists('generateCsrfToken')) {
    $csrfToken = generateCsrfToken();
} elseif (function_exists('getCsrfToken')) {
    $csrfToken = getCsrfToken();
} elseif (function_exists('generate_csrf_token')) {
    $csrfToken = generate_csrf_token();
} else {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    $csrfToken = $_SESSION['csrf_token'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In | AssignTrack</title>
    <!-- Bootstrap 5 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --brand-primary: #4f46e5;
            --brand-hover: #4338ca;
            --bg-gradient: linear-gradient(135deg, #eef2ff 0%, #f8fafc 50%, #e0e7ff 100%);
        }

        body {
            min-height: 100vh;
            background: var(--bg-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            padding: 1.5rem 1rem;
        }

        .login-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 1rem;
            box-shadow: 0 20px 25px -5px rgba(15, 23, 42, 0.08), 0 8px 10px -6px rgba(15, 23, 42, 0.04);
            padding: 2.25rem 2rem;
        }

        .brand-badge {
            width: 48px;
            height: 48px;
            background: rgba(79, 70, 229, 0.1);
            color: var(--brand-primary);
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 0.75rem;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.875rem;
            color: #334155;
            margin-bottom: 0.35rem;
        }

        .form-control {
            padding: 0.65rem 0.9rem;
            border-radius: 0.6rem;
            border: 1px solid #cbd5e1;
            font-size: 0.95rem;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }

        .form-control:focus {
            border-color: var(--brand-primary);
            box-shadow: 0 0 0 0.2rem rgba(79, 70, 229, 0.15);
        }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper .form-control {
            padding-right: 2.75rem;
        }

        .toggle-password {
            position: absolute;
            top: 50%;
            right: 0.75rem;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #64748b;
            padding: 0.25rem;
            cursor: pointer;
            line-height: 1;
        }

        .toggle-password:hover {
            color: #1e293b;
        }

        .form-check-input:checked {
            background-color: var(--brand-primary);
            border-color: var(--brand-primary);
        }

        .btn-primary-brand {
            background-color: var(--brand-primary);
            border-color: var(--brand-primary);
            color: #ffffff;
            font-weight: 600;
            padding: 0.7rem 1rem;
            border-radius: 0.6rem;
            transition: background-color 0.15s ease-in-out, transform 0.1s ease;
        }

        .btn-primary-brand:hover {
            background-color: var(--brand-hover);
            border-color: var(--brand-hover);
            color: #ffffff;
        }

        .btn-primary-brand:active {
            transform: scale(0.99);
        }

        .field-error {
            color: #dc2626;
            font-size: 0.8rem;
            margin-top: 0.3rem;
            display: none;
        }

        .field-error.show {
            display: block;
        }

        .form-control.is-invalid-custom {
            border-color: #dc2626;
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 1.75rem 1.35rem;
            }
        }
    </style>
</head>
<body>

<main class="login-card">
    <!-- Header -->
    <div class="text-center mb-4">
        <div class="brand-badge">
            <i class="bi bi-box-arrow-in-right"></i>
        </div>
        <h1 class="h4 fw-bold text-dark mb-1">Welcome back to AssignTrack</h1>
        <p class="text-muted small mb-0">Sign in to manage your assignments and courses</p>
    </div>

    <!-- Server / API Alert Box -->
    <div id="formAlert" class="alert d-none small py-2 px-3" role="alert"></div>

    <!-- Login Form (Connected to api/login.php via Fetch API) -->
    <form id="loginForm" action="api/login.php" method="POST" novalidate>
        <!-- CSRF Token -->
        <input type="hidden" name="csrf_token" id="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <!-- 1. Email Address -->
        <div class="mb-3">
            <label for="email" class="form-label">Email Address</label>
            <input
                type="email"
                class="form-control"
                id="email"
                name="email"
                placeholder="you@example.com"
                autocomplete="email"
                required
            >
            <div class="field-error" id="emailError">Please enter a valid email address.</div>
        </div>

        <!-- 2. Password + 3. Show/Hide Toggle -->
        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <div class="password-wrapper">
                <input
                    type="password"
                    class="form-control"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                >
                <button type="button" class="toggle-password" id="togglePassword" aria-label="Toggle password visibility">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
            <div class="field-error" id="passwordError">Please enter your password.</div>
        </div>

        <!-- 4. Remember Me Option -->
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" value="1" id="remember_me" name="remember_me">
                <label class="form-check-label small text-secondary" for="remember_me">
                    Remember me
                </label>
            </div>
        </div>

        <!-- 5. Login Button -->
        <div class="d-grid mb-3">
            <button type="submit" class="btn btn-primary-brand" id="submitBtn">
                <span id="btnText">Log In</span>
                <span id="btnSpinner" class="spinner-border spinner-border-sm ms-2 d-none" role="status" aria-hidden="true"></span>
            </button>
        </div>

        <!-- 6. Signup Link -->
        <p class="text-center text-muted small mb-0">
            Don't have an account?
            <a href="signup.php" class="fw-semibold text-decoration-none" style="color: var(--brand-primary);">Create account</a>
        </p>
    </form>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('loginForm');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const rememberInput = document.getElementById('remember_me');

    const emailError = document.getElementById('emailError');
    const passwordError = document.getElementById('passwordError');
    const formAlert = document.getElementById('formAlert');

    const togglePasswordBtn = document.getElementById('togglePassword');
    const submitBtn = document.getElementById('submitBtn');
    const btnText = document.getElementById('btnText');
    const btnSpinner = document.getElementById('btnSpinner');

    // Show/Hide Password Toggle
    togglePasswordBtn.addEventListener('click', () => {
        const icon = togglePasswordBtn.querySelector('i');
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.replace('bi-eye', 'bi-eye-slash');
        } else {
            passwordInput.type = 'password';
            icon.classList.replace('bi-eye-slash', 'bi-eye');
        }
    });

    function setFieldError(input, errorEl, show, message = null) {
        if (message) {
            errorEl.textContent = message;
        }
        if (show) {
            input.classList.add('is-invalid-custom');
            errorEl.classList.add('show');
        } else {
            input.classList.remove('is-invalid-custom');
            errorEl.classList.remove('show');
        }
    }

    function showAlert(type, message) {
        formAlert.className = `alert alert-${type} small py-2 px-3`;
        formAlert.textContent = message;
        formAlert.classList.remove('d-none');
    }

    function validateEmail() {
        const value = emailInput.value.trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (value === '') {
            setFieldError(emailInput, emailError, true, 'Email address is required.');
            return false;
        }
        if (!emailRegex.test(value)) {
            setFieldError(emailInput, emailError, true, 'Please enter a valid email address.');
            return false;
        }
        setFieldError(emailInput, emailError, false);
        return true;
    }

    function validatePassword() {
        if (passwordInput.value.trim() === '') {
            setFieldError(passwordInput, passwordError, true, 'Password is required.');
            return false;
        }
        setFieldError(passwordInput, passwordError, false);
        return true;
    }

    emailInput.addEventListener('input', validateEmail);
    passwordInput.addEventListener('input', validatePassword);

    // Submit form to api/login.php using Fetch API
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        formAlert.classList.add('d-none');

        const isEmailValid = validateEmail();
        const isPasswordValid = validatePassword();

        if (!isEmailValid || !isPasswordValid) {
            return;
        }

        submitBtn.disabled = true;
        btnText.textContent = 'Signing in...';
        btnSpinner.classList.remove('d-none');

        try {
            const payload = {
                csrf_token: document.getElementById('csrf_token').value,
                email: emailInput.value.trim(),
                password: passwordInput.value,
                remember_me: rememberInput.checked ? 1 : 0
            };

            const response = await fetch('api/login.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });

            const result = await response.json();

            if (response.ok && result.success) {
                showAlert('success', result.message || 'Login successful! Redirecting...');
                setTimeout(() => {
                    window.location.href = result.redirect || 'student/dashboard.php';
                }, 1000);
            } else {
                showAlert('danger', result.message || 'Invalid email or password.');
            }
        } catch (error) {
            showAlert('danger', 'Unable to connect to the server. Please try again.');
        } finally {
            submitBtn.disabled = false;
            btnText.textContent = 'Log In';
            btnSpinner.classList.add('d-none');
        }
    });
});
</script>

</body>
</html>