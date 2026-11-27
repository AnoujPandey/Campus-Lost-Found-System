<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Item.php';
require_once __DIR__ . '/../includes/claim-access.php';

$viewer = current_user();
$itemModel = new Item($pdo);

// Verify account and role
$isStaff = false;

if ($viewer) {
    try {
        $actor = claim_actor($pdo, (int) $viewer['user_id']);

        $isStaff = in_array(
            $actor['role_name'],
            ['staff', 'admin'],
            true
        );
    } catch (DomainException $e) {
        $viewer = null;
    }
}

// Retrieve search filters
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

if (!in_array($filters['type'], ['', 'lost', 'found'], true)) {
    $filters['type'] = '';
}

// Retrieve active items
$items = $itemModel->search($filters);

// Load category options
$categories = $pdo->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name"
)->fetchAll();

// Load location options
$locations = $pdo->query(
    "SELECT location_id, location_name
     FROM locations
     ORDER BY location_name"
)->fetchAll();

$message = claim_take_flash();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Browse Items | Campus Lost &amp; Found</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/forms.css">
    <link rel="stylesheet" href="assets/css/app.css">

    <style>
        .listing-staff-nav {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            padding: 12px 0;
            border-top: 1px solid #e2e8f0;
        }

        .listing-staff-label {
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-right: 6px;
        }

        .listing-staff-nav a {
            display: inline-block;
            padding: 8px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            background: #f8fafc;
            color: #334155;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
        }

        .listing-staff-nav a:hover {
            background: #eff6ff;
            color: #2563eb;
            border-color: #bfdbfe;
        }

        .listing-message {
            background: #f0fdf4;
            color: #15803d;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            padding: 14px 18px;
            margin-bottom: 20px;
        }

        @media (max-width: 600px) {
            .listing-staff-label {
                width: 100%;
            }

            .listing-staff-nav a {
                flex: 1;
                text-align: center;
            }
        }
    </style>
</head>

<body class="app-page">

<!-- Application header -->

<header class="app-header">
    <div class="app-container">

        <div class="app-header-inner">
            <div class="app-brand">
                <div class="app-logo">LF</div>

                <div>
                    <h1>Campus Lost &amp; Found</h1>
                    <p>Dong-Eui University</p>
                </div>
            </div>

            <div class="app-user">

                <?php if ($viewer): ?>

                    <span>
                        <?= claim_e($viewer['full_name']) ?>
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

                    <a href="register.php" class="app-btn">
                        Register
                    </a>

                <?php endif; ?>
            </div>
        </div>

        <!-- Main navigation -->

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
                <?php if ($viewer && ($actor['role_name'] ?? '') === 'user'): ?>
<a href="my-claims.php">
                    My Claims
                </a>
<?php endif; ?>
            <?php endif; ?>

            <?php if (!$viewer || ($actor['role_name'] ?? '') === 'user'): ?>
<a href="report-lost.php">
                + Report Lost
            </a>
<?php endif; ?>

            <a href="report-found.php" class="<?= basename($_SERVER['PHP_SELF']) === 'report-found.php' ? 'active' : '' ?>">
                + Report Found
            </a>

            <a href="contact.php">Contact</a>

        </nav>

        <!-- Staff management navigation -->

        <?php if ($isStaff): ?>

            <nav class="listing-staff-nav"
                 aria-label="Staff management navigation">

                <span class="listing-staff-label">
                    Staff Management
                </span>

                <?php if (is_file(__DIR__ . '/staff/claims.php')): ?>
                    <a href="staff/claims.php">
                        Staff Claims
                    </a>
                <?php endif; ?>

                <?php if (is_file(__DIR__ . '/staff/items.php')): ?>
                    <a href="staff/items.php">
                        Returns &amp; Expiry
                    </a>
                <?php endif; ?>

                <?php if (is_file(__DIR__ . '/staff/activity-logs.php')): ?>
                    <a href="staff/activity-logs.php">
                        Activity Logs
                    </a>
                    <a href="admin/dashboard.php">Admin Dashboard</a>
                <?php endif; ?>

            </nav>

        <?php endif; ?>

    </div>
</header>

<!-- Main content -->

<main class="app-container app-main">

    <?php if ($message !== ''): ?>
        <div class="listing-message" role="status">
            <?= claim_e($message) ?>
        </div>
    <?php endif; ?>

    <?php if (($_GET['closed'] ?? '') === '1'): ?>
        <div class="listing-message" role="status">
            Your report has been closed.
            Any remaining pending claims have been cancelled.
        </div>
    <?php endif; ?>

    <div class="app-section-heading">
        <div>
            <h2>Available Items</h2>

            <p>
                Find your lost belongings or help someone
                recover theirs.
            </p>
        </div>
    </div>

    <!-- Search and filters -->

    <form method="get"
          action="listings.php"
          class="app-filters">

        <input
            type="text"
            name="keyword"
            aria-label="Search items"
            placeholder="Search items..."
            value="<?= claim_e($filters['keyword']) ?>"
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
                    <?= claim_e($category['category_name']) ?>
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
                    <?= claim_e($location['location_name']) ?>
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

    <!-- Results count -->

    <p class="app-result-count">
        Showing <?= count($items) ?>
        <?= count($items) === 1 ? 'item' : 'items' ?>
    </p>

    <!-- Empty state -->

    <?php if (!$items): ?>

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

        <!-- Item cards -->

        <div class="app-items-grid">

            <?php foreach ($items as $item): ?>

                <article class="app-item-card">

                    <!-- Item photograph -->

                    <?php if (!empty($item['image_path'])): ?>

                        <img
                            src="image.php?file=<?= rawurlencode(
                                basename($item['image_path'])
                            ) ?>"
                            alt="<?= claim_e($item['item_name']) ?>"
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
                            <span class="app-badge app-badge-<?= $item['item_type'] === 'found' ? 'found' : 'lost' ?>">

                                <?= claim_e(ucfirst($item['item_type'])) ?>

                            </span>

                            <span class="app-badge">
                                <?= claim_e($item['category_name']) ?>
                            </span>
                        </div>

                        <!-- Item name -->

                        <h3>
                            <a href="item-detail.php?id=<?= (int) $item['item_id'] ?>">
                                <?= claim_e($item['item_name']) ?>
                            </a>
                        </h3>

                        <!-- Description -->

                        <p class="app-item-description">
                            <?= claim_e($item['description'] ?? '') ?>
                        </p>

                        <!-- Item metadata -->

                        <div class="app-item-meta">
                            <div>
                                <strong>Location:</strong>
                                <?= claim_e($item['location_name']) ?>
                            </div>

                            <div>
                                <strong>Date:</strong>
                                <?= claim_e($item['date_lost_found']) ?>
                            </div>

                            <div>
                                <strong>Status:</strong>
                                <?= claim_e(ucfirst($item['item_status'])) ?>
                            </div>
                        </div>

                        <!-- Item actions -->

                        <div class="app-item-footer">
                            <a
                                href="item-detail.php?id=<?= (int) $item['item_id'] ?>"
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

<!-- Application footer -->

<footer class="app-footer">
    &copy; <?= date('Y') ?> Campus Lost &amp; Found
    &middot; Dong-Eui University
</footer>

</body>
</html>