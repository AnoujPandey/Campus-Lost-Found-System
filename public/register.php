<?php

declare(strict_types=1);

// Campus Lost & Found System
// User Registration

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
$student_id = '';
$full_name = '';
$email = '';
$phone = '';
$errors = [];

// Process Registration Form

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    require_csrf();

    //  Validate submitted data types
    $fields = [
        'student_id',
        'full_name',
        'email',
        'phone',
        'password',
        'confirm_password'
    ];

    foreach ($fields as $field) {

        if (!is_string($_POST[$field] ?? '')) {
            http_response_code(400);
            exit('Invalid form data.');
        }
    }

    // Retrieve submitted values
    $student_id = trim($_POST['student_id'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';


    // Form Validation

    // Validate student ID
    if (!validate_account_id($student_id)) {

        $errors['student_id'] =
            'Student ID must contain 3-30 valid characters.';
    }

    // Validate full name
    if (!validate_full_name($full_name)) {

        $errors['full_name'] =
            'Full name must be 2-100 characters.';
    }

    // Validate email
    if (!validate_email($email)) {

        $errors['email'] =
            'Please enter a valid email address.';
    }

    // Validate phone number
    if (!validate_phone($phone)) {

        $errors['phone'] =
            'Phone number must not exceed 30 characters.';
    }

    // Validate password
    if (!validate_password($password)) {

        $errors['password'] =
            'Password must contain 8-72 bytes, '
            . 'including uppercase, lowercase and a number.';
    }

    // Confirm password
    if (!validate_confirm_password(
        $password,
        $confirm_password
    )) {

        $errors['confirm_password'] =
            'Passwords do not match.';
    }


    // Create Student Account

    if (empty($errors)) {

        try {

            // Always retrieve the student role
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
                    'Default student role not found.'
                );
            }

            //  Check duplicate account ID
            $statement = $pdo->prepare(
                "SELECT user_id
                 FROM users
                 WHERE student_id = :student_id"
            );

            $statement->execute([
                'student_id' => $student_id
            ]);

            if ($statement->fetchColumn() !== false) {

                $errors['student_id'] =
                    'This student ID is already registered.';
            }


            // Check duplicate email address
            $statement = $pdo->prepare(
                "SELECT user_id
                 FROM users
                 WHERE email = :email"
            );

            $statement->execute([
                'email' => $email
            ]);

            if ($statement->fetchColumn() !== false) {

                $errors['email'] =
                    'This email is already registered.';
            }


            // Insert account if validation is successful
            if (empty($errors)) {

                // Securely hash password
                $password_hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $sql = "
                    INSERT INTO users (
                        role_id,
                        student_id,
                        full_name,
                        email,
                        phone,
                        password_hash,
                        is_active
                    )
                    VALUES (
                        :role_id,
                        :student_id,
                        :full_name,
                        :email,
                        :phone,
                        :password_hash,
                        1
                    )
                ";

                $statement = $pdo->prepare($sql);

                $statement->execute([

                    'role_id' => (int) $role_id,

                    'student_id' => $student_id,

                    'full_name' => $full_name,

                    'email' => $email,

                    'phone' => $phone !== ''
                        ? $phone
                        : null,

                    'password_hash' => $password_hash
                ]);

                // Generate a new CSRF token
                regenerate_csrf_token();

                // Redirect after successful registration
                header('Location: login.php?registered=1');
                exit;
            }

        } catch (PDOException $e) {

            // Handle duplicate ID or email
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

// Load registration interface

$authMode = 'register';

require __DIR__ . '/../includes/auth-form.php';