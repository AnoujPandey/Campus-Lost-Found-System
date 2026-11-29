<?php

declare(strict_types=1);

require_once __DIR__ . '/ActivityLog.php';
require_once __DIR__ . '/../includes/claim-access.php';
require_once __DIR__ . '/../includes/match-lifecycle.php';
require_once __DIR__ . '/../includes/item-options.php';

class Item
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // 1. Create a lost or found item and record activity
    public function create(array $data): int
    {
        $actor = claim_actor(
            $this->db,
            (int) $data['user_id']
        );

        if (
            $data['item_type'] === 'lost' &&
            $actor['role_name'] !== 'user'
        ) {
            throw new DomainException(
                'Only students may report lost items.'
            );
        }

        // Student-submitted found reports remain hidden until staff verification.
        $initialStatus = (
            $data['item_type'] === 'found' &&
            $actor['role_name'] === 'user'
        ) ? 'pending_verification' : 'active';

        $this->db->beginTransaction();

        try {
            $data['category_id'] = item_resolve_choice($this->db, 'category', $data['category_id'], $data['custom_category'] ?? '');
            $data['location_id'] = item_resolve_choice($this->db, 'location', $data['location_id'], $data['custom_location'] ?? '');

            $sql = "INSERT INTO items
                    (user_id, category_id, location_id, item_name,
                     description, item_type, item_status, date_lost_found, image_path)
                    VALUES
                    (:user_id, :category_id, :location_id, :item_name,
                     :description, :item_type, :item_status, :date_lost_found, :image_path)";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                ':user_id' => $data['user_id'],
                ':category_id' => $data['category_id'],
                ':location_id' => $data['location_id'],
                ':item_name' => $data['item_name'],
                ':description' => $data['description'] ?? null,
                ':item_type' => $data['item_type'],
                ':item_status' => $initialStatus,
                ':date_lost_found' => $data['date_lost_found'],
                ':image_path' => $data['image_path'] ?? null
            ]);

            $itemId = (int) $this->db->lastInsertId();

            $log = new ActivityLog($this->db);

            $log->create([
                'user_id' => $data['user_id'],
                'item_id' => $itemId,
                'action' => $data['item_type'] === 'lost'
                    ? 'Lost item reported'
                    : 'Found item reported',
                'old_status' => null,
                'new_status' => $initialStatus
            ]);

            $this->db->commit();

            return $itemId;

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    // 2. Get all active items
    public function getAll(): array
    {
        $sql = "SELECT items.*,
                       categories.category_name,
                       locations.location_name
                FROM items
                JOIN categories
                    ON items.category_id = categories.category_id
                JOIN locations
                    ON items.location_id = locations.location_id
                WHERE items.item_status = 'active'
                ORDER BY items.created_at DESC";

        return $this->db->query($sql)->fetchAll();
    }

    // 3. Find an item by ID
    public function findById(int $itemId): array|false
    {
        $sql = "SELECT items.*,
                       categories.category_name,
                       locations.location_name,
                       receiving_staff.full_name AS received_by_name
                FROM items
                JOIN categories
                    ON items.category_id = categories.category_id
                JOIN locations
                    ON items.location_id = locations.location_id
                LEFT JOIN users AS receiving_staff
                    ON items.received_by_staff_id = receiving_staff.user_id
                WHERE items.item_id = :item_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':item_id' => $itemId]);

        return $stmt->fetch();
    }

    // 4. Search and filter active items
    public function search(array $filters = []): array
    {
        $sql = "SELECT items.*,
                       categories.category_name,
                       locations.location_name
                FROM items
                JOIN categories
                    ON items.category_id = categories.category_id
                JOIN locations
                    ON items.location_id = locations.location_id
                WHERE items.item_status = 'active'";

        $params = [];

        $keyword = $filters['keyword'] ?? '';

        if (is_string($keyword) && trim($keyword) !== '') {
            $keyword = trim($keyword);

            $sql .= " AND (
                items.item_name LIKE :name_keyword
                OR items.description LIKE :description_keyword
            )";

            $params[':name_keyword'] = '%' . $keyword . '%';
            $params[':description_keyword'] = '%' . $keyword . '%';
        }

        $type = $filters['type'] ?? '';

        if (is_string($type) && in_array($type, ['lost', 'found'], true)) {
            $sql .= " AND items.item_type = :type";
            $params[':type'] = $type;
        }

        foreach (['category_id', 'location_id'] as $field) {
            $value = filter_var(
                $filters[$field] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($value !== false && $value !== null && $value > 0) {
                $sql .= " AND items.$field = :$field";
                $params[":$field"] = $value;
            }
        }

        $sql .= " ORDER BY items.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    // 5. Update an active report owned by the user
    public function updateOwned(
        int $itemId,
        int $userId,
        array $data
    ): bool {
        $this->db->beginTransaction();

        try {
            $check = $this->db->prepare(
                "SELECT item_type, item_status FROM items
                 WHERE item_id = ? AND user_id = ? AND item_status IN ('active', 'pending_verification')
                 FOR UPDATE"
            );
            $check->execute([$itemId, $userId]);
            $existing = $check->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                $this->db->rollBack();
                return false;
            }

            $isFoundReport = $existing['item_type'] === 'found';
            $existingStatus = $existing['item_status'];

            $categoryId = item_resolve_choice($this->db, 'category', $data['category_id'], $data['custom_category'] ?? '');
            $locationId = item_resolve_choice($this->db, 'location', $data['location_id'], $data['custom_location'] ?? '');

            $stmt = $this->db->prepare(
                "UPDATE items
                 SET category_id = :category_id,
                     location_id = :location_id,
                     item_name = :item_name,
                     description = :description,
                     date_lost_found = :date_lost_found,
                     image_path = COALESCE(:image_path, image_path),
                     item_status = CASE
                         WHEN item_type = 'found' AND item_status = 'active'
                             THEN 'pending_verification'
                         ELSE item_status
                     END
                 WHERE item_id = :item_id
                   AND user_id = :user_id
                   AND item_status IN ('active', 'pending_verification')"
            );
            if ($isFoundReport && $existingStatus === 'active') {
                // A changed verified report must be reviewed again.
                release_item_matches(
                    $this->db,
                    $itemId,
                    $userId,
                    'found report update requiring reverification'
                );

                $pendingClaims = claim_sql(
                    $this->db,
                    "SELECT claim_id FROM claims
                     WHERE item_id = ? AND claim_status = 'pending'
                     FOR UPDATE",
                    [$itemId]
                )->fetchAll(PDO::FETCH_ASSOC);

                foreach ($pendingClaims as $claim) {
                    $claimId = (int) $claim['claim_id'];
                    claim_sql(
                        $this->db,
                        "UPDATE claims SET claim_status = 'cancelled'
                         WHERE claim_id = ? AND claim_status = 'pending'",
                        [$claimId]
                    );
                    (new ActivityLog($this->db))->create([
                        'user_id' => $userId,
                        'item_id' => $itemId,
                        'action' => 'Claim #' . $claimId . ' cancelled due to found report update',
                        'old_status' => 'pending',
                        'new_status' => 'cancelled'
                    ]);
                }
            }

            $stmt->execute([
                ':category_id' => $categoryId,
                ':location_id' => $locationId,
                ':item_name' => $data['item_name'],
                ':description' => $data['description'],
                ':date_lost_found' => $data['date_lost_found'],
                ':image_path' => $data['image_path'] ?? null,
                ':item_id' => $itemId,
                ':user_id' => $userId
            ]);

            if ($isFoundReport) {
                (new ActivityLog($this->db))->create([
                    'user_id' => $userId,
                    'item_id' => $itemId,
                    'action' => $existingStatus === 'active'
                        ? 'Found report updated; staff reverification required'
                        : 'Pending found report updated by owner',
                    'old_status' => $existingStatus,
                    'new_status' => $existingStatus === 'active'
                        ? 'pending_verification'
                        : 'pending_verification'
                ]);
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // 6. Close an owned report and release obsolete matches
    public function closeOwned(int $itemId, int $userId): bool
    {
        $this->db->beginTransaction();

        try {

            // Verify ownership and lock the report
            $item = claim_sql(
                $this->db,
                "SELECT item_id, item_status
                 FROM items
                 WHERE item_id = ?
                   AND user_id = ?
                   AND item_status IN ('active', 'pending_verification')
                 FOR UPDATE",
                [$itemId, $userId]
            )->fetch(PDO::FETCH_ASSOC);

            if (!$item) {
                $this->db->commit();

                return false;
            }

            // Release matches or block an unresolved handover
            release_item_matches(
                $this->db,
                $itemId,
                $userId,
                'report closure'
            );

            $log = new ActivityLog($this->db);

            // Retrieve pending claims
            $pendingClaims = claim_sql(
                $this->db,
                "SELECT claim_id
                 FROM claims
                 WHERE item_id = ?
                   AND claim_status = 'pending'
                 FOR UPDATE",
                [$itemId]
            )->fetchAll(PDO::FETCH_ASSOC);

            // Cancel pending claims
            foreach ($pendingClaims as $claim) {
                $claimId = (int) $claim['claim_id'];

                claim_sql(
                    $this->db,
                    "UPDATE claims
                     SET claim_status = 'cancelled'
                     WHERE claim_id = ?
                       AND claim_status = 'pending'",
                    [$claimId]
                );

                $log->create([
                    'user_id' => $userId,
                    'item_id' => $itemId,
                    'action' => 'Claim #' . $claimId
                        . ' cancelled due to report closure',
                    'old_status' => 'pending',
                    'new_status' => 'cancelled'
                ]);
            }

            // Close the report
            $stmt = claim_sql(
                $this->db,
                "UPDATE items
                 SET item_status = 'closed'
                 WHERE item_id = ?
                   AND user_id = ?
                   AND item_status = ?",
                [$itemId, $userId, $item['item_status']]
            );

            if ($stmt->rowCount() !== 1) {
                throw new DomainException(
                    'Unable to close this report.'
                );
            }

            // Record the status transition
            $log->create([
                'user_id' => $userId,
                'item_id' => $itemId,
                'action' => 'Item report closed by owner',
                'old_status' => $item['item_status'],
                'new_status' => 'closed'
            ]);

            $this->db->commit();

            return true;

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}