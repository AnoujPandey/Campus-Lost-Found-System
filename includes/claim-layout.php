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

    $isStaff = false;
    $isStudent = false;

    if ($viewer) {
        try {
            $navActor = claim_actor(
                $pdo,
                (int) $viewer['user_id']
            );

            $isStaff = in_array(
                $navActor['role_name'],
                ['staff', 'admin'],
                true
            );

            $isStudent =
                $navActor['role_name'] === 'user';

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

        <!-- Main navigation -->

        <nav class="app-nav" aria-label="Main navigation">

            <a href="<?= $base ?>listings.php">
                All Items
            </a>

            <a href="<?= $base ?>listings.php?type=lost" class="<?= basename($_SERVER['PHP_SELF']) === 'listings.php' && ($_GET['type'] ?? '') === 'lost' ? 'active' : '' ?>">Lost Items</a>
            <a href="<?= $base ?>listings.php?type=found" class="<?= basename($_SERVER['PHP_SELF']) === 'listings.php' && ($_GET['type'] ?? '') === 'found' ? 'active' : '' ?>">Found Items</a>

            <?php if ($viewer): ?>
                <a href="<?= $base ?>my-claims.php" class="<?= basename($_SERVER['PHP_SELF']) === 'my-claims.php' ? 'active' : '' ?>">My Claims</a>
                <a href="<?= $base ?>report-lost.php" class="<?= basename($_SERVER['PHP_SELF']) === 'report-lost.php' ? 'active' : '' ?>">+ Report Lost</a>
            <?php endif; ?>

            <a href="<?= $base ?>report-found.php"
               class="<?= basename($_SERVER['PHP_SELF']) === 'report-found.php' ? 'active' : '' ?>">
                + Report Found
            </a>

            <a href="<?= $base ?>contact.php">Contact</a>

        </nav>

        <!-- Staff management navigation -->

        <?php if ($isStaff): ?>

            <nav class="claim-staff-nav"
                 aria-label="Staff management navigation">

                <span class="claim-staff-label">
                    Staff Management
                </span>

                <?php if (
                    is_file(__DIR__ . '/../public/staff/claims.php')
                ): ?>

                    <a href="<?= $base ?>staff/claims.php">
                        Staff Claims
                    </a>

                <?php endif; ?>

                <?php if (
                    is_file(__DIR__ . '/../public/staff/items.php')
                ): ?>

                    <a href="<?= $base ?>staff/items.php">
                        Returns &amp; Expiry
                    </a>

                <?php endif; ?>

                <?php if (
                    is_file(__DIR__ . '/../public/staff/activity-logs.php')
                ): ?>

                    <a href="<?= $base ?>staff/activity-logs.php">
                        Activity Logs
                    </a>
                    <a href="<?= $base ?>admin/dashboard.php">Admin Dashboard</a>

                <?php endif; ?>

            </nav>

        <?php endif; ?>

    </div>
</header>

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