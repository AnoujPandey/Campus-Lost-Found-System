<?php

declare(strict_types=1);

// =========================================
// Campus Lost & Found System
// Item Details
// =========================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Item.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

$viewer = current_user();
$itemModel = new Item($pdo);

// =========================================
// 1. Validate Item ID
// =========================================

$itemId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$itemId || $itemId < 1) {

    http_response_code(400);

    exit('Invalid item ID.');
}

// =========================================
// 2. Retrieve Item
// =========================================

$item = $itemModel->findById($itemId);

if (!$item || $item['item_status'] !== 'active') {

    http_response_code(404);

    exit('Item not found.');
}

// Prevent XSS
function e($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// =========================================
// 3. Check Ownership and Item Type
// =========================================

$isOwner = $viewer &&
    (int) $viewer['user_id'] === (int) $item['user_id'];

$isFound = $item['item_type'] === 'found';

$isStaff = in_array(
    $viewer['role'] ?? '',
    ['staff', 'admin'],
    true
);

// =========================================
// 4. Check 30-Day Expiry
// =========================================

$isOverdue = false;

if ($isFound) {

    $stmt = $pdo->prepare(
        "SELECT 1
         FROM items
         WHERE item_id = ?
           AND created_at <= NOW() - INTERVAL 30 DAY"
    );

    $stmt->execute([$itemId]);

    $isOverdue = (bool) $stmt->fetchColumn();
}

// Determine claim eligibility
$canClaim = $isFound &&
    !$isOwner &&
    !$isOverdue;

// Format reported date
$reportedDate = date(
    'F j, Y',
    strtotime($item['date_lost_found'])
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>
        <?= e($item['item_name']) ?>
        | Campus Lost &amp; Found
    </title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/forms.css">
    <link rel="stylesheet" href="assets/css/app.css">

    <style>

        /* Main layout */

        .detail-wrapper {
            max-width: 1000px;
            margin: 0 auto;
        }

        .detail-back {
            display: inline-block;
            margin-bottom: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .detail-grid {
            display: grid;
            grid-template-columns:
                minmax(0, 0.9fr)
                minmax(0, 1.1fr);
            gap: 28px;
            align-items: start;
        }

        /* Item photograph */

        .detail-image {
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }

        .detail-image img {
            display: block;
            width: 100%;
            height: 300px;
            object-fit: contain;
        }

        .detail-placeholder {
            min-height: 240px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 12px;
            color: #64748b;
            font-size: 13px;
        }

        .detail-placeholder svg {
            width: 42px;
            height: 42px;
            color: #94a3b8;
        }

        /* Item information */

        .detail-title {
            margin: 14px 0 6px;
            overflow-wrap: anywhere;
        }

        .detail-reference {
            color: #64748b;
            font-size: 12px;
            margin-bottom: 20px;
        }

        .detail-info {
            display: grid;
            gap: 15px;
            margin: 20px 0 0;
        }

        .detail-info-row {
            display: grid;
            gap: 3px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
        }

        .detail-label {
            color: #64748b;
            font-size: 12px;
            font-weight: 500;
        }

        .detail-value {
            color: #1e293b;
            font-size: 14px;
            font-weight: 550;
            overflow-wrap: anywhere;
        }

        /* Description */

        .detail-description {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
        }

        .detail-description p {
            color: #475569;
            line-height: 1.8;
            overflow-wrap: anywhere;
        }

        /* Action panels */

        .detail-action-panel {
            margin-top: 20px;
        }

        .detail-action-panel p {
            color: #64748b;
            margin: 8px 0 18px;
            font-size: 13px;
            line-height: 1.7;
        }

        .detail-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }

        .detail-actions form {
            margin: 0;
        }

        /* Matching panel */

        .detail-match-panel {
            display: flex;
            align-items: flex-start;
            gap: 16px;
        }

        .detail-match-icon {
            display: grid;
            place-items: center;
            width: 46px;
            height: 46px;
            flex-shrink: 0;
            border-radius: 10px;
            background: #eff6ff;
            color: #2563eb;
        }

        .detail-match-icon svg {
            width: 24px;
            height: 24px;
        }

        .detail-match-content {
            flex: 1;
            min-width: 0;
        }

        .detail-match-content h3 {
            margin: 0;
        }

        /* Claim panel */

        .detail-claim-panel {
            border-left: 4px solid #2563eb;
        }

        /* Expiry notice */

        .detail-expiry-notice {
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 8px;
            padding: 14px 16px;
            margin-top: 20px;
            color: #92400e;
            font-size: 13px;
            line-height: 1.6;
        }

        /* Responsive layout */

        @media (max-width: 700px) {

            .detail-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .detail-image img {
                height: 240px;
            }

            .detail-placeholder {
                min-height: 160px;
            }

            .detail-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .detail-actions .app-btn {
                width: 100%;
            }

            .detail-match-panel {
                gap: 12px;
            }

            .detail-match-icon {
                width: 38px;
                height: 38px;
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

            <div class="app-brand">

                <div class="app-logo">LF</div>

                <div>

                    <h1>Campus Lost &amp; Found</h1>

                    <p>Dong-Eui University</p>

                </div>

            </div>

            <div class="app-user">

                <?php if ($viewer): ?>

                    <span>
                        <?= e($viewer['full_name']) ?>
                    </span>

                    <a href="profile.php"
                       class="app-btn app-btn-secondary">

                        My Profile

                    </a>

                    <form method="post" action="logout.php">

                        <?= csrf_field() ?>

                        <button
                            type="submit"
                            class="app-btn app-btn-secondary"
                        >

                            Log out

                        </button>

                    </form>

                <?php else: ?>

                    <a href="login.php"
                       class="app-btn app-btn-secondary">

                        Log in

                    </a>

                    <a href="register.php"
                       class="app-btn">

                        Register

                    </a>

                <?php endif; ?>

            </div>

        </div>

        <!-- Navigation -->

        <nav class="app-nav"
             aria-label="Main navigation">

            <a href="listings.php">
                All Items
            </a>

            <a href="listings.php?type=lost">
                Lost Items
            </a>

            <a href="listings.php?type=found">
                Found Items
            </a>

            <?php if ($viewer): ?>

                <a href="my-claims.php">
                    My Claims
                </a>

            <?php endif; ?>

            <?php if (
                $isStaff &&
                is_file(__DIR__ . '/staff/claims.php')
            ): ?>

                <a href="staff/claims.php">
                    Staff Claims
                </a>

            <?php endif; ?>

            <a href="report-lost.php">
                + Report Lost
            </a>

            <a href="report-found.php"
               class="app-nav-primary">

                + Report Found

            </a>

        </nav>

    </div>

</header>

<!-- =========================================
     MAIN CONTENT
     ========================================= -->

<main class="app-container app-main">

    <div class="detail-wrapper">

        <a href="listings.php"
           class="detail-back">

            &larr; Back to listings

        </a>

        <!-- =================================
             ITEM DETAILS
             ================================= -->

        <section class="app-panel">

            <div class="detail-grid">

                <!-- Item photograph -->

                <div class="detail-image">

                    <?php if (!empty($item['image_path'])): ?>

                        <img
                            src="image.php?file=<?= rawurlencode(
                                basename($item['image_path'])
                            ) ?>"
                            alt="<?= e($item['item_name']) ?>"
                        >

                    <?php else: ?>

                        <div class="detail-placeholder">

                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                aria-hidden="true"
                            >

                                <rect
                                    x="3"
                                    y="3"
                                    width="18"
                                    height="18"
                                    rx="3"
                                />

                                <circle
                                    cx="8.5"
                                    cy="8.5"
                                    r="1.5"
                                />

                                <path d="m21 15-5-5L5 21"/>

                            </svg>

                            No photo available

                        </div>

                    <?php endif; ?>

                </div>

                <!-- Item information -->

                <div>

                    <div class="app-badges">

                        <span class="app-badge app-badge-<?=
                            $isFound ? 'found' : 'lost'
                        ?>">

                            <?= e(ucfirst($item['item_type'])) ?>

                        </span>

                        <span class="app-badge">

                            <?= e(ucfirst($item['item_status'])) ?>

                        </span>

                    </div>

                    <div class="detail-title">

                        <h2>
                            <?= e($item['item_name']) ?>
                        </h2>

                    </div>

                    <p class="detail-reference">

                        Item reference #<?= str_pad(
                            (string) $itemId,
                            3,
                            '0',
                            STR_PAD_LEFT
                        ) ?>

                    </p>

                    <div class="detail-info">

                        <!-- Category -->

                        <div class="detail-info-row">

                            <span class="detail-label">

                                Category

                            </span>

                            <span class="detail-value">

                                <?= e($item['category_name']) ?>

                            </span>

                        </div>

                        <!-- Location -->

                        <div class="detail-info-row">

                            <span class="detail-label">

                                <?= $isFound
                                    ? 'Found at'
                                    : 'Lost at' ?>

                            </span>

                            <span class="detail-value">

                                <?= e($item['location_name']) ?>

                            </span>

                        </div>

                        <!-- Reported date -->

                        <div class="detail-info-row">

                            <span class="detail-label">

                                <?= $isFound
                                    ? 'Date found'
                                    : 'Date lost' ?>

                            </span>

                            <span class="detail-value">

                                <?= e($reportedDate) ?>

                            </span>

                        </div>

                    </div>

                </div>

            </div>

            <!-- Description -->

            <div class="detail-description">

                <h3>Description</h3>

                <p>

                    <?php if (!empty($item['description'])): ?>

                        <?= nl2br(e($item['description'])) ?>

                    <?php else: ?>

                        No additional description provided.

                    <?php endif; ?>

                </p>

            </div>

            <?php if ($isFound && $isOverdue): ?>

                <div class="detail-expiry-notice">

                    This item has reached its 30-day
                    unclaimed period and is awaiting
                    staff review.

                </div>

            <?php endif; ?>

        </section>

        <!-- =================================
             ITEM MATCHING SYSTEM
             ================================= -->

        <?php if (!$isOverdue || $isStaff): ?>

            <section class="app-panel detail-action-panel">

                <div class="detail-match-panel">

                    <div class="detail-match-icon">

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >

                            <path d="M3 7h17"/>

                            <path d="m16 3 4 4-4 4"/>

                            <path d="M21 17H4"/>

                            <path d="m8 13-4 4 4 4"/>

                        </svg>

                    </div>

                    <div class="detail-match-content">

                        <h3>Related item reports</h3>

                        <p>

                            Our automatic matching system
                            compares lost and found reports
                            using category, location, item name,
                            description and reported date.

                        </p>

                        <?php if ($viewer): ?>

                            <a
                                href="item-matches.php?id=<?= $itemId ?>"
                                class="app-btn app-btn-secondary"
                            >

                                View Possible Matches

                            </a>

                        <?php else: ?>

                            <a
                                href="login.php"
                                class="app-btn app-btn-secondary"
                            >

                                Log in to View Matches

                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            </section>

        <?php endif; ?>

        <!-- =================================
             OWNER ACTIONS
             ================================= -->

        <?php if ($isOwner): ?>

            <section class="app-panel detail-action-panel">

                <h3>Manage your report</h3>

                <p>

                    You are the person who submitted
                    this report. You can update its
                    information or close the report.

                </p>

                <div class="detail-actions">

                    <!-- Edit report -->

                    <a
                        href="edit-item.php?id=<?= $itemId ?>"
                        class="app-btn app-btn-secondary"
                    >

                        Edit Report

                    </a>

                    <!-- Close report -->

                    <form
                        method="post"
                        action="close-item.php"
                        onsubmit="return confirm('Are you sure you want to close this report?');"
                    >

                        <?= csrf_field() ?>

                        <input
                            type="hidden"
                            name="item_id"
                            value="<?= $itemId ?>"
                        >

                        <button
                            type="submit"
                            class="app-btn app-btn-danger"
                        >

                            Close Report

                        </button>

                    </form>

                </div>

            </section>

        <!-- =================================
             CLAIM FOUND ITEM
             ================================= -->

        <?php elseif ($canClaim): ?>

            <section
                class="app-panel detail-action-panel detail-claim-panel"
            >

                <h3>Does this item belong to you?</h3>

                <p>

                    Submit an ownership claim with
                    identifying details. Campus staff
                    will review your proof before
                    returning the item.

                </p>

                <?php if ($viewer): ?>

                    <a
                        href="claim-item.php?id=<?= $itemId ?>"
                        class="app-btn"
                    >

                        Claim This Item

                    </a>

                <?php else: ?>

                    <a
                        href="login.php"
                        class="app-btn"
                    >

                        Log in to Claim

                    </a>

                <?php endif; ?>

            </section>

        <!-- =================================
             OVERDUE FOUND ITEM
             ================================= -->

        <?php elseif ($isFound && $isOverdue): ?>

            <section class="app-panel detail-action-panel">

                <h3>Awaiting staff review</h3>

                <p>

                    This item has remained unclaimed
                    for at least 30 days. Contact campus
                    staff for further assistance.

                </p>

            </section>

        <!-- =================================
             LOST ITEM ACTIONS
             ================================= -->

        <?php else: ?>

            <section class="app-panel detail-action-panel">

                <h3>Looking for this item?</h3>

                <p>

                    Browse found items to see whether
                    someone has reported your missing
                    belongings.

                </p>

                <a
                    href="listings.php?type=found"
                    class="app-btn app-btn-secondary"
                >

                    Browse Found Items

                </a>

            </section>

        <?php endif; ?>

    </div>

</main>

<!-- =========================================
     APPLICATION FOOTER
     ========================================= -->

<footer class="app-footer">

    &copy; <?= date('Y') ?> Campus Lost &amp; Found

    &middot; Dong-Eui University

</footer>

</body>
</html>