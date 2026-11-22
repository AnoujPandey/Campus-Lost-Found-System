<?php

class ItemMatcher
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Find possible matches for a lost or found item
    public function findMatches(
        int $itemId,
        int $limit = 10,
        int $minimumScore = 40
    ): array {
        // Get the original item
        $sql = "SELECT * FROM items
                WHERE item_id = :item_id
                AND item_status = 'active'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':item_id' => $itemId]);

        $original = $stmt->fetch();

        if (!$original) {
            return [];
        }

        // Search for the opposite item type
        $oppositeType = $original['item_type'] === 'lost'
            ? 'found'
            : 'lost';

        $sql = "SELECT items.*,
                       categories.category_name,
                       locations.location_name
                FROM items
                JOIN categories
                    ON items.category_id = categories.category_id
                JOIN locations
                    ON items.location_id = locations.location_id
                WHERE items.item_type = :item_type
                AND items.item_status = 'active'
                AND items.item_id != :item_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':item_type' => $oppositeType,
            ':item_id' => $itemId
        ]);

        $candidates = $stmt->fetchAll();

        // Calculate scores for each possible match
        foreach ($candidates as &$candidate) {
            $score = 0;

            // Same category: 30 points
            if ($original['category_id'] == $candidate['category_id']) {
                $score += 30;
            }

            // Same location: 25 points
            if ($original['location_id'] == $candidate['location_id']) {
                $score += 25;
            }

            // Similar item names: up to 25 points
            similar_text(
                strtolower($original['item_name']),
                strtolower($candidate['item_name']),
                $nameSimilarity
            );

            $score += (int) round($nameSimilarity * 0.25);

            // Similar descriptions: up to 10 points
            similar_text(
                strtolower($original['description'] ?? ''),
                strtolower($candidate['description'] ?? ''),
                $descriptionSimilarity
            );

            $score += (int) round($descriptionSimilarity * 0.10);

            // Date closeness: up to 10 points
            $date1 = new DateTime($original['date_lost_found']);
            $date2 = new DateTime($candidate['date_lost_found']);

            $daysDifference = $date1->diff($date2)->days;

            if ($daysDifference <= 7) {
                $score += 10;
            } elseif ($daysDifference <= 30) {
                $score += 7;
            } elseif ($daysDifference <= 90) {
                $score += 4;
            } else {
                $score += 1;
            }

            $candidate['match_score'] = $score;
            $candidate['date_difference'] = $daysDifference;
        }

        unset($candidate);

        // Keep matches above the minimum score
        $candidates = array_filter(
            $candidates,
            fn($item) => $item['match_score'] >= $minimumScore
        );

        // Highest scores first
        usort($candidates, function ($a, $b) {
            return $b['match_score'] <=> $a['match_score'];
        });

        return array_slice($candidates, 0, max(1, min($limit, 50)));
    }
}