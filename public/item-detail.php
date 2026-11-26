<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Item.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

$viewer = current_user();
$itemModel = new Item($pdo);

// Validate item ID
$itemId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$itemId || $itemId < 1) {
    http_response_code(400);
    exit('Invalid item ID.');
}

// Retrieve item details
$item = $itemModel->findById($itemId);

if (!$item || $item['item_status'] !== 'active') {
    http_response_code(404);
    exit('Item not found.');
}

// Escape dynamic output
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Check ownership
$isOwner = $viewer &&
    (int) $viewer['user_id'] === (int) $item['user_id'];

$isFound = $item['item_type'] === 'found';

// Check whether the found item is overdue
$isOverdue = false;

if ($isFound) {
    $stmt = $pdo->prepare(
        "SELECT 1 FROM items
         WHERE item_id = ?
         AND created_at <= NOW() - INTERVAL 30 DAY"
    );

    $stmt->execute([$itemId]);

    $isOverdue = (bool) $stmt->fetchColumn();
}

$canClaim = $isFound && !$isOwner && !$isOverdue;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title><?= e($item['item_name']) ?> | Campus Lost &amp; Found</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/forms.css">
    <link rel="stylesheet" href="assets/css/app.css">

    <style>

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
            grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr);
            gap: 28px;
            align-items: start;
        }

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
            display: grid;
            place-items: center;
            color: #64748b;
            font-size: 14px;
        }

        .detail-title {
            margin: 14px 0 6px;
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

        .detail-action-panel {
            margin-top: 20px;
        }

        .detail-action-panel p {
            color: #64748b;
            margin: 8px 0 18px;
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

                        <button type="submit"
                                class="app-btn app-btn-secondary">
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

        <nav class="app-nav" aria-label="Main navigation">

            <a href="listings.php">All Items</a>

            <a href="listings.php?type=lost">
                Lost Items
            </a>

            <a href="listings.php?type=found">
                Found Items
            </a>

            <?php if ($viewer): ?>

                <a href="my-claims.php">My Claims</a>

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

<!-- ================= MAIN CONTENT ================= -->

<main class="app-container app-main">

    <div class="detail-wrapper">

        <a href="listings.php" class="detail-back">
            &larr; Back to listings
        </a>

        <!-- Item details -->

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

                        <h2><?= e($item['item_name']) ?></h2>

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

                        <div class="detail-info-row">

                            <span class="detail-label">
                                Category
                            </span>

                            <span class="detail-value">
                                <?= e($item['category_name']) ?>
                            </span>

                        </div>

                        <div class="detail-info-row">

                            <span class="detail-label">
                                <?= $isFound ? 'Found at' : 'Lost at' ?>
                            </span>

                            <span class="detail-value">
                                <?= e($item['location_name']) ?>
                            </span>

                        </div>

                        <div class="detail-info-row">

                            <span class="detail-label">
                                <?= $isFound ? 'Date found' : 'Date lost' ?>
                            </span>

                            <span class="detail-value">

                                <?= e(date(
                                    'F j, Y',
                                    strtotime($item['date_lost_found'])
                                )) ?>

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

        </section>

        <!-- ================= ITEM ACTIONS ================= -->

        <?php if ($isOwner): ?>

            <section class="app-panel detail-action-panel">

                <h3>Manage your report</h3>

                <p>
                    You are the person who submitted this report.
                    You can edit or close it.
                </p>

                <div class="detail-actions">

                    <a href="edit-item.php?id=<?= $itemId ?>"
                       class="app-btn app-btn-secondary">

                        Edit Report

                    </a>

                    <form method="post"
                          action="close-item.php"
                          onsubmit="return confirm('Close this report?');">

                        <?= csrf_field() ?>

                        <input
                            type="hidden"
                            name="item_id"
                            value="<?= $itemId ?>"
                        >

                        <button type="submit"
                                class="app-btn app-btn-danger">

                            Close Report

                        </button>

                    </form>

                </div>

            </section>

        <?php elseif ($canClaim): ?>

            <section class="app-panel detail-action-panel">

                <h3>Does this item belong to you?</h3>

                <p>
                    Submit an ownership claim with identifying details.
                    Campus staff will review your claim before returning
                    the item.
                </p>

                <?php if ($viewer): ?>

                    <a href="claim-item.php?id=<?= $itemId ?>"
                       class="app-btn">

                        Claim This Item

                    </a>

                <?php else: ?>

                    <a href="login.php" class="app-btn">

                        Log in to Claim

                    </a>

                <?php endif; ?>

            </section>

        <?php elseif ($isFound && $isOverdue): ?>

            <section class="app-panel detail-action-panel">

                <h3>Awaiting staff review</h3>

                <p>
                    This item has remained unclaimed for at least
                    30 days. Contact campus staff for assistance.
                </p>

            </section>

        <?php else: ?>

            <section class="app-panel detail-action-panel">

                <h3>Looking for this item?</h3>

                <p>
                    Browse found items to see whether someone
                    has reported your belongings.
                </p>

                <a href="listings.php?type=found"
                   class="app-btn app-btn-secondary">

                    Browse Found Items

                </a>

            </section>

        <?php endif; ?>

    </div>

</main>

<!-- ================= FOOTER ================= -->

<footer class="app-footer">

    &copy; <?= date('Y') ?> Campus Lost &amp; Found
    &middot; Dong-Eui University

</footer>

</body>

</html>