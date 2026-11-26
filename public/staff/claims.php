<?php

declare(strict_types=1);

// =========================================
// Campus Lost & Found System
// Staff Claim Management
// =========================================

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../models/Claim.php';
require_once __DIR__ . '/../../models/ActivityLog.php';
require_once __DIR__ . '/../../includes/claim-layout.php';

// Only staff and administrators are allowed
$actor = claim_require($pdo, true, '../login.php');

$claimModel = new Claim($pdo);
$activityLog = new ActivityLog($pdo);

$error = '';

$allowedStatuses = [
    'pending',
    'approved',
    'rejected',
    'cancelled'
];

// Validate selected status filter
$status = $_GET['status'] ?? 'pending';

if (!in_array($status, $allowedStatuses, true)) {
    $status = 'pending';
}

// =========================================
// Process Staff Decision
// =========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    claim_post();

    try {

        $claimId = claim_id($_POST['claim_id'] ?? null);

        $decision = $_POST['decision'] ?? '';

        if (!in_array(
            $decision,
            ['approved', 'rejected'],
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid review decision.'
            );
        }

        $claimModel->review(
            $claimId,
            (int) $actor['user_id'],
            $decision,
            $activityLog
        );

        claim_flash(
            'Claim #' . $claimId .
            ' successfully ' . $decision . '.'
        );

        claim_redirect('claims.php?status=pending');

    } catch (Throwable $e) {

        $error = claim_error($e);
    }
}

// =========================================
// Retrieve Dashboard Statistics
// =========================================

$counts = array_fill_keys($allowedStatuses, 0);

$statistics = claim_sql(
    $pdo,
    "SELECT claim_status, COUNT(*) AS total
     FROM claims
     GROUP BY claim_status"
)->fetchAll();

foreach ($statistics as $row) {

    if (isset($counts[$row['claim_status']])) {

        $counts[$row['claim_status']] =
            (int) $row['total'];
    }
}

// Retrieve claims for selected status
$claims = $claimModel->getByStatus($status);

// Display shared application header
claim_header('Claim management', '../');

?>

<style>

    .staff-intro {
        color: #64748b;
        margin-bottom: 24px;
        font-size: 14px;
    }

    /* Dashboard statistics */

    .staff-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 24px;
    }

    .staff-stat {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 18px;
    }

    .staff-stat-label {
        color: #64748b;
        font-size: 12px;
        font-weight: 500;
    }

    .staff-stat-value {
        display: block;
        font-size: 30px;
        font-weight: 700;
        margin-top: 8px;
    }

    .staff-pending {
        color: #b45309;
    }

    .staff-approved {
        color: #15803d;
    }

    .staff-rejected {
        color: #b91c1c;
    }

    .staff-cancelled {
        color: #64748b;
    }

    /* Status filters */

    .staff-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 20px;
    }

    .staff-tab {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 7px;
        padding: 9px 14px;
        font-size: 13px;
        font-weight: 500;
        color: #475569;
        text-decoration: none;
    }

    .staff-tab:hover {
        border-color: #93c5fd;
        text-decoration: none;
    }

    .staff-tab.active {
        background: #2563eb;
        color: #fff;
        border-color: #2563eb;
    }

    /* Claim cards */

    .staff-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 16px;
    }

    .staff-reference {
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
    }

    .staff-badge {
        display: inline-block;
        font-size: 11px;
        font-weight: 600;
        border-radius: 20px;
        padding: 5px 10px;
    }

    .staff-badge-pending {
        background: #fef3c7;
        color: #92400e;
    }

    .staff-badge-approved {
        background: #dcfce7;
        color: #15803d;
    }

    .staff-badge-rejected {
        background: #fee2e2;
        color: #b91c1c;
    }

    .staff-badge-cancelled {
        background: #f1f5f9;
        color: #64748b;
    }

    .staff-item-title {
        margin-bottom: 6px;
        overflow-wrap: anywhere;
    }

    .staff-meta {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
        margin: 22px 0;
    }

    .staff-meta-field {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .staff-meta-label {
        color: #64748b;
        font-size: 12px;
    }

    .staff-meta-value {
        color: #1e293b;
        font-size: 14px;
        font-weight: 500;
        overflow-wrap: anywhere;
    }

    .staff-proof {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 18px;
    }

    .staff-proof h3 {
        margin-bottom: 10px;
    }

    .staff-proof p {
        font-size: 14px;
        line-height: 1.7;
        margin: 0;
    }

    /* Review actions */

    .staff-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 10px;
        padding-top: 18px;
        margin-top: 20px;
        border-top: 1px solid #e2e8f0;
    }

    .staff-actions form {
        margin: 0;
    }

    .staff-empty {
        padding: 45px 20px;
        text-align: center;
    }

    .staff-empty p {
        color: #64748b;
        font-size: 13px;
    }

    @media (max-width: 600px) {

        .staff-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .staff-meta {
            grid-template-columns: 1fr;
        }

        .staff-actions {
            flex-direction: column;
            align-items: stretch;
        }

        .staff-actions .app-btn {
            width: 100%;
        }
    }

</style>

<p class="staff-intro">
    Review ownership requests and help return belongings
    to their rightful owners.
</p>

<!-- ================= DASHBOARD STATISTICS ================= -->

