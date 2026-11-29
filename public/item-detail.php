<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Item.php';
require_once __DIR__ . '/../includes/claim-layout.php';

$viewer = current_user();
$itemModel = new Item($pdo);

// Validate item ID
$itemId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$itemId || $itemId < 1) {
    http_response_code(400);
    exit('Invalid item ID.');
}

// Retrieve item
$item = $itemModel->findById($itemId);

if (!$item) {
    http_response_code(404);
    exit('Item not found.');
}

// Verify account and role using the database
$isStaff = false;

if ($viewer) {
    try {
        $actor = claim_actor($pdo, (int) $viewer['user_id']);

        $isStaff = in_array(
            $actor['role_name'],
            ['staff', 'admin'],
            true
        );
    } catch (DomainException $e) {
        $viewer = null;
    }
}

// Determine ownership and report status
$isActive = $item['item_status'] === 'active';
$isFound = $item['item_type'] === 'found';

$isOwner = $viewer &&
    (int) $viewer['user_id'] === (int) $item['user_id'];

// Check whether the viewer is the approved claimant
$isApprovedClaimant = false;

if (
    $viewer &&
    $isFound &&
    in_array($item['item_status'], ['claimed', 'returned'], true)
) {
    $stmt = $pdo->prepare(
        "SELECT 1 FROM claims
         WHERE item_id = ?
           AND claimant_id = ?
           AND claim_status = 'approved'
         LIMIT 1"
    );

    $stmt->execute([
        $itemId,
        (int) $viewer['user_id']
    ]);

    $isApprovedClaimant = (bool) $stmt->fetchColumn();
}

// Protect inactive reports
if (!$isActive && !$isOwner && !$isStaff && !$isApprovedClaimant) {
    http_response_code(404);
    exit('Item not found.');
}

// Check expiry eligibility
$isOverdue = false;

if ($isFound && $isActive) {
    $stmt = $pdo->prepare(
        "SELECT 1 FROM items
         WHERE item_id = ?
           AND created_at <= NOW() - INTERVAL 30 DAY"
    );

    $stmt->execute([$itemId]);
    $isOverdue = (bool) $stmt->fetchColumn();
}

// Staff review mode
$isReviewMode = false;
$reviewBackUrl = '';

if ($isStaff && isset($_GET['review_claim'])) {
    $reviewClaimId = filter_input(
        INPUT_GET,
        'review_claim',
        FILTER_VALIDATE_INT
    );

    if (!$reviewClaimId || $reviewClaimId < 1) {
        http_response_code(400);
        exit('Invalid claim ID.');
    }

    $stmt = $pdo->prepare(
        "SELECT claim_id, claim_status
         FROM claims
         WHERE claim_id = ? AND item_id = ?"
    );

    $stmt->execute([$reviewClaimId, $itemId]);
    $reviewClaim = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reviewClaim) {
        http_response_code(404);
        exit('Claim not found for this item.');
    }

    $isReviewMode = true;

    $reviewBackUrl = 'staff/claims.php?status=' .
        rawurlencode($reviewClaim['claim_status']) .
        '#claim-' . $reviewClaimId;
}

$canClaim = $isActive &&
    $isFound &&
    !$isOwner &&
    !$isOverdue &&
    !$isReviewMode &&
    (!$viewer || ($actor['role_name'] ?? '') === 'user');

$reportedDate = date(
    'F j, Y',
    strtotime($item['date_lost_found'])
);

claim_header('Item details');

?>

