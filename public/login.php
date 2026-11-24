<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

start_auth_session();
if (is_logged_in()) {
    header('Location: listings.php');
    exit;
}

$email = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedEmail = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    if (!is_string($submittedEmail) || !is_string($password) ||
        !verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'Invalid form submission. Refresh the page and try again.';
    } else {
        $email = trim($submittedEmail);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Enter a valid email and password.';
        } elseif (login_user($pdo, $email, $password)) {
            header('Location: listings.php');
            exit;
        } else {
            $error = 'Email or password is incorrect.';
        }
    }
}
function login_e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Log in | Campus Lost &amp; Found</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/layout.css">
<link rel="stylesheet" href="assets/css/forms.css">
</head>
<body>
<main class="form-page">
<section class="page-title-section">
<h1>Log in</h1>
<p>Sign in with your campus account to report or manage items.</p>
</section>
<section class="form-section">
<?php if ($error !== ''): ?><p class="form-error" role="alert"><?= login_e($error) ?></p><?php endif; ?>
<?php if (isset($_GET['registered'])): ?><p role="status">Registration complete. You can now log in.</p><?php endif; ?>
<form method="post" action="login.php" class="report-form">
<?= csrf_field() ?>
<label for="email">Email</label>
<input id="email" type="email" name="email" autocomplete="username" required maxlength="150" value="<?= login_e($email) ?>">
<label for="password">Password</label>
<input id="password" type="password" name="password" autocomplete="current-password" required>
<button class="btn-primary" type="submit">Log in</button>
</form>
<p>Don't have an account? <a href="register.php">Register here</a>.</p>
</section>
</main>
</body>
</html>
