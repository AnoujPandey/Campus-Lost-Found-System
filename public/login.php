<?php

declare(strict_types=1);

// =========================================
// Campus Lost & Found System
// User Login
// =========================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

// Start session
start_auth_session();

// Redirect users who are already logged in
if (is_logged_in()) {
    header('Location: listings.php');
    exit;
}

// Initialize form variables
$email = '';
$errors = [];

// Basic per-session login throttling: 5 failed attempts, then a 15-minute pause.
$loginThrottleKey = 'login_throttle';
if (!isset($_SESSION[$loginThrottleKey]) || !is_array($_SESSION[$loginThrottleKey])) {
    $_SESSION[$loginThrottleKey] = ['attempts' => 0, 'locked_until' => 0];
}
if ((int) $_SESSION[$loginThrottleKey]['locked_until'] <= time()) {
    $_SESSION[$loginThrottleKey] = ['attempts' => 0, 'locked_until' => 0];
}

// Check registration success
$registered = ($_GET['registered'] ?? '') === '1';


// =========================================
// Process Login Form
// =========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Verify CSRF token
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid CSRF token.');
    }

    // 2. Validate submitted data types
    if (
        !is_string($_POST['email'] ?? '') ||
        !is_string($_POST['password'] ?? '')
    ) {
        http_response_code(400);
        exit('Invalid form data.');
    }

    // 3. Retrieve submitted values
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // 4. Validate email
    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 150
    ) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    // 5. Validate password
    if ($password === '') {
        $errors['password'] = 'Please enter your password.';
    }

    // 6. Enforce the temporary login lock before checking credentials.
    if ((int) $_SESSION[$loginThrottleKey]['locked_until'] > time()) {
        $remaining = (int) $_SESSION[$loginThrottleKey]['locked_until'] - time();
        $errors['general'] = 'Too many failed attempts. Try again in ' .
            max(1, (int) ceil($remaining / 60)) . ' minute(s).';
    }

    // 7. Authenticate user
    if (empty($errors)) {
        try {
            if (login_user($pdo, $email, $password)) {
                unset($_SESSION[$loginThrottleKey]);
                header('Location: listings.php');
                exit;
            }

            $_SESSION[$loginThrottleKey]['attempts'] =
                (int) $_SESSION[$loginThrottleKey]['attempts'] + 1;

            if ($_SESSION[$loginThrottleKey]['attempts'] >= 5) {
                $_SESSION[$loginThrottleKey]['locked_until'] = time() + (15 * 60);
                $errors['general'] = 'Too many failed attempts. Try again in 15 minutes.';
            } else {
                $errors['general'] = 'Invalid email or password.';
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors['general'] = 'Login failed. Please try again.';
        }
    }
}


// =========================================
// Load Modern Login Interface
// =========================================

$authMode = 'login';

require __DIR__ . '/../includes/auth-form.php';