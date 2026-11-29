<?php
declare(strict_types=1);

// Campus Lost & Found System
// User Login

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/validation.php';

// Start secure session
start_auth_session();

// Redirect already authenticated users
if (is_logged_in()) {
    redirect_by_role();
}

// Initialize form variables
$identifier = '';
$errors = [];

// Success messages
$registered = ($_GET['registered'] ?? '') === '1';
$logged_out = ($_GET['logged_out'] ?? '') === '1';


// Process Login Form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    require_csrf();

    // Validate submitted data types
    if (
        !is_string($_POST['identifier'] ?? '') ||
        !is_string($_POST['password'] ?? '')
    ) {
        http_response_code(400);
        exit('Invalid form data.');
    }

    // Retrieve submitted values
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate account ID or email
    if (!validate_login_identifier($identifier)) {

        $errors['identifier'] =
            'Please enter a valid account ID or email address.';
    }

    // Validate password
    if ($password === '') {

        $errors['password'] =
            'Please enter your password.';

    } elseif (
        strlen($password) > 72 ||
        str_contains($password, "\0")
    ) {

        $errors['password'] =
            'Invalid password.';
    }

    //  Authenticate user
    if (empty($errors)) {

        try {

            if (login_user($pdo, $identifier, $password)) {

                // Generate a new CSRF token
                regenerate_csrf_token();

                // Redirect according to account role
                redirect_by_role();

            } else {

                $errors['general'] =
                    'Invalid account ID, email or password.';
            }

        } catch (PDOException $e) {

            // Log technical errors privately
            error_log($e->getMessage());

            $errors['general'] =
                'Login failed. Please try again.';
        }
    }
}

// Load authentication interface
$authMode = 'login';

require __DIR__ . '/../includes/auth-form.php';