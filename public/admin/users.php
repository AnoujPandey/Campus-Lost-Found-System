<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/claim-access.php';

$actor = claim_require($pdo, false, '../login.php');

if ($actor['role_name'] !== 'admin') {
    claim_access_denied(
        'User management is available to administrators only.',
        $actor,
        '../'
    );
}

$feedback = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    claim_post();

    try {
        $targetId = claim_id($_POST['user_id'] ?? null);
        $action = (string) ($_POST['action'] ?? '');

        $targetQuery = $pdo->prepare(
            "SELECT u.user_id, u.full_name, u.is_active, r.role_name
             FROM users u
             JOIN roles r ON r.role_id = u.role_id
             WHERE u.user_id = ?"
        );
        $targetQuery->execute([$targetId]);
        $target = $targetQuery->fetch(PDO::FETCH_ASSOC);

        if (!$target) {
            throw new DomainException('User account not found.');
        }

        // Admin accounts are protected from changes in this screen.
        if ($target['role_name'] === 'admin') {
            throw new DomainException('Administrator accounts cannot be changed here.');
        }

        if ($action === 'change_role') {
            $newRole = (string) ($_POST['role'] ?? '');

            if (!in_array($newRole, ['user', 'staff'], true)) {
                throw new InvalidArgumentException('Choose a valid role.');
            }

            $roleQuery = $pdo->prepare(
                'SELECT role_id FROM roles WHERE role_name = ?'
            );
            $roleQuery->execute([$newRole]);
            $roleId = $roleQuery->fetchColumn();

            if (!$roleId) {
                throw new DomainException('The selected role does not exist.');
            }

            $update = $pdo->prepare(
                'UPDATE users SET role_id = ? WHERE user_id = ?'
            );
            $update->execute([(int) $roleId, $targetId]);
            try {
                $log = $pdo->prepare(
                    'INSERT INTO activity_logs (user_id, item_id, action, old_status, new_status)
                     VALUES (?, NULL, ?, ?, ?)'
                );
                $log->execute([
                    (int) $actor['user_id'],
                    'admin_changed_user_role:' . (int) $targetId,
                    (string) $target['role_name'],
                    $newRole
                ]);
            } catch (Throwable $logError) {
                error_log('Admin role-change audit failed: ' . $logError->getMessage());
            }
            $feedback = 'Role updated for ' . $target['full_name'] . '.';

        } elseif ($action === 'toggle_status') {
            $newActive = (int) !$target['is_active'];

            $update = $pdo->prepare(
                'UPDATE users SET is_active = ? WHERE user_id = ?'
            );
            $update->execute([$newActive, $targetId]);
            try {
                $log = $pdo->prepare(
                    'INSERT INTO activity_logs (user_id, item_id, action, old_status, new_status)
                     VALUES (?, NULL, ?, ?, ?)'
                );
                $log->execute([
                    (int) $actor['user_id'],
                    'admin_toggled_user_status:' . (int) $targetId,
                    $target['is_active'] ? 'active' : 'inactive',
                    $newActive ? 'active' : 'inactive'
                ]);
            } catch (Throwable $logError) {
                error_log('Admin account-status audit failed: ' . $logError->getMessage());
            }
            $feedback = $newActive
                ? 'Account reactivated.'
                : 'Account deactivated.';

        } else {
            throw new InvalidArgumentException('Invalid user action.');
        }
    } catch (Throwable $e) {
        if ($e instanceof DomainException || $e instanceof InvalidArgumentException) {
            $error = $e->getMessage();
        } else {
            error_log((string) $e);
            $error = 'Unable to update this account. Please try again.';
        }
    }
}

$users = $pdo->query(
    "SELECT u.user_id, u.student_id, u.full_name, u.email,
            u.is_active, u.created_at, r.role_name
     FROM users u
     JOIN roles r ON r.role_id = u.role_id
     ORDER BY
        CASE r.role_name WHEN 'admin' THEN 0 WHEN 'staff' THEN 1 ELSE 2 END,
        u.full_name"
)->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../../includes/header.php';
?>

<style>
.user-admin-intro { color: #64748b; font-size: 13px; margin: 6px 0 20px; }
.user-admin-wrap { overflow-x: auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; }
.user-admin-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.user-admin-table th, .user-admin-table td { padding: 13px; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: middle; }
.user-admin-table th { background: #f8fafc; color: #475569; white-space: nowrap; }
.user-admin-table tr:last-child td { border-bottom: 0; }
.user-admin-table form { margin: 0; }
.user-admin-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; }
.user-admin-actions select { min-width: 105px; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; }
.user-admin-status { display: inline-block; padding: 4px 8px; border-radius: 20px; font-size: 11px; font-weight: 600; }
.user-admin-status.active { color: #166534; background: #dcfce7; }
.user-admin-status.inactive { color: #991b1b; background: #fee2e2; }
.user-admin-note { color: #64748b; font-size: 11px; }
.user-admin-alert { padding: 12px 15px; margin: 16px 0; border-radius: 8px; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
.user-admin-alert.error { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
</style>

<h2>User Management</h2>
<p class="user-admin-intro">Change student/staff roles and activate or deactivate accounts. Administrator accounts are protected.</p>

<?php if ($feedback !== ''): ?>
    <div class="user-admin-alert" role="status"><?= claim_e($feedback) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="user-admin-alert error" role="alert"><?= claim_e($error) ?></div>
<?php endif; ?>

<div class="user-admin-wrap">
<table class="user-admin-table">
    <thead>
        <tr>
            <th>Student ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Status</th>
            <th>Account actions</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($users as $user): ?>
        <tr>
            <td><?= claim_e($user['student_id']) ?></td>
            <td>
                <strong><?= claim_e($user['full_name']) ?></strong>
                <div class="user-admin-note">Joined <?= claim_e(date('M j, Y', strtotime($user['created_at']))) ?></div>
            </td>
            <td><?= claim_e($user['email']) ?></td>
            <td><?= claim_e(ucfirst($user['role_name'])) ?></td>
            <td>
                <span class="user-admin-status <?= $user['is_active'] ? 'active' : 'inactive' ?>">
                    <?= $user['is_active'] ? 'Active' : 'Inactive' ?>
                </span>
            </td>
            <td>
                <?php if ($user['role_name'] === 'admin'): ?>
                    <span class="user-admin-note">Protected administrator</span>
                <?php else: ?>
                    <form method="post" class="user-admin-actions">
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= (int) $user['user_id'] ?>">
                        <select name="role" aria-label="Role for <?= claim_e($user['full_name']) ?>">
                            <option value="user" <?= $user['role_name'] === 'user' ? 'selected' : '' ?>>Student</option>
                            <option value="staff" <?= $user['role_name'] === 'staff' ? 'selected' : '' ?>>Staff</option>
                        </select>
                        <button class="app-btn app-btn-secondary" type="submit" name="action" value="change_role">Save role</button>
                        <button class="app-btn app-btn-secondary" type="submit" name="action" value="toggle_status"
                                onclick="return confirm('<?= $user['is_active'] ? 'Deactivate' : 'Reactivate' ?> this account?');">
                            <?= $user['is_active'] ? 'Deactivate' : 'Reactivate' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$users): ?>
        <tr><td colspan="6" style="text-align:center;">No user accounts found.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
