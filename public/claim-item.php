<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Claim.php';
require_once __DIR__ . '/../models/Item.php';
require_once __DIR__ . '/../includes/claim-layout.php';


// Require an authenticated user.
$actor = claim_require($pdo);


// Validate the item ID.
try {
    $itemId = claim_id($_GET['id'] ?? null);

} catch (InvalidArgumentException $e) {

    http_response_code(400);

    exit('Invalid item ID.');
}


// Retrieve the item from the database.
$itemModel = new Item($pdo);

$item = $itemModel->findById($itemId);


// Verify that the item exists.
if (!$item) {

    http_response_code(404);

    exit('Item not found.');
}


// Only active found items can be claimed.
if (
    $item['item_type'] !== 'found' ||
    $item['item_status'] !== 'active' ||
    (int) $item['user_id'] === (int) $actor['user_id']
) {

    http_response_code(403);

    exit('This item cannot be claimed.');
}


// Check the 30-day expiry period.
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


// Initialize form variables.
$proof = '';
$error = '';


// Process the submitted claim.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify the CSRF token.
    claim_post();

    // Retrieve ownership proof.
    $proof = is_string($_POST['proof'] ?? null)
        ? trim($_POST['proof'])
        : '';

    try {

        $claimModel = new Claim($pdo);

        // Create a new ownership claim.
        $claimId = $claimModel->create(
            $itemId,
            (int) $actor['user_id'],
            $proof
        );

        // Store the success message.
        claim_flash(
            'Claim #' . $claimId .
            ' submitted successfully. Staff will review your proof.'
        );

        // Redirect to My Claims.
        claim_redirect('my-claims.php');

    } catch (Throwable $e) {

        $error = claim_error($e);
    }
}


// Display the page header.
claim_header('Claim Found Item');

?>

<section class="claim-card">

    <h2>
        <?= claim_e($item['item_name']) ?>
    </h2>

    <p>
        <strong>Category:</strong>

        <?= claim_e($item['category_name']) ?>
    </p>

    <p>
        <strong>Location:</strong>

        <?= claim_e($item['location_name']) ?>
    </p>

    <p>
        <strong>Date Found:</strong>

        <?= claim_e($item['date_lost_found']) ?>
    </p>

    <p>
        <strong>Status:</strong>

        <?= claim_e(ucfirst($item['item_status'])) ?>
    </p>

</section>


<section class="claim-card">

    <h2>Proof of Ownership</h2>

    <p>
        Describe identifying details that prove
        you are the owner of this item.
    </p>

    <p>
        For example, describe a distinctive mark,
        accessory, or other identifying feature.
        Do not provide passwords or sensitive account information.
    </p>


    <!-- Display validation errors. -->

    <?php if ($error !== ''): ?>

        <p role="alert" style="color: red;">

            <?= claim_e($error) ?>

        </p>

    <?php endif; ?>


    <!-- Ownership claim form. -->

    <form
        method="post"
        action="claim-item.php?id=<?= $itemId ?>"
    >

        <?= csrf_field() ?>

        <label for="proof">

            Describe your ownership proof:

        </label>

        <textarea
            id="proof"
            name="proof"
            maxlength="4000"
            placeholder="Enter identifying details..."
            required
        ><?= claim_e($proof) ?></textarea>

        <button type="submit">

            Submit Claim

        </button>

    </form>

</section>


<p>

    <a href="item-detail.php?id=<?= $itemId ?>">

        Back to Item Details

    </a>

</p>


<?php claim_footer(); ?>