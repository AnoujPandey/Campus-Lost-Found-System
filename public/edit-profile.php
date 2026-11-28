<?php

declare(strict_types=1);

// Edit Profile and Change Password

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/portal-nav.php';

// Require authentication
start_auth_session();
require_login();

header('Cache-Control: no-store');

$user_id = (int) $_SESSION['user_id'];

$errors = [];
$success = '';


// =========================================
// Prevent XSS
// =========================================

function edit_e($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}


// =========================================
// Retrieve current account information
// =========================================

try {

    $stmt = $pdo->prepare(
        "SELECT users.student_id,
                users.full_name,
                users.email,
                users.phone,
                users.password_hash,
                roles.role_name
         FROM users
         JOIN roles
             ON users.role_id = roles.role_id
         WHERE users.user_id = ?
           AND users.is_active = 1"
    );

    $stmt->execute([$user_id]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {

        logout_user();

        header('Location: login.php');
        exit;
    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    exit('Unable to load account information.');
}


// Initialize form values

$full_name = $user['full_name'];
$email = $user['email'];
$phone = $user['phone'] ?? '';


// Retrieve success message

$success = $_SESSION['profile_success'] ?? '';

unset($_SESSION['profile_success']);


// =========================================
// Process submitted forms
// =========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    require_csrf();

    $action = $_POST['action'] ?? '';

    try {

        // =========================================
        // 1. UPDATE PERSONAL INFORMATION
        // =========================================

        if ($action === 'update_profile') {

            // Validate submitted data types

            $fields = [
                'full_name',
                'email',
                'phone'
            ];

            foreach ($fields as $field) {

                if (!is_string($_POST[$field] ?? '')) {

                    http_response_code(400);
                    exit('Invalid form data.');
                }
            }


            // Retrieve submitted values

            $full_name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');


            // Validate full name

            if (!validate_full_name($full_name)) {

                $errors['full_name'] =
                    'Full name must contain 2-100 characters.';
            }


            // Validate email

            if (!validate_email($email)) {

                $errors['email'] =
                    'Please enter a valid email address.';
            }


            // Validate phone

            if (!validate_phone($phone)) {

                $errors['phone'] =
                    'Phone number must not exceed 30 characters.';
            }


            // Check duplicate email

            if (empty($errors)) {

                $stmt = $pdo->prepare(
                    "SELECT user_id
                     FROM users
                     WHERE email = ?
                       AND user_id != ?"
                );

                $stmt->execute([
                    $email,
                    $user_id
                ]);

                if ($stmt->fetchColumn() !== false) {

                    $errors['email'] =
                        'This email is already registered.';
                }
            }


            // Update account information

            if (empty($errors)) {

                $stmt = $pdo->prepare(
                    "UPDATE users
                     SET full_name = ?,
                         email = ?,
                         phone = ?
                     WHERE user_id = ?
                       AND is_active = 1"
                );

                $stmt->execute([

                    $full_name,
                    $email,
                    $phone !== '' ? $phone : null,
                    $user_id

                ]);


                // Refresh current session information

                if (refresh_auth_user() === null) {

                    header('Location: login.php');
                    exit;
                }


                // Success message

                $_SESSION['profile_success'] =
                    'Profile updated successfully.';

                header('Location: edit-profile.php');
                exit;
            }
        }


        // =========================================
        // 2. CHANGE PASSWORD
        // =========================================

        elseif ($action === 'change_password') {

            $fields = [
                'current_password',
                'new_password',
                'confirm_password'
            ];

            foreach ($fields as $field) {

                if (!is_string($_POST[$field] ?? '')) {

                    http_response_code(400);
                    exit('Invalid form data.');
                }
            }


            // Retrieve submitted passwords

            $current_password =
                $_POST['current_password'] ?? '';

            $new_password =
                $_POST['new_password'] ?? '';

            $confirm_password =
                $_POST['confirm_password'] ?? '';


            // Verify current password

            if (
                $current_password === '' ||
                strlen($current_password) > 72 ||
                str_contains($current_password, "\0") ||
                !password_verify(
                    $current_password,
                    $user['password_hash']
                )
            ) {

                $errors['current_password'] =
                    'Current password is incorrect.';
            }


            // Validate new password

            if (!validate_password($new_password)) {

                $errors['new_password'] =
                    'Password must contain 8-72 bytes, including '
                    . 'uppercase, lowercase and a number.';

            } elseif (
                password_verify(
                    $new_password,
                    $user['password_hash']
                )
            ) {

                $errors['new_password'] =
                    'New password must be different from '
                    . 'your current password.';
            }


            // Confirm new password

            if (!validate_confirm_password(
                $new_password,
                $confirm_password
            )) {

                $errors['confirm_password'] =
                    'Passwords do not match.';
            }


            // Update password

            if (empty($errors)) {

                // Generate secure password hash

                $new_hash = password_hash(
                    $new_password,
                    PASSWORD_DEFAULT
                );


                // Save new password

                $stmt = $pdo->prepare(
                    "UPDATE users
                     SET password_hash = ?
                     WHERE user_id = ?
                       AND is_active = 1
                       AND password_hash = ?"
                );

                $stmt->execute([

                    $new_hash,
                    $user_id,
                    $user['password_hash']

                ]);


                // Check whether password was updated

                if ($stmt->rowCount() !== 1) {

                    $errors['general'] =
                        'Unable to update password. '
                        . 'Please try again.';

                } else {

                    // Regenerate session for security

                    if (!session_regenerate_id(true)) {

                        logout_user();

                        header('Location: login.php');
                        exit;
                    }


                    // Generate a new CSRF token

                    regenerate_csrf_token();


                    // Success message

                    $_SESSION['profile_success'] =
                        'Password changed successfully.';

                    header(
                        'Location: edit-profile.php#change-password'
                    );

                    exit;
                }
            }

        } else {

            http_response_code(400);

            exit('Invalid action.');
        }

    } catch (PDOException $e) {

        // Handle duplicate email

        if (
            $e->getCode() === '23000' &&
            (int) ($e->errorInfo[1] ?? 0) === 1062
        ) {

            $errors['email'] =
                'This email is already registered.';

        } else {

            error_log($e->getMessage());

            $errors['general'] =
                'Unable to update account. Please try again.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Edit Profile | Campus Lost &amp; Found</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/forms.css">
    <link rel="stylesheet" href="assets/css/app.css?v=2">

    <style>

        .edit-wrapper {
            max-width: 800px;
            margin: 0 auto;
        }

        .edit-intro {
            margin-bottom: 24px;
        }

        .edit-intro p {
            color: #64748b;
            margin-top: 6px;
        }

        .edit-back {
            display: inline-block;
            margin-bottom: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .edit-panel {
            margin-bottom: 24px;
        }

        .edit-panel h3 {
            margin-bottom: 20px;
        }

        .edit-field {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 18px;
        }

        .edit-field label {
            font-size: 13px;
            font-weight: 600;
        }

        .edit-field input {
            width: 100%;
            box-sizing: border-box;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14px;
        }

        .edit-field input:focus {
            border-color: #2563eb;
            outline: 2px solid #dbeafe;
        }

        .edit-field input[readonly] {
            background: #f1f5f9;
            color: #64748b;
        }

        .edit-field small {
            color: #64748b;
            font-size: 12px;
        }

        .edit-grid {
            display: grid;
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .edit-success {
            background: #f0fdf4;
            color: #15803d;
            padding: 14px;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .edit-error {
            color: #dc2626;
            font-size: 12px;
            margin: 0;
        }

        .edit-general-error {
            background: #fef2f2;
            color: #dc2626;
            padding: 14px;
            border: 1px solid #fecaca;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .edit-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .required {
            color: #dc2626;
        }

        .password-toggle {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            color: #64748b;
            font-size: 13px;
        }

        #change-password {
            scroll-margin-top: 20px;
        }

        @media (max-width: 600px) {

            .edit-grid {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .edit-buttons {
                flex-direction: column;
            }

        }

    </style>

</head>

<body class="app-page">


<!-- ================= HEADER ================= -->

<header class="app-header">

    <div class="app-container">

        <div class="app-header-inner">

            <div class="app-brand">

                <img class="app-logo" src="assets/branding/deu-logo.webp" alt="Dong-Eui University logo" width="56" height="56">

                <div>

                    <h1>Campus Lost &amp; Found</h1>

                    <p>Dong-Eui University</p>

                </div>

            </div>

            <div class="app-user">

                <span>

                    <?= edit_e($user['full_name']) ?>

                </span>

                <form method="post" action="logout.php">

                    <?= csrf_field() ?>

                    <button type="submit"
                            class="app-btn app-btn-secondary">

                        Log out

                    </button>

                </form>

            </div>

        </div>


        <!-- Common role-based navigation -->

        <?php render_portal_nav('', 'profile.php'); ?>

    </div>

</header>


<!-- ================= MAIN CONTENT ================= -->

<main class="app-container app-main">

    <div class="edit-wrapper">

        <a href="profile.php" class="edit-back">

            &larr; Back to My Profile

        </a>

        <div class="edit-intro">

            <h2>Edit Profile</h2>

            <p>
                Update your personal information
                and account password.
            </p>

        </div>


        <!-- Success message -->

        <?php if ($success !== ''): ?>

            <div class="edit-success" role="status">

                <?= edit_e($success) ?>

            </div>

        <?php endif; ?>


        <!-- General error -->

        <?php if (isset($errors['general'])): ?>

            <div class="edit-general-error" role="alert">

                <?= edit_e($errors['general']) ?>

            </div>

        <?php endif; ?>


        <!-- ================= PERSONAL INFORMATION ================= -->

        <section class="app-panel edit-panel">

            <h3>Personal Information</h3>

            <form method="post" action="edit-profile.php">

                <?= csrf_field() ?>

                <input type="hidden"
                       name="action"
                       value="update_profile">


                <!-- Account ID -->

                <div class="edit-field">

                    <label for="account_id">

                        Account ID

                    </label>

                    <input type="text"
                           id="account_id"
                           value="<?= edit_e($user['student_id']) ?>"
                           readonly>

                    <small>
                        Your account ID cannot be changed here.
                    </small>

                </div>


                <!-- Full name -->

                <div class="edit-field">

                    <label for="full_name">

                        Full name
                        <span class="required">*</span>

                    </label>

                    <input type="text"
                           id="full_name"
                           name="full_name"
                           value="<?= edit_e($full_name) ?>"
                           maxlength="100"
                           autocomplete="name"
                           required>

                    <?php if (isset($errors['full_name'])): ?>

                        <p class="edit-error">

                            <?= edit_e($errors['full_name']) ?>

                        </p>

                    <?php endif; ?>

                </div>


                <div class="edit-grid">

                    <!-- Email -->

                    <div class="edit-field">

                        <label for="email">

                            Email address
                            <span class="required">*</span>

                        </label>

                        <input type="email"
                               id="email"
                               name="email"
                               value="<?= edit_e($email) ?>"
                               maxlength="150"
                               autocomplete="email"
                               required>

                        <?php if (isset($errors['email'])): ?>

                            <p class="edit-error">

                                <?= edit_e($errors['email']) ?>

                            </p>

                        <?php endif; ?>

                    </div>


                    <!-- Phone -->

                    <div class="edit-field">

                        <label for="phone">

                            Phone number (optional)

                        </label>

                        <input type="tel"
                               id="phone"
                               name="phone"
                               value="<?= edit_e($phone) ?>"
                               maxlength="30"
                               autocomplete="tel"
                               placeholder="010-0000-0000">

                        <?php if (isset($errors['phone'])): ?>

                            <p class="edit-error">

                                <?= edit_e($errors['phone']) ?>

                            </p>

                        <?php endif; ?>

                    </div>

                </div>


                <!-- Profile buttons -->

                <div class="edit-buttons">

                    <button type="submit" class="app-btn">

                        Save Changes

                    </button>

                    <a href="profile.php"
                       class="app-btn app-btn-secondary">

                        Cancel

                    </a>

                </div>

            </form>

        </section>


        <!-- ================= CHANGE PASSWORD ================= -->

        <section class="app-panel edit-panel"
                 id="change-password">

            <h3>Change Password</h3>

            <form method="post"
                  action="edit-profile.php#change-password">

                <?= csrf_field() ?>

                <input type="hidden"
                       name="action"
                       value="change_password">


                <!-- Current password -->

                <div class="edit-field">

                    <label for="current_password">

                        Current password
                        <span class="required">*</span>

                    </label>

                    <input type="password"
                           id="current_password"
                           name="current_password"
                           autocomplete="current-password"
                           required>

                    <?php if (
                        isset($errors['current_password'])
                    ): ?>

                        <p class="edit-error">

                            <?= edit_e(
                                $errors['current_password']
                            ) ?>

                        </p>

                    <?php endif; ?>

                </div>


                <!-- New password -->

                <div class="edit-field">

                    <label for="new_password">

                        New password
                        <span class="required">*</span>

                    </label>

                    <input type="password"
                           id="new_password"
                           name="new_password"
                           autocomplete="new-password"
                           minlength="8"
                           required>

                    <?php if (
                        isset($errors['new_password'])
                    ): ?>

                        <p class="edit-error">

                            <?= edit_e($errors['new_password']) ?>

                        </p>

                    <?php else: ?>

                        <small>
                            At least 8 characters, including
                            uppercase, lowercase and a number.
                            Maximum 72 bytes.
                        </small>

                    <?php endif; ?>

                </div>


                <!-- Confirm password -->

                <div class="edit-field">

                    <label for="confirm_password">

                        Confirm new password
                        <span class="required">*</span>

                    </label>

                    <input type="password"
                           id="confirm_password"
                           name="confirm_password"
                           autocomplete="new-password"
                           required>

                    <?php if (
                        isset($errors['confirm_password'])
                    ): ?>

                        <p class="edit-error">

                            <?= edit_e(
                                $errors['confirm_password']
                            ) ?>

                        </p>

                    <?php endif; ?>

                </div>


                <!-- Show passwords -->

                <label class="password-toggle">

                    <input type="checkbox"
                           id="show-password">

                    Show passwords

                </label>


                <!-- Submit password change -->

                <button type="submit" class="app-btn">

                    Change Password

                </button>

            </form>

        </section>

    </div>

</main>


<!-- ================= FOOTER ================= -->

<footer class="app-footer">

    &copy; <?= date('Y') ?> Campus Lost &amp; Found

    &middot; Dong-Eui University

</footer>


<!-- Password visibility -->

<script>

    const toggle = document.getElementById('show-password');

    toggle.addEventListener('change', function () {

        const passwordFields = [
            document.getElementById('current_password'),
            document.getElementById('new_password'),
            document.getElementById('confirm_password')
        ];

        passwordFields.forEach(function (field) {

            field.type = toggle.checked
                ? 'text'
                : 'password';

        });

    });

</script>

</body>
</html>
