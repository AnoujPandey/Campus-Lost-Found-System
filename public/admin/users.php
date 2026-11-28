<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../models/AccountAdmin.php';
require_once __DIR__ . '/../../includes/claim-access.php';

$actor = claim_require($pdo, false, '../login.php');
if ($actor['role_name'] !== 'admin') {
    claim_access_denied('User management is available to administrators only.', $actor, '../');
}

$model = new AccountAdmin($pdo);
$feedback = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    claim_post();
    try {
        $targetId = claim_id($_POST['user_id'] ?? null);
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'change_role') {
            $model->changeRole($targetId, (string) ($_POST['role'] ?? ''));
            $feedback = 'Account role updated.';
        } elseif ($action === 'toggle_status') {
            $model->toggleStatus($targetId);
            $feedback = 'Account status updated.';
        } elseif ($action === 'update_student_id') {
            $model->updateStudentId($targetId, trim((string) ($_POST['student_id'] ?? '')));
            $feedback = 'Student ID updated.';
        } else {
            throw new InvalidArgumentException('Invalid account action.');
        }
    } catch (Throwable $e) {
        if ($e instanceof DomainException || $e instanceof InvalidArgumentException) {
            $error = $e->getMessage();
        } elseif ($e instanceof PDOException && $e->getCode() === '23000') {
            $error = 'That student ID is already assigned to another account.';
        } else {
            error_log((string) $e);
            $error = 'Unable to update this account. Please try again.';
        }
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$roleFilter = (string) ($_GET['role'] ?? 'all');
if (!in_array($roleFilter, ['all', 'user', 'staff', 'admin'], true)) $roleFilter = 'all';
$users = $model->search($search, $roleFilter);

require_once __DIR__ . '/../../includes/header.php';
?>
<style>
.user-admin-intro{color:#64748b;font-size:13px;margin:6px 0 20px}
.user-admin-wrap{overflow-x:auto;background:#fff;border:1px solid #e2e8f0;border-radius:10px}
.user-admin-table{width:100%;border-collapse:collapse;font-size:13px}
.user-admin-table th,.user-admin-table td{padding:12px;border-bottom:1px solid #e2e8f0;text-align:left;vertical-align:middle}
.user-admin-table th{background:#f8fafc;color:#475569;white-space:nowrap}
.user-admin-table form{margin:0}
.user-admin-actions{display:flex;flex-wrap:wrap;align-items:center;gap:7px}
.user-admin-actions select,.user-admin-actions input{min-width:100px;padding:7px;border:1px solid #cbd5e1;border-radius:6px}
.user-admin-status{display:inline-block;padding:4px 8px;border-radius:20px;font-size:11px;font-weight:600}
.user-admin-status.active{color:#166534;background:#dcfce7}.user-admin-status.inactive{color:#991b1b;background:#fee2e2}
.user-admin-note{color:#64748b;font-size:11px}
.user-admin-alert{padding:12px 15px;margin:16px 0;border-radius:8px;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe}
.user-admin-alert.error{background:#fef2f2;color:#b91c1c;border-color:#fecaca}
.user-admin-filter{display:flex;flex-wrap:wrap;gap:9px;margin:18px 0}
.user-admin-filter input,.user-admin-filter select{padding:9px;border:1px solid #cbd5e1;border-radius:6px}
</style>
<h2>User Management</h2>
<p class="user-admin-intro">Search accounts, update student IDs, change student/staff roles, and deactivate or restore accounts. Administrator accounts are protected.</p>
<?php if ($feedback !== ''): ?><div class="user-admin-alert" role="status"><?= claim_e($feedback) ?></div><?php endif; ?>
<?php if ($error !== ''): ?><div class="user-admin-alert error" role="alert"><?= claim_e($error) ?></div><?php endif; ?>
<form method="get" class="user-admin-filter">
<input type="search" name="q" value="<?= claim_e($search) ?>" placeholder="Search name, email or student ID">
<select name="role">
<option value="all" <?= $roleFilter === 'all' ? 'selected' : '' ?>>All roles</option>
<option value="user" <?= $roleFilter === 'user' ? 'selected' : '' ?>>Students</option>
<option value="staff" <?= $roleFilter === 'staff' ? 'selected' : '' ?>>Staff</option>
<option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Administrators</option>
</select>
<button class="app-btn" type="submit">Search</button>
<a class="app-btn app-btn-secondary" href="users.php">Clear</a>
</form>
<div class="user-admin-wrap"><table class="user-admin-table">
<thead><tr><th>Student ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Account actions</th></tr></thead>
<tbody>
<?php foreach ($users as $user): ?>
<tr>
<td><?= claim_e($user['student_id']) ?></td>
<td><strong><?= claim_e($user['full_name']) ?></strong><div class="user-admin-note">Joined <?= claim_e(date('M j, Y', strtotime($user['created_at']))) ?></div></td>
<td><?= claim_e($user['email']) ?></td><td><?= claim_e(ucfirst($user['role_name'] === 'user' ? 'student' : $user['role_name'])) ?></td>
<td><span class="user-admin-status <?= $user['is_active'] ? 'active' : 'inactive' ?>"><?= $user['is_active'] ? 'Active' : 'Inactive' ?></span></td>
<td>
<?php if ($user['role_name'] === 'admin'): ?><span class="user-admin-note">Protected administrator</span>
<?php else: ?>
<form method="post" class="user-admin-actions">
<?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int) $user['user_id'] ?>">
<?php if ($user['role_name'] === 'user'): ?>
<input name="student_id" maxlength="30" value="<?= claim_e($user['student_id']) ?>" aria-label="Student ID for <?= claim_e($user['full_name']) ?>">
<button class="app-btn app-btn-secondary" type="submit" name="action" value="update_student_id">Save ID</button>
<?php endif; ?>
<select name="role" aria-label="Role for <?= claim_e($user['full_name']) ?>">
<option value="user" <?= $user['role_name'] === 'user' ? 'selected' : '' ?>>Student</option>
<option value="staff" <?= $user['role_name'] === 'staff' ? 'selected' : '' ?>>Staff</option>
</select>
<button class="app-btn app-btn-secondary" type="submit" name="action" value="change_role">Save role</button>
<button class="app-btn app-btn-secondary" type="submit" name="action" value="toggle_status" onclick="return confirm('Change this account active status?')"><?= $user['is_active'] ? 'Deactivate' : 'Restore' ?></button>
</form>
<?php endif; ?>
</td></tr>
<?php endforeach; ?>
<?php if (!$users): ?><tr><td colspan="6" style="text-align:center;">No matching accounts.</td></tr><?php endif; ?>
</tbody></table></div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