<style>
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
        font-size: 13px;
    }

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
        margin-top: 20px;
    }

    .detail-info-row {
        display: grid;
        gap: 4px;
        padding-bottom: 12px;
        border-bottom: 1px solid #e2e8f0;
    }

    .detail-label {
        color: #64748b;
        font-size: 12px;
    }

    .detail-value {
        color: #1e293b;
        font-size: 14px;
        font-weight: 600;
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

    .detail-action-panel p {
        color: #64748b;
        margin: 8px 0 18px;
        font-size: 13px;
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
        background: #eff6ff;
        color: #2563eb;
        border-radius: 10px;
        font-size: 24px;
    }

    .detail-claim-panel {
        border-left: 4px solid #2563eb;
    }

    .detail-expiry-notice {
        margin-top: 20px;
        padding: 14px 16px;
        border: 1px solid #fde68a;
        border-radius: 8px;
        background: #fffbeb;
        color: #92400e;
        font-size: 13px;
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

<?php if ($isReviewMode): ?>
    <a href="<?= claim_e($reviewBackUrl) ?>" class="claim-back">
        &larr; Back to Claim Review
    </a>
<?php else: ?>
    <a href="listings.php" class="claim-back">
        &larr; Back to listings
    </a>
<?php endif; ?>

<!-- Item information -->

<section class="claim-card">
    <div class="detail-grid">
        <div class="detail-image">
            <?php if (!empty($item['image_path'])): ?>
                <img
                    src="image.php?file=<?= rawurlencode(
                        basename($item['image_path'])
                    ) ?>"
                    alt="<?= claim_e($item['item_name']) ?>"
                >
            <?php else: ?>
                <div class="detail-placeholder">
                    No photo available
                </div>
            <?php endif; ?>
        </div>

        <div>
            <div class="app-badges">
                <span class="app-badge app-badge-<?= $isFound ? 'found' : 'lost' ?>">
                    <?= claim_e(ucfirst($item['item_type'])) ?>
                </span>

                <span class="app-badge">
                    <?= claim_e(ucfirst($item['item_status'])) ?>
                </span>
            </div>

            <h2 class="detail-title">
                <?= claim_e($item['item_name']) ?>
            </h2>

            <p class="detail-reference">
                Item reference #<?= str_pad(
                    (string) $itemId, 3, '0', STR_PAD_LEFT
                ) ?>
            </p>

            <div class="detail-info">
                <div class="detail-info-row">
                    <span class="detail-label">Category</span>
                    <span class="detail-value">
                        <?= claim_e($item['category_name']) ?>
                    </span>
                </div>

                <div class="detail-info-row">
                    <span class="detail-label">
                        <?= $isFound ? 'Found at' : 'Lost at' ?>
                    </span>
                    <span class="detail-value">
                        <?= claim_e($item['location_name']) ?>
                    </span>
                </div>

                <div class="detail-info-row">
                    <span class="detail-label">
                        <?= $isFound ? 'Date found' : 'Date lost' ?>
                    </span>
                    <span class="detail-value">
                        <?= claim_e($reportedDate) ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($item['received_at'])): ?>
        <div class="detail-info" aria-label="Physical custody details">
            <div class="detail-info-row">
                <span class="detail-label">Received by staff</span>
                <span class="detail-value"><?= claim_e($item['received_by_name'] ?? 'Staff account') ?></span>
            </div>
            <div class="detail-info-row">
                <span class="detail-label">Physical receipt date</span>
                <span class="detail-value"><?= claim_e($item['received_at']) ?></span>
            </div>
            <div class="detail-info-row">
                <span class="detail-label">Storage location</span>
                <span class="detail-value"><?= claim_e($item['storage_location']) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <div class="detail-description">
        <h3>Description</h3>

        <p>
            <?= !empty($item['description'])
                ? nl2br(claim_e($item['description']))
                : 'No additional description provided.' ?>
        </p>
    </div>

    <?php if ($isOverdue): ?>
        <div class="detail-expiry-notice">
            This item has reached its 30-day unclaimed period
            and is awaiting staff review.
        </div>
    <?php endif; ?>
</section>

<!-- Item matching -->

<?php if ($isStaff || ($isActive && !$isOverdue)): ?>
    <section class="claim-card detail-action-panel">
        <div class="detail-match-panel">
            <div class="detail-match-icon" aria-hidden="true">
                &#8644;
            </div>

            <div>
                <h3>Related item reports</h3>

                <p>
                    Our automatic matching system compares reports
                    using category, location, name, description
                    and reported date.
                </p>

                <?php if ($viewer): ?>
                    <a href="item-matches.php?id=<?= $itemId ?>"
                       class="app-btn app-btn-secondary">
                        View Possible Matches
                    </a>
                <?php else: ?>
                    <a href="login.php" class="app-btn app-btn-secondary">
                        Log in to View Matches
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Inactive item status -->

<?php if ($isReviewMode): ?>
    <section class="claim-card detail-action-panel detail-claim-panel">
        <h3>Staff Claim Review</h3>

        <p>
            You are inspecting this report for Claim
            #<?= (int) $reviewClaimId ?>.
            Review the item details and photographs before
            making an ownership decision.
        </p>

        <div class="detail-actions">
            <a href="<?= claim_e($reviewBackUrl) ?>"
               class="app-btn">
                Back to Claim Review
            </a>
        </div>
    </section>

