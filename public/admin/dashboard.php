<?php
session_start();

// Two levels up (../../) because this file is inside /public/admin/
require_once __DIR__ . '/../../includes/db.php';

if (file_exists(__DIR__ . '/../../includes/auth.php')) {
    require_once __DIR__ . '/../../includes/auth.php';
}
if (file_exists(__DIR__ . '/../../includes/csrf.php')) {
    require_once __DIR__ . '/../../includes/csrf.php';
}

// 1. Session & Role Gate: Block anyone who is not logged in as 'admin' or 'staff'
$role = $_SESSION['role_name'] ?? ($_SESSION['role'] ?? '');
if (!isset($_SESSION['user_id']) || !in_array($role, ['admin', 'staff'], true)) {
    header("Location: ../login.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$feedback = '';

// 2. Handle Admin Actions via POST (safer than GET links because bots/links can't accidentally delete data)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $feedback = "<div class='alert-error'>Invalid security token.</div>";
    } else {
        $msg_id = (int) ($_POST['message_id'] ?? 0); // Cast to integer for safety
        $action = $_POST['action'] ?? '';

        if ($action === 'mark_read' && $msg_id > 0) {
            $stmt = $conn->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ?");
            $stmt->bind_param("i", $msg_id);
            $stmt->execute();
            $stmt->close();
            $feedback = "<div class='alert-success'>Message #$msg_id marked as read.</div>";
        } elseif ($action === 'mark_resolved' && $msg_id > 0) {
            $stmt = $conn->prepare("UPDATE contact_messages SET status = 'resolved' WHERE id = ?");
            $stmt->bind_param("i", $msg_id);
            $stmt->execute();
            $stmt->close();
            $feedback = "<div class='alert-success'>Message #$msg_id marked as resolved.</div>";
        } elseif ($action === 'delete' && $msg_id > 0) {
            $stmt = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
            $stmt->bind_param("i", $msg_id);
            $stmt->execute();
            $stmt->close();
            $feedback = "<div class='alert-success'>Message #$msg_id deleted.</div>";
        }
    }
}

// 3. Helper function to safely count rows from each teammate's table
// Uses '@' so if a teammate hasn't created their table yet, it returns 0 instead of crashing
function getTableCount($conn, $sql) {
    $res = @$conn->query($sql);
    if ($res && $row = $res->fetch_row()) {
        return (int) $row[0];
    }
    return 0;
}

$total_users  = getTableCount($conn, "SELECT COUNT(*) FROM users");
$total_items  = getTableCount($conn, "SELECT COUNT(*) FROM items");
$total_claims = getTableCount($conn, "SELECT COUNT(*) FROM claims");
$unread_msgs  = getTableCount($conn, "SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'");

// 4. ORDER BY FIELD(...) puts 'unread' messages at the top, followed by 'read', then 'resolved'
$messages = $conn->query(
    "SELECT * FROM contact_messages ORDER BY FIELD(status, 'unread', 'read', 'resolved'), created_at DESC"
);

require_once __DIR__ . '/../../includes/header.php';
?>

<h2>Administration Dashboard</h2>
<p>Welcome, <strong><?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin') ?></strong> (<?= htmlspecialchars($role) ?>).</p>

<?= $feedback ?>

<!-- Overview Cards pulling counts across all 4 team members' modules -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0;">
    <div style="background: #f8fafc; border: 1px solid #cbd5e1; padding: 16px; border-radius: 6px;">
        <div style="font-size: 13px; color: #64748b;">Registered Users</div>
        <div style="font-size: 26px; font-weight: bold; margin-top: 4px;"><?= $total_users ?></div>
    </div>
    <div style="background: #f8fafc; border: 1px solid #cbd5e1; padding: 16px; border-radius: 6px;">
        <div style="font-size: 13px; color: #64748b;">Lost &amp; Found Items</div>
        <div style="font-size: 26px; font-weight: bold; margin-top: 4px;"><?= $total_items ?></div>
    </div>
    <div style="background: #f8fafc; border: 1px solid #cbd5e1; padding: 16px; border-radius: 6px;">
        <div style="font-size: 13px; color: #64748b;">Submitted Claims</div>
        <div style="font-size: 26px; font-weight: bold; margin-top: 4px;"><?= $total_claims ?></div>
    </div>
    <div style="background: #fef3c7; border: 1px solid #f59e0b; padding: 16px; border-radius: 6px;">
        <div style="font-size: 13px; color: #92400e;">Unread Messages</div>
        <div style="font-size: 26px; font-weight: bold; margin-top: 4px; color: #b45309;"><?= $unread_msgs ?></div>
    </div>
</div>

<h3>Contact &amp; Support Messages</h3>
<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Sender</th>
            <th>Subject &amp; Message</th>
            <th>Status</th>
            <th>Received</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($messages && $messages->num_rows > 0): ?>
            <?php while ($row = $messages->fetch_assoc()): ?>
                <tr>
                    <td>#<?= $row['id'] ?></td>
                    <td>
                        <strong><?= htmlspecialchars($row['sender_name']) ?></strong><br>
                        <small><?= htmlspecialchars($row['sender_email']) ?></small>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($row['subject']) ?></strong><br>
                        <!-- nl2br() preserves line breaks the user typed in the textarea -->
                        <p style="margin: 6px 0 0;"><?= nl2br(htmlspecialchars($row['message'])) ?></p>
                    </td>
                    <td><strong><?= strtoupper($row['status']) ?></strong></td>
                    <td><small><?= htmlspecialchars($row['created_at']) ?></small></td>
                    <td>
                        <!-- Each action submits a POST form with CSRF protection -->
                        <form method="POST" action="" style="display: flex; flex-direction: column; gap: 5px;">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="message_id" value="<?= $row['id'] ?>">

                            <?php if ($row['status'] === 'unread'): ?>
                                <button type="submit" name="action" value="mark_read" class="btn-sm">Mark Read</button>
                            <?php endif; ?>

                            <?php if ($row['status'] !== 'resolved'): ?>
                                <button type="submit" name="action" value="mark_resolved" class="btn-sm btn-success">Resolve</button>
                            <?php endif; ?>

                            <button type="submit" name="action" value="delete" class="btn-sm btn-danger" onclick="return confirm('Delete this message permanently?');">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="6" style="text-align: center;">No contact messages found.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
