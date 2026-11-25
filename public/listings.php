
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Item.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
$viewer = current_user();

$itemModel = new Item($pdo);

// Get search filters from URL
$filters = [
    'keyword' => isset($_GET['keyword']) && is_string($_GET['keyword']) ? trim($_GET['keyword']) : '',
    'type' => isset($_GET['type']) && is_string($_GET['type']) ? $_GET['type'] : '',
    'category_id' => isset($_GET['category_id']) && is_string($_GET['category_id']) ? $_GET['category_id'] : '',
    'location_id' => isset($_GET['location_id']) && is_string($_GET['location_id']) ? $_GET['location_id'] : ''
];

// Search items using selected filters
$items = $itemModel->search($filters);

// Load categories and locations for dropdowns
$categories = $pdo->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name"
)->fetchAll();

$locations = $pdo->query(
    "SELECT location_id, location_name
     FROM locations
     ORDER BY location_name"
)->fetchAll();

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
        <a href="listings.php">All Items</a> |
        <a href="listings.php?type=lost">Lost Items</a> |
        <a href="listings.php?type=found">Found Items</a> |
        <a href="report-lost.php">Report Lost</a> |
        <a href="report-found.php">Report Found</a> |
           <?php if ($viewer): ?>
            <span>Signed in as <?= htmlspecialchars($viewer['full_name'], ENT_QUOTES, 'UTF-8') ?></span> |
            <a href="profile.php">My Profile</a> |

            <form method="post" action="logout.php" style="display:inline;">
                <?= csrf_field() ?>
                <button type="submit">Log out</button>
            </form>

        <?php else: ?>
            <a href="login.php">Log in</a> |
            <a href="register.php">Register</a>
        <?php endif; ?>
    </nav>


    <h2>Available Items</h2>

    <form method="GET" action="listings.php">

        <input
            type="text"
            name="keyword"
            placeholder="Search item name or description"
            value="<?= htmlspecialchars($filters['keyword']) ?>"
        >

        <select name="type">
            <option value="">All Types</option>
            <option value="lost" <?= $filters['type'] === 'lost' ? 'selected' : '' ?>>
                Lost
            </option>
            <option value="found" <?= $filters['type'] === 'found' ? 'selected' : '' ?>>
                Found
            </option>
        </select>

        <select name="category_id">
            <option value="">All Categories</option>

            <?php foreach ($categories as $category): ?>
                <option
                    value="<?= $category['category_id'] ?>"
                    <?= (string)$filters['category_id'] === (string)$category['category_id'] ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($category['category_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="location_id">
            <option value="">All Locations</option>

            <?php foreach ($locations as $location): ?>
                <option
                    value="<?= $location['location_id'] ?>"
                    <?= (string)$filters['location_id'] === (string)$location['location_id'] ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($location['location_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Search</button>

        <a href="listings.php">Clear Filters</a>

    </form>

    <p><?= count($items) ?> item(s) found.</p>

    <?php if (empty($items)): ?>

        <p>No matching items found.</p>

    <?php else: ?>

        <div class="items-container">

            <?php foreach ($items as $item): ?>

                <article class="item-card">

                    <?php if (!empty($item['image_path'])): ?>
                        <img
                            src="image.php?file=<?= rawurlencode(basename($item['image_path'])) ?>"
                            alt="<?= htmlspecialchars($item['item_name']) ?>"
                            style="max-width:250px;"
                        >
                    <?php endif; ?>

                    <h3>
    <a href="item-detail.php?id=<?= (int) $item['item_id'] ?>">
        <?= htmlspecialchars($item['item_name']) ?>
    </a>
</h3>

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