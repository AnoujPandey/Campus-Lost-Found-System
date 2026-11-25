<?php
// User Profile
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

// Require user login
start_auth_session();
require_login();

// Get logged-in user's ID
$user_id = $_SESSION['user_id'];

// Retrieve user information
try {
    $sql = "SELECT users.student_id, users.full_name,
                   users.email, users.phone,
                   users.created_at, roles.role_name
            FROM users
            JOIN roles ON users.role_id = roles.role_id
            WHERE users.user_id = :user_id
            AND users.is_active = 1";

    $statement = $pdo->prepare($sql);
    $statement->execute(['user_id' => $user_id]);
    $user = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        logout_user();
        header('Location: login.php');
        exit;
    }

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Unable to load profile.');
}

// Prevent XSS
function escape_profile_html($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Campus Lost & Found</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/layout.css">
</head>

<body>
<main>

    <h1>My Profile</h1>
    <p>Welcome, <?= escape_profile_html($user['full_name']) ?>!</p>

    <h2>Personal Information</h2>

    <p><strong>Student ID:</strong> <?= escape_profile_html($user['student_id']) ?></p>
    <p><strong>Full Name:</strong> <?= escape_profile_html($user['full_name']) ?></p>
    <p><strong>Email:</strong> <?= escape_profile_html($user['email']) ?></p>
    <p><strong>Phone:</strong> <?= escape_profile_html($user['phone'] ?: 'Not provided') ?></p>
    <p><strong>Role:</strong> <?= escape_profile_html($user['role_name']) ?></p>
    <p><strong>Joined Date:</strong> <?= escape_profile_html($user['created_at']) ?></p>

    <h2>Account Actions</h2>

    <p><a href="listings.php">Back to Listings</a></p>

    <form method="POST" action="logout.php">
        <?= csrf_field() ?>
        <button type="submit">Logout</button>
    </form>

</main>
</body>
</html>
