<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Claim.php';
require_once __DIR__ . '/../includes/claim-layout.php';

$actor = claim_require_student($pdo);
$userId = (int) $actor['user_id'];
$claimModel = new Claim($pdo);

$error = '';

// Process claim cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    claim_post();

    try {
        $claimId = claim_id($_POST['claim_id'] ?? null);

        $claimModel->cancel($claimId, $userId);

        claim_flash('Your claim has been cancelled successfully.');

        claim_redirect('my-claims.php');

    } catch (Throwable $e) {
        $error = claim_error($e);
    }
}

// Retrieve only the current user's claims
$claims = $claimModel->getByClaimantId($userId);

// Count claims by status
$counts = [
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0,
    'cancelled' => 0
];

foreach ($claims as $claim) {
    $status = $claim['claim_status'];

    if (isset($counts[$status])) {
        $counts[$status]++;
    }
}

// Filter claims
$filter = $_GET['status'] ?? 'all';

if (
    !is_string($filter) ||
    !in_array(
        $filter,
        ['all', 'pending', 'approved', 'rejected', 'cancelled'],
        true
    )
) {
    $filter = 'all';
}

$visibleClaims = $filter === 'all'
    ? $claims
    : array_filter(
        $claims,
        static fn(array $claim): bool =>
            $claim['claim_status'] === $filter
    );

claim_header('My Claims');

?>

