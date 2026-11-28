<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/claim-layout.php';
require_once __DIR__ . '/../../models/ActivityLog.php';

$actor = claim_require($pdo, true, '../login.php');
$allowed = ['pending', 'verified', 'rejected'];
$verification = (string) ($_GET['verification'] ?? 'pending');
if (!in_array($verification, $allowed, true)) $verification = 'pending';
$feedback = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    claim_post();
    try {
        $itemId = claim_id($_POST['item_id'] ?? null);
        $actionValue = $_POST['action'] ?? '';
        if (!is_string($actionValue)) {
            throw new InvalidArgumentException('Invalid report review action.');
        }
        $action = $actionValue;
        if (!in_array($action, ['verify', 'reject'], true)) {
            throw new InvalidArgumentException('Invalid report review action.');
        }
        $next = $action === 'verify' ? 'verified' : 'rejected';
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "UPDATE items
                 SET verification_status = ?, verified_by = ?, verified_at = NOW()
                 WHERE item_id = ? AND item_type = 'found' AND verification_status = 'pending'"
            );
            $stmt->execute([$next, (int) $actor['user_id'], $itemId]);

            if ($stmt->rowCount() === 1) {
                (new ActivityLog($pdo))->create([
                    'user_id' => (int) $actor['user_id'],
                    'item_id' => $itemId,
                    'action' => 'Found report ' . $next . ' by staff',
                    'old_status' => 'pending',
                    'new_status' => $next
                ]);
            }
            $pdo->commit();
            $feedback = $stmt->rowCount() === 1
                ? 'Found report ' . $next . '.'
                : 'Report not found or it has already been reviewed.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    } catch (Throwable $e) {
        $error = claim_error($e);
    }
}

$stmt = $pdo->prepare(
    "SELECT i.item_id, i.item_name, i.description, i.item_status,
            i.verification_status, i.date_lost_found, i.created_at,
            i.verified_at, u.full_name, u.student_id,
            c.category_name, l.location_name
     FROM items i
     JOIN users u ON u.user_id = i.user_id
     JOIN categories c ON c.category_id = i.category_id
     JOIN locations l ON l.location_id = i.location_id
     WHERE i.item_type = 'found' AND i.verification_status = ?
     ORDER BY i.created_at DESC"
);
$stmt->execute([$verification]);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

claim_header('Found report verification', '../');
?>
<style>
.verify-filter{display:flex;gap:10px;flex-wrap:wrap;margin:16px 0}
.verify-list{display:grid;gap:14px}
.verify-card{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:18px}
.verify-meta{display:flex;gap:8px 18px;flex-wrap:wrap;color:#64748b;font-size:12px;margin:9px 0}
.verify-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}
.verify-alert{padding:12px 15px;margin:14px 0;border-radius:8px;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe}
.verify-alert.error{background:#fef2f2;color:#b91c1c;border-color:#fecaca}
</style>
<h2>Found Report Verification</h2>
<p class="claim-muted">Review found-item reports submitted by students. Approve accurate reports or reject reports that need correction.</p>
<?php if($feedback): ?><div class="verify-alert" role="status"><?= claim_e($feedback) ?></div><?php endif; ?>
<?php if($error): ?><div class="verify-alert error" role="alert"><?= claim_e($error) ?></div><?php endif; ?>
<form method="get" class="verify-filter">
<label>Verification status
<select name="verification">
<?php foreach($allowed as $option): ?><option value="<?= claim_e($option) ?>" <?= $verification===$option?'selected':'' ?>><?= claim_e(ucfirst($option)) ?></option><?php endforeach; ?>
</select></label>
<button class="app-btn" type="submit">Filter</button>
</form>
<p class="claim-muted"><?= count($reports) ?> <?= claim_e($verification) ?> found report(s).</p>
<div class="verify-list">
<?php foreach($reports as $report): ?>
<article class="verify-card">
<h3><?= claim_e($report['item_name']) ?> <small>#<?= (int)$report['item_id'] ?></small></h3>
<p><?= nl2br(claim_e($report['description'])) ?></p>
<div class="verify-meta">
<span><?= claim_e($report['category_name']) ?></span>
<span><?= claim_e($report['location_name']) ?></span>
<span>Submitted by <?= claim_e($report['full_name']) ?> (<?= claim_e($report['student_id']) ?>)</span>
<span>Found date: <?= claim_e($report['date_lost_found']) ?></span>
<span>Report status: <?= claim_e($report['item_status']) ?></span>
</div>
<a href="../item-detail.php?id=<?= (int)$report['item_id'] ?>">View report</a>
<?php if($verification==='pending'): ?>
<form method="post" class="verify-actions"><?= csrf_field() ?><input type="hidden" name="item_id" value="<?= (int)$report['item_id'] ?>">
<button class="app-btn" name="action" value="verify">Verify report</button>
<button class="app-btn app-btn-secondary" name="action" value="reject" onclick="return confirm('Reject this found report?')">Reject report</button>
</form>
<?php elseif($report['verified_at']): ?><p class="claim-muted">Reviewed: <?= claim_e($report['verified_at']) ?></p><?php endif; ?>
</article>
<?php endforeach; ?>
<?php if(!$reports): ?><section class="claim-card"><p>No reports match this verification status.</p></section><?php endif; ?>
</div>
<?php claim_footer(); ?>
