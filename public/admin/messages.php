<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/claim-access.php';

$actor = claim_require($pdo, false, '../login.php');
if ($actor['role_name'] !== 'admin') {
    claim_access_denied('Contact message management is available to administrators only.', $actor, '../');
}

$allowed = ['all', 'new', 'read', 'replied'];
$status = (string) ($_GET['status'] ?? 'all');
if (!in_array($status, $allowed, true)) $status = 'all';
$search = trim((string) ($_GET['q'] ?? ''));
$feedback = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    claim_post();
    try {
        $messageId = claim_id($_POST['message_id'] ?? null);
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'delete') {
            $stmt = $pdo->prepare('DELETE FROM contact_messages WHERE message_id = ?');
            $stmt->execute([$messageId]);
            $feedback = $stmt->rowCount() ? 'Message deleted.' : 'Message not found.';
        } elseif (in_array($action, ['mark_read', 'mark_replied'], true)) {
            $next = $action === 'mark_read' ? 'read' : 'replied';
            $expected = $action === 'mark_read' ? 'new' : 'read';
            $stmt = $pdo->prepare('UPDATE contact_messages SET status = ? WHERE message_id = ? AND status = ?');
            $stmt->execute([$next, $messageId, $expected]);
            $feedback = $stmt->rowCount()
                ? 'Message status updated.'
                : 'Message not found or its status has already changed.';
        } else {
            throw new InvalidArgumentException('Invalid message action.');
        }
    } catch (Throwable $e) {
        $error = claim_error($e);
    }
}

$sql = "SELECT message_id, name, email, subject, message, status, created_at
        FROM contact_messages
        WHERE (:status = 'all' OR status = :status_filter)
          AND (:term = '' OR name LIKE :name_term OR email LIKE :email_term OR subject LIKE :subject_term)
        ORDER BY FIELD(status, 'new', 'read', 'replied'), created_at DESC";
$stmt = $pdo->prepare($sql);
$like = '%' . $search . '%';
$stmt->execute([
    'status' => $status,
    'status_filter' => $status,
    'term' => $search,
    'name_term' => $like,
    'email_term' => $like,
    'subject_term' => $like
]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../../includes/header.php';
?>
<style>
.message-filter{display:flex;gap:9px;flex-wrap:wrap;margin:18px 0}
.message-filter input,.message-filter select{padding:9px;border:1px solid #cbd5e1;border-radius:6px}
.message-list{display:grid;gap:14px}
.message-card{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:18px}
.message-meta{font-size:12px;color:#64748b;margin:6px 0 12px}
.message-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}
.message-alert{padding:12px 15px;margin:14px 0;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;color:#1d4ed8}
.message-alert.error{background:#fef2f2;border-color:#fecaca;color:#b91c1c}
</style>
<h2>Contact Messages</h2>
<p>Review enquiries from students and visitors. Use the email link to reply, then update the message status.</p>
<?php if($feedback): ?><div class="message-alert" role="status"><?= claim_e($feedback) ?></div><?php endif; ?>
<?php if($error): ?><div class="message-alert error" role="alert"><?= claim_e($error) ?></div><?php endif; ?>
<form method="get" class="message-filter">
<input type="search" name="q" value="<?= claim_e($search) ?>" placeholder="Search sender or subject">
<select name="status">
<?php foreach($allowed as $option): ?><option value="<?= claim_e($option) ?>" <?= $status===$option?'selected':'' ?>><?= claim_e(ucfirst($option)) ?></option><?php endforeach; ?>
</select>
<button class="app-btn" type="submit">Filter</button>
<a class="app-btn app-btn-secondary" href="messages.php">Clear</a>
</form>
<div class="message-list">
<?php foreach($messages as $message): ?>
<article class="message-card">
<strong><?= claim_e($message['subject']) ?></strong>
<div class="message-meta"><?= claim_e($message['name']) ?> · <?= claim_e($message['email']) ?> · <?= claim_e($message['created_at']) ?> · <?= claim_e(ucfirst($message['status'])) ?></div>
<p><?= nl2br(claim_e($message['message'])) ?></p>
<div class="message-actions">
<a class="app-btn app-btn-secondary" href="mailto:<?= claim_e($message['email']) ?>?subject=<?= rawurlencode('Re: '.$message['subject']) ?>">Reply by email</a>
<form method="post"><?= csrf_field() ?><input type="hidden" name="message_id" value="<?= (int)$message['message_id'] ?>">
<?php if($message['status']==='new'): ?><button class="app-btn app-btn-secondary" name="action" value="mark_read">Mark read</button>
<?php elseif($message['status']==='read'): ?><button class="app-btn app-btn-secondary" name="action" value="mark_replied">Mark replied</button><?php endif; ?>
<button class="app-btn app-btn-secondary" name="action" value="delete" onclick="return confirm('Delete this message?')">Delete</button></form>
</div>
</article>
<?php endforeach; ?>
<?php if(!$messages): ?><p>No messages match this filter.</p><?php endif; ?>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
