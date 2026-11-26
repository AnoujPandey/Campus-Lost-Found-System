<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Item.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

$viewer = current_user();
$itemModel = new Item($pdo);

// Safely display dynamic content
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Get search filters
$filters = [
    'keyword' => isset($_GET['keyword']) && is_string($_GET['keyword'])
        ? trim($_GET['keyword']) : '',

    'type' => isset($_GET['type']) && is_string($_GET['type'])
        ? $_GET['type'] : '',

    'category_id' => isset($_GET['category_id']) && is_string($_GET['category_id'])
        ? $_GET['category_id'] : '',

    'location_id' => isset($_GET['location_id']) && is_string($_GET['location_id'])
        ? $_GET['location_id'] : ''
];

// Search items
$items = $itemModel->search($filters);

// Load dropdown options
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

// Check staff permissions for navigation
$isStaff = $viewer && in_array(
    $viewer['role'] ?? '',
    ['admin', 'staff'],
    true
);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Browse Items | Campus Lost & Found</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/forms.css">
    <link rel="stylesheet" href="assets/css/app.css">
</head>

<body class="app-page">

<!-- ================= HEADER ================= -->

<header class="app-header">

    <div class="app-container">

        <div class="app-header-inner">

            <div class="app-brand">

                <div class="app-logo">LF</div>

                <div>
                    <h1>Campus Lost & Found</h1>
                    <p>Dong-Eui University</p>
                </div>

            </div>

            <div class="app-user">

                <?php if ($viewer): ?>

                    <span>
                        <?= e($viewer['full_name']) ?>
                    </span>

                    <a href="profile.php"
                       class="app-btn app-btn-secondary">
                        My Profile
                    </a>

                    <form method="post" action="logout.php">

                        <?= csrf_field() ?>

                        <button type="submit"
                                class="app-btn app-btn-secondary">
                            Log out
                        </button>

                    </form>

                <?php else: ?>

                    <a href="login.php"
                       class="app-btn app-btn-secondary">
                        Log in
                    </a>

                    <a href="register.php"
                       class="app-btn">
                        Register
                    </a>

                <?php endif; ?>

            </div>

        </div>

        <!-- ================= NAVIGATION ================= -->

        <nav class="app-nav" aria-label="Main navigation">

            <a href="listings.php"
               class="<?= $filters['type'] === '' ? 'active' : '' ?>">
                All Items
            </a>

            <a href="listings.php?type=lost"
               class="<?= $filters['type'] === 'lost' ? 'active' : '' ?>">
                Lost Items
            </a>

            <a href="listings.php?type=found"
               class="<?= $filters['type'] === 'found' ? 'active' : '' ?>">
                Found Items
            </a>

            <?php if ($viewer): ?>

                <a href="my-claims.php">
                    My Claims
                </a>

            <?php endif; ?>

            <a href="report-lost.php">
                + Report Lost
            </a>

            <a href="report-found.php"
               class="app-nav-primary">
                + Report Found
            </a>

        </nav>

    </div>

</header>

<!-- ================= MAIN CONTENT ================= -->

<main class="app-container app-main">

    <div class="app-section-heading">

        <div>

            <h2>Available Items</h2>

            <p>
                Find your lost belongings or help someone
                recover theirs.
            </p>

        </div>

    </div>

    <!-- ================= SEARCH FILTERS ================= -->

    <form method="GET"
          action="listings.php"
          class="app-filters">

        <input
            type="text"
            name="keyword"
            aria-label="Search items"
            placeholder="Search items..."
            value="<?= e($filters['keyword']) ?>"
        >

        <select name="type" aria-label="Item type">

            <option value="">All Types</option>

            <option value="lost"
                <?= $filters['type'] === 'lost' ? 'selected' : '' ?>>
                Lost
            </option>

            <option value="found"
                <?= $filters['type'] === 'found' ? 'selected' : '' ?>>
                Found
            </option>

        </select>

        <select name="category_id" aria-label="Category">

            <option value="">All Categories</option>

            <?php foreach ($categories as $category): ?>

                <option
                    value="<?= (int) $category['category_id'] ?>"

                    <?= (string) $filters['category_id'] ===
                        (string) $category['category_id']
                        ? 'selected' : '' ?>
                >
                    <?= e($category['category_name']) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <select name="location_id" aria-label="Location">

            <option value="">All Locations</option>

            <?php foreach ($locations as $location): ?>

                <option
                    value="<?= (int) $location['location_id'] ?>"

                    <?= (string) $filters['location_id'] ===
                        (string) $location['location_id']
                        ? 'selected' : '' ?>
                >
                    <?= e($location['location_name']) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit" class="app-btn">
            Search
        </button>

        <a href="listings.php"
           class="app-btn app-btn-secondary">
            Clear
        </a>

    </form>

    <!-- ================= RESULTS COUNT ================= -->

    <p class="app-result-count">

        Showing <?= count($items) ?>

        <?= count($items) === 1 ? 'item' : 'items' ?>

    </p>

    <!-- ================= ITEM LISTINGS ================= -->

    <?php if (empty($items)): ?>

        <div class="app-empty">

            <h3>No matching items found</h3>

            <p>
                Try another keyword or change your filters.
            </p>

            <a href="listings.php"
               class="app-btn app-btn-secondary">
                Browse All Items
            </a>

        </div>

    <?php else: ?>

        <div class="app-items-grid">

            <?php foreach ($items as $item): ?>

                <article class="app-item-card">

                    <!-- Item image -->

                    <?php if (!empty($item['image_path'])): ?>

                        <img
                            src="image.php?file=<?= rawurlencode(
                                basename($item['image_path'])
                            ) ?>"
                            alt="<?= e($item['item_name']) ?>"
                            loading="lazy"
                        >

                    <?php else: ?>

                        <div class="app-item-placeholder">
                            No image available
                        </div>

                    <?php endif; ?>

                    <div class="app-item-body">

                        <!-- Item badges -->

                        <div class="app-badges">

                            <span class="app-badge app-badge-<?=
                                $item['item_type'] === 'found'
                                ? 'found' : 'lost'
                            ?>">
                                <?= e(ucfirst($item['item_type'])) ?>
                            </span>

                            <span class="app-badge">
                                <?= e($item['category_name']) ?>
                            </span>

                        </div>

                        <!-- Item title -->

                        <h3>

                            <a href="item-detail.php?id=<?=
                                (int) $item['item_id']
                            ?>">
                                <?= e($item['item_name']) ?>
                            </a>

                        </h3>

                        <!-- Item description -->

                        <p class="app-item-description">
                            <?= e($item['description'] ?? '') ?>
                        </p>

                        <!-- Item information -->

                        <div class="app-item-meta">

                            <div>
                                <strong>Location:</strong>
                                <?= e($item['location_name']) ?>
                            </div>

                            <div>
                                <strong>Date:</strong>
                                <?= e($item['date_lost_found']) ?>
                            </div>

                            <div>
                                <strong>Status:</strong>
                                <?= e(ucfirst(
                                    $item['item_status'] ?? 'active'
                                )) ?>
                            </div>

                        </div>

                        <!-- View details -->

                        <div class="app-item-footer">

                            <a
                                href="item-detail.php?id=<?=
                                    (int) $item['item_id']
                                ?>"
                                class="app-btn app-btn-secondary"
                            >
                                View Details &rarr;
                            </a>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

<!-- ================= FOOTER ================= -->

<footer class="app-footer">

    &copy; <?= date('Y') ?> Campus Lost &amp; Found
    &middot; Dong-Eui University

</footer>

</body>
</html>