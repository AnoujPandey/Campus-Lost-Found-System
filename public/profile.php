<?php

declare(strict_types=1);

// =========================================
// Campus Lost & Found System
// User Profile
// =========================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

// Require authentication
start_auth_session();
require_login();

$user_id = $_SESSION['user_id'];

// Retrieve current user information
try {

    $sql = "
        SELECT users.student_id,
               users.full_name,
               users.email,
               users.phone,
               users.created_at,
               roles.role_name
        FROM users
        JOIN roles
            ON users.role_id = roles.role_id
        WHERE users.user_id = :user_id
          AND users.is_active = 1
    ";

    $statement = $pdo->prepare($sql);

    $statement->execute([
        'user_id' => $user_id
    ]);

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
function escape_profile_html($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Generate profile initials
$nameParts = preg_split(
    '/\s+/u',
    trim($user['full_name']),
    -1,
    PREG_SPLIT_NO_EMPTY
);

$initials = '';

foreach (array_slice($nameParts ?: [], 0, 2) as $part) {

    $initials .= mb_strtoupper(
        mb_substr($part, 0, 1, 'UTF-8'),
        'UTF-8'
    );
}

if ($initials === '') {
    $initials = 'U';
}

// Format account role
$roleLabel = match ($user['role_name']) {

    'admin' => 'Administrator',
    'staff' => 'Campus Staff',
    'user' => 'Student',
    default => ucfirst($user['role_name'])

};

// Format joined date
$joinedDate = date(
    'F j, Y',
    strtotime($user['created_at'])
);

// Prepare personal information fields
$profileFields = [

    'Student ID' => $user['student_id'],

    'Full name' => $user['full_name'],

    'Email address' => $user['email'],

    'Phone number' => $user['phone'] ?: 'Not provided',

    'Account role' => $roleLabel,

    'Member since' => $joinedDate

];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>My Profile | Campus Lost &amp; Found</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/forms.css">
    <link rel="stylesheet" href="assets/css/app.css">

    <style>

        .profile-wrapper {
            max-width: 900px;
            margin: 0 auto;
        }

        .profile-intro {
            margin-bottom: 24px;
        }

        .profile-intro p {
            color: #64748b;
            margin: 6px 0;
        }

        .profile-back {
            display: inline-block;
            margin-bottom: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        /* Profile identity */

        .profile-identity {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            padding-bottom: 24px;
            margin-bottom: 24px;
            border-bottom: 1px solid #e2e8f0;
        }

        .profile-avatar {
            width: 76px;
            height: 76px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            background: #dbeafe;
            color: #2563eb;
            border-radius: 50%;
            font-size: 27px;
            font-weight: 700;
        }

        .profile-identity-info {
            flex: 1;
            min-width: 0;
        }

        .profile-identity-info h2 {
            margin-bottom: 4px;
            overflow-wrap: anywhere;
        }

        .profile-role {
            color: #64748b;
            font-size: 13px;
            margin: 0;
        }

        .profile-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #f0fdf4;
            color: #15803d;
            border: 1px solid #bbf7d0;
            border-radius: 20px;
            padding: 4px 10px;
            font-size: 11px;
            font-weight: 600;
            margin-top: 10px;
        }

        .profile-status-dot {
            width: 6px;
            height: 6px;
            background: #16a34a;
            border-radius: 50%;
        }

        /* Personal information */

        .profile-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px 28px;
            margin-top: 22px;
        }

        .profile-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            padding-bottom: 14px;
            border-bottom: 1px solid #e2e8f0;
            min-width: 0;
        }

        .profile-label {
            color: #64748b;
            font-size: 12px;
            font-weight: 500;
        }

        .profile-value {
            color: #1e293b;
            font-size: 14px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        /* Quick actions */

        .profile-panel {
            margin-top: 20px;
        }

        .profile-actions-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            margin-top: 18px;
        }

        .profile-action {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            text-decoration: none;
            color: #1e293b;
            transition: background 0.2s, border-color 0.2s;
        }

        .profile-action:hover {
            background: #f8fafc;
            border-color: #93c5fd;
            text-decoration: none;
        }

        .profile-action-icon {
            width: 38px;
            height: 38px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            background: #eff6ff;
            color: #2563eb;
            border-radius: 8px;
        }

        .profile-action-icon svg {
            width: 20px;
            height: 20px;
        }

        .profile-action-info {
            flex: 1;
            min-width: 0;
        }

        .profile-action-title {
            display: block;
            font-size: 13px;
            font-weight: 600;
        }

        .profile-action-description {
            display: block;
            color: #64748b;
            font-size: 11px;
            margin-top: 3px;
        }

        .profile-action-arrow {
            color: #94a3b8;
            font-size: 18px;
        }

        /* Account actions */

        .profile-account-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }

        .profile-account-actions p {
            margin: 5px 0 0;
            color: #64748b;
            font-size: 13px;
        }

        .profile-account-actions form {
            margin: 0;
        }

        /* Responsive layout */

        @media (max-width: 600px) {

            .profile-grid,
            .profile-actions-grid {
                grid-template-columns: 1fr;
            }

            .profile-avatar {
                width: 60px;
                height: 60px;
                font-size: 22px;
            }

            .profile-identity {
                gap: 14px;
            }

            .profile-account-actions {
                align-items: stretch;
                flex-direction: column;
            }

            .profile-account-actions button {
                width: 100%;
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

                <div class="app-logo">LF</div>

                <div>

                    <h1>Campus Lost &amp; Found</h1>

                    <p>Dong-Eui University</p>

                </div>

            </div>

            <div class="app-user">

                <span>
                    <?= escape_profile_html($user['full_name']) ?>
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

        <nav class="app-nav" aria-label="Main navigation">

            <a href="listings.php" class="<?= empty($_GET['type']) && basename($_SERVER['PHP_SELF']) === 'listings.php' ? 'active' : '' ?>">All Items</a>
            <a href="listings.php?type=lost" class="<?= basename($_SERVER['PHP_SELF']) === 'listings.php' && ($_GET['type'] ?? '') === 'lost' ? 'active' : '' ?>">Lost Items</a>
            <a href="listings.php?type=found" class="<?= basename($_SERVER['PHP_SELF']) === 'listings.php' && ($_GET['type'] ?? '') === 'found' ? 'active' : '' ?>">Found Items</a>

            <?php if (in_array($user['role_name'], ['user', 'admin', 'staff'], true)): ?>
                <a href="my-claims.php">My Claims</a>
                <a href="report-lost.php">+ Report Lost</a>
            <?php endif; ?>

            <a href="report-found.php">+ Report Found</a>
            <a href="contact.php">Contact</a>
            <a href="profile.php" class="active" aria-current="page">My Profile</a>

        </nav>

        <?php if (in_array($user['role_name'], ['staff', 'admin'], true)): ?>
            <nav class="app-nav" aria-label="Staff management navigation">
                <a href="staff/claims.php">Staff Claims</a>
                <a href="staff/items.php">Returns &amp; Expiry</a>
                <a href="staff/activity-logs.php">Activity Logs</a>
                <?php if ($user['role_name'] === 'admin'): ?>
                    <a href="admin/dashboard.php">Admin Dashboard</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>


    </div>

</header>

<!-- ================= MAIN CONTENT ================= -->

<main class="app-container app-main">

    <div class="profile-wrapper">

        <a href="listings.php" class="profile-back">

            &larr; Back to listings

        </a>

        <div class="profile-intro">

            <h2>My Profile</h2>

            <p>View your campus account information.</p>

        </div>

        <!-- ================= PROFILE INFORMATION ================= -->

        <section class="app-panel">

            <div class="profile-identity">

                <div class="profile-avatar">

                    <?= escape_profile_html($initials) ?>

                </div>

                <div class="profile-identity-info">

                    <h2>
                        <?= escape_profile_html($user['full_name']) ?>
                    </h2>

                    <p class="profile-role">

                        <?= escape_profile_html($roleLabel) ?>
                        &middot; Dong-Eui University

                    </p>

                    <span class="profile-status">

                        <span class="profile-status-dot"></span>

                        Active account

                    </span>

                </div>

            </div>

            <h3>Personal information</h3>

            <div class="profile-grid">

                <?php foreach ($profileFields as $label => $value): ?>

                    <div class="profile-field">

                        <span class="profile-label">

                            <?= escape_profile_html($label) ?>

                        </span>

                        <span class="profile-value">

                            <?= escape_profile_html($value) ?>

                        </span>

                    </div>

                <?php endforeach; ?>

            </div>

        </section>

        <!-- ================= QUICK ACTIONS ================= -->

        <section class="app-panel profile-panel">

            <h3>Quick actions</h3>

            <div class="profile-actions-grid">

                <!-- Browse items -->

                <a href="listings.php" class="profile-action">

                    <span class="profile-action-icon">

                        <svg viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.8"
                             aria-hidden="true">

                            <circle cx="10.5" cy="10.5" r="6.5"/>

                            <path d="m16 16 5 5"/>

                        </svg>

                    </span>

                    <span class="profile-action-info">

                        <span class="profile-action-title">
                            Browse items
                        </span>

                        <span class="profile-action-description">
                            Find lost and found belongings
                        </span>

                    </span>

                    <span class="profile-action-arrow">
                        &rsaquo;
                    </span>

                </a>

                <!-- My claims -->

                <?php if ($user['role_name'] === 'user'): ?>
<a href="my-claims.php" class="profile-action">

                    <span class="profile-action-icon">

                        <svg viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.8"
                             aria-hidden="true">

                            <rect x="5" y="4" width="14"
                                  height="17" rx="2"/>

                            <path d="M9 4V2h6v2M9 10h6M9 14h6M9 18h4"/>

                        </svg>

                    </span>

                    <span class="profile-action-info">

                        <span class="profile-action-title">
                            My claims
                        </span>

                        <span class="profile-action-description">
                            Track your ownership requests
                        </span>

                    </span>

                    <span class="profile-action-arrow">
                        &rsaquo;
                    </span>

                </a>
<?php endif; ?>

                <!-- Report lost -->

                <?php if ($user['role_name'] === 'user'): ?>
<a href="report-lost.php" class="profile-action">

                    <span class="profile-action-icon">

                        <svg viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.8"
                             aria-hidden="true">

                            <rect x="3" y="5" width="18"
                                  height="15" rx="2"/>

                            <path d="M3 9h18M8 14h8"/>

                        </svg>

                    </span>

                    <span class="profile-action-info">

                        <span class="profile-action-title">
                            Report lost
                        </span>

                        <span class="profile-action-description">
                            Submit a missing item report
                        </span>

                    </span>

                    <span class="profile-action-arrow">
                        &rsaquo;
                    </span>

                </a>
<?php endif; ?>

                <!-- Report found -->

                <a href="report-found.php" class="profile-action">

                    <span class="profile-action-icon">

                        <svg viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.8"
                             aria-hidden="true">

                            <rect x="3" y="5" width="18"
                                  height="15" rx="2"/>

                            <path d="M3 9h18M8 14h8M12 10v8"/>

                        </svg>

                    </span>

                    <span class="profile-action-info">

                        <span class="profile-action-title">
                            Report found
                        </span>

                        <span class="profile-action-description">
                            Help return a discovered item
                        </span>

                    </span>

                    <span class="profile-action-arrow">
                        &rsaquo;
                    </span>

                </a>

            </div>

        </section>

        <!-- ================= ACCOUNT ACTIONS ================= -->

        <section class="app-panel profile-panel">

            <div class="profile-account-actions">

                <div>

                    <h3>Account security</h3>

                    <p>
                        Sign out when using a shared or public computer.
                    </p>

                </div>

                <form method="post" action="logout.php">

                    <?= csrf_field() ?>

                    <button type="submit"
                            class="app-btn app-btn-danger">

                        Log out

                    </button>

                </form>

            </div>

        </section>

    </div>

</main>

<!-- ================= FOOTER ================= -->

<footer class="app-footer">

    &copy; <?= date('Y') ?> Campus Lost &amp; Found
    &middot; Dong-Eui University

</footer>

</body>
</html>