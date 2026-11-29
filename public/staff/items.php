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
            claim_flash('Item expired. Review the Expired items section to record an authorized donation.');
        } elseif ($action === 'donate') {
            if (($_POST['donation_confirmed'] ?? '') !== 'yes') {
                throw new DomainException('Confirm that the authorized physical donation is complete.');
            }
            $lifecycle->markDonated($itemId, $staffId);
            claim_flash('Item successfully marked as donated.');
        } else {
            throw new InvalidArgumentException('Invalid action.');
        }

        claim_redirect(
            'items.php?status=' .
            ($action === 'return' ? 'claimed' : ($action === 'expire' ? 'expired' : 'donated'))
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
        'color' => '#0f766e'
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
        display: grid;
        gap: 12px;
        max-width: 280px;
    }

    .donation-confirmation {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        font-size: 13px;
        color: #475569;
        margin-bottom: 10px;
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
    Record authorized donations only after expiry and physical handover.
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
    Found reports become eligible for expiration after
    30 days. Expiring an item cancels any remaining
    pending claims. Expiration does not authorize disposal
    or donation of the physical item.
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

        <form method="post"
              onsubmit="return confirm('Expire this report and cancel its pending claims?');">

            <?= csrf_field() ?>

            <input type="hidden" name="action" value="expire">

            <input type="hidden" name="item_id"
                   value="<?= (int) $item['item_id'] ?>">

            <button type="submit" class="app-btn app-btn-danger">
                Expire Item
            </button>
        </form>
    </section>
<?php endforeach; ?>

<?php else: ?>

    <h2 class="lifecycle-heading">
        <?= claim_e($dashboardCards[$view]['label']) ?>
    </h2>

    <div class="claim-notice">
        <?= $view === 'returned'
            ? 'These found items have been successfully returned.'
            : ($view === 'expired'
                ? 'Record donation only after the campus has authorized it and the physical donation is complete. Expiry alone is not authorization.'
                : 'These found items have been marked as donated. Their reports and activity history are retained.') ?>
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

            <div class="lifecycle-actions">
                <a href="../item-detail.php?id=<?= (int) $item['item_id'] ?>"
                   class="app-btn app-btn-secondary">
                    View Report
                </a>

                <?php if ($view === 'expired'): ?>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="donate">
                        <input type="hidden" name="item_id"
                               value="<?= (int) $item['item_id'] ?>">
                        <label class="donation-confirmation">
                            <input type="checkbox" name="donation_confirmed"
                                   value="yes" required>
                            Authorized physical donation is complete.
                        </label>
                        <button type="submit" class="app-btn">
                            Mark as Donated
                        </button>
                    </form>
                <?php endif; ?>
            </div>

        </section>

    <?php endforeach; ?>

<?php endif; ?>

<?php claim_footer(); ?>