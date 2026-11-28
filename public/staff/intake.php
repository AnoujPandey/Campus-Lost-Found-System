<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/claim-layout.php';
require_once __DIR__ . '/../../models/ActivityLog.php';

$actor = claim_require($pdo, true, '../login.php');
$error = '';
$success = '';
$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetchAll();
$locations = $pdo->query('SELECT location_id, location_name FROM locations ORDER BY location_name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    claim_post();
    try {
        foreach (['item_name', 'description', 'date_lost_found'] as $field) {
            if (isset($_POST[$field]) && !is_string($_POST[$field])) {
                throw new InvalidArgumentException('Invalid form data.');
            }
        }
        $name = trim((string)($_POST['item_name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $categoryId = claim_id($_POST['category_id'] ?? null);
        $locationId = claim_id($_POST['location_id'] ?? null);
        $date = (string)($_POST['date_lost_found'] ?? '');
        if ($name === '' || mb_strlen($name) > 150 || $description === '' || mb_strlen($description) > 5000) {
            throw new InvalidArgumentException('Enter an item name and a description (maximum 5,000 characters).');
        }
        $dateObj = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $date || $date > date('Y-m-d')) {
            throw new InvalidArgumentException('Choose a valid date that is not in the future.');
        }
        $stmt = $pdo->prepare('SELECT 1 FROM categories WHERE category_id = ?');
        $stmt->execute([$categoryId]);
        if (!$stmt->fetchColumn()) throw new InvalidArgumentException('Choose a valid category.');
        $stmt = $pdo->prepare('SELECT 1 FROM locations WHERE location_id = ?');
        $stmt->execute([$locationId]);
        if (!$stmt->fetchColumn()) throw new InvalidArgumentException('Choose a valid location.');

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO items (user_id, category_id, location_id, item_name, description,
                                    item_type, item_status, date_lost_found, verification_status, verified_by, verified_at)
                 VALUES (?, ?, ?, ?, ?, 'found', 'active', ?, 'verified', ?, NOW())"
            );
            $stmt->execute([(int)$actor['user_id'], $categoryId, $locationId, $name, $description, $date, (int)$actor['user_id']]);
            $itemId = (int) $pdo->lastInsertId();
            (new ActivityLog($pdo))->create([
                'user_id' => (int) $actor['user_id'],
                'item_id' => $itemId,
                'action' => 'Physical found item received and verified by staff',
                'old_status' => null,
                'new_status' => 'verified'
            ]);
            $pdo->commit();
            $success = 'Physical intake record created and marked as staff-verified.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    } catch (Throwable $e) {
        $error = claim_error($e);
    }
}

claim_header('Physical item intake', '../');
?>
<style>
.intake-form{max-width:760px;background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:22px}
.intake-form label{display:block;margin:12px 0 6px;font-weight:600}
.intake-form input,.intake-form select,.intake-form textarea{width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:6px}
.intake-alert{padding:12px 15px;margin:14px 0;border-radius:8px;background:#eff6ff;color:#1d4ed8}
.intake-alert.error{background:#fef2f2;color:#b91c1c}
</style>
<h2>Physical Found-Item Intake</h2>
<p class="claim-muted">Record an item physically handed to the campus lost-and-found desk. This entry is recorded under the staff member receiving it.</p>
<?php if($success): ?><div class="intake-alert" role="status"><?= claim_e($success) ?></div><?php endif; ?>
<?php if($error): ?><div class="intake-alert error" role="alert"><?= claim_e($error) ?></div><?php endif; ?>
<form method="post" class="intake-form">
<?= csrf_field() ?>
<label for="item_name">Item name</label><input id="item_name" name="item_name" maxlength="150" required>
<label for="description">Description / identifying details</label><textarea id="description" name="description" rows="4" maxlength="5000" required></textarea>
<label for="category_id">Category</label><select id="category_id" name="category_id" required><option value="">Select category</option><?php foreach($categories as $c): ?><option value="<?= (int)$c['category_id'] ?>"><?= claim_e($c['category_name']) ?></option><?php endforeach; ?></select>
<label for="location_id">Intake location</label><select id="location_id" name="location_id" required><option value="">Select location</option><?php foreach($locations as $l): ?><option value="<?= (int)$l['location_id'] ?>"><?= claim_e($l['location_name']) ?></option><?php endforeach; ?></select>
<label for="date_lost_found">Date found</label><input id="date_lost_found" type="date" name="date_lost_found" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
<p><button class="app-btn" type="submit">Save intake record</button></p>
</form>
<?php claim_footer(); ?>
