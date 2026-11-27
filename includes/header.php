<?php
// Start a session only if one is not already active (prevents "session already started" warnings)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Absolute path from htdocs to /public so links work from both /public/ AND /public/admin/
$base_url = '/campus-lost-found/public';

// Check if a user is logged in 
$is_logged_in = isset($_SESSION['user_id']);

$role     = $_SESSION['role_name'] ?? ($_SESSION['role'] ?? '');
$is_admin = in_array($role, ['admin', 'staff'], true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Lost &amp; Found</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; margin: 0; background: #f4f6f9; color: #1e293b; display: flex; flex-direction: column; min-height: 100vh; }
        header { background: #0f172a; color: #fff; padding: 14px 28px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        header .brand { font-size: 18px; font-weight: bold; color: #fff; text-decoration: none; }
        header nav a { color: #e2e8f0; text-decoration: none; margin-left: 16px; font-size: 14px; }
        header nav a:hover { color: #38bdf8; }
        main { flex: 1; width: 100%; max-width: 1050px; margin: 28px auto; background: #fff; padding: 26px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        h1, h2, h3 { margin-top: 0; color: #0f172a; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; font-size: 14px; }
        input[type="text"], input[type="email"], input[type="password"], select, textarea {
            width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 5px; font-size: 14px;
        }
        button, .btn {
            display: inline-block; background: #0284c7; color: #fff; border: none; padding: 9px 16px;
            border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 14px;
        }
        button:hover, .btn:hover { background: #0369a1; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        .btn-success { background: #16a34a; }
        .btn-danger { background: #dc2626; }
        .alert-success { background: #dcfce7; color: #166534; padding: 12px; border-radius: 5px; margin-bottom: 16px; }
        .alert-error { background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 5px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; font-size: 14px; }
        th, td { border: 1px solid #e2e8f0; padding: 10px; text-align: left; vertical-align: top; }
        th { background: #f8fafc; }
    </style>
</head>
<body>
<header>
    <a class="brand" href="<?= $base_url ?>/items.php">Campus Lost &amp; Found</a>
    <nav>
        <!-- Links visible to everyone -->
        <a href="<?= $base_url ?>/items.php">Browse Items</a>
        <a href="<?= $base_url ?>/report.php">Report Item</a>
        <a href="<?= $base_url ?>/contact.php">Contact</a>

        <!-- Links shown only when logged in vs. logged out -->
        <?php if ($is_logged_in): ?>
            <a href="<?= $base_url ?>/my-claims.php">My Claims</a>
            <a href="<?= $base_url ?>/profile.php">Profile</a>
            <?php if ($is_admin): ?>
                <a href="<?= $base_url ?>/admin/dashboard.php" style="color: #38bdf8; font-weight: bold;">Admin Dashboard</a>
            <?php endif; ?>
            <a href="<?= $base_url ?>/logout.php">Logout</a>
        <?php else: ?>
            <a href="<?= $base_url ?>/login.php">Login</a>
            <a href="<?= $base_url ?>/register.php">Register</a>
        <?php endif; ?>
    </nav>
</header>
<main>
