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
$logged_out = ($_GET['logged_out'] ?? '') === '1';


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
            $errors['general'] = 'Login failed. Please try again.';
        }
    }
}

// Escape HTML output
function escape_login_html(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Campus Lost & Found</title>
</head>

<body>
<main>

    <h1>Login</h1>
    <p>Welcome to the Campus Lost & Found System.</p>

    <!-- Registration success message -->
    <?php if ($registered) { ?>
        <p style="color: green;">Registration successful! Please log in.</p>
    <?php } ?>

    <!-- Logout success message -->
     <?php if ($logged_out) { ?>
    <p style="color: green;">You have successfully logged out.</p>
     <?php } ?>

    <!-- General error message -->
    <?php if (isset($errors['general'])) { ?>
        <p style="color: red;"><?= escape_login_html($errors['general']) ?></p>
    <?php } ?>

    <form method="POST" action="login.php">

        <!-- CSRF protection -->
        <?= csrf_field() ?>

        <!-- Email -->
        <div>
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" value="<?= escape_login_html($email) ?>" maxlength="150" autocomplete="email" required>
            <?php if (isset($errors['email'])) { ?>
                <p style="color: red;"><?= escape_login_html($errors['email']) ?></p>
            <?php } ?>
        </div>

        <!-- Password -->
        <div>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required>
            <?php if (isset($errors['password'])) { ?>
                <p style="color: red;"><?= escape_login_html($errors['password']) ?></p>
            <?php } ?>
        </div>

        <!-- Submit -->
        <button type="submit">Login</button>
    </form>

    <p>Don't have an account? <a href="register.php">Register here</a></p>
</main>

</body>
</html>
