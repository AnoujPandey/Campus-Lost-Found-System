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

    // 6. Authenticate user
    if (empty($errors)) {

        try {

            if (login_user($pdo, $email, $password)) {

                // Login successful
                header('Location: listings.php');
                exit;

            } else {

                // Invalid credentials
                $errors['general'] = 'Invalid email or password.';
            }

        } catch (PDOException $e) {

            // Log technical error privately
            error_log($e->getMessage());

            // Display user-friendly error
            $errors['general'] =
                'Login failed. Please try again.';
        }
    }
}


// =========================================
// Load Modern Login Interface
// =========================================

$authMode = 'login';

require __DIR__ . '/../includes/auth-form.php';