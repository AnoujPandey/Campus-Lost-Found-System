<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/claim-layout.php';

$actor = claim_require($pdo, true, '../login.php');
$allowed = ['active', 'claimed', 'returned', 'expired', 'closed'];
$status = (string) ($_GET['status'] ?? 'active');
if (!in_array($status, $allowed, true)) $status = 'active';
$type = (string) ($_GET['type'] ?? 'found');
if (!in_array($type, ['lost', 'found'], true)) $type = 'found';

$stmt = $pdo->prepare(
    "SELECT i.item_id, i.item_name, i.description, i.item_type, i.item_status,
            i.date_lost_found, i.created_at, u.full_name, u.student_id,
            c.category_name, l.location_name
     FROM items i
     JOIN users u ON u.user_id = i.user_id
     JOIN categories c ON c.category_id = i.category_id
     JOIN locations l ON l.location_id = i.location_id
     WHERE i.item_type = ? AND i.item_status = ?
     ORDER BY i.created_at DESC"
);
$stmt->execute([$type, $status]);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

claim_header('Report review', '../');
?>
<style>
.report-filter{display:flex;gap:10px;flex-wrap:wrap;margin:15px 0 22px}
.report-list{display:grid;gap:14px}
.report-row{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:18px}
.report-meta{display:flex;gap:8px 18px;flex-wrap:wrap;color:#64748b;font-size:12px;margin:8px 0}
</style>
<form class="report-filter" method="get">
<label>Report type
<select name="type">
<option value="found" <?= $type === 'found' ? 'selected' : '' ?>>Found</option>
<option value="lost" <?= $type === 'lost' ? 'selected' : '' ?>>Lost</option>
</select></label>
<label>Status
<select name="status">
<?php foreach ($allowed as $option): ?>
<option value="<?= claim_e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= claim_e(ucfirst($option)) ?></option>
<?php endforeach; ?>
</select></label>
<button class="app-btn" type="submit">Filter reports</button>
</form>
<p class="claim-muted"><?= count($reports) ?> <?= claim_e($status) ?> <?= claim_e($type) ?> report(s).</p>
<div class="report-list">
<?php foreach ($reports as $report): ?>
<article class="report-row">
<h3><?= claim_e($report['item_name']) ?> <small>#<?= (int) $report['item_id'] ?></small></h3>
<p><?= nl2br(claim_e($report['description'])) ?></p>
<div class="report-meta">
<span><?= claim_e($report['category_name']) ?></span>
<span><?= claim_e($report['location_name']) ?></span>
<span>Reported by <?= claim_e($report['full_name']) ?> (<?= claim_e($report['student_id']) ?>)</span>
<span>Date: <?= claim_e($report['date_lost_found']) ?></span>
<span>Status: <?= claim_e($report['item_status']) ?></span>
</div>
<a href="../item-detail.php?id=<?= (int) $report['item_id'] ?>">View report details</a>
</article>
<?php endforeach; ?>
<?php if (!$reports): ?><section class="claim-card"><p>No reports match this filter.</p></section><?php endif; ?>
</div>
<?php claim_footer(); ?>
