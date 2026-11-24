<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Item.php';

$itemModel = new Item($pdo);

$itemId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$itemId || $itemId < 1) {
    http_response_code(400);
    exit('Invalid item ID.');
}

$item = $itemModel->findById($itemId);

if (!$item || $item['item_status'] !== 'active') {
    http_response_code(404);
    exit('Item not found.');
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($item['item_name']) ?> - Campus Lost & Found</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/layout.css">
</head>
<body>
<main>
    <h1><?= e($item['item_name']) ?></h1>

    <?php if (!empty($item['image_path'])): ?>
        <img
            src="image.php?file=<?= rawurlencode(basename($item['image_path'])) ?>"
            alt="<?= e($item['item_name']) ?>"
            style="max-width:400px; width:100%;"
        >
    <?php endif; ?>

    <p><strong>Type:</strong> <?= e(ucfirst($item['item_type'])) ?></p>
    <p><strong>Category:</strong> <?= e($item['category_name']) ?></p>
    <p><strong>Location:</strong> <?= e($item['location_name']) ?></p>
    <p><strong>Date:</strong> <?= e($item['date_lost_found']) ?></p>
    <p><strong>Description:</strong> <?= nl2br(e($item['description'])) ?></p>

    <?php
    require_once __DIR__ . '/../includes/auth.php';
    require_once __DIR__ . '/../includes/csrf.php';
    $viewer = current_user();
    if ($viewer && (int)$viewer['user_id'] === (int)$item['user_id']): ?>
        <p><a href="edit-item.php?id=<?= (int)$item['item_id'] ?>">Edit your report</a></p>
        <form method="post" action="close-item.php" onsubmit="return confirm('Close this report?');">
            <?= csrf_field() ?>
            <input type="hidden" name="item_id" value="<?= (int)$item['item_id'] ?>">
            <button type="submit">Close report</button>
        </form>
    <?php endif; ?>
    <a href="listings.php">Back to listings</a>
</main>
</body>
</html>
