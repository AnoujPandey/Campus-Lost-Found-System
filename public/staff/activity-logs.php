<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/claim-layout.php';

$actor = claim_require($pdo, true, '../login.php');

// Search and filter
$keyword = trim((string) filter_input(INPUT_GET, 'keyword'));
$status = (string) filter_input(INPUT_GET, 'status');

$statuses = [
    'active', 'pending', 'approved', 'rejected', 'verified',
    'cancelled', 'claimed', 'returned', 'closed',
    'expired', 'donated'
];

$page = max(1, (int) filter_input(
    INPUT_GET, 'page', FILTER_VALIDATE_INT
));

$perPage = 15;

$from = "FROM activity_logs al
         JOIN users u ON al.user_id = u.user_id
         LEFT JOIN items i ON al.item_id = i.item_id
         WHERE 1 = 1";

$params = [];

if ($keyword !== '') {
    $from .= " AND (
        al.action LIKE ?
        OR u.full_name LIKE ?
        OR i.item_name LIKE ?
    )";

    $search = '%' . $keyword . '%';
    $params = [$search, $search, $search];
}

if (in_array($status, $statuses, true)) {
    $from .= " AND al.new_status = ?";
    $params[] = $status;
} else {
    $status = '';
}

// Pagination
$total = (int) claim_sql(
    $pdo, "SELECT COUNT(*) " . $from, $params
)->fetchColumn();

$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

// Retrieve activity records
$sql = "SELECT al.*,
               u.full_name,
               i.item_name
        " . $from . "
        ORDER BY al.log_id DESC
        LIMIT ? OFFSET ?";

$stmt = $pdo->prepare($sql);

foreach ($params as $index => $value) {
    $stmt->bindValue($index + 1, $value, PDO::PARAM_STR);
}

$stmt->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT);
$stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
$stmt->execute();

$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Preserve filters during pagination
function logPageUrl(
    int $page,
    string $keyword,
    string $status
): string {
    return 'activity-logs.php?' . http_build_query([
        'page' => $page,
        'keyword' => $keyword,
        'status' => $status
    ]);
}

claim_header('Activity logs', '../');

?>

<style>
    .log-nav, .log-filters, .log-pagination {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px;
    }

    .log-filters input, .log-filters select {
        padding: 10px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        font-size: 13px;
    }

    .log-filters input {
        flex: 1;
        min-width: 180px;
    }

    .log-table-wrapper {
        overflow-x: auto;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }

    .log-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
        text-align: left;
    }

    .log-table th, .log-table td {
        padding: 14px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: top;
    }

    .log-table th {
        background: #f8fafc;
        color: #475569;
        white-space: nowrap;
    }

    .log-table tr:last-child td {
        border-bottom: none;
    }

    .log-table tbody tr:hover {
        background: #f8fafc;
    }

    .log-secondary {
        display: block;
        color: #64748b;
        font-size: 11px;
        margin-top: 5px;
    }

    .log-status {
        display: inline-block;
        padding: 4px 8px;
        background: #f1f5f9;
        border-radius: 5px;
        font-size: 11px;
        white-space: nowrap;
    }

    .log-pagination {
        justify-content: space-between;
        margin-top: 20px;
    }

    .log-empty {
        text-align: center;
        padding: 30px;
        color: #64748b;
    }
</style>

<div class="log-nav">
    <a href="claims.php" class="app-btn app-btn-secondary">
        Manage Claims
    </a>

    <a href="items.php" class="app-btn app-btn-secondary">
        Manage Returns &amp; Expiry
    </a>
</div>

<p class="claim-muted">
    Review the audit history of claims, matches,
    returns and item status changes.
</p>

<section class="claim-card">
    <form method="get" class="log-filters">
        <input
            type="search"
            name="keyword"
            maxlength="100"
            placeholder="Search action, user or item..."
            value="<?= claim_e($keyword) ?>"
            aria-label="Search activity logs"
        >

        <select name="status" aria-label="Filter by new status">
            <option value="">All status changes</option>

            <?php foreach ($statuses as $option): ?>
                <option
                    value="<?= claim_e($option) ?>"
                    <?= $status === $option ? 'selected' : '' ?>
                >
                    <?= claim_e(ucfirst($option)) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="app-btn">
            Search
        </button>

        <a href="activity-logs.php"
           class="app-btn app-btn-secondary">
            Reset
        </a>
    </form>

    <p class="claim-muted">
        <?= $total ?> matching activity records
    </p>
</section>

<div class="log-table-wrapper">
    <table class="log-table">
        <thead>
            <tr>
                <th scope="col">Log ID</th>
                <th scope="col">Performed by</th>
                <th scope="col">Item</th>
                <th scope="col">Action</th>
                <th scope="col">Status change</th>
                <th scope="col">Date and time</th>
            </tr>
        </thead>

        <tbody>
            <?php if (!$logs): ?>
                <tr>
                    <td colspan="6" class="log-empty">
                        No activity records found.
                    </td>
                </tr>
            <?php endif; ?>

            <?php foreach ($logs as $log): ?>
                <tr>
                    <td>
                        #<?= (int) $log['log_id'] ?>
                    </td>

                    <td>
                        <?= claim_e($log['full_name']) ?>

                        <span class="log-secondary">
                            User #<?= (int) $log['user_id'] ?>
                        </span>
                    </td>

                    <td>
                        <?= claim_e(
                            $log['item_name'] ?? 'Unavailable'
                        ) ?>

                        <?php if ($log['item_id'] !== null): ?>
                            <span class="log-secondary">
                                Item #<?= (int) $log['item_id'] ?>
                            </span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?= claim_e($log['action']) ?>
                    </td>

                    <td>
                        <?php if (
                            $log['old_status'] !== null ||
                            $log['new_status'] !== null
                        ): ?>
                            <span class="log-status">
                                <?= claim_e(
                                    $log['old_status'] ?? 'None'
                                ) ?>
                            </span>

                            &rarr;

                            <span class="log-status">
                                <?= claim_e(
                                    $log['new_status'] ?? 'None'
                                ) ?>
                            </span>
                        <?php else: ?>
                            &mdash;
                        <?php endif; ?>
                    </td>

                    <td>
                        <?= claim_e($log['created_at']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<nav class="log-pagination" aria-label="Log pages">
    <div>
        <?php if ($page > 1): ?>
            <a
                class="app-btn app-btn-secondary"
                href="<?= claim_e(
                    logPageUrl($page - 1, $keyword, $status)
                ) ?>"
            >
                Previous
            </a>
        <?php endif; ?>
    </div>

    <span class="claim-muted">
        Page <?= $page ?> of <?= $totalPages ?>
    </span>

    <div>
        <?php if ($page < $totalPages): ?>
            <a
                class="app-btn app-btn-secondary"
                href="<?= claim_e(
                    logPageUrl($page + 1, $keyword, $status)
                ) ?>"
            >
                Next
            </a>
        <?php endif; ?>
    </div>
</nav>

<?php claim_footer(); ?>