<style>
    .claim-summary {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 12px;
        margin: 20px 0;
    }

    .summary-card {
        display: block;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 18px 12px;
        text-align: center;
        text-decoration: none;
        color: #334155;
        font-size: 12px;
    }

    .summary-card strong {
        display: block;
        font-size: 26px;
        margin-bottom: 5px;
    }

    .summary-card:hover,
    .summary-card.selected {
        background: #eff6ff;
        border-color: #2563eb;
        color: #1d4ed8;
    }

    .my-claim-heading {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 12px;
    }

    .my-claim-heading h2 {
        overflow-wrap: anywhere;
    }

    .claim-status {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
    }

    .status-pending {
        background: #fef3c7;
        color: #92400e;
    }

    .status-approved {
        background: #dcfce7;
        color: #166534;
    }

    .status-rejected {
        background: #fee2e2;
        color: #991b1b;
    }

    .status-cancelled {
        background: #f1f5f9;
        color: #475569;
    }

    .my-claim-meta {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
        padding: 16px 0;
        border-bottom: 1px solid #e2e8f0;
    }

    .my-claim-meta span {
        display: block;
        color: #64748b;
        font-size: 12px;
        margin-bottom: 5px;
    }

    .my-claim-meta strong {
        font-size: 13px;
        color: #334155;
    }

    .my-claim-proof {
        margin-top: 18px;
        padding: 16px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
    }

    .my-claim-proof p {
        font-size: 13px;
        color: #475569;
        margin: 8px 0 0;
    }

    .my-claim-empty {
        padding: 35px 20px;
        text-align: center;
    }

    .my-claim-empty p {
        color: #64748b;
        margin: 12px 0 20px;
    }

    .claim-actions form {
        margin: 0;
    }

    @media (max-width: 700px) {
        .claim-summary {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .my-claim-meta {
            grid-template-columns: 1fr;
        }
    }
</style>

<p class="claim-muted">
    Track your ownership claims, review their status
    and follow the item return process.
</p>

<?php if ($error !== ''): ?>
    <div class="claim-error" role="alert">
        <?= claim_e($error) ?>
    </div>
<?php endif; ?>

<!-- Claim statistics and filters -->

<section class="claim-summary" aria-label="Claim filters">
    <a href="my-claims.php"
       class="summary-card <?= $filter === 'all' ? 'selected' : '' ?>">

        <strong><?= count($claims) ?></strong>
        Total Claims
    </a>

    <?php foreach ($counts as $status => $count): ?>
        <a href="my-claims.php?status=<?= rawurlencode($status) ?>"
           class="summary-card <?= $filter === $status ? 'selected' : '' ?>">

            <strong><?= $count ?></strong>
            <?= claim_e(ucfirst($status)) ?>
        </a>
    <?php endforeach; ?>
</section>

<!-- Empty state -->

<?php if (!$visibleClaims): ?>
    <section class="claim-card my-claim-empty">
        <h2>
            <?= $filter === 'all'
                ? 'No claims yet'
                : 'No matching claims' ?>
        </h2>

        <p>
            <?= $filter === 'all'
                ? 'You have not submitted any ownership claims.'
                : 'There are no claims with this status.' ?>
        </p>

        <a href="listings.php?type=found" class="app-btn">
            Browse Found Items
        </a>
    </section>
<?php endif; ?>

<!-- Claim records -->

<?php foreach ($visibleClaims as $claim): ?>

    <?php
    $status = $claim['claim_status'];
    $itemStatus = $claim['item_status'];

    $canViewItem = $itemStatus === 'active' ||
        (
            $status === 'approved' &&
            in_array($itemStatus, ['claimed', 'returned'], true)
        );
    ?>

    <section class="claim-card">

        <div class="my-claim-heading">
            <div>
                <span class="claim-muted">
                    Claim #<?= (int) $claim['claim_id'] ?>
                </span>

                <h2 style="margin-top:6px;">
                    <?= claim_e($claim['item_name']) ?>
                </h2>
            </div>

            <span class="claim-status status-<?= claim_e($status) ?>">
                <?= claim_e(ucfirst($status)) ?>
            </span>
        </div>

        <div class="my-claim-meta">
            <div>
                <span>Item status</span>
                <strong><?= claim_e(ucfirst($itemStatus)) ?></strong>
            </div>

            <div>
                <span>Submitted</span>
                <strong><?= claim_e($claim['created_at']) ?></strong>
            </div>

            <div>
                <span>Reviewed</span>
                <strong>
                    <?= claim_e($claim['reviewed_at'] ?? 'Not reviewed') ?>
                </strong>
            </div>
        </div>

        <div class="my-claim-proof">
            <h3>Your ownership proof</h3>

            <p>
                <?= nl2br(claim_e($claim['proof_description'])) ?>
            </p>
        </div>

        <!-- Pending -->

        <?php if ($status === 'pending'): ?>
            <div class="claim-notice">
                Your claim is waiting for staff review.
            </div>

        <!-- Approved -->

        <?php elseif ($status === 'approved'): ?>

            <?php if ($itemStatus === 'returned'): ?>
                <div class="claim-message" style="margin-top:18px;">
                    Your item has been successfully returned.
                </div>

            <?php elseif ($itemStatus === 'claimed'): ?>
                <div class="claim-notice">
                    Your claim has been approved.
                    Contact campus staff to collect your item.
                </div>

            <?php else: ?>
                <div class="claim-notice">
                    Your ownership claim has been approved.
                    Contact campus staff for further assistance.
                </div>
            <?php endif; ?>

        <!-- Rejected -->

        <?php elseif ($status === 'rejected'): ?>
            <div class="claim-notice">
                Your claim was not approved.
                Contact campus staff if you need assistance.
            </div>

        <!-- Cancelled -->

        <?php elseif ($status === 'cancelled'): ?>
            <div class="claim-notice">
                <?php if ($itemStatus === 'expired'): ?>
                    This claim was cancelled and the item
                    report has expired.

                <?php elseif ($itemStatus === 'closed'): ?>
                    This claim was cancelled and the item
                    report has been closed.

                <?php else: ?>
                    This claim has been cancelled.
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Actions -->

        <div class="claim-actions">

            <?php if ($canViewItem): ?>
                <a href="item-detail.php?id=<?= (int) $claim['item_id'] ?>"
                   class="app-btn app-btn-secondary">

                    View Item Details
                </a>
            <?php endif; ?>

            <?php if ($status === 'pending'): ?>
                <form method="post"
                      action="my-claims.php"
                      onsubmit="return confirm('Cancel this ownership claim?');">

                    <?= csrf_field() ?>

                    <input type="hidden"
                           name="claim_id"
                           value="<?= (int) $claim['claim_id'] ?>">

                    <button type="submit" class="app-btn app-btn-danger">
                        Cancel Claim
                    </button>
                </form>
            <?php endif; ?>

        </div>
    </section>

<?php endforeach; ?>

<a href="listings.php" class="claim-back">
    &larr; Back to Listings
</a>

<?php claim_footer(); ?>