<?php
declare(strict_types=1);

// Load existing CSRF and Auth helpers from includes/
require_once __DIR__ . '/includes/csrf.php';
if (file_exists(__DIR__ . '/includes/auth.php')) {
    require_once __DIR__ . '/includes/auth.php';
}

// Start session if not already started by auth.php or csrf.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate or retrieve CSRF token using your existing csrf.php helper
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
    <title>Create Account | AssignTrack</title>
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

        .signup-card {
            width: 100%;
            max-width: 460px;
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
            .signup-card {
                padding: 1.75rem 1.35rem;
            }
        }
    </style>
</head>
<body>

<main class="signup-card">
    <!-- Header -->
    <div class="text-center mb-4">
        <div class="brand-badge">
            <i class="bi bi-check2-square"></i>
        </div>
        <h1 class="h4 fw-bold text-dark mb-1">Create your AssignTrack account</h1>
        <p class="text-muted small mb-0">Stay on top of your assignments and deadlines</p>
    </div>

    <!-- Server / API Alert Box -->
    <div id="formAlert" class="alert d-none small py-2 px-3" role="alert"></div>

    <!-- Signup Form (Connected to api/register.php) -->
    <form id="signupForm" action="api/register.php" method="POST" novalidate>
        <!-- CSRF Token -->
        <input type="hidden" name="csrf_token" id="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <!-- 1. Full Name -->
        <div class="mb-3">
            <label for="name" class="form-label">Full Name</label>
            <input
                type="text"
                class="form-control"
                id="name"
                name="name"
                placeholder="e.g. Avishikta Goswami"
                autocomplete="name"
                required
            >
            <div class="field-error" id="nameError">Please enter your full name (at least 2 characters).</div>
        </div>

        <!-- 2. Email Address -->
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

        <!-- 3. Password -->
        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <div class="password-wrapper">
                <input
                    type="password"
                    class="form-control"
                    id="password"
                    name="password"
                    placeholder="Minimum 8 characters"
                    autocomplete="new-password"
                    required
                >
                <button type="button" class="toggle-password" data-target="password" aria-label="Toggle password visibility">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
            <div class="field-error" id="passwordError">Password must be at least 8 characters long.</div>
        </div>

        <!-- 4. Confirm Password -->
        <div class="mb-4">
            <label for="confirm_password" class="form-label">Confirm Password</label>
            <div class="password-wrapper">
                <input
                    type="password"
                    class="form-control"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Re-enter your password"
                    autocomplete="new-password"
                    required
                >
                <button type="button" class="toggle-password" data-target="confirm_password" aria-label="Toggle confirm password visibility">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
            <div class="field-error" id="confirmPasswordError">Passwords do not match.</div>
        </div>

        <!-- 5. Create Account Button -->
        <div class="d-grid mb-3">
            <button type="submit" class="btn btn-primary-brand" id="submitBtn">
                <span id="btnText">Create Account</span>
                <span id="btnSpinner" class="spinner-border spinner-border-sm ms-2 d-none" role="status" aria-hidden="true"></span>
            </button>
        </div>

        <!-- 6. Login Link -->
        <p class="text-center text-muted small mb-0">
            Already have an account?
            <a href="login.php" class="fw-semibold text-decoration-none" style="color: var(--brand-primary);">Log in</a>
        </p>
    </form>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('signupForm');
    const nameInput = document.getElementById('name');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');

    const nameError = document.getElementById('nameError');
    const emailError = document.getElementById('emailError');
    const passwordError = document.getElementById('passwordError');
    const confirmPasswordError = document.getElementById('confirmPasswordError');

    const formAlert = document.getElementById('formAlert');
    const submitBtn = document.getElementById('submitBtn');
    const btnText = document.getElementById('btnText');
    const btnSpinner = document.getElementById('btnSpinner');

    // 1. Password Visibility Toggle
    document.querySelectorAll('.toggle-password').forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-target');
            const input = document.getElementById(targetId);
            const icon = button.querySelector('i');

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('bi-eye-slash', 'bi-eye');
            }
        });
    });

    // Helper functions for field errors
    function setFieldError(input, errorEl, show, customMessage = null) {
        if (customMessage) {
            errorEl.textContent = customMessage;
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

    // 2. Client-Side Validation Rules
    function validateName() {
        const isValid = nameInput.value.trim().length >= 2;
        setFieldError(nameInput, nameError, !isValid);
        return isValid;
    }

    function validateEmail() {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        const isValid = emailRegex.test(emailInput.value.trim());
        setFieldError(emailInput, emailError, !isValid);
        return isValid;
    }

    function validatePassword() {
        const isValid = passwordInput.value.length >= 8;
        setFieldError(passwordInput, passwordError, !isValid);
        return isValid;
    }

    function validateConfirmPassword() {
        const isValid = confirmPasswordInput.value !== '' && confirmPasswordInput.value === passwordInput.value;
        setFieldError(confirmPasswordInput, confirmPasswordError, !isValid);
        return isValid;
    }

    // Validate on user input
    nameInput.addEventListener('input', validateName);
    emailInput.addEventListener('input', validateEmail);
    passwordInput.addEventListener('input', () => {
        validatePassword();
        if (confirmPasswordInput.value !== '') {
            validateConfirmPassword();
        }
    });
    confirmPasswordInput.addEventListener('input', validateConfirmPassword);

    // 3. Submit Form to api/register.php
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        formAlert.classList.add('d-none');

        const isNameValid = validateName();
        const isEmailValid = validateEmail();
        const isPasswordValid = validatePassword();
        const isConfirmValid = validateConfirmPassword();

        if (!isNameValid || !isEmailValid || !isPasswordValid || !isConfirmValid) {
            return;
        }

        // Disable button & show loading spinner
        submitBtn.disabled = true;
        btnText.textContent = 'Creating Account...';
        btnSpinner.classList.remove('d-none');

        try {
            const formData = new FormData(form);

            const response = await fetch('api/register.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json'
                }
            });

            const result = await response.json();

            if (response.ok && result.success) {
                showAlert('success', result.message || 'Account created successfully! Redirecting to login...');
                form.reset();
                setTimeout(() => {
                    window.location.href = result.redirect || 'login.php';
                }, 1500);
            } else {
                showAlert('danger', result.message || 'Registration failed. Please check your details.');
            }
        } catch (error) {
            showAlert('danger', 'Unable to connect to the server. Please try again.');
        } finally {
            submitBtn.disabled = false;
            btnText.textContent = 'Create Account';
            btnSpinner.classList.add('d-none');
        }
    });
});
</script>

</body>
</html>