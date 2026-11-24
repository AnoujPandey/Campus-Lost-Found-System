<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/upload-item-image.php';
require_once __DIR__ . '/../models/Item.php';
require_login('login.php');
$user = current_user();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$model = new Item($pdo);
$item = $id ? $model->findById($id) : false;
if (!$item || (int)$item['user_id'] !== (int)$user['user_id'] || $item['item_status'] !== 'active') {
    http_response_code(404);
    exit('Item not found or you do not have permission to edit it.');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session token expired. Refresh and try again.';
    } else {
        $name = trim($_POST['item_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
        $locationId = filter_var($_POST['location_id'] ?? null, FILTER_VALIDATE_INT);
        $date = trim($_POST['date_lost_found'] ?? '');
        $validDate = preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $date) &&
            checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4)) && $date <= date('Y-m-d');
        if ($name === '' || mb_strlen($name) > 150 || $description === '' || mb_strlen($description) > 5000 ||
            !$categoryId || !$locationId || !$validDate) {
            $error = 'Check the name, description, category, location and date.';
        } else {
            $q = $pdo->prepare('SELECT 1 FROM categories WHERE category_id = ?');
            $q->execute([$categoryId]); $catOk = $q->fetchColumn();
            $q = $pdo->prepare('SELECT 1 FROM locations WHERE location_id = ?');
            $q->execute([$locationId]); $locOk = $q->fetchColumn();
            if (!$catOk || !$locOk) {
                $error = 'Choose a valid category and location.';
            } else {
                $imagePath = null;
                try {
                    if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                        $imagePath = uploadItemImage($_FILES['image']);
                    }
                    $saved = $model->updateOwned((int)$id, (int)$user['user_id'], [
                        'category_id'=>$categoryId, 'location_id'=>$locationId, 'item_name'=>$name,
                        'description'=>$description, 'date_lost_found'=>$date, 'image_path'=>$imagePath
                    ]);
                    if (!$saved) {
                        throw new RuntimeException('The report is no longer editable.');
                    }
                    header('Location: item-detail.php?id='.(int)$id); exit;
                } catch (Throwable $e) {
                    if ($imagePath) { $saved = dirname(__DIR__).'/'.$imagePath; if (is_file($saved)) unlink($saved); }
                    error_log('Item update failed: '.$e->getMessage());
                    $error = 'The report could not be updated. Please try again.';
                }
            }
        }
    }
}
$categories=$pdo->query('SELECT category_id,category_name FROM categories ORDER BY category_name')->fetchAll();
$locations=$pdo->query('SELECT location_id,location_name FROM locations ORDER BY location_name')->fetchAll();
function edit_e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit report</title><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/layout.css"><link rel="stylesheet" href="assets/css/forms.css"></head>
<body><main class="form-page"><section class="page-title-section"><h1>Edit your report</h1></section><section class="form-section">
<?php if ($error): ?><p class="form-error" role="alert"><?= edit_e($error) ?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="report-form"><?= csrf_field() ?>
<label for="item_name">Item name</label><input id="item_name" name="item_name" maxlength="150" required value="<?= edit_e($item['item_name']) ?>">
<label for="description">Description</label><textarea id="description" name="description" maxlength="5000" required><?= edit_e($item['description']) ?></textarea>
<label for="category_id">Category</label><select id="category_id" name="category_id" required><?php foreach($categories as $c): ?><option value="<?= (int)$c['category_id'] ?>" <?= (int)$c['category_id']===(int)$item['category_id']?'selected':'' ?>><?= edit_e($c['category_name']) ?></option><?php endforeach; ?></select>
<label for="location_id">Location</label><select id="location_id" name="location_id" required><?php foreach($locations as $l): ?><option value="<?= (int)$l['location_id'] ?>" <?= (int)$l['location_id']===(int)$item['location_id']?'selected':'' ?>><?= edit_e($l['location_name']) ?></option><?php endforeach; ?></select>
<label for="date_lost_found">Date</label><input type="date" id="date_lost_found" name="date_lost_found" max="<?= date('Y-m-d') ?>" required value="<?= edit_e($item['date_lost_found']) ?>">
<label for="image">Replace image (optional)</label><input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG or WEBP; maximum 5MB.</small>
<button type="submit">Save changes</button> <a href="item-detail.php?id=<?= (int)$id ?>">Cancel</a></form>
</section></main></body></html>