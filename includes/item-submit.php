<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/../models/Item.php';
require_once __DIR__ . '/upload-item-image.php';

$reportActor = claim_require($pdo);
$formError = '';
$itemType = basename($_SERVER['SCRIPT_NAME']) === 'report-found.php' ? 'found' : 'lost';

if (
    $itemType === 'lost' &&
    $reportActor['role_name'] !== 'user'
) {
    claim_student_forbidden(
        'Only students may report lost items.'
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $formError = 'Your session token expired. Refresh the page and try again.';
    } elseif (($_POST['consent'] ?? '') !== 'yes') {
        $formError = 'Please confirm the declaration before submitting.';
    } elseif (!is_string($_POST['item_name'] ?? '') ||
              !is_string($_POST['description'] ?? '') ||
              !is_string($_POST['date_lost_found'] ?? '')) {
        $formError = 'Invalid form data.';
    } else {
        $name = trim($_POST['item_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
        $locationId = filter_var($_POST['location_id'] ?? null, FILTER_VALIDATE_INT);
        $date = trim($_POST['date_lost_found'] ?? '');
        if ($name === '' || mb_strlen($name) > 150 || $description === '' || mb_strlen($description) > 5000) {
            $formError = 'Enter an item name and description within the allowed length.';
        } elseif (!$categoryId || !$locationId) {
            $formError = 'Choose a valid category and location.';
        } elseif (!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $date) ||
            !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4)) ||
            $date > date('Y-m-d')) {
            $formError = 'Choose a valid date that is not in the future.';
        } else {
            $check = $pdo->prepare('SELECT 1 FROM categories WHERE category_id = ?');
            $check->execute([$categoryId]);
            $categoryExists = $check->fetchColumn();
            $check = $pdo->prepare('SELECT 1 FROM locations WHERE location_id = ?');
            $check->execute([$locationId]);
            if (!$categoryExists || !$check->fetchColumn()) {
                $formError = 'The selected category or location is unavailable.';
            } else {
                $imagePath = null;
                try {
                    if (isset($_FILES['image'])) $imagePath = uploadItemImage($_FILES['image']);
                    $newId = (new Item($pdo))->create([
                        'user_id' => (int) current_user()['user_id'],
                        'category_id' => $categoryId,
                        'location_id' => $locationId,
                        'item_name' => $name,
                        'description' => $description,
                        'item_type' => $itemType,
                        'date_lost_found' => $date,
                        'image_path' => $imagePath
                    ]);
                    header('Location: item-detail.php?id=' . $newId);
                    exit;
                } catch (Throwable $e) {
                    if ($imagePath) {
                        $saved = dirname(__DIR__) . '/' . $imagePath;
                        if (is_file($saved)) unlink($saved);
                    }
                    error_log('Item report failed: ' . $e->getMessage());
                    $formError = 'The report could not be saved. Please try again.';
                }
            }
        }
    }
}
require_once __DIR__ . '/item-form-data.php';
