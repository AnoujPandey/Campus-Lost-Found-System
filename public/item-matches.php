<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Item.php';
require_once __DIR__ . '/../models/ItemMatcher.php';
require_once __DIR__ . '/../includes/claim-layout.php';

// Require authentication
$actor = claim_require($pdo);

$isStaff = in_array(
    $actor['role_name'],
    ['staff', 'admin'],
    true
);

$itemModel = new Item($pdo);
$matcher = new ItemMatcher($pdo);

$error = '';

// Validate item ID
try {
    $itemId = claim_id($_GET['id'] ?? null);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    exit('Invalid item ID.');
}

$item = $itemModel->findById($itemId);

if (!$item || (!$isStaff && $item['item_status'] !== 'active')) {
    http_response_code(404);
    exit('Item not found.');
}

// =========================================
// Process staff actions
// =========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    claim_post();

    if (!$isStaff) {
        http_response_code(403);
        exit('Staff access required.');
    }

    try {

        $action = $_POST['action'] ?? '';

        if ($action === 'confirm') {

            $candidateId = claim_id(
                $_POST['candidate_id'] ?? null
            );

            $lostId = $item['item_type'] === 'lost'
                ? $itemId
                : $candidateId;

            $foundId = $item['item_type'] === 'found'
                ? $itemId
                : $candidateId;

            $matchId = $matcher->confirmMatch(
                $lostId,
                $foundId,
                (int) $actor['user_id']
            );

            claim_flash(
                'Match #' . $matchId . ' confirmed successfully.'
            );

        } elseif ($action === 'remove') {

            $matchId = claim_id(
                $_POST['match_id'] ?? null
            );

            // Ensure the match belongs to this report
            $existing = $matcher->getConfirmedForItem($itemId);

            $allowedIds = array_map(
                'intval',
                array_column($existing, 'match_id')
            );

            if (!in_array($matchId, $allowedIds, true)) {
                throw new DomainException('Match not found.');
            }

            $matcher->removeMatch(
                $matchId,
                (int) $actor['user_id']
            );

            claim_flash('Match removed successfully.');

        } else {

            throw new InvalidArgumentException('Invalid action.');

        }

        claim_redirect('item-matches.php?id=' . $itemId);

    } catch (Throwable $e) {

        $error = claim_error($e);
    }
}

// Retrieve matches
$confirmed = $matcher->getConfirmedForItem($itemId);
$suggestions = $matcher->findMatches($itemId);

// Exclude already confirmed pairs from suggestions
$confirmedIds = [];

foreach ($confirmed as $match) {

    $confirmedIds[] = $item['item_type'] === 'lost'
        ? (int) $match['found_item_id']
        : (int) $match['lost_item_id'];
}

$suggestions = array_filter(
    $suggestions,
    static fn(array $candidate): bool =>
        !in_array(
            (int) $candidate['item_id'],
            $confirmedIds,
            true
        )
);

claim_header('Item matching');

?>

<style>

    .matching-intro {
        color: #64748b;
        font-size: 14px;
        margin-bottom: 22px;
    }

    .matching-section-title {
        margin: 26px 0 14px;
    }

    .matching-row {
        display: grid;
        grid-template-columns: 130px minmax(0, 1fr);
        align-items: start;
        gap: 20px;
    }

    .matching-image {
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        overflow: hidden;
    }

    .matching-image img {
        width: 100%;
        height: 130px;
        object-fit: contain;
        display: block;
    }

    .matching-placeholder {
        min-height: 130px;
        display: grid;
        place-items: center;
        color: #64748b;
        font-size: 12px;
    }

    .matching-meta {
        display: grid;
        gap: 7px;
        color: #475569;
        font-size: 13px;
        margin: 12px 0;
    }

    .matching-score {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin: 18px 0 8px;
        font-size: 13px;
    }

    .matching-score strong {
        color: #2563eb;
        font-size: 20px;
    }

    .matching-track {
        height: 7px;
        background: #e2e8f0;
        border-radius: 8px;
        overflow: hidden;
    }

    .matching-fill {
        height: 100%;
        background: #2563eb;
        border-radius: 8px;
    }

    .matching-reasons {
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
        margin-top: 14px;
    }

    .matching-reason {
        padding: 5px 9px;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 11px;
        border-radius: 5px;
    }

    .matching-confirmed {
        border-left: 4px solid #16a34a;
    }

    .matching-pair {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        margin: 18px 0;
    }

    .matching-pair-item {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        padding: 16px;
        border-radius: 8px;
        overflow-wrap: anywhere;
    }

    .matching-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 20px;
    }

    .matching-actions form {
        margin: 0;
    }

    .matching-empty {
        text-align: center;
        padding: 35px 20px;
    }

    @media (max-width: 600px) {

        .matching-row,
        .matching-pair {
            grid-template-columns: 1fr;
        }

        .matching-image img {
            height: 200px;
        }

        .matching-actions {
            flex-direction: column;
            align-items: stretch;
        }

        .matching-actions .app-btn {
            width: 100%;
        }
    }

</style>

<a class="claim-back"
   href="<?= $item['item_status'] === 'active'
       ? 'item-detail.php?id=' . $itemId
       : 'listings.php' ?>">

    &larr; Back

</a>

<p class="matching-intro">
    Discover related lost and found reports using
    the automatic matching system.
</p>

<?php if ($error !== ''): ?>

    <div class="claim-error" role="alert">
        <?= claim_e($error) ?>
    </div>

<?php endif; ?>

<!-- Original report -->

<section class="claim-card">

    <div class="app-badges">

        <span class="app-badge app-badge-<?=
            $item['item_type'] === 'lost' ? 'lost' : 'found'
        ?>">
            <?= claim_e(ucfirst($item['item_type'])) ?>
        </span>

        <span class="app-badge">
            <?= claim_e(ucfirst($item['item_status'])) ?>
        </span>

    </div>

    <h2 style="margin-top:12px;">
        <?= claim_e($item['item_name']) ?>
    </h2>

    <div class="matching-meta">

        <span>Report #<?= $itemId ?></span>

        <span>
            Category: <?= claim_e($item['category_name']) ?>
        </span>

        <span>
            Location: <?= claim_e($item['location_name']) ?>
        </span>

        <span>
            Date: <?= claim_e($item['date_lost_found']) ?>
        </span>

    </div>

</section>

<!-- Confirmed matches -->

<h2 class="matching-section-title">Confirmed matches</h2>

<?php if (!$confirmed): ?>

    <section class="claim-card matching-empty">

        <h3>No confirmed matches</h3>

        <p class="claim-muted">
            Staff have not confirmed a match for this report.
        </p>

    </section>

<?php endif; ?>

<?php foreach ($confirmed as $match): ?>

    <section class="claim-card matching-confirmed">

        <h3>
            Confirmed match #<?= (int) $match['match_id'] ?>
        </h3>

        <div class="matching-pair">

            <div class="matching-pair-item">

                <span class="app-badge app-badge-lost">
                    Lost report
                </span>

                <h3 style="margin-top:12px;">
                    <?= claim_e($match['lost_name']) ?>
                </h3>

                <p class="claim-muted">
                    #<?= (int) $match['lost_item_id'] ?>
                    &middot;
                    <?= claim_e(ucfirst($match['lost_status'])) ?>
                </p>

                <?php if ($match['lost_status'] === 'active'): ?>

                    <a href="item-detail.php?id=<?= (int) $match['lost_item_id'] ?>">
                        View lost report
                    </a>

                <?php endif; ?>

            </div>

            <div class="matching-pair-item">

                <span class="app-badge app-badge-found">
                    Found report
                </span>

                <h3 style="margin-top:12px;">
                    <?= claim_e($match['found_name']) ?>
                </h3>

                <p class="claim-muted">
                    #<?= (int) $match['found_item_id'] ?>
                    &middot;
                    <?= claim_e(ucfirst($match['found_status'])) ?>
                </p>

                <?php if ($match['found_status'] === 'active'): ?>

                    <a href="item-detail.php?id=<?= (int) $match['found_item_id'] ?>">
                        View found report
                    </a>

                <?php endif; ?>

            </div>

        </div>

        <p class="claim-muted">
            Confirmed on <?= claim_e($match['created_at']) ?>
        </p>

        <?php if (
            $isStaff &&
            !in_array($match['lost_status'], ['claimed', 'returned'], true) &&
            !in_array($match['found_status'], ['claimed', 'returned'], true)
        ): ?>

            <div class="matching-actions">

                <form method="post"
                      onsubmit="return confirm('Remove this confirmed match?');">

                    <?= csrf_field() ?>

                    <input type="hidden"
                           name="action"
                           value="remove">

                    <input type="hidden"
                           name="match_id"
                           value="<?= (int) $match['match_id'] ?>">

                    <button type="submit"
                            class="app-btn app-btn-danger">
                        Remove Match
                    </button>

                </form>

            </div>

        <?php endif; ?>

    </section>

<?php endforeach; ?>

<!-- Suggested matches -->

<h2 class="matching-section-title">Suggested matches</h2>

<div class="claim-notice">

    Similarity scores are calculated automatically.
    A high score does not establish ownership.
    All confirmed matches require staff verification.

</div>

<?php if (!$suggestions): ?>

    <section class="claim-card matching-empty">

        <h3>No additional matches found</h3>

        <p class="claim-muted">
            New eligible reports may produce future suggestions.
        </p>

    </section>

<?php endif; ?>

<?php foreach ($suggestions as $candidate): ?>

    <?php
    $score = max(0, min(100, (int) $candidate['match_score']));
    ?>

    <section class="claim-card">

        <div class="matching-row">

            <div class="matching-image">

                <?php if (!empty($candidate['image_path'])): ?>

                    <img
                        src="image.php?file=<?= rawurlencode(
                            basename($candidate['image_path'])
                        ) ?>"
                        alt="<?= claim_e($candidate['item_name']) ?>"
                    >

                <?php else: ?>

                    <div class="matching-placeholder">
                        No photo available
                    </div>

                <?php endif; ?>

            </div>

            <div>

                <span class="app-badge app-badge-<?=
                    $candidate['item_type'] === 'lost' ? 'lost' : 'found'
                ?>">
                    <?= claim_e(ucfirst($candidate['item_type'])) ?>
                </span>

                <h2 style="margin-top:12px;">
                    <?= claim_e($candidate['item_name']) ?>
                </h2>

                <div class="matching-meta">

                    <span>
                        Category: <?= claim_e($candidate['category_name']) ?>
                    </span>

                    <span>
                        Location: <?= claim_e($candidate['location_name']) ?>
                    </span>

                    <span>
                        Date: <?= claim_e($candidate['date_lost_found']) ?>
                    </span>

                </div>

            </div>

        </div>

        <div class="matching-score">

            <span>Similarity score</span>

            <strong><?= $score ?>/100</strong>

        </div>

        <div class="matching-track"
             role="meter"
             aria-label="Similarity score"
             aria-valuemin="0"
             aria-valuemax="100"
             aria-valuenow="<?= $score ?>">

            <div class="matching-fill"
                 style="width:<?= $score ?>%;">
            </div>

        </div>

        <div class="matching-reasons">

            <?php foreach ($candidate['match_reasons'] as $reason): ?>

                <span class="matching-reason">
                    <?= claim_e($reason) ?>
                </span>

            <?php endforeach; ?>

        </div>

        <div class="matching-actions">

            <a href="item-detail.php?id=<?= (int) $candidate['item_id'] ?>"
               class="app-btn app-btn-secondary">

                View Details

            </a>

            <?php if ($isStaff && !$confirmed): ?>

                <form method="post"
                      onsubmit="return confirm('Confirm this lost and found pair?');">

                    <?= csrf_field() ?>

                    <input type="hidden"
                           name="action"
                           value="confirm">

                    <input type="hidden"
                           name="candidate_id"
                           value="<?= (int) $candidate['item_id'] ?>">

                    <button type="submit" class="app-btn">
                        Confirm Match
                    </button>

                </form>

            <?php endif; ?>

        </div>

    </section>

<?php endforeach; ?>

<?php claim_footer(); ?>