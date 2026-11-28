<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../models/ItemLifecycle.php';
require_once __DIR__ . '/../../includes/claim-layout.php';

$actor = claim_require($pdo, true, '../login.php');
$lifecycle = new ItemLifecycle($pdo);
$error = '';

$allowedViews = [
    'claimed',
    'overdue',
    'returned',
    'expired',
    'donated'
];

$view = $_GET['status'] ?? 'claimed';

if (!in_array($view, $allowedViews, true)) {
    $view = 'claimed';
}

// Process staff actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    claim_post();

    try {
        $itemId = claim_id($_POST['item_id'] ?? null);
        $action = $_POST['action'] ?? '';
        $staffId = (int) $actor['user_id'];

        if ($action === 'return') {
            $lifecycle->markReturned($itemId, $staffId);
            claim_flash('Item successfully marked as returned.');
        } elseif ($action === 'expire') {
            $lifecycle->expireItem($itemId, $staffId);
            claim_flash('Item successfully marked as expired.');
        } elseif ($action === 'donate') {
            $lifecycle->donateItem($itemId, $staffId);
            claim_flash('Item successfully marked as donated.');
        } else {
            throw new InvalidArgumentException('Invalid action.');
        }

        claim_redirect(
            'items.php?status=' .
            ($action === 'return'
                ? 'claimed'
                : ($action === 'donate' ? 'donated' : 'overdue'))
        );

    } catch (Throwable $e) {
        $error = claim_error($e);
    }
}

// Retrieve dashboard records
$claimedItems = $lifecycle->getClaimedItems();
$dueItems = $lifecycle->getDueItems();

$stats = [
    'returned' => 0,
    'expired' => 0,
    'donated' => 0
];

$rows = claim_sql(
    $pdo,
    "SELECT item_status, COUNT(*) AS total
     FROM items
     WHERE item_type = 'found'
       AND item_status IN ('returned', 'expired', 'donated')
     GROUP BY item_status"
)->fetchAll(PDO::FETCH_ASSOC);

foreach ($rows as $row) {
    $stats[$row['item_status']] = (int) $row['total'];
}

$historyItems = [];

if (in_array($view, ['returned', 'expired', 'donated'], true)) {
    $historyItems = claim_sql(
        $pdo,
        "SELECT items.*,
                categories.category_name,
                locations.location_name
         FROM items
         JOIN categories
             ON items.category_id = categories.category_id
         JOIN locations
             ON items.location_id = locations.location_id
         WHERE items.item_type = 'found'
           AND items.item_status = ?
         ORDER BY items.item_id DESC",
        [$view]
    )->fetchAll(PDO::FETCH_ASSOC);
}

$dashboardCards = [
    'claimed' => [
        'label' => 'Awaiting handover',
        'count' => count($claimedItems),
        'color' => '#2563eb'
    ],
    'overdue' => [
        'label' => 'Overdue items',
        'count' => count($dueItems),
        'color' => '#b45309'
    ],
    'returned' => [
        'label' => 'Returned items',
        'count' => $stats['returned'],
        'color' => '#15803d'
    ],
    'expired' => [
        'label' => 'Expired items',
        'count' => $stats['expired'],
        'color' => '#64748b'
    ],
    'donated' => [
        'label' => 'Donated items',
        'count' => $stats['donated'],
        'color' => '#7c3aed'
    ]
];

claim_header('Item lifecycle management', '../');

?>

