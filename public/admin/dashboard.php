<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/claim-access.php';

$actor = claim_require($pdo, false, '../login.php');

if ($actor['role_name'] !== 'admin') {
    claim_access_denied(
        'The administration dashboard is available to administrators only.',
        $actor,
        '../'
    );
}

$feedback = '';

$allowedActions = [
    'mark_read' => ['new', 'read', 'Message marked as read.'],
    'mark_replied' => ['read', 'replied', 'Message marked as replied.']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    claim_post();

    $messageId = claim_id($_POST['message_id'] ?? null);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $statement = $pdo->prepare(
            'DELETE FROM contact_messages WHERE message_id = ?'
        );
        $statement->execute([$messageId]);
        $feedback = $statement->rowCount() === 1
            ? 'Message deleted.'
            : 'Message was not found.';
    } elseif (isset($allowedActions[$action])) {
        [$expectedStatus, $newStatus, $successMessage] = $allowedActions[$action];

        $statement = $pdo->prepare(
            'UPDATE contact_messages
             SET status = ?
             WHERE message_id = ? AND status = ?'
        );
        $statement->execute([$newStatus, $messageId, $expectedStatus]);
        $feedback = $statement->rowCount() === 1
            ? $successMessage
            : 'Message was not found or its status has already changed.';
    } else {
        $feedback = 'Invalid message action.';
    }
}

$totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalItems = (int) $pdo->query('SELECT COUNT(*) FROM items')->fetchColumn();
$totalClaims = (int) $pdo->query('SELECT COUNT(*) FROM claims')->fetchColumn();
$totalMatches = (int) $pdo->query('SELECT COUNT(*) FROM matches')->fetchColumn();
$newMessages = (int) $pdo->query(
    "SELECT COUNT(*) FROM contact_messages WHERE status = 'new'"
)->fetchColumn();

$messages = $pdo->query(
    "SELECT message_id, name, email, subject, message, status, created_at
     FROM contact_messages
     ORDER BY FIELD(status, 'new', 'read', 'replied'), created_at DESC"
)->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../../includes/header.php';
?>

<style>
.admin-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 14px;
    margin: 20px 0 28px;
}
.admin-summary-card {
    padding: 18px;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
}
.admin-summary-card span {
    display: block;
    color: #64748b;
    font-size: 13px;
}
.admin-summary-card strong {
    display: block;
    margin-top: 8px;
    font-size: 27px;
}
.admin-section {
    margin: 26px 0 14px;
}
.admin-table-wrap {
    overflow-x: auto;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
}
.admin-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.admin-table th, .admin-table td {
    padding: 13px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
    vertical-align: top;
}
.admin-table th {
    background: #f8fafc;
    color: #475569;
    white-space: nowrap;
}
.admin-table tr:last-child td { border-bottom: 0; }
.admin-table form { margin: 0; }
.admin-actions { display: flex; flex-wrap: wrap; gap: 6px; }
.admin-feedback {
    padding: 12px 15px;
    margin: 16px 0;
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
}
.admin-muted { color: #64748b; font-size: 12px; }
@media (max-width: 600px) {
    .admin-table th, .admin-table td { padding: 10px; }
}
</style>

<h2>Admin Dashboard</h2>
<p class="admin-muted">A quick overview of the system and incoming contact messages.</p>

<?php if ($feedback !== ''): ?>
    <div class="admin-feedback" role="status"><?= claim_e($feedback) ?></div>
<?php endif; ?>

<div class="admin-summary">
    <div class="admin-summary-card"><span>Registered users</span><strong><?= $totalUsers ?></strong></div>
    <div class="admin-summary-card"><span>Lost &amp; found items</span><strong><?= $totalItems ?></strong></div>
    <div class="admin-summary-card"><span>Claims submitted</span><strong><?= $totalClaims ?></strong></div>
    <div class="admin-summary-card"><span>Item matches</span><strong><?= $totalMatches ?></strong></div>
    <div class="admin-summary-card"><span>New messages</span><strong><?= $newMessages ?></strong></div>
</div>

<p><a class="app-btn app-btn-secondary" href="users.php">Manage Accounts</a>
<a class="app-btn app-btn-secondary" href="../staff/dashboard.php">Open Staff Operations</a>
<a class="app-btn app-btn-secondary" href="messages.php">Open Contact Inbox</a></p>
<h3 class="admin-section" id="contact-messages">Recent Contact Messages</h3>
<div class="admin-table-wrap">
<table class="admin-table">
    <thead>
        <tr>
            <th>Sender</th>
            <th>Message</th>
            <th>Status</th>
            <th>Received</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!$messages): ?>
        <tr><td colspan="5" style="text-align:center;">No contact messages.</td></tr>
    <?php else: ?>
        <?php foreach ($messages as $row): ?>
            <tr>
                <td>
                    <strong><?= claim_e($row['name']) ?></strong><br>
                    <span class="admin-muted"><?= claim_e($row['email']) ?></span>
                </td>
                <td>
                    <strong><?= claim_e($row['subject']) ?></strong>
                    <p style="margin:6px 0 0;"><?= nl2br(claim_e($row['message'])) ?></p>
                </td>
                <td><?= claim_e(ucfirst($row['status'])) ?></td>
                <td><span class="admin-muted"><?= claim_e($row['created_at']) ?></span></td>
                <td>
                    <a href="mailto:<?= claim_e($row['email']) ?>?subject=<?= rawurlencode('Re: ' . $row['subject']) ?>&amp;body=<?= rawurlencode('Hello ' . $row['name'] . "\n\nThank you for contacting Campus Administration.\n\n") ?>">Reply by email</a>
                    <form method="post" class="admin-actions">
                        <?= csrf_field() ?>
                        <input type="hidden" name="message_id" value="<?= (int) $row['message_id'] ?>">
                        <?php if ($row['status'] === 'new'): ?>
                            <button class="app-btn app-btn-secondary" type="submit" name="action" value="mark_read">Mark read</button>
                        <?php elseif ($row['status'] === 'read'): ?>
                            <button class="app-btn app-btn-secondary" type="submit" name="action" value="mark_replied">Mark replied</button>
                        <?php endif; ?>
                        <button class="app-btn app-btn-secondary" type="submit" name="action" value="delete"
                                onclick="return confirm('Delete this contact message?');">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
