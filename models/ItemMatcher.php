<?php

declare(strict_types=1);

require_once __DIR__ . '/ActivityLog.php';
require_once __DIR__ . '/../includes/claim-access.php';

class ItemMatcher
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // =====================================
    // 1. Find possible matches
    // =====================================

    public function findMatches(
        int $itemId,
        int $limit = 10,
        int $minimumScore = 40
    ): array {

        $limit = max(1, min($limit, 50));
        $minimumScore = max(0, min($minimumScore, 100));

        // Retrieve the original eligible item
        $item = claim_sql(
            $this->db,
            "SELECT items.*,
                    categories.category_name,
                    locations.location_name
             FROM items
             JOIN categories
                 ON items.category_id = categories.category_id
             JOIN locations
                 ON items.location_id = locations.location_id
             WHERE items.item_id = ?
               AND items.item_status = 'active'
               AND (items.item_type = 'lost' OR items.verification_status = 'verified')
               AND (
                   items.item_type = 'lost'
                   OR items.created_at > NOW() - INTERVAL 30 DAY
               )",
            [$itemId]
        )->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            return [];
        }

        $oppositeType = $item['item_type'] === 'lost'
            ? 'found'
            : 'lost';

        // Retrieve eligible opposite-type reports
        $candidates = claim_sql(
            $this->db,
            "SELECT items.*,
                    categories.category_name,
                    locations.location_name
             FROM items
             JOIN categories
                 ON items.category_id = categories.category_id
             JOIN locations
                 ON items.location_id = locations.location_id
             WHERE items.item_type = ?
               AND items.item_status = 'active'
               AND (items.item_type = 'lost' OR items.verification_status = 'verified')
               AND items.item_id <> ?
               AND (
                   items.item_type = 'lost'
                   OR items.created_at > NOW() - INTERVAL 30 DAY
               )",
            [$oppositeType, $itemId]
        )->fetchAll(PDO::FETCH_ASSOC);

        $matches = [];

        foreach ($candidates as $candidate) {

            $score = 0;
            $reasons = [];

            // Category: maximum 30 points
            if ($item['category_id'] == $candidate['category_id']) {

                $score += 30;
                $reasons[] = 'Same category';
            }

            // Location: maximum 25 points
            if ($item['location_id'] == $candidate['location_id']) {

                $score += 25;
                $reasons[] = 'Same location';
            }

            // Item name: maximum 25 points
            $nameSimilarity = $this->calculateSimilarity(
                $item['item_name'],
                $candidate['item_name']
            );

            $score += (int) round(
                ($nameSimilarity / 100) * 25
            );

            if ($nameSimilarity >= 50) {
                $reasons[] = 'Similar item name';
            }

            // Description: maximum 10 points
            $descriptionSimilarity = $this->calculateSimilarity(
                $item['description'] ?? '',
                $candidate['description'] ?? ''
            );

            $score += (int) round(
                ($descriptionSimilarity / 100) * 10
            );

            if ($descriptionSimilarity >= 50) {
                $reasons[] = 'Similar description';
            }

            // Date proximity: maximum 10 points
            $dateScore = $this->calculateDateScore(
                $item['date_lost_found'],
                $candidate['date_lost_found']
            );

            $score += $dateScore;

            if ($dateScore > 0) {
                $reasons[] = 'Dates are close';
            }

            // Save qualifying suggestions
            if ($score >= $minimumScore) {

                $candidate['match_score'] = $score;
                $candidate['match_reasons'] = $reasons;

                $matches[] = $candidate;
            }
        }

        // Sort by highest score, then lowest item ID.
        if (!empty($matches)) {

            $scores = array_column($matches, 'match_score');
            $ids = array_column($matches, 'item_id');

            array_multisort(
                $scores, SORT_DESC, SORT_NUMERIC,
                $ids, SORT_ASC, SORT_NUMERIC,
                $matches
            );
        }

        return array_slice($matches, 0, $limit);
    }

    // =====================================
    // 2. Calculate text similarity
    // =====================================

    private function calculateSimilarity(
        string $text1,
        string $text2
    ): float {

        $text1 = $this->normalizeText($text1);
        $text2 = $this->normalizeText($text2);

        if ($text1 === '' || $text2 === '') {
            return 0;
        }

        if ($text1 === $text2) {
            return 100;
        }

        $text1 = mb_substr($text1, 0, 300, 'UTF-8');
        $text2 = mb_substr($text2, 0, 300, 'UTF-8');

        similar_text($text1, $text2, $percentage);

        return $percentage;
    }

    // =====================================
    // 3. Normalize text
    // =====================================

    private function normalizeText(string $text): string
    {
        $text = mb_strtolower(trim($text), 'UTF-8');

        $text = preg_replace(
            '/[^\p{L}\p{N}\s]/u',
            ' ',
            $text
        ) ?? '';

        return trim(
            preg_replace('/\s+/', ' ', $text) ?? ''
        );
    }

    // =====================================
    // 4. Calculate date score
    // =====================================

    private function calculateDateScore(
        string $date1,
        string $date2
    ): int {

        $firstDate = new DateTimeImmutable($date1);
        $secondDate = new DateTimeImmutable($date2);

        $days = (int) $firstDate
            ->diff($secondDate)
            ->days;

        return match (true) {

            $days <= 1  => 10,
            $days <= 3  => 8,
            $days <= 7  => 5,
            $days <= 14 => 2,

            default => 0
        };
    }

    // =====================================
    // 5. Confirm a match
    // =====================================

    public function confirmMatch(
        int $lostId,
        int $foundId,
        int $staffId
    ): int {

        // Only authorized staff can confirm matches
        claim_actor($this->db, $staffId, true);

        if (
            $lostId < 1 ||
            $foundId < 1 ||
            $lostId === $foundId
        ) {
            throw new InvalidArgumentException(
                'Select two different valid reports.'
            );
        }

        $this->db->beginTransaction();

        try {

            // Lock both reports
            $rows = claim_sql(
                $this->db,
                "SELECT item_id,
                        item_type,
                        item_status,
                        verification_status,
                        created_at <= NOW() - INTERVAL 30 DAY AS due
                 FROM items
                 WHERE item_id IN (?, ?)
                 ORDER BY item_id
                 FOR UPDATE",
                [$lostId, $foundId]
            )->fetchAll(PDO::FETCH_ASSOC);

            $items = array_column(
                $rows,
                null,
                'item_id'
            );

            // Validate the selected pair
            if (
                !isset($items[$lostId], $items[$foundId]) ||
                $items[$lostId]['item_type'] !== 'lost' ||
                $items[$foundId]['item_type'] !== 'found' ||
                $items[$lostId]['item_status'] !== 'active' ||
                $items[$foundId]['item_status'] !== 'active' ||
                $items[$foundId]['verification_status'] !== 'verified' ||
                (int) $items[$foundId]['due']
            ) {
                throw new DomainException(
                    'Both reports must be eligible active lost and found items.'
                );
            }

            // Prevent multiple confirmed pairs
            $existing = claim_sql(
                $this->db,
                "SELECT match_id
                 FROM matches
                 WHERE lost_item_id = ?
                    OR found_item_id = ?
                 FOR UPDATE",
                [$lostId, $foundId]
            )->fetch();

            if ($existing) {
                throw new DomainException(
                    'A confirmed match already exists. Remove the previous match first.'
                );
            }

            // Save confirmed match
            claim_sql(
                $this->db,
                "INSERT INTO matches
                 (lost_item_id, found_item_id, matched_by)
                 VALUES (?, ?, ?)",
                [$lostId, $foundId, $staffId]
            );

            $matchId = (int) $this->db->lastInsertId();

            // Record activity
            $log = new ActivityLog($this->db);

            $log->create([
                'user_id' => $staffId,
                'item_id' => $foundId,
                'action' => 'Match #' . $matchId .
                    ' confirmed with lost item #' . $lostId
            ]);

            $this->db->commit();

            return $matchId;

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    // =====================================
    // 6. Retrieve confirmed matches
    // =====================================

    public function getConfirmedForItem(int $itemId): array
    {
        return claim_sql(
            $this->db,
            "SELECT matches.*,
                    lost.item_name AS lost_name,
                    found.item_name AS found_name,
                    lost.item_status AS lost_status,
                    found.item_status AS found_status
             FROM matches
             JOIN items lost
                 ON lost.item_id = matches.lost_item_id
             JOIN items found
                 ON found.item_id = matches.found_item_id
             WHERE matches.lost_item_id = ?
                OR matches.found_item_id = ?
             ORDER BY matches.match_id DESC",
            [$itemId, $itemId]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    // =====================================
    // 7. Remove an incorrect match
    // =====================================

    public function removeMatch(
        int $matchId,
        int $staffId
    ): void {

        claim_actor($this->db, $staffId, true);

        // Retrieve the selected match
        $match = claim_sql(
            $this->db,
            "SELECT *
             FROM matches
             WHERE match_id = ?",
            [$matchId]
        )->fetch(PDO::FETCH_ASSOC);

        if (!$match) {
            throw new DomainException('Match not found.');
        }

        $this->db->beginTransaction();

        try {

            // Lock both related items
            $statuses = claim_sql(
                $this->db,
                "SELECT item_status
                 FROM items
                 WHERE item_id IN (?, ?)
                 ORDER BY item_id
                 FOR UPDATE",
                [
                    $match['lost_item_id'],
                    $match['found_item_id']
                ]
            )->fetchAll(PDO::FETCH_COLUMN);

            // Protect approved and completed handovers
            if (
                in_array('claimed', $statuses, true) ||
                in_array('returned', $statuses, true)
            ) {
                throw new DomainException(
                    'A match involved in an approved or completed handover cannot be removed.'
                );
            }

            // Delete confirmed match
            $statement = claim_sql(
                $this->db,
                "DELETE FROM matches
                 WHERE match_id = ?",
                [$matchId]
            );

            if ($statement->rowCount() !== 1) {
                throw new DomainException(
                    'Match no longer exists.'
                );
            }

            // Record removal
            $log = new ActivityLog($this->db);

            $log->create([
                'user_id' => $staffId,
                'item_id' => (int) $match['found_item_id'],
                'action' => 'Match #' . $matchId .
                    ' removed from lost item #' .
                    $match['lost_item_id']
            ]);

            $this->db->commit();

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}