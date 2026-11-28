<?php

declare(strict_types=1);

require_once __DIR__ . '/claim-access.php';

// =========================================
// Shared Claims Header
// =========================================

function claim_header(
    string $title,
    string $prefix = ''
): void {
    $message = claim_take_flash();
    $viewer = current_user();
    $base = claim_e($prefix);

    global $pdo;

    $navRole = '';

    if ($viewer) {
        try {
            $navActor = claim_actor(
                $pdo,
                (int) $viewer['user_id']
            );

            $navRole = (string) $navActor['role_name'];

        } catch (DomainException $e) {
            $viewer = null;
        }
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title><?= claim_e($title) ?> | Campus Lost &amp; Found</title>

    <link rel="stylesheet"
          href="<?= $base ?>assets/css/style.css">

    <link rel="stylesheet"
          href="<?= $base ?>assets/css/layout.css">

    <link rel="stylesheet"
          href="<?= $base ?>assets/css/forms.css">

    <link rel="stylesheet"
          href="<?= $base ?>assets/css/app.css">

    <style>
        .claim-container {
            width: 100%;
            max-width: 1000px;
            margin: 0 auto;
            padding: 24px 20px;
            box-sizing: border-box;
        }

        .claim-page-title {
            margin-bottom: 22px;
        }

        .claim-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
        }

        .claim-card h2 {
            font-size: 19px;
            margin-bottom: 12px;
        }

        .claim-card h3 {
            font-size: 16px;
        }

        .claim-card p {
            overflow-wrap: anywhere;
            line-height: 1.6;
        }

        .claim-card textarea {
            width: 100%;
            min-height: 150px;
            box-sizing: border-box;
            resize: vertical;
        }

        .claim-card form {
            margin: 12px 0 0;
        }

        .claim-message {
            padding: 14px 18px;
            background: #f0fdf4;
            color: #15803d;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            margin-bottom: 20px;
            overflow-wrap: anywhere;
        }

        .claim-error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 18px;
            overflow-wrap: anywhere;
        }

        .claim-notice {
            background: #eff6ff;
            color: #1e40af;
            border-radius: 8px;
            padding: 16px;
            margin: 18px 0;
            font-size: 13px;
        }

        .claim-muted {
            color: #64748b;
            font-size: 13px;
        }

        .claim-back {
            display: inline-block;
            margin-bottom: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .claim-actions {
            display: flex;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
        }

        .claim-card button {
            cursor: pointer;
        }

        /* Staff navigation */

        .claim-staff-nav {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            padding: 12px 0;
            border-top: 1px solid #e2e8f0;
        }

        .claim-staff-label {
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-right: 6px;
        }

        .claim-staff-nav a {
            display: inline-block;
            padding: 8px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            background: #f8fafc;
            color: #334155;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: background 0.2s, color 0.2s;
        }

        .claim-staff-nav a:hover {
            background: #eff6ff;
            color: #2563eb;
            border-color: #bfdbfe;
        }

        /* Responsive layout */

        @media (max-width: 600px) {
            .claim-container {
                padding: 20px 16px;
            }

            .claim-card {
                padding: 18px;
            }

            .claim-actions {
                flex-direction: column;
            }

            .claim-actions .app-btn {
                width: 100%;
            }

            .claim-staff-nav {
                gap: 8px;
            }

            .claim-staff-label {
                width: 100%;
                margin-bottom: 4px;
            }

            .claim-staff-nav a {
                flex: 1;
                text-align: center;
                white-space: nowrap;
            }
        }
    </style>
</head>

<body class="app-page">

<!-- =========================================
     APPLICATION HEADER
     ========================================= -->

<header class="app-header">
    <div class="app-container">

        <div class="app-header-inner">

            <!-- Application branding -->

            <div class="app-brand">
                <div class="app-logo">LF</div>

                <div>
                    <h1>Campus Lost &amp; Found</h1>
                    <p>Dong-Eui University</p>
                </div>
            </div>

            <!-- User account controls -->

            <div class="app-user">

                <?php if ($viewer): ?>

                    <span>
                        <?= claim_e($viewer['full_name']) ?>
                    </span>

                    <a href="<?= $base ?>profile.php"
                       class="app-btn app-btn-secondary">
                        My Profile
                    </a>

                    <form method="post"
                          action="<?= $base ?>logout.php">

                        <?= csrf_field() ?>

                        <button type="submit"
                                class="app-btn app-btn-secondary">
                            Log out
                        </button>
                    </form>

                <?php else: ?>

                    <a href="<?= $base ?>login.php"
                       class="app-btn app-btn-secondary">
                        Log in
                    </a>

                    <a href="<?= $base ?>register.php"
                       class="app-btn">
                        Register
                    </a>

                <?php endif; ?>

            </div>
        </div>

        <!-- One consistent navigation bar, filtered by the current database role. -->
        <?php
            $currentPage = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '');
            $currentType = (string) ($_GET['type'] ?? '');
        ?>
        <nav class="app-nav" aria-label="<?= $navRole === 'admin' ? 'Administration' : ($navRole === 'staff' ? 'Staff' : 'Student') ?> navigation">
            <a href="<?= $base ?>listings.php" class="<?= $currentPage === 'listings.php' && $currentType === '' ? 'active' : '' ?>">All Items</a>
            <a href="<?= $base ?>listings.php?type=lost" class="<?= $currentPage === 'listings.php' && $currentType === 'lost' ? 'active' : '' ?>">Lost Items</a>
            <a href="<?= $base ?>listings.php?type=found" class="<?= $currentPage === 'listings.php' && $currentType === 'found' ? 'active' : '' ?>">Found Items</a>
            <?php if ($navRole === 'admin'): ?>
                <a href="<?= $base ?>admin/dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">Admin Dashboard</a>
                <a href="<?= $base ?>admin/users.php" class="<?= $currentPage === 'users.php' ? 'active' : '' ?>">User Management</a>
                <a href="<?= $base ?>admin/messages.php" class="<?= $currentPage === 'messages.php' ? 'active' : '' ?>">Contact Messages</a>
                <a href="<?= $base ?>staff/dashboard.php">Staff Operations</a>
            <?php elseif ($navRole === 'staff'): ?>
                <a href="<?= $base ?>staff/dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">Staff Dashboard</a>
                <a href="<?= $base ?>staff/intake.php" class="<?= $currentPage === 'intake.php' ? 'active' : '' ?>">Physical Intake</a>
                <a href="<?= $base ?>staff/reports.php" class="<?= $currentPage === 'reports.php' ? 'active' : '' ?>">Report Review</a>
                <a href="<?= $base ?>contact.php" class="<?= $currentPage === 'contact.php' ? 'active' : '' ?>">Contact</a>
                <a href="<?= $base ?>staff/claims.php" class="<?= $currentPage === 'claims.php' ? 'active' : '' ?>">Staff Claims</a>
                <a href="<?= $base ?>staff/items.php" class="<?= $currentPage === 'items.php' ? 'active' : '' ?>">Returns &amp; Expiry</a>
                <a href="<?= $base ?>staff/activity-logs.php" class="<?= $currentPage === 'activity-logs.php' ? 'active' : '' ?>">Activity Logs</a>
            <?php elseif ($navRole === 'user'): ?>
                <a href="<?= $base ?>my-claims.php" class="<?= $currentPage === 'my-claims.php' ? 'active' : '' ?>">My Claims</a>
                <a href="<?= $base ?>report-lost.php" class="<?= $currentPage === 'report-lost.php' ? 'active' : '' ?>">+ Report Lost</a>
                <a href="<?= $base ?>report-found.php" class="<?= $currentPage === 'report-found.php' ? 'active' : '' ?>">+ Report Found</a>
                <a href="<?= $base ?>contact.php" class="<?= $currentPage === 'contact.php' ? 'active' : '' ?>">Contact</a>
            <?php elseif (!$viewer): ?>
                <a href="<?= $base ?>report-found.php" class="<?= $currentPage === 'report-found.php' ? 'active' : '' ?>">+ Report Found</a>
            <?php endif; ?>
        </nav>

        <!-- =========================================
     MAIN CONTENT
     ========================================= -->

<main class="claim-container app-main">

    <div class="claim-page-title">
        <h2><?= claim_e($title) ?></h2>
    </div>

    <!-- Success notification -->

    <?php if ($message !== ''): ?>

        <div class="claim-message" role="status">
            <?= claim_e($message) ?>
        </div>

    <?php endif; ?>

<?php
}

// =========================================
// Shared Claims Footer
// =========================================

function claim_footer(): void
{
?>

</main>

<footer class="app-footer">
    &copy; <?= date('Y') ?> Campus Lost &amp; Found
    &middot; Dong-Eui University
</footer>

</body>
</html>

<?php
}