<?php

declare(strict_types=1);

// =========================================
// Campus Lost & Found System
// Ownership Claim Submission
// =========================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Claim.php';
require_once __DIR__ . '/../models/Item.php';
require_once __DIR__ . '/../includes/claim-layout.php';

// Require authenticated user
$actor = claim_require_student($pdo);

// Validate item ID
try {

    $itemId = claim_id($_GET['id'] ?? null);

} catch (InvalidArgumentException $e) {

    http_response_code(400);
    exit('Invalid item ID.');
}

// Retrieve item information
$itemModel = new Item($pdo);

$item = $itemModel->findById($itemId);

// Verify item existence
if (!$item) {

    http_response_code(404);
    exit('Item not found.');
}

// Only active found items belonging to
// another user can be claimed
if (
    $item['item_type'] !== 'found' ||
    $item['item_status'] !== 'active' ||
    (int) $item['user_id'] === (int) $actor['user_id']
) {

    http_response_code(403);
    exit('This item cannot be claimed.');
}

// Check 30-day expiry
$overdue = claim_sql(
    $pdo,
    "SELECT 1
     FROM items
     WHERE item_id = ?
       AND created_at <= NOW() - INTERVAL 30 DAY",
    [$itemId]
)->fetchColumn();

if ($overdue) {

    http_response_code(403);
    exit('This item is overdue. Contact campus staff.');
}

// Initialize form variables
$proof = '';
$error = '';

// =========================================
// Process Claim Submission
// =========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    claim_post();

    // Retrieve proof of ownership
    $proof = is_string($_POST['proof'] ?? null)
        ? trim($_POST['proof'])
        : '';

    try {

        $claimModel = new Claim($pdo);

        $claimId = $claimModel->create(
            $itemId,
            (int) $actor['user_id'],
            $proof
        );

        // Success notification
        claim_flash(
            'Claim #' . $claimId .
            ' submitted successfully. Staff will review your proof.'
        );

        // Redirect after successful submission
        claim_redirect('my-claims.php');

    } catch (Throwable $e) {

        $error = claim_error($e);
    }
}

// Format date
$foundDate = date(
    'F j, Y',
    strtotime($item['date_lost_found'])
);

// Display shared header
claim_header('Claim found item');

?>

<style>

    .claim-item-wrapper {
        max-width: 850px;
        margin: 0 auto;
    }

    .claim-item-summary {
        display: grid;
        grid-template-columns: 180px minmax(0, 1fr);
        gap: 24px;
        align-items: center;
    }

    .claim-item-image {
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }

    .claim-item-image img {
        display: block;
        width: 100%;
        height: 180px;
        object-fit: contain;
    }

    .claim-no-image {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 10px;
        min-height: 160px;
        font-size: 12px;
        color: #64748b;
    }

    .claim-no-image svg {
        width: 34px;
        height: 34px;
        color: #94a3b8;
    }

    .claim-item-name {
        margin: 12px 0 5px;
        overflow-wrap: anywhere;
    }

    .claim-item-meta {
        display: grid;
        gap: 10px;
        margin-top: 16px;
    }

    .claim-item-meta p {
        margin: 0;
        font-size: 13px;
        color: #475569;
    }

    .claim-field {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-top: 20px;
    }

    .claim-field label {
        font-size: 13px;
        font-weight: 600;
    }

    .claim-counter {
        text-align: right;
        font-size: 12px;
        color: #64748b;
    }

    .claim-process {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-top: 20px;
    }

    .claim-process-step {
        display: flex;
        align-items: flex-start;
        gap: 10px;
    }

    .claim-step-number {
        width: 28px;
        height: 28px;
        display: grid;
        place-items: center;
        background: #eff6ff;
        color: #2563eb;
        border-radius: 50%;
        font-size: 12px;
        font-weight: 600;
        flex-shrink: 0;
    }

    .claim-process-step strong {
        display: block;
        font-size: 13px;
        margin-bottom: 5px;
    }

    .claim-process-step small {
        display: block;
        color: #64748b;
        font-size: 12px;
        line-height: 1.5;
    }

    @media (max-width: 600px) {

        .claim-item-summary,
        .claim-process {
            grid-template-columns: 1fr;
        }

        .claim-item-image img {
            height: 220px;
        }

    }

</style>

