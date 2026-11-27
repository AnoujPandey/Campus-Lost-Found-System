<?php

declare(strict_types=1);

// =========================================
// Campus Lost & Found System
// User Registration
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
$student_id = '';
$full_name = '';
$email = '';
$phone = '';
$errors = [];


// =========================================
// Process Registration Form
// =========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Verify CSRF token
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid CSRF token.');
    }

    // 2. Validate submitted data types
    $fields = [
        'student_id',
        'full_name',
        'email',
        'phone',
        'password',
        'confirm_password'
    ];

    foreach ($fields as $field) {

        if (isset($_POST[$field]) && !is_string($_POST[$field])) {
            http_response_code(400);
            exit('Invalid form data.');
        }
    }

    // 3. Retrieve submitted values
    $student_id = trim($_POST['student_id'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';


    // =========================================
    // Form Validation
    // =========================================

    // 4. Validate student ID
    if (
        strlen($student_id) < 3 ||
        strlen($student_id) > 30 ||
        !preg_match('/^[A-Za-z0-9_-]+$/', $student_id)
    ) {
        $errors['student_id'] =
            'Student ID must contain 3-30 valid characters.';
    }

    // 5. Validate full name
    if (
        mb_strlen($full_name) < 2 ||
        mb_strlen($full_name) > 100
    ) {
        $errors['full_name'] =
            'Full name must be 2-100 characters.';
    }

    // 6. Validate email
    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 150
    ) {
        $errors['email'] =
            'Please enter a valid email address.';
    }

    // 7. Validate optional phone number
    if ($phone !== '' && mb_strlen($phone) > 30) {

        $errors['phone'] =
            'Phone number must not exceed 30 characters.';
    }

    // 8. Validate password
    if (
        strlen($password) < 8 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password)
    ) {
        $errors['password'] =
            'Password must contain at least 8 characters, '
            . 'an uppercase letter, a lowercase letter and a number.';
    } elseif (strlen($password) > 72 || str_contains($password, "\0")) {

        $errors['password'] =
            'Password must not exceed 72 bytes or contain null characters.';
    }

    // 9. Confirm password
    if ($password !== $confirm_password) {

        $errors['confirm_password'] =
            'Passwords do not match.';
    }


    // =========================================
    // Create User Account
    // =========================================

    if (empty($errors)) {

        try {

            // 10. Find the ordinary user role
            $role_sql = "
                SELECT role_id
                FROM roles
                WHERE role_name = :role_name
            ";

            $role_statement = $pdo->prepare($role_sql);

            $role_statement->execute([
                'role_name' => 'user'
            ]);

            $role_id = $role_statement->fetchColumn();

            if ($role_id === false) {

                throw new RuntimeException(
                    'Default user role not found.'
                );
            }

            // 11. Securely hash the password
            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // 12. Insert user into the database
            $sql = "
                INSERT INTO users (
                    role_id,
                    student_id,
                    full_name,
                    email,
                    phone,
                    password_hash
                )
                VALUES (
                    :role_id,
                    :student_id,
                    :full_name,
                    :email,
                    :phone,
                    :password_hash
                )
            ";

            $statement = $pdo->prepare($sql);

            $statement->execute([

                'role_id' => $role_id,

                'student_id' => $student_id,

                'full_name' => $full_name,

                'email' => $email,

                'phone' => $phone !== ''
                    ? $phone
                    : null,

                'password_hash' => $password_hash

            ]);

            // 13. Redirect after successful registration
            header('Location: login.php?registered=1');
            exit;

        } catch (PDOException $e) {

            // Handle duplicate student ID or email
            if (
                $e->getCode() === '23000' &&
                (int) ($e->errorInfo[1] ?? 0) === 1062
            ) {

                $errors['general'] =
                    'Student ID or email is already registered.';

            } else {

                error_log($e->getMessage());

                $errors['general'] =
                    'Registration failed. Please try again.';
            }

        } catch (RuntimeException $e) {

            error_log($e->getMessage());

            $errors['general'] =
                'Registration is temporarily unavailable.';
        }
    }
}


// =========================================
// Load Modern Registration Interface
// =========================================

$authMode = 'register';

require __DIR__ . '/../includes/auth-form.php';