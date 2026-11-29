<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../models/Item.php';
require_once __DIR__ . '/../../models/ItemLifecycle.php';
require_once __DIR__ . '/../../includes/claim-layout.php';

$actor = claim_require($pdo, true, '../login.php');
$lifecycle = new ItemLifecycle($pdo);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    claim_post();
    try {
        $storage = trim((string) ($_POST['storage_location'] ?? ''));
        if ($storage === '' || mb_strlen($storage) > 150) throw new InvalidArgumentException('Enter a storage location of up to 150 characters.');
        if (($_POST['mode'] ?? '') === 'existing') {
            $itemId = claim_id($_POST['item_id'] ?? null);
            $lifecycle->recordPhysicalReceipt($itemId, (int) $actor['user_id'], $storage);
            claim_flash('Physical receipt recorded against the existing report. No duplicate was created.');
        } elseif (($_POST['mode'] ?? '') === 'walkin') {
            $name = trim((string) ($_POST['item_name'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $date = trim((string) ($_POST['date_lost_found'] ?? ''));
            $category = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
            $location = filter_var($_POST['location_id'] ?? null, FILTER_VALIDATE_INT);
            if ($name === '' || mb_strlen($name) > 150 || $description === '' || mb_strlen($description) > 5000) throw new InvalidArgumentException('Enter a valid item name and description.');
            if ($category === false || $location === false || $category < 1 || $location < 1) throw new InvalidArgumentException('Choose a valid category and campus location.');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4)) || $date > date('Y-m-d')) throw new InvalidArgumentException('Choose a valid incident date.');
            $itemId = (new Item($pdo))->create([
                'user_id' => (int) $actor['user_id'], 'category_id' => $category, 'location_id' => $location,
                'item_name' => $name, 'description' => $description, 'item_type' => 'found',
                'date_lost_found' => $date, 'image_path' => null
            ]);
            $lifecycle->recordPhysicalReceipt($itemId, (int) $actor['user_id'], $storage);
            claim_flash('Walk-in found item recorded with physical receipt details.');
        } else {
            throw new InvalidArgumentException('Choose a valid receipt workflow.');
        }
        claim_redirect('receive-found.php');
    } catch (Throwable $e) { $error = claim_error($e); }
}
$existing = claim_sql($pdo, "SELECT item_id, item_name, created_at FROM items WHERE item_type='found' AND item_status IN ('active', 'pending_verification') AND received_at IS NULL ORDER BY created_at ASC")->fetchAll(PDO::FETCH_ASSOC);
$categories = claim_sql($pdo, "SELECT category_id, category_name FROM categories ORDER BY category_name")->fetchAll(PDO::FETCH_ASSOC);
$locations = claim_sql($pdo, "SELECT location_id, location_name FROM locations ORDER BY location_name")->fetchAll(PDO::FETCH_ASSOC);
claim_header('Receive a physical found item', '../');
?>
<p class="claim-notice">If a student has already reported the item online, select that existing report below. The application records custody on the same item instead of creating a duplicate.</p>
<?php if ($error !== ''): ?><div class="claim-error" role="alert"><?= claim_e($error) ?></div><?php endif; ?>
<section class="claim-card">
<h2>Receive an existing online report</h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="mode" value="existing">
<label for="existing_item">Found report</label>
<select id="existing_item" name="item_id" required><option value="">Select an unreceived active report</option>
<?php foreach ($existing as $row): ?><option value="<?= (int) $row['item_id'] ?>">#<?= (int) $row['item_id'] ?> — <?= claim_e($row['item_name']) ?> (<?= claim_e($row['created_at']) ?>)</option><?php endforeach; ?>
</select>
<label for="existing_storage">Storage location</label>
<input id="existing_storage" name="storage_location" maxlength="150" required placeholder="e.g. Student Affairs Office, Cabinet A">
<button class="app-btn" type="submit">Record receipt</button></form></section>
<section class="claim-card">
<h2>Record a walk-in found item</h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="mode" value="walkin">
<label for="item_name">Item name</label><input id="item_name" name="item_name" maxlength="150" required>
<label for="description">Description</label><textarea id="description" name="description" maxlength="5000" required></textarea>
<label for="date_lost_found">Date found</label><input id="date_lost_found" type="date" name="date_lost_found" max="<?= date('Y-m-d') ?>" required>
<label for="category_id">Category</label><select id="category_id" name="category_id" required><option value="">Select category</option>
<?php foreach ($categories as $row): ?><option value="<?= (int) $row['category_id'] ?>"><?= claim_e($row['category_name']) ?></option><?php endforeach; ?></select>
<label for="location_id">Location found</label><select id="location_id" name="location_id" required><option value="">Select campus location</option>
<?php foreach ($locations as $row): ?><option value="<?= (int) $row['location_id'] ?>"><?= claim_e($row['location_name']) ?></option><?php endforeach; ?></select>
<label for="walkin_storage">Storage location</label><input id="walkin_storage" name="storage_location" maxlength="150" required placeholder="e.g. Student Affairs Office, Cabinet A">
<button class="app-btn" type="submit">Save walk-in receipt</button></form></section>
<?php claim_footer(); ?>
