<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/csrf.php';

$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/public/'));
if (in_array(basename($scriptDirectory), ['admin', 'staff'], true)) {
    $scriptDirectory = dirname($scriptDirectory);
}
$base_url = rtrim($scriptDirectory, '/') . '/';
$is_logged_in = isset($_SESSION['user_id']);
$role = (isset($actor['role_name']) && is_string($actor['role_name']))
    ? $actor['role_name']
    : ($_SESSION['role_name'] ?? ($_SESSION['role'] ?? ''));
$is_staff = $role === 'staff';
$is_admin = $role === 'admin';
$is_student = $is_logged_in && $role === 'user';
$current_page = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '');

function app_nav_active(string $page, string $currentPage): string
{
    return $page === $currentPage ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Lost &amp; Found</title>
    <link rel="stylesheet" href="<?= $base_url ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/css/layout.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/css/forms.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/css/app.css">
</head>
<body class="app-page">
<header class="app-header">
    <div class="app-container">
        <div class="app-header-inner">
            <a class="app-brand" href="<?= $base_url ?>listings.php" style="text-decoration:none;color:inherit;">
                <div class="app-logo" aria-hidden="true">LF</div>
                <div>
                    <h1>Campus Lost &amp; Found</h1>
                    <p>Dong-Eui University</p>
                </div>
            </a>
            <div class="app-user">
                <?php if ($is_logged_in): ?>
                    <span><?= htmlspecialchars($_SESSION['full_name'] ?? 'Account', ENT_QUOTES, 'UTF-8') ?></span>
                    <a href="<?= $base_url ?>profile.php" class="app-btn app-btn-secondary">My Profile</a>
                    <form method="post" action="<?= $base_url ?>logout.php">
                        <?= csrf_field() ?>
                        <button type="submit" class="app-btn app-btn-secondary">Log out</button>
                    </form>
                <?php else: ?>
                    <a href="<?= $base_url ?>login.php" class="app-btn app-btn-secondary">Log in</a>
                    <a href="<?= $base_url ?>register.php" class="app-btn">Register</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($is_admin): ?>
            <nav class="app-nav" aria-label="Administration navigation">
                <a href="<?= $base_url ?>listings.php" class="<?= $current_page === 'listings.php' && empty($_GET['type']) ? 'active' : '' ?>">All Items</a>
                <a href="<?= $base_url ?>listings.php?type=lost" class="<?= $current_page === 'listings.php' && ($_GET['type'] ?? '') === 'lost' ? 'active' : '' ?>">Lost Items</a>
                <a href="<?= $base_url ?>listings.php?type=found" class="<?= $current_page === 'listings.php' && ($_GET['type'] ?? '') === 'found' ? 'active' : '' ?>">Found Items</a>
                <a href="<?= $base_url ?>admin/dashboard.php" class="<?= app_nav_active('dashboard.php', $current_page) ?>">Admin Dashboard</a>
                <a href="<?= $base_url ?>admin/users.php" class="<?= app_nav_active('users.php', $current_page) ?>">User Management</a>
                <a href="<?= $base_url ?>admin/messages.php" class="<?= app_nav_active('messages.php', $current_page) ?>">Contact Messages</a>
                <a href="<?= $base_url ?>staff/dashboard.php">Staff Operations</a>
                <a href="<?= $base_url ?>staff/reports.php">Report Verification</a>
                <a href="<?= $base_url ?>staff/claims.php">Claims</a>
                <a href="<?= $base_url ?>staff/items.php">Handover</a>
                <a href="<?= $base_url ?>staff/activity-logs.php">Activity Logs</a>
            </nav>
        <?php elseif ($is_staff): ?>
            <nav class="app-nav" aria-label="Staff navigation">
                <a href="<?= $base_url ?>listings.php" class="<?= $current_page === 'listings.php' && empty($_GET['type']) ? 'active' : '' ?>">All Items</a>
                <a href="<?= $base_url ?>listings.php?type=lost" class="<?= $current_page === 'listings.php' && ($_GET['type'] ?? '') === 'lost' ? 'active' : '' ?>">Lost Items</a>
                <a href="<?= $base_url ?>listings.php?type=found" class="<?= $current_page === 'listings.php' && ($_GET['type'] ?? '') === 'found' ? 'active' : '' ?>">Found Items</a>
                <a href="<?= $base_url ?>staff/dashboard.php" class="<?= app_nav_active('dashboard.php', $current_page) ?>">Staff Dashboard</a>
                <a href="<?= $base_url ?>staff/reports.php" class="<?= app_nav_active('reports.php', $current_page) ?>">Report Review</a>
                <a href="<?= $base_url ?>staff/intake.php" class="<?= app_nav_active('intake.php', $current_page) ?>">Physical Intake</a>
                <a href="<?= $base_url ?>contact.php" class="<?= app_nav_active('contact.php', $current_page) ?>">Contact</a>
                <a href="<?= $base_url ?>staff/claims.php" class="<?= app_nav_active('claims.php', $current_page) ?>">Staff Claims</a>
                <a href="<?= $base_url ?>staff/items.php" class="<?= app_nav_active('items.php', $current_page) ?>">Returns &amp; Expiry</a>
                <a href="<?= $base_url ?>staff/activity-logs.php" class="<?= app_nav_active('activity-logs.php', $current_page) ?>">Activity Logs</a>
            </nav>
        <?php elseif ($is_student): ?>
            <nav class="app-nav" aria-label="Student navigation">
                <a href="<?= $base_url ?>listings.php" class="<?= $current_page === 'listings.php' && empty($_GET['type']) ? 'active' : '' ?>">All Items</a>
                <a href="<?= $base_url ?>listings.php?type=lost" class="<?= $current_page === 'listings.php' && ($_GET['type'] ?? '') === 'lost' ? 'active' : '' ?>">Lost Items</a>
                <a href="<?= $base_url ?>listings.php?type=found" class="<?= $current_page === 'listings.php' && ($_GET['type'] ?? '') === 'found' ? 'active' : '' ?>">Found Items</a>
                <?php if ($is_logged_in): ?>
                    <a href="<?= $base_url ?>my-claims.php" class="<?= app_nav_active('my-claims.php', $current_page) ?>">My Claims</a>
                    <a href="<?= $base_url ?>report-lost.php" class="<?= app_nav_active('report-lost.php', $current_page) ?>">+ Report Lost</a>
                <?php endif; ?>
                <a href="<?= $base_url ?>report-found.php" class="<?= app_nav_active('report-found.php', $current_page) ?>">+ Report Found</a>
                <a href="<?= $base_url ?>contact.php" class="<?= app_nav_active('contact.php', $current_page) ?>">Contact</a>
            </nav>
        <?php endif; ?>
    </div>
</header>
<main class="app-container app-main">
