<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/claim-layout.php';

$actor = claim_require($pdo, true, '../login.php');

$counts = [
    'pending_claims' => (int) $pdo->query("SELECT COUNT(*) FROM claims WHERE claim_status = 'pending'")->fetchColumn(),
    'pending_verification' => (int) $pdo->query("SELECT COUNT(*) FROM items WHERE item_type = 'found' AND verification_status = 'pending'")->fetchColumn(),
    'active_found' => (int) $pdo->query("SELECT COUNT(*) FROM items WHERE item_type = 'found' AND item_status = 'active' AND verification_status = 'verified'")->fetchColumn(),
    'handover' => (int) $pdo->query("SELECT COUNT(*) FROM items WHERE item_type = 'found' AND item_status = 'claimed'")->fetchColumn(),
    'overdue' => (int) $pdo->query("SELECT COUNT(*) FROM items WHERE item_type = 'found' AND item_status = 'active' AND verification_status = 'verified' AND created_at <= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn()
];

claim_header('Staff dashboard', '../');
?>
<style>
.staff-home-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin:22px 0}
.staff-home-card{display:block;padding:20px;background:#fff;border:1px solid #e2e8f0;border-radius:10px;text-decoration:none;color:inherit}
.staff-home-card strong{display:block;font-size:30px;margin-top:8px}
.staff-home-card span{color:#64748b;font-size:13px}
.staff-home-links{display:flex;flex-wrap:wrap;gap:10px;margin-top:20px}
</style>
<p class="claim-muted">Welcome, <?= claim_e($actor['full_name']) ?>. Use these tools to review reports and help return found items.</p>
<div class="staff-home-grid">
<a class="staff-home-card" href="claims.php?status=pending"><span>Pending claims</span><strong><?= $counts['pending_claims'] ?></strong></a>
<a class="staff-home-card" href="reports.php?verification=pending"><span>Reports awaiting verification</span><strong><?= $counts['pending_verification'] ?></strong></a>
<a class="staff-home-card" href="reports.php"><span>Active found reports</span><strong><?= $counts['active_found'] ?></strong></a>
<a class="staff-home-card" href="items.php?status=claimed"><span>Awaiting handover</span><strong><?= $counts['handover'] ?></strong></a>
<a class="staff-home-card" href="items.php?status=overdue"><span>Overdue found items</span><strong><?= $counts['overdue'] ?></strong></a>
</div>
<div class="staff-home-links">
<a class="app-btn" href="reports.php?verification=pending">Verify found reports</a>
<a class="app-btn app-btn-secondary" href="intake.php">Physical intake</a>
<a class="app-btn app-btn-secondary" href="claims.php">Manage claims</a>
<a class="app-btn app-btn-secondary" href="items.php">Returns &amp; expiry</a>
<a class="app-btn app-btn-secondary" href="activity-logs.php">Activity logs</a>
</div>
<?php claim_footer(); ?>
