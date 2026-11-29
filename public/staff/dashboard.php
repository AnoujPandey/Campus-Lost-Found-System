<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/claim-layout.php';

$actor = claim_require($pdo, true, '../login.php');
$pending = (int) $pdo->query("SELECT COUNT(*) FROM claims WHERE claim_status = 'pending'")->fetchColumn();
$active = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE item_type = 'found' AND item_status = 'active'")->fetchColumn();
$claimed = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE item_type = 'found' AND item_status = 'claimed'")->fetchColumn();
$overdue = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE item_type = 'found' AND item_status = 'active' AND created_at <= NOW() - INTERVAL 30 DAY")->fetchColumn();

claim_header('Staff dashboard', '../');
?>
<p>Welcome, <?= claim_e($actor['full_name']) ?>.</p>
<section class="claim-card">
    <h2>Pending claims: <?= $pending ?></h2>
    <a class="app-btn" href="claims.php?status=pending">Manage claims</a>
    <a class="app-btn app-btn-secondary" href="walk-in-claims.php">Record walk-in claim</a>
</section>
<section class="claim-card">
    <h2>Active found reports: <?= $active ?></h2>
    <a class="app-btn" href="../report-found.php">Record found item</a>
    <a class="app-btn app-btn-secondary" href="../listings.php?type=found">Browse found reports</a>
</section>
<section class="claim-card">
    <h2>Awaiting handover: <?= $claimed ?></h2>
    <a class="app-btn" href="items.php?status=claimed">Returns</a>
</section>
<section class="claim-card">
    <h2>Overdue reports: <?= $overdue ?></h2>
    <a class="app-btn" href="items.php?status=overdue">Expiry review</a>
    <a class="app-btn app-btn-secondary" href="activity-logs.php">Activity logs</a>
</section>
<?php claim_footer(); ?>