<section class="staff-stats">

    <?php foreach ($counts as $key => $count): ?>

        <div class="staff-stat">

            <span class="staff-stat-label">
                <?= claim_e(ucfirst($key)) ?> claims
            </span>

            <span class="staff-stat-value staff-<?= claim_e($key) ?>">
                <?= $count ?>
            </span>

        </div>

    <?php endforeach; ?>

</section>

<!-- ================= STATUS FILTERS ================= -->

<nav class="staff-tabs" aria-label="Filter claims">

    <?php foreach ($allowedStatuses as $filter): ?>

        <a
            href="claims.php?status=<?= rawurlencode($filter) ?>"
            class="staff-tab <?= $status === $filter ? 'active' : '' ?>"
            <?= $status === $filter ? 'aria-current="page"' : '' ?>
        >

            <?= claim_e(ucfirst($filter)) ?>

            (<?= $counts[$filter] ?>)

        </a>

    <?php endforeach; ?>

</nav>

<!-- ================= ERROR MESSAGE ================= -->

<?php if ($error !== ''): ?>

    <div class="claim-error" role="alert">

        <?= claim_e($error) ?>

    </div>

<?php endif; ?>

<!-- ================= EMPTY STATE ================= -->

<?php if (empty($claims)): ?>

    <section class="claim-card staff-empty">

        <h2>No <?= claim_e($status) ?> claims</h2>

        <p>
            There are currently no claims in this category.
        </p>

    </section>

<?php endif; ?>

<!-- ================= CLAIM LIST ================= -->

<?php foreach ($claims as $claim): ?>

    <section class="claim-card">

        <div class="staff-card-header">

            <span class="staff-reference">

                Claim #<?= str_pad(
                    (string) $claim['claim_id'],
                    3,
                    '0',
                    STR_PAD_LEFT
                ) ?>

            </span>

            <span class="staff-badge staff-badge-<?=
                claim_e($claim['claim_status'])
            ?>">

                <?= claim_e(ucfirst($claim['claim_status'])) ?>

            </span>

        </div>

        <h2 class="staff-item-title">

            <?= claim_e($claim['item_name']) ?>

        </h2>

        <p class="claim-muted">

            Item #<?= (int) $claim['item_id'] ?>

            &middot;

            <?= claim_e(ucfirst($claim['item_status'])) ?>

        </p>

        <!-- Claimant details -->

        <div class="staff-meta">

            <div class="staff-meta-field">

                <span class="staff-meta-label">Claimant</span>

                <span class="staff-meta-value">
                    <?= claim_e($claim['full_name']) ?>
                </span>

            </div>

            <div class="staff-meta-field">

                <span class="staff-meta-label">Student ID</span>

                <span class="staff-meta-value">
                    <?= claim_e($claim['student_id']) ?>
                </span>

            </div>

            <div class="staff-meta-field">

                <span class="staff-meta-label">Submitted on</span>

                <span class="staff-meta-value">
                    <?= claim_e($claim['created_at']) ?>
                </span>

            </div>

            <div class="staff-meta-field">

                <span class="staff-meta-label">Reviewed on</span>

                <span class="staff-meta-value">
                    <?= claim_e(
                        $claim['reviewed_at'] ?? 'Not reviewed'
                    ) ?>
                </span>

            </div>

        </div>

        <!-- Ownership proof -->

        <div class="staff-proof">

            <h3>Ownership proof</h3>

            <p>
                <?= nl2br(
                    claim_e($claim['proof_description'])
                ) ?>
            </p>

        </div>

        <!-- Review actions -->

        <div class="staff-actions">

            <?php if ($claim['item_status'] === 'active'): ?>

                <a
                    href="../item-detail.php?id=<?= (int) $claim['item_id'] ?>"
                    class="app-btn app-btn-secondary"
                >

                    View Item

                </a>

            <?php endif; ?>

            <?php if (
                $claim['claim_status'] === 'pending' &&
                (int) $claim['claimant_id'] !== (int) $actor['user_id']
            ): ?>

                <!-- Reject claim -->

                <form
                    method="post"
                    action="claims.php?status=pending"
                    onsubmit="return confirm('Reject this ownership claim?');"
                >

                    <?= csrf_field() ?>

                    <input
                        type="hidden"
                        name="claim_id"
                        value="<?= (int) $claim['claim_id'] ?>"
                    >

                    <input
                        type="hidden"
                        name="decision"
                        value="rejected"
                    >

                    <button
                        type="submit"
                        class="app-btn app-btn-danger"
                    >

                        Reject Claim

                    </button>

                </form>

                <!-- Approve claim -->

                <?php if ($claim['item_status'] === 'active'): ?>

                    <form
                        method="post"
                        action="claims.php?status=pending"
                        onsubmit="return confirm('Approve this claim? Other pending claims for this item will be rejected.');"
                    >

                        <?= csrf_field() ?>

                        <input
                            type="hidden"
                            name="claim_id"
                            value="<?= (int) $claim['claim_id'] ?>"
                        >

                        <input
                            type="hidden"
                            name="decision"
                            value="approved"
                        >

                        <button
                            type="submit"
                            class="app-btn"
                        >

                            Approve Claim

                        </button>

                    </form>

                <?php endif; ?>

            <?php elseif ($claim['claim_status'] === 'pending'): ?>

                <p class="claim-muted">
                    You cannot review your own claim.
                </p>

            <?php endif; ?>

        </div>

    </section>

<?php endforeach; ?>

<?php claim_footer(); ?>