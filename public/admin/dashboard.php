<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role = $_SESSION['role'] ?? ($_SESSION['role_name'] ?? '');
if (!isset($_SESSION['user_id']) || !in_array($role, ['admin', 'staff'], true)) {
    header('Location: ../login.php');
    exit;
}

$feedback = '';
$allowedActions = [
    'mark_read' => ['new', 'read', 'Message marked as read.'],
    'mark_replied' => ['read', 'replied', 'Message marked as replied.']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $messageId = filter_input(INPUT_POST, 'message_id', FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $feedback = 'Invalid security token. Refresh the page and try again.';
    } elseif ($action === 'delete' && $messageId) {
        $statement = $pdo->prepare('DELETE FROM contact_messages WHERE message_id = :id');
        $statement->execute(['id' => $messageId]);
        $feedback = $statement->rowCount() === 1
            ? 'Message deleted.'
            : 'Message was not found.';
    } elseif ($messageId && isset($allowedActions[$action])) {
        [$expectedStatus, $newStatus, $successMessage] = $allowedActions[$action];
        $statement = $pdo->prepare(
            'UPDATE contact_messages
             SET status = :new_status
             WHERE message_id = :id AND status = :expected_status'
        );
        $statement->execute([
            'new_status' => $newStatus,
            'id' => $messageId,
            'expected_status' => $expectedStatus
        ]);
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
$newMessages = (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn();

$messages = $pdo->query(
    "SELECT message_id, user_id, name, email, subject, message, status, created_at
     FROM contact_messages
     ORDER BY FIELD(status, 'new', 'read', 'replied'), created_at DESC"
)->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<h2>Administration Dashboard</h2>
<p>Welcome, <strong><?= htmlspecialchars($_SESSION['full_name'] ?? 'Staff', ENT_QUOTES, 'UTF-8') ?></strong>
   (<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>).</p>

<?php if ($feedback !== ''): ?>
    <div class="alert-success"><?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:15px;margin:20px 0;">
    <div style="background:#f8fafc;border:1px solid #cbd5e1;padding:16px;border-radius:6px;">
        <div>Registered Users</div><strong style="font-size:26px;"><?= $totalUsers ?></strong>
    </div>
    <div style="background:#f8fafc;border:1px solid #cbd5e1;padding:16px;border-radius:6px;">
        <div>Lost &amp; Found Items</div><strong style="font-size:26px;"><?= $totalItems ?></strong>
    </div>
    <div style="background:#f8fafc;border:1px solid #cbd5e1;padding:16px;border-radius:6px;">
        <div>Submitted Claims</div><strong style="font-size:26px;"><?= $totalClaims ?></strong>
    </div>
    <div style="background:#fef3c7;border:1px solid #f59e0b;padding:16px;border-radius:6px;">
        <div>New Contact Messages</div><strong style="font-size:26px;"><?= $newMessages ?></strong>
    </div>
</div>

<h3>Contact &amp; Support Messages</h3>
<div style="overflow-x:auto;">
<table>
    <thead>
        <tr><th>ID</th><th>Sender</th><th>Subject &amp; Message</th><th>Status</th><th>Received</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php if ($messages): ?>
        <?php foreach ($messages as $row): ?>
            <tr>
                <td>#<?= (int) $row['message_id'] ?></td>
                <td>
                    <strong><?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?></strong><br>
                    <small><?= htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8') ?></small>
                </td>
                <td>
                    <strong><?= htmlspecialchars($row['subject'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <p style="margin:6px 0 0;"><?= nl2br(htmlspecialchars($row['message'], ENT_QUOTES, 'UTF-8')) ?></p>
                </td>
                <td><strong><?= strtoupper(htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8')) ?></strong></td>
                <td><small><?= htmlspecialchars($row['created_at'], ENT_QUOTES, 'UTF-8') ?></small></td>
                <td>
                    <form method="POST" action="" style="display:flex;flex-direction:column;gap:5px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="message_id" value="<?= (int) $row['message_id'] ?>">
                        <?php if ($row['status'] === 'new'): ?>
                            <button type="submit" name="action" value="mark_read" class="btn-sm">Mark Read</button>
                        <?php endif; ?>
                        <?php if ($row['status'] === 'read'): ?>
                            <button type="submit" name="action" value="mark_replied" class="btn-sm btn-success">Mark Replied</button>
                        <?php endif; ?>
                        <button type="submit" name="action" value="delete" class="btn-sm btn-danger"
                                onclick="return confirm('Delete this message permanently?');">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr><td colspan="6" style="text-align:center;">No contact messages found.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
