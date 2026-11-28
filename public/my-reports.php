<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/claim-layout.php';

$actor = claim_require_student($pdo);
$stmt = $pdo->prepare(
    "SELECT i.item_id, i.item_name, i.item_type, i.item_status,
            i.date_lost_found, c.category_name, l.location_name
     FROM items i
     JOIN categories c ON c.category_id = i.category_id
     JOIN locations l ON l.location_id = i.location_id
     WHERE i.user_id = ?
     ORDER BY i.created_at DESC, i.item_id DESC"
);
$stmt->execute([(int) $actor['user_id']]);
$reports = $stmt->fetchAll();

claim_header('My reports');
?>
<p><a class="app-btn" href="report-lost.php">Report lost item</a>
<a class="app-btn app-btn-secondary" href="report-found.php">Report found item</a></p>
<?php if (!$reports): ?>
    <section class="claim-card">You have not submitted any reports.</section>
<?php endif; ?>
<?php foreach ($reports as $report): ?>
    <section class="claim-card">
        <h2><?= claim_e($report['item_name']) ?></h2>
        <p><?= claim_e(ucfirst($report['item_type'])) ?> |
           <?= claim_e(ucfirst($report['item_status'])) ?></p>
        <p><?= claim_e($report['category_name']) ?> |
           <?= claim_e($report['location_name']) ?> |
           <?= claim_e($report['date_lost_found']) ?></p>
        <a class="app-btn app-btn-secondary" href="item-detail.php?id=<?= (int) $report['item_id'] ?>">View report</a>
        <?php if ($report['item_status'] === 'active'): ?>
            <a class="app-btn" href="edit-item.php?id=<?= (int) $report['item_id'] ?>">Edit report</a>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
<?php claim_footer(); ?>