<style>
    .lifecycle-stats {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 14px;
        margin: 20px 0 28px;
    }

    .lifecycle-stat {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 18px;
    }

    .lifecycle-stat {
        display: block;
        text-decoration: none;
        cursor: pointer;
        transition: background 0.2s, border-color 0.2s;
    }

    .lifecycle-stat:hover {
        background: #f8fafc;
        border-color: #93c5fd;
        text-decoration: none;
    }

    .lifecycle-stat.active {
        background: #eff6ff;
        border-color: #2563eb;
        box-shadow: 0 0 0 1px #2563eb;
    }

    .lifecycle-stat.active span {
        color: #2563eb;
    }

    .lifecycle-stat:focus-visible {
        outline: 2px solid #2563eb;
        outline-offset: 3px;
    }

    .lifecycle-stat span {
        display: block;
        color: #64748b;
        font-size: 12px;
    }

    .lifecycle-stat strong {
        display: block;
        margin-top: 8px;
        font-size: 28px;
    }

    .lifecycle-heading {
        margin: 28px 0 14px;
    }

    .lifecycle-item {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 20px;
    }

    .lifecycle-info {
        flex: 1;
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .lifecycle-info h3 {
        margin: 10px 0;
    }

    .lifecycle-meta {
        display: grid;
        gap: 7px;
        color: #475569;
        font-size: 13px;
    }

    .lifecycle-item form {
        margin: 0;
        align-self: center;
    }

    .lifecycle-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
    }

    .lifecycle-empty {
        padding: 25px;
        text-align: center;
        color: #64748b;
    }

    .lifecycle-nav {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 20px;
    }

    @media (max-width: 700px) {
        .lifecycle-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .lifecycle-item {
            flex-direction: column;
        }

        .lifecycle-item form,
        .lifecycle-item button {
            width: 100%;
        }
    }
</style>

<div class="lifecycle-nav">
    <a href="claims.php" class="app-btn app-btn-secondary">
        Manage Claims
    </a>
    <a href="../listings.php" class="app-btn app-btn-secondary">
        Browse Items
    </a>
</div>

<p class="claim-muted">
    Manage approved item handovers and found reports
    that have remained unclaimed for at least 30 days.
</p>

<?php if ($error !== ''): ?>
    <div class="claim-error" role="alert">
        <?= claim_e($error) ?>
    </div>
<?php endif; ?>

<!-- Lifecycle navigation -->

<nav class="lifecycle-stats"
     aria-label="Filter lifecycle records">

    <?php foreach ($dashboardCards as $key => $card): ?>

        <a href="items.php?status=<?= rawurlencode($key) ?>"
           class="lifecycle-stat <?= $view === $key ? 'active' : '' ?>"
           <?= $view === $key ? 'aria-current="page"' : '' ?>>

            <span>
                <?= claim_e($card['label']) ?>
            </span>

            <strong style="color:<?= claim_e($card['color']) ?>;">
                <?= (int) $card['count'] ?>
            </strong>

        </a>

    <?php endforeach; ?>

</nav>

<?php if ($view === 'claimed'): ?>

<!-- Items awaiting handover -->

<h2 class="lifecycle-heading">Awaiting handover</h2>

<div class="claim-notice">
    Mark an item as returned only after it has been
    physically handed to the approved claimant.
</div>

<?php if (!$claimedItems): ?>
    <section class="claim-card lifecycle-empty">
        No items are currently awaiting handover.
    </section>
<?php endif; ?>

<?php foreach ($claimedItems as $item): ?>
    <section class="claim-card lifecycle-item">
        <div class="lifecycle-info">
            <span class="app-badge">Claimed</span>

            <h3><?= claim_e($item['item_name']) ?></h3>

            <div class="lifecycle-meta">
                <span>
                    Item #<?= (int) $item['item_id'] ?>
                </span>
                <span>
                    Approved claim #<?= (int) $item['claim_id'] ?>
                </span>
                <span>
                    Claimant:
                    <?= claim_e($item['claimant_name']) ?>
                </span>
                <span>
                    Student ID:
                    <?= claim_e($item['student_id']) ?>
                </span>
            </div>
        </div>

        <form method="post"
              onsubmit="return confirm('Has the item been physically handed to the approved claimant?');">

            <?= csrf_field() ?>

            <input type="hidden" name="action" value="return">

            <input type="hidden" name="item_id"
                   value="<?= (int) $item['item_id'] ?>">

            <button type="submit" class="app-btn">
                Mark as Returned
            </button>
        </form>
    </section>
