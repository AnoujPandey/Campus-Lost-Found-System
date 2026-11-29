<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/claim-layout.php';

$actor = claim_require_student($pdo);
$userId = (int) $actor['user_id'];

// Current claim decisions and confirmed matches, not a separate message store.
$stmt = $pdo->prepare(
    "SELECT c.claim_id, c.claim_status, c.reviewed_at, i.item_name
     FROM claims c JOIN items i ON i.item_id = c.item_id
     WHERE c.claimant_id = ?
     ORDER BY c.claim_id DESC"
);
$stmt->execute([$userId]);
$claims = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT m.match_id, lost.item_id AS lost_id, lost.item_name AS lost_name,
            found.item_name AS found_name, found.item_status AS found_status,
            found.created_at <= NOW() - INTERVAL 30 DAY AS overdue
     FROM matches m
     JOIN items lost ON lost.item_id = m.lost_item_id
     JOIN items found ON found.item_id = m.found_item_id
     WHERE lost.user_id = ?
     ORDER BY m.match_id DESC"
);
$stmt->execute([$userId]);
$matches = $stmt->fetchAll();

claim_header('Notifications');
?>
<p class="claim-muted">Current claim and staff-confirmed match updates. A match is not proof of ownership.</p>
<?php if (!$claims && !$matches): ?>
    <section class="claim-card">No recovery updates yet.</section>
<?php endif; ?>
<?php foreach ($matches as $match): ?>
    <section class="claim-card">
        <h2>Confirmed match for <?= claim_e($match['lost_name']) ?></h2>
        <p>Found report: <?= claim_e($match['found_name']) ?>.
           Status: <?= claim_e($match['found_status']) ?>.</p>
        <?php if ($match['found_status'] === 'active' && !(int) $match['overdue']): ?>
            <p>Review your lost report and submit ownership proof if this is your item.</p>
        <?php else: ?>
            <p>Contact staff for the current recovery status.</p>
        <?php endif; ?>
        <a href="item-detail.php?id=<?= (int) $match['lost_id'] ?>">View my report</a>
    </section>
<?php endforeach; ?>
<?php foreach ($claims as $claim): ?>
    <section class="claim-card">
        <h2>Claim #<?= (int) $claim['claim_id'] ?>: <?= claim_e($claim['item_name']) ?></h2>
        <p>Status: <?= claim_e(ucfirst($claim['claim_status'])) ?></p>
        <a href="my-claims.php">View my claims</a>
    </section>
<?php endforeach; ?>
<?php claim_footer(); ?>