<div class="claim-item-wrapper">

    <a href="item-detail.php?id=<?= $itemId ?>"
       class="claim-back">

        &larr; Back to item details

    </a>

    <p class="claim-muted">

        Submit an ownership request for an item
        that belongs to you.

    </p>

    <!-- ================= ITEM SUMMARY ================= -->

    <section class="claim-card">

        <div class="claim-item-summary">

            <div class="claim-item-image">

                <?php if (!empty($item['image_path'])): ?>

                    <img
                        src="image.php?file=<?= rawurlencode(
                            basename($item['image_path'])
                        ) ?>"
                        alt="<?= claim_e($item['item_name']) ?>"
                    >

                <?php else: ?>

                    <div class="claim-no-image">

                        <svg viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.5"
                             aria-hidden="true">

                            <rect x="3" y="3"
                                  width="18" height="18"
                                  rx="3"/>

                            <circle cx="8.5" cy="8.5" r="1.5"/>

                            <path d="m21 15-5-5L5 21"/>

                        </svg>

                        No photo available

                    </div>

                <?php endif; ?>

            </div>

            <div>

                <div class="app-badges">

                    <span class="app-badge app-badge-found">
                        Found
                    </span>

                    <span class="app-badge">
                        Active
                    </span>

                </div>

                <h2 class="claim-item-name">

                    <?= claim_e($item['item_name']) ?>

                </h2>

                <p class="claim-muted">

                    Item reference #<?= str_pad(
                        (string) $itemId,
                        3,
                        '0',
                        STR_PAD_LEFT
                    ) ?>

                </p>

                <div class="claim-item-meta">

                    <p>
                        <strong>Category:</strong>

                        <?= claim_e($item['category_name']) ?>
                    </p>

                    <p>
                        <strong>Location:</strong>

                        <?= claim_e($item['location_name']) ?>
                    </p>

                    <p>
                        <strong>Date found:</strong>

                        <?= claim_e($foundDate) ?>
                    </p>

                </div>

            </div>

        </div>

    </section>

    <!-- ================= CLAIM FORM ================= -->

    <section class="claim-card">

        <h2>Proof of ownership</h2>

        <p class="claim-muted">

            Provide identifying details that can help campus
            staff verify your ownership.

        </p>

        <div class="claim-notice">

            <strong>What should you include?</strong>

            <p>
                Describe distinctive marks, scratches, stickers,
                accessories or other details not obvious in the
                public report.
            </p>

            <p>
                Never submit passwords, PIN codes, bank details
                or sensitive account information.
            </p>

        </div>

        <?php if ($error !== ''): ?>

            <div class="claim-error" role="alert">

                <?= claim_e($error) ?>

            </div>

        <?php endif; ?>

        <form method="post"
              action="claim-item.php?id=<?= $itemId ?>">

            <?= csrf_field() ?>

            <div class="claim-field">

                <label for="proof">

                    Ownership proof
                    <span class="required">*</span>

                </label>

                <textarea
                    id="proof"
                    name="proof"
                    maxlength="4000"
                    rows="7"
                    placeholder="Describe details that prove this item belongs to you..."
                    aria-describedby="proof-counter"
                    required
                ><?= claim_e($proof) ?></textarea>

                <div class="claim-counter"
                     id="proof-counter">

                    0 / 4000 characters

                </div>

            </div>

            <div class="claim-actions">

                <a href="item-detail.php?id=<?= $itemId ?>"
                   class="app-btn app-btn-secondary">

                    Cancel

                </a>

                <button type="submit" class="app-btn">

                    Submit Claim

                </button>

            </div>

        </form>

    </section>

    <!-- ================= CLAIM PROCESS ================= -->

    <section class="claim-card">

        <h3>What happens next?</h3>

        <div class="claim-process">

            <div class="claim-process-step">

                <span class="claim-step-number">1</span>

                <div>

                    <strong>Submit claim</strong>

                    <small>
                        Provide proof that the item belongs to you.
                    </small>

                </div>

            </div>

            <div class="claim-process-step">

                <span class="claim-step-number">2</span>

                <div>

                    <strong>Staff review</strong>

                    <small>
                        Campus staff review your ownership proof.
                    </small>

                </div>

            </div>

            <div class="claim-process-step">

                <span class="claim-step-number">3</span>

                <div>

                    <strong>Item collection</strong>

                    <small>
                        If approved, arrange collection with staff.
                    </small>

                </div>

            </div>

        </div>

    </section>

</div>

<script>

    const proofInput = document.getElementById('proof');

    const proofCounter = document.getElementById('proof-counter');

    function updateCounter() {

        proofCounter.textContent =
            proofInput.value.length + ' / 4000 characters';

    }

    proofInput.addEventListener('input', updateCounter);

    updateCounter();

</script>

<?php claim_footer(); ?>