<?php elseif (!$isActive): ?>
    <section class="claim-card detail-action-panel">
        <h3>Report status</h3>

        <?php if ($item['item_status'] === 'returned'): ?>
            <div class="claim-message">
                This item has been successfully returned.
            </div>

        <?php elseif ($item['item_status'] === 'claimed'): ?>
            <div class="claim-notice">
                Ownership has been approved. The item is
                awaiting physical handover.
            </div>

        <?php elseif ($item['item_status'] === 'pending_verification'): ?>
            <div class="claim-notice">
                This found report is awaiting staff verification. It is not visible in public listings and cannot be claimed yet.
            </div>

        <?php elseif ($item['item_status'] === 'expired'): ?>
            <p>This report has expired after its unclaimed period.</p>

        <?php elseif ($item['item_status'] === 'closed'): ?>
            <p>This report has been closed.</p>

        <?php elseif ($item['item_status'] === 'donated'): ?>
            <p>This item has been marked as donated.</p>

        <?php else: ?>
            <p>This report is no longer active.</p>
        <?php endif; ?>

        <div class="detail-actions">
            <?php if ($isApprovedClaimant && !$isStaff): ?>
                <a href="my-claims.php" class="app-btn app-btn-secondary">
                    Back to My Claims
                </a>
            <?php endif; ?>

            <?php if ($isStaff): ?>
                <a href="staff/items.php" class="app-btn app-btn-secondary">
                    Manage Returns &amp; Expiry
                </a>
            <?php endif; ?>
        </div>
    </section>

<!-- Owner actions -->

<?php elseif ($isOwner): ?>
    <section class="claim-card detail-action-panel">
        <h3>Manage your report</h3>

        <p>
            You submitted this report. You can update its
            information or close the report.
        </p>

        <div class="detail-actions">
            <a href="edit-item.php?id=<?= $itemId ?>"
               class="app-btn app-btn-secondary">
                Edit Report
            </a>

            <form method="post"
                  action="close-item.php"
                  onsubmit="return confirm('Close this report and cancel any pending claims?');">

                <?= csrf_field() ?>

                <input type="hidden"
                       name="item_id"
                       value="<?= $itemId ?>">

                <button type="submit" class="app-btn app-btn-danger">
                    Close Report
                </button>
            </form>
        </div>
    </section>

<!-- Claim found item -->

<?php elseif ($isStaff): ?>

    <section class="claim-card detail-action-panel">
        <h3>Staff Management</h3>

        <p>
            Review ownership requests and manage
            item recovery.
        </p>

        <div class="detail-actions">

            <a href="staff/claims.php" class="app-btn">
                Manage Claims
            </a>

            <a href="staff/items.php"
               class="app-btn app-btn-secondary">
                Returns &amp; Expiry
            </a>

        </div>
    </section>

<?php elseif ($canClaim): ?>
    <section class="claim-card detail-action-panel detail-claim-panel">
        <h3>Does this item belong to you?</h3>

        <p>
            Submit an ownership claim with identifying details.
            Campus staff will review your proof before
            returning the item.
        </p>

        <?php if ($viewer): ?>
            <a href="claim-item.php?id=<?= $itemId ?>" class="app-btn">
                Claim This Item
            </a>
        <?php else: ?>
            <a href="login.php" class="app-btn">
                Log in to Claim
            </a>
        <?php endif; ?>
    </section>

<!-- Overdue item -->

<?php elseif ($isFound && $isOverdue): ?>
    <section class="claim-card detail-action-panel">
        <h3>Awaiting staff review</h3>

        <p>
            This item has remained unclaimed for at least
            30 days. Contact campus staff for assistance.
        </p>

        <?php if ($isStaff): ?>
            <a href="staff/items.php" class="app-btn">
                Manage Expiry
            </a>
        <?php endif; ?>
    </section>

<!-- Lost item -->

<?php else: ?>
    <section class="claim-card detail-action-panel">
        <h3>Looking for this item?</h3>

        <p>
            Browse found reports to see whether someone
            has reported your missing belongings.
        </p>

        <a href="listings.php?type=found"
           class="app-btn app-btn-secondary">
            Browse Found Items
        </a>
    </section>
<?php endif; ?>

<?php claim_footer(); ?>