<?php endforeach; ?>

<?php elseif ($view === 'overdue'): ?>

<!-- Overdue items -->

<h2 class="lifecycle-heading">Overdue found items</h2>

<div class="claim-notice">
    Found reports become eligible for review after 30 days.
    Staff may expire a report or record that the physical item
    was donated. Donation is blocked when an approved claim exists;
    any pending claims are cancelled and logged.
</div>

<?php if (!$dueItems): ?>
    <section class="claim-card lifecycle-empty">
        No overdue found items require review.
    </section>
<?php endif; ?>

<?php foreach ($dueItems as $item): ?>
    <section class="claim-card lifecycle-item">
        <div class="lifecycle-info">
            <span class="app-badge">
                <?= (int) $item['days_unclaimed'] ?> days unclaimed
            </span>

            <h3><?= claim_e($item['item_name']) ?></h3>

            <div class="lifecycle-meta">
                <span>
                    Item #<?= (int) $item['item_id'] ?>
                </span>
                <span>
                    Category:
                    <?= claim_e($item['category_name']) ?>
                </span>
                <span>
                    Location:
                    <?= claim_e($item['location_name']) ?>
                </span>
                <span>
                    Reported:
                    <?= claim_e($item['created_at']) ?>
                </span>
                <a href="../item-detail.php?id=<?= (int) $item['item_id'] ?>">
                    View report
                </a>
            </div>
        </div>

        <div class="lifecycle-actions">
            <form method="post"
                  onsubmit="return confirm('Expire this report and cancel its pending claims?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="expire">
                <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                <button type="submit" class="app-btn app-btn-danger">Expire Item</button>
            </form>

            <form method="post"
                  onsubmit="return confirm('Confirm that this physical item has been donated? Pending claims will be cancelled.');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="donate">
                <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                <button type="submit" class="app-btn">Mark as Donated</button>
            </form>
        </div>
    </section>
<?php endforeach; ?>

<?php else: ?>

    <h2 class="lifecycle-heading">
        <?= $view === 'returned'
            ? 'Returned items'
            : ($view === 'donated' ? 'Donated items' : 'Expired items') ?>
    </h2>

    <div class="claim-notice">
        <?php if ($view === 'returned'): ?>
            These found items have been successfully returned.
        <?php elseif ($view === 'donated'): ?>
            These found items have been recorded as donated by staff.
        <?php else: ?>
            These found reports have expired. Expiration alone does not authorize donation.
        <?php endif; ?>
    </div>

    <?php if (!$historyItems): ?>

        <section class="claim-card lifecycle-empty">
            No <?= claim_e($view) ?> items found.
        </section>

    <?php endif; ?>

    <?php foreach ($historyItems as $item): ?>

        <section class="claim-card lifecycle-item">

            <div class="lifecycle-info">

                <span class="app-badge">
                    <?= claim_e(ucfirst($item['item_status'])) ?>
                </span>

                <h3>
                    <?= claim_e($item['item_name']) ?>
                </h3>

                <div class="lifecycle-meta">

                    <span>
                        Item #<?= (int) $item['item_id'] ?>
                    </span>

                    <span>
                        Category:
                        <?= claim_e($item['category_name']) ?>
                    </span>

                    <span>
                        Location:
                        <?= claim_e($item['location_name']) ?>
                    </span>

                    <span>
                        Reported:
                        <?= claim_e($item['created_at']) ?>
                    </span>

                </div>

            </div>

            <a href="../item-detail.php?id=<?= (int) $item['item_id'] ?>"
               class="app-btn app-btn-secondary">
                View Report
            </a>

        </section>

    <?php endforeach; ?>

<?php endif; ?>

<?php claim_footer(); ?>