<?php
// User Registration

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';

// Form variables
$student_id = '';
$full_name = '';
$email = '';
$phone = '';
$errors = [];

// Escape HTML output
function escape_html(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Process registration form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Verify CSRF token
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid CSRF token.');
    }

    // 2. Check submitted data types
    $fields = ['student_id', 'full_name', 'email', 'phone', 'password', 'confirm_password'];

    foreach ($fields as $field) {
        if (isset($_POST[$field]) && !is_string($_POST[$field])) {
            http_response_code(400);
            exit('Invalid form data.');
        }
    }

    // 3. Get form data
    $student_id = trim($_POST['student_id'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // 4. Validate student ID
    if (strlen($student_id) < 3 || strlen($student_id) > 30 ||
        !preg_match('/^[A-Za-z0-9_-]+$/', $student_id)) {
        $errors['student_id'] = 'Student ID must contain 3-30 valid characters.';
    }

    // 5. Validate full name
    if (mb_strlen($full_name) < 2 || mb_strlen($full_name) > 100) {
        $errors['full_name'] = 'Full name must be 2-100 characters.';
    }

    // 6. Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    // 7. Validate phone (optional)
    if ($phone !== '' && mb_strlen($phone) > 30) {
        $errors['phone'] = 'Phone number must not exceed 30 characters.';
    }

    // 8. Validate password
    if (strlen($password) < 8 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password)) {
        $errors['password'] = 'Password must have at least 8 characters, uppercase, lowercase, and a number.';
    }

    // 9. Confirm password
    if ($password !== $confirm_password) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    // 10. Insert user if there are no validation errors
    if (empty($errors)) {
        try {

            // Find the normal user role
            $role_sql = "SELECT role_id FROM roles WHERE role_name = :role_name";
            $role_statement = $pdo->prepare($role_sql);
            $role_statement->execute(['role_name' => 'user']);
            $role_id = $role_statement->fetchColumn();

            if ($role_id === false) {
                throw new RuntimeException('Default user role not found.');
            }

            // Hash the password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Insert user into database
            $sql = "INSERT INTO users
                    (role_id, student_id, full_name, email, phone, password_hash)
                    VALUES
                    (:role_id, :student_id, :full_name, :email, :phone, :password_hash)";

            $statement = $pdo->prepare($sql);

            $statement->execute([
                'role_id' => $role_id,
                'student_id' => $student_id,
                'full_name' => $full_name,
                'email' => $email,
                'phone' => $phone !== '' ? $phone : null,
                'password_hash' => $password_hash
            ]);

            // Redirect after successful registration
            header('Location: login.php?registered=1');
            exit;

        } catch (PDOException $e) {

            // Handle duplicate email or student ID
            if ($e->getCode() === '23000') {
                $errors['general'] = 'Student ID or email is already registered.';
            } else {
                error_log($e->getMessage());
                $errors['general'] = 'Registration failed. Please try again.';
            }

        } catch (RuntimeException $e) {

            error_log($e->getMessage());
            $errors['general'] = 'Registration is temporarily unavailable.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Campus Lost & Found</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>
<main>
    <h1>Create an Account</h1>
    <p>Register to use the Campus Lost & Found System.</p>

    <!-- General error -->
    <?php if (isset($errors['general'])) { ?>
        <p style="color: red;"><?= escape_html($errors['general']) ?></p>
    <?php } ?>

    <form method="POST" action="register.php">
        <!-- CSRF protection -->
        <?= csrf_field() ?>

        <!-- Student ID -->
        <div>
            <label for="student_id">Student ID</label>
            <input type="text" id="student_id" name="student_id" value="<?= escape_html($student_id) ?>" maxlength="30" required>
            <?php if (isset($errors['student_id'])) { ?>
                <p style="color: red;"><?= escape_html($errors['student_id']) ?></p>
            <?php } ?>
        </div>

        <!-- Full Name -->
        <div>
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" value="<?= escape_html($full_name) ?>" maxlength="100" required>
            <?php if (isset($errors['full_name'])) { ?>
                <p style="color: red;"><?= escape_html($errors['full_name']) ?></p>
            <?php } ?>
        </div>

        <!-- Email -->
        <div>
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= escape_html($email) ?>" maxlength="150" required>
            <?php if (isset($errors['email'])) { ?>
                <p style="color: red;"><?= escape_html($errors['email']) ?></p>
            <?php } ?>
        </div>

        <!-- Phone -->
        <div>
            <label for="phone">Phone (Optional)</label>
            <input type="tel" id="phone" name="phone" value="<?= escape_html($phone) ?>" maxlength="30">
            <?php if (isset($errors['phone'])) { ?>
                <p style="color: red;"><?= escape_html($errors['phone']) ?></p>
            <?php } ?>
        </div>

        <!-- Password -->
        <div>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" required>
            <?php if (isset($errors['password'])) { ?>
                <p style="color: red;"><?= escape_html($errors['password']) ?></p>
            <?php } ?>
        </div>

        <!-- Confirm Password -->
        <div>
            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
            <?php if (isset($errors['confirm_password'])) { ?>
                <p style="color: red;"><?= escape_html($errors['confirm_password']) ?></p>
            <?php } ?>
        </div>
        <button type="submit">Register</button>
    </form>
    <p>Already have an account? <a href="login.php">Log in</a></p>
</main>

</body>
</html>