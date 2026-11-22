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

        $limit = max(1, min($limit, 50));
        $minimumScore = max(0, min($minimumScore, 100));

        // Get the original active item
        $sql = "SELECT items.*,
                       categories.category_name,
                       locations.location_name
                FROM items
                JOIN categories
                    ON items.category_id = categories.category_id
                JOIN locations
                    ON items.location_id = locations.location_id
                WHERE items.item_id = :item_id
                  AND items.item_status = 'active'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':item_id' => $itemId]);

        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            return [];
        }

        // Search for the opposite item type
        $oppositeType = $item['item_type'] === 'lost'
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

        $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate matching scores
        $matches = [];

        foreach ($candidates as $candidate) {

            $score = 0;
            $reasons = [];

            // Same category: 30 points
            if ($item['category_id'] == $candidate['category_id']) {
                $score += 30;
                $reasons[] = 'Same category';
            }

            // Same location: 25 points
            if ($item['location_id'] == $candidate['location_id']) {
                $score += 25;
                $reasons[] = 'Same location';
            }

            // Similar item name: 25 points
            $nameSimilarity = $this->calculateSimilarity(
                $item['item_name'],
                $candidate['item_name']
            );

            $nameScore = (int) round(
                ($nameSimilarity / 100) * 25
            );

            $score += $nameScore;

            if ($nameSimilarity >= 50) {
                $reasons[] = 'Similar item name';
            }

            // Similar description: 10 points
            $descriptionSimilarity = $this->calculateSimilarity(
                $item['description'] ?? '',
                $candidate['description'] ?? ''
            );

            $descriptionScore = (int) round(
                ($descriptionSimilarity / 100) * 10
            );

            $score += $descriptionScore;

            if ($descriptionSimilarity >= 50) {
                $reasons[] = 'Similar description';
            }

            // Close reported dates: 10 points
            $dateScore = $this->calculateDateScore(
                $item['date_lost_found'],
                $candidate['date_lost_found']
            );

            $score += $dateScore;

            if ($dateScore > 0) {
                $reasons[] = 'Dates are close';
            }

            // Keep matches above the minimum score
            if ($score >= $minimumScore) {
                $candidate['match_score'] = $score;
                $candidate['match_reasons'] = $reasons;

                $matches[] = $candidate;
            }
        }

        // Sort by highest matching score
        usort($matches, function ($a, $b) {
            return $b['match_score'] <=> $a['match_score'];
        });

        return array_slice($matches, 0, $limit);
    }

    // Calculate text similarity as a percentage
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

        // Limit text length for comparison
        $text1 = mb_substr($text1, 0, 300, 'UTF-8');
        $text2 = mb_substr($text2, 0, 300, 'UTF-8');

        similar_text($text1, $text2, $percentage);

        return $percentage;
    }

    // Normalize text before comparing
    private function normalizeText(string $text): string
    {
        $text = mb_strtolower(trim($text), 'UTF-8');

        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);

        return preg_replace('/\s+/', ' ', $text) ?? '';
    }

    // Calculate date similarity (maximum 10 points)
    private function calculateDateScore(
        string $date1,
        string $date2
    ): int {

        $firstDate = new DateTimeImmutable($date1);
        $secondDate = new DateTimeImmutable($date2);

        $daysDifference = (int) $firstDate
            ->diff($secondDate)
            ->days;

        if ($daysDifference <= 1) {
            return 10;
        }

        if ($daysDifference <= 3) {
            return 8;
        }

        if ($daysDifference <= 7) {
            return 5;
        }

        if ($daysDifference <= 14) {
            return 2;
        }

        return 0;
    }
}
