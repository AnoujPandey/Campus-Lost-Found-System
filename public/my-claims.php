<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Claim.php';
require_once __DIR__ . '/../includes/claim-layout.php';


// Require an authenticated user.
$actor = claim_require($pdo);

$userId = (int) $actor['user_id'];


// Create the Claim model.
$claimModel = new Claim($pdo);


// Process claim cancellation.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate the CSRF token.
    claim_post();

    try {

        // Validate the submitted claim ID.
        $claimId = claim_id(
            $_POST['claim_id'] ?? null
        );

        // Cancel the user's pending claim.
        $claimModel->cancel(
            $claimId,
            $userId
        );

        claim_flash(
            'Your claim has been cancelled successfully.'
        );

    } catch (Throwable $e) {

        claim_flash(
            claim_error($e)
        );
    }

    // Prevent duplicate form submissions.
    claim_redirect('my-claims.php');
}


// Retrieve only the logged-in user's claims.
$claims = $claimModel->getByClaimantId($userId);


// Count claims by status.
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


// Display the page header.
claim_header('My Claims');

?>

<style>

    .claim-summary {
        display: grid;
        grid-template-columns:
            repeat(auto-fit, minmax(130px, 1fr));
        gap: 12px;
        margin: 20px 0;
    }

    .summary-card {
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 15px;
        text-align: center;
    }

    .summary-card strong {
        display: block;
        font-size: 26px;
        margin-bottom: 5px;
    }

    .claim-status {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 6px;
        font-weight: bold;
    }

    .status-pending {
        background: #fff3cd;
        color: #856404;
    }

    .status-approved {
        background: #d4edda;
        color: #155724;
    }

    .status-rejected {
        background: #f8d7da;
        color: #721c24;
    }

    .status-cancelled {
        background: #e2e3e5;
        color: #383d41;
    }

    .claim-notice {
        padding: 12px;
        background: #e8f4ff;
        color: #17466e;
        border-radius: 6px;
    }

</style>


<p>

    Welcome, <?= claim_e($actor['full_name']) ?>.

    Track and manage your ownership claims here.

</p>


<!-- Claim summary -->

<section class="claim-summary">

    <div class="summary-card">

        <strong><?= count($claims) ?></strong>

        Total Claims

    </div>

    <div class="summary-card">

        <strong><?= $counts['pending'] ?></strong>

        Pending

    </div>

    <div class="summary-card">

        <strong><?= $counts['approved'] ?></strong>

        Approved

    </div>

    <div class="summary-card">

        <strong><?= $counts['rejected'] ?></strong>

        Rejected

    </div>

    <div class="summary-card">

        <strong><?= $counts['cancelled'] ?></strong>

        Cancelled

    </div>

</section>


<!-- Display message when no claims exist. -->

<?php if (!$claims): ?>

    <section class="claim-card">

        <h2>No Claims Yet</h2>

        <p>
            You have not submitted any ownership claims.
        </p>

        <a href="listings.php?type=found">

            Browse Found Items

        </a>

    </section>

<?php endif; ?>


<!-- Display individual claims. -->

<?php foreach ($claims as $claim): ?>

    <section class="claim-card">

        <h2>

            Claim #<?= (int) $claim['claim_id'] ?>

            —

            <?= claim_e($claim['item_name']) ?>

        </h2>


        <p>

            <strong>Claim Status:</strong>

            <span class="claim-status status-<?= claim_e(
                $claim['claim_status']
            ) ?>">

                <?= claim_e(
                    ucfirst($claim['claim_status'])
                ) ?>

            </span>

        </p>


        <p>

            <strong>Item Status:</strong>

            <?= claim_e(
                ucfirst($claim['item_status'])
            ) ?>

        </p>


        <p>

            <strong>Submitted:</strong>

            <?= claim_e($claim['created_at']) ?>

        </p>


        <?php if (!empty($claim['reviewed_at'])): ?>

            <p>

                <strong>Reviewed:</strong>

                <?= claim_e($claim['reviewed_at']) ?>

            </p>

        <?php endif; ?>


        <p>

            <strong>Your Ownership Proof:</strong>

        </p>

        <p>

            <?= nl2br(
                claim_e($claim['proof_description'])
            ) ?>

        </p>


        <!-- Pending claim -->

        <?php if ($claim['claim_status'] === 'pending'): ?>

            <p class="claim-notice">

                Your claim is waiting for staff review.

            </p>

            <form
                method="post"
                action="my-claims.php"
                onsubmit="return confirm('Cancel this claim?');"
            >

                <?= csrf_field() ?>

                <input
                    type="hidden"
                    name="claim_id"
                    value="<?= (int) $claim['claim_id'] ?>"
                >

                <button type="submit">

                    Cancel Claim

                </button>

            </form>


        <!-- Approved claim -->

        <?php elseif (
            $claim['claim_status'] === 'approved'
        ): ?>

            <?php if (
                $claim['item_status'] === 'returned'
            ): ?>

                <p class="claim-notice">

                    Your item has been successfully returned.

                </p>

            <?php elseif (
                $claim['item_status'] === 'claimed'
            ): ?>

                <p class="claim-notice">

                    Your claim has been approved.
                    Contact campus staff to collect your item.

                </p>

            <?php endif; ?>


        <!-- Rejected claim -->

        <?php elseif (
            $claim['claim_status'] === 'rejected'
        ): ?>

            <p class="claim-notice">

                Your claim was not approved.
                Contact campus staff if you need assistance.

            </p>


        <!-- Cancelled claim -->

        <?php elseif (
            $claim['claim_status'] === 'cancelled'
        ): ?>

            <p class="claim-notice">

                This claim has been cancelled.

            </p>

        <?php endif; ?>


        <?php if ($claim['item_status'] === 'active'): ?>

            <p>

                <a href="item-detail.php?id=<?= (int) $claim['item_id'] ?>">

                    View Item Details

                </a>

            </p>

        <?php endif; ?>

    </section>

<?php endforeach; ?>


<p>

    <a href="listings.php">

        Back to Listings

    </a>

</p>


<?php claim_footer(); ?>