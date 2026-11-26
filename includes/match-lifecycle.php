<?php

declare(strict_types=1);

require_once __DIR__ . '/claim-access.php';
require_once __DIR__ . '/../models/ActivityLog.php';

// Release obsolete matches within an existing transaction.
function release_item_matches(
    PDO $db,
    int $itemId,
    int $actorId,
    string $reason
): void {
    if (!$db->inTransaction()) {
        throw new LogicException(
            'Match cleanup requires a database transaction.'
        );
    }

    // Lock confirmed matches and their related reports.
    $matches = claim_sql(
        $db,
        "SELECT m.match_id,
                m.lost_item_id,
                m.found_item_id,
                lost.item_status AS lost_status,
                found.item_status AS found_status
         FROM matches m
         JOIN items lost
             ON lost.item_id = m.lost_item_id
         JOIN items found
             ON found.item_id = m.found_item_id
         WHERE m.lost_item_id = ?
            OR m.found_item_id = ?
         FOR UPDATE",
        [$itemId, $itemId]
    )->fetchAll(PDO::FETCH_ASSOC);

    // Protect approved and completed handovers.
    foreach ($matches as $match) {
        if (
            $match['lost_status'] === 'claimed' ||
            $match['found_status'] === 'claimed'
        ) {
            throw new DomainException(
                'This report is linked to an approved claim '
                . 'awaiting handover. Contact campus staff.'
            );
        }

        if (
            $match['lost_status'] === 'returned' &&
            $match['found_status'] === 'returned'
        ) {
            throw new DomainException(
                'Completed recovery history cannot be removed.'
            );
        }
    }

    $log = new ActivityLog($db);

    // Remove obsolete pairs and preserve their audit history.
    foreach ($matches as $match) {
        $matchId = (int) $match['match_id'];

        $stmt = claim_sql(
            $db,
            "DELETE FROM matches WHERE match_id = ?",
            [$matchId]
        );

        if ($stmt->rowCount() !== 1) {
            throw new DomainException(
                'The confirmed match has changed. Please try again.'
            );
        }

        $log->create([
            'user_id' => $actorId,
            'item_id' => (int) $match['found_item_id'],
            'action' => 'Match #' . $matchId
                . ' removed from lost item #'
                . $match['lost_item_id']
                . ' due to ' . $reason
        ]);
    }
}