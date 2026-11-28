<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/claim-layout.php';
require_once __DIR__ . '/../../models/Claim.php';

$actor = claim_require($pdo, true, '../login.php');
$error = '';
$studentId = '';
$proof = '';
$itemId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    claim_post();
    try {
        $itemId = claim_id($_POST['item_id'] ?? null);
        if (!is_string($_POST['student_id'] ?? null) || !is_string($_POST['proof'] ?? null)) {
            throw new InvalidArgumentException('Invalid form data.');
        }
        $studentId = trim($_POST['student_id']);
        $proof = trim($_POST['proof']);
        if ($studentId === '' || mb_strlen($studentId) > 30) {
            throw new InvalidArgumentException('Enter a valid student account ID.');
        }
        if (($_POST['identity_checked'] ?? '') !== 'yes') {
            throw new InvalidArgumentException('Confirm that the visitor identity was checked.');
        }

        $stmt = $pdo->prepare(
            "SELECT u.user_id FROM users u JOIN roles r ON r.role_id = u.role_id
             WHERE u.student_id = ? AND u.is_active = 1 AND r.role_name = 'user'"
        );
        $stmt->execute([$studentId]);
        $claimantId = $stmt->fetchColumn();
        if (!$claimantId) {
            throw new DomainException('No active student account found.');
        }
        $claim = new Claim($pdo);
        $claimId = $claim->create($itemId, (int) $claimantId, $proof, (int) $actor['user_id']);
        claim_flash('Walk-in claim #' . $claimId . ' recorded. Review the proof before approval.');
        claim_redirect('claims.php?status=pending');
    } catch (Throwable $e) {
        $error = claim_error($e);
    }
}

$items = $pdo->query(
    "SELECT item_id, item_name FROM items
     WHERE item_type = 'found' AND item_status = 'active'
       AND created_at > NOW() - INTERVAL 30 DAY
     ORDER BY created_at DESC"
)->fetchAll();

claim_header('Record walk-in claim', '../');
?>
<p class="claim-muted">Check campus identity and obtain consent. A walk-in claim follows the same pending approval process as an online claim.</p>
<?php if ($error !== ''): ?>
    <div class="claim-error" role="alert"><?= claim_e($error) ?></div>
<?php endif; ?>
<?php if (!$items): ?>
    <section class="claim-card">No eligible found items are available.</section>
<?php else: ?>
    <form method="post" class="claim-card">
        <?= csrf_field() ?>
        <p><label for="item_id">Found report</label></p>
        <select id="item_id" name="item_id" required>
            <option value="">Choose an item</option>
            <?php foreach ($items as $item): ?>
                <option value="<?= (int) $item['item_id'] ?>" <?= $itemId === (int) $item['item_id'] ? 'selected' : '' ?>>
                    #<?= (int) $item['item_id'] ?> <?= claim_e($item['item_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p><label for="student_id">Student account ID</label></p>
        <input id="student_id" name="student_id" value="<?= claim_e($studentId) ?>" maxlength="30" required>
        <p><label for="proof">Ownership proof</label></p>
        <textarea id="proof" name="proof" rows="5" maxlength="4000" required><?= claim_e($proof) ?></textarea>
        <p><label><input type="checkbox" name="identity_checked" value="yes" required>
            I checked the visitor identity and obtained consent.</label></p>
        <button class="app-btn" type="submit">Record pending claim</button>
    </form>
<?php endif; ?>
<?php claim_footer(); ?>
