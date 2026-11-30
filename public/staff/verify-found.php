<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../models/ItemLifecycle.php';
require_once __DIR__ . '/../../includes/claim-layout.php';

$actor = claim_require($pdo, true, '../login.php');
$lifecycle = new ItemLifecycle($pdo);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    claim_post();
    try {
        $lifecycle->verifyFoundReport(claim_id($_POST['item_id'] ?? null), (int) $actor['user_id']);
        claim_flash('Found report verified and made visible.');
        claim_redirect('verify-found.php');
    } catch (Throwable $e) {
        $error = claim_error($e);
    }
}
$items = claim_sql($pdo,
    "SELECT i.item_id, i.item_name, i.description, i.date_lost_found, i.created_at,
            u.full_name, c.category_name, l.location_name
     FROM items i
     JOIN users u ON u.user_id = i.user_id
     JOIN categories c ON c.category_id = i.category_id
     JOIN locations l ON l.location_id = i.location_id
     WHERE i.item_type = 'found' AND i.item_status = 'pending_verification'
     ORDER BY i.created_at ASC"
)->fetchAll(PDO::FETCH_ASSOC);
claim_header('Verify student found reports', '../');
?>
<p class="claim-notice">Student-submitted found reports are hidden from public listings and cannot be claimed until staff verify them.</p>
<?php if ($error !== ''): ?><div class="claim-error" role="alert"><?= claim_e($error) ?></div><?php endif; ?>
<?php if (!$items): ?><section class="claim-card"><h2>No reports awaiting verification</h2><p>All student-submitted found reports have been reviewed.</p></section><?php endif; ?>
<?php foreach ($items as $item): ?>
<section class="claim-card">
<h2><?= claim_e($item['item_name']) ?> <span class="claim-muted">#<?= (int) $item['item_id'] ?></span></h2>
<p><strong>Reported by:</strong> <?= claim_e($item['full_name']) ?></p>
<p><strong>Category / location:</strong> <?= claim_e($item['category_name']) ?> / <?= claim_e($item['location_name']) ?></p>
<p><strong>Incident date:</strong> <?= claim_e($item['date_lost_found']) ?></p>
<p><?= nl2br(claim_e($item['description'])) ?></p>
<form method="post" onsubmit="return confirm('Verify this report and make it visible to students?');">
<?= csrf_field() ?><input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
<button class="app-btn" type="submit">Verify report</button>
</form>
</section>
<?php endforeach; ?>
<?php claim_footer(); ?>
