<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Item.php';

$itemModel = new Item($pdo);
$items = $itemModel->getAll();

$filter = $_GET['type'] ?? 'all';

if ($filter === 'lost' || $filter === 'found') {
    $items = array_filter($items, fn($item) => $item['item_type'] === $filter);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Lost & Found</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/layout.css">
</head>
<body>

<header>
    <h1>Campus Lost & Found</h1>
    <p>Find lost belongings or help someone find theirs.</p>
</header>

<main>
    <nav>
        <a href="listings.php?type=all">All Items</a> |
        <a href="listings.php?type=lost">Lost Items</a> |
        <a href="listings.php?type=found">Found Items</a> |
        <a href="report-lost.php">Report Lost</a> |
        <a href="report-found.php">Report Found</a>
    </nav>

    <h2>Available Items</h2>

    <?php if (empty($items)): ?>
        <p>No items available yet.</p>
    <?php else: ?>
        <div class="items-container">
            <?php foreach ($items as $item): ?>
                <article class="item-card">
                    <?php if (!empty($item['image_path'])): ?>
                        <img src="<?= htmlspecialchars($item['image_path']) ?>"
                             alt="<?= htmlspecialchars($item['item_name']) ?>"
                             style="max-width:250px;">
                    <?php endif; ?>

                    <h3><?= htmlspecialchars($item['item_name']) ?></h3>

                    <p>
                        <strong>Type:</strong>
                        <?= htmlspecialchars(ucfirst($item['item_type'])) ?>
                    </p>

                    <p>
                        <strong>Category:</strong>
                        <?= htmlspecialchars($item['category_name']) ?>
                    </p>

                    <p>
                        <strong>Location:</strong>
                        <?= htmlspecialchars($item['location_name']) ?>
                    </p>

                    <p>
                        <strong>Date:</strong>
                        <?= htmlspecialchars($item['date_lost_found']) ?>
                    </p>

                    <p>
                        <?= htmlspecialchars($item['description'] ?? '') ?>
                    </p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

</body>
</html>