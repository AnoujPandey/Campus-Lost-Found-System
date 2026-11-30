<?php

declare(strict_types=1);

require_once __DIR__ . '/ActivityLog.php';
require_once __DIR__ . '/../includes/claim-access.php';
require_once __DIR__ . '/../includes/match-lifecycle.php';

class ItemLifecycle
{
    private PDO $db;
    private ActivityLog $log;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->log = new ActivityLog($db);
    }

    // Lock an item during a transaction
    private function lockItem(int $itemId): array
    {
        $item = claim_sql(
            $this->db,
            "SELECT *,
                    created_at <= NOW() - INTERVAL 30 DAY AS due
             FROM items
             WHERE item_id = ?
             FOR UPDATE",
            [$itemId]
        )->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            throw new DomainException('Item not found.');
        }

        return $item;
    }

    // Update item status and record activity
    private function changeStatus(
        int $itemId,
        int $staffId,
        string $oldStatus,
        string $newStatus,
        string $action
    ): void {
        $stmt = claim_sql(
            $this->db,
            "UPDATE items
             SET item_status = ?
             WHERE item_id = ?
               AND item_status = ?",
            [$newStatus, $itemId, $oldStatus]
        );

        if ($stmt->rowCount() !== 1) {
            throw new DomainException(
                'Item status has changed. Please try again.'
            );
        }

        $this->log->create([
            'user_id' => $staffId,
            'item_id' => $itemId,
            'action' => $action,
            'old_status' => $oldStatus,
            'new_status' => $newStatus
        ]);
    }

    // =====================================
    // 1. Mark a claimed item as returned
    // =====================================

    public function markReturned(
        int $itemId,
        int $staffId
    ): void {
        claim_actor($this->db, $staffId, true);

        $this->db->beginTransaction();

        try {

            $item = $this->lockItem($itemId);

            if (
                $item['item_type'] !== 'found' ||
                $item['item_status'] !== 'claimed'
            ) {
                throw new DomainException(
                    'Only claimed found items can be returned.'
                );
            }

            // Verify exactly one approved claim
            $claims = claim_sql(
                $this->db,
                "SELECT claim_id, claimant_id
                 FROM claims
                 WHERE item_id = ?
                   AND claim_status = 'approved'
                 FOR UPDATE",
                [$itemId]
            )->fetchAll(PDO::FETCH_ASSOC);

            if (count($claims) !== 1) {
                throw new DomainException(
                    'A valid approved claim is required.'
                );
            }

            $claim = $claims[0];

            // Mark the found item as returned
            $this->changeStatus(
                $itemId,
                $staffId,
                'claimed',
                'returned',
                'Item returned to approved claimant'
            );

            // Retrieve the confirmed lost report
            $match = claim_sql(
                $this->db,
                "SELECT lost_item_id
                 FROM matches
                 WHERE found_item_id = ?",
                [$itemId]
            )->fetch(PDO::FETCH_ASSOC);

            // Resolve related lost report if ownership matches
            if ($match) {
                $lostId = (int) $match['lost_item_id'];
                $lostItem = $this->lockItem($lostId);

                if (
                    $lostItem['item_type'] === 'lost' &&
                    $lostItem['item_status'] === 'active' &&
                    (int) $lostItem['user_id'] ===
                        (int) $claim['claimant_id']
                ) {
                    $this->changeStatus(
                        $lostId,
                        $staffId,
                        'active',
                        'returned',
                        'Matched lost item recovered'
                    );
                }
            }

            // Preserve successful recovery history

            $this->db->commit();

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    // =====================================
    // 2. Retrieve items awaiting handover
    // =====================================

    public function getClaimedItems(): array
    {
        return claim_sql(
            $this->db,
            "SELECT items.*,
                    claims.claim_id,
                    users.full_name AS claimant_name,
                    users.student_id
             FROM items
             JOIN claims
                 ON items.item_id = claims.item_id
             JOIN users
                 ON claims.claimant_id = users.user_id
             WHERE items.item_type = 'found'
               AND items.item_status = 'claimed'
               AND claims.claim_status = 'approved'
             ORDER BY claims.reviewed_at ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    // =====================================
    // 3. Retrieve overdue found items
    // =====================================

    public function getDueItems(): array
    {
        return claim_sql(
            $this->db,
            "SELECT items.*,
                    categories.category_name,
                    locations.location_name,
                    TIMESTAMPDIFF(
                        DAY, items.created_at, NOW()
                    ) AS days_unclaimed
             FROM items
             JOIN categories
                 ON items.category_id = categories.category_id
             JOIN locations
                 ON items.location_id = locations.location_id
             WHERE items.item_type = 'found'
               AND items.item_status = 'active'
               AND items.created_at <= NOW() - INTERVAL 30 DAY
             ORDER BY items.created_at ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    // =====================================
    // 4. Expire an overdue found item
    // =====================================

    public function expireItem(
        int $itemId,
        int $staffId
    ): void {
        claim_actor($this->db, $staffId, true);

        $this->db->beginTransaction();

        try {

            $item = $this->lockItem($itemId);

            if (
                $item['item_type'] !== 'found' ||
                $item['item_status'] !== 'active' ||
                !(int) $item['due']
            ) {
                throw new DomainException(
                    'Item is not eligible for expiration.'
                );
            }

            // Release obsolete confirmed matches
            release_item_matches(
                $this->db,
                $itemId,
                $staffId,
                'item expiry'
            );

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

                $this->log->create([
                    'user_id' => $staffId,
                    'item_id' => $itemId,
                    'action' => 'Claim #' . $claimId
                        . ' cancelled due to item expiry',
                    'old_status' => 'pending',
                    'new_status' => 'cancelled'
                ]);
            }

            // Expire the found item
            $this->changeStatus(
                $itemId,
                $staffId,
                'active',
                'expired',
                'Item expired after 30 days'
            );

            $this->db->commit();

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    // Record a completed, authorized donation of an expired found item.
    public function markDonated(int $itemId, int $staffId): void
    {
        claim_actor($this->db, $staffId, true);

        $this->db->beginTransaction();

        try {
            $item = $this->lockItem($itemId);

            if (
                $item['item_type'] !== 'found' ||
                $item['item_status'] !== 'expired'
            ) {
                throw new DomainException(
                    'Only expired found items can be marked as donated.'
                );
            }

            $openClaims = claim_sql(
                $this->db,
                "SELECT claim_id FROM claims
                 WHERE item_id = ?
                   AND claim_status IN ('pending', 'approved')
                 FOR UPDATE",
                [$itemId]
            )->fetchAll(PDO::FETCH_ASSOC);

            if ($openClaims) {
                throw new DomainException(
                    'Resolve pending or approved claims before recording donation.'
                );
            }

            $this->changeStatus(
                $itemId,
                $staffId,
                'expired',
                'donated',
                'Expired found item marked as donated'
            );

            $this->db->commit();

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    // Staff verification makes a student-submitted found report public.
    public function verifyFoundReport(int $itemId, int $staffId): void
    {
        claim_actor($this->db, $staffId, true);
        $this->db->beginTransaction();
        try {
            $item = $this->lockItem($itemId);
            if ($item['item_type'] !== 'found' || $item['item_status'] !== 'pending_verification') {
                throw new DomainException('Only unverified student found reports can be verified.');
            }
            $this->changeStatus($itemId, $staffId, 'pending_verification', 'active', 'Student found report verified by staff');
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    // Record custody against an existing report, avoiding duplicate item records.
    public function recordPhysicalReceipt(int $itemId, int $staffId, string $storageLocation): void
    {
        claim_actor($this->db, $staffId, true);
        $storageLocation = trim($storageLocation);
        if ($storageLocation === '' || mb_strlen($storageLocation) > 150) {
            throw new InvalidArgumentException('Enter a storage location of up to 150 characters.');
        }
        $this->db->beginTransaction();
        try {
            $item = $this->lockItem($itemId);
            if ($item['item_type'] !== 'found' || !in_array($item['item_status'], ['active', 'pending_verification'], true)) {
                throw new DomainException('Only active or unverified found reports can be received.');
            }
            if (!empty($item['received_at'])) {
                throw new DomainException('Physical receipt has already been recorded for this report.');
            }
            if ($item['item_status'] === 'pending_verification') {
                $this->changeStatus($itemId, $staffId, 'pending_verification', 'active', 'Found report verified during physical receipt');
            }
            claim_sql(
                $this->db,
                "UPDATE items
                 SET received_by_staff_id = ?,
                     received_at = CURRENT_TIMESTAMP,
                     storage_location = ?
                 WHERE item_id = ? AND received_at IS NULL",
                [$staffId, $storageLocation, $itemId]
            );
            $this->log->create([
                'user_id' => $staffId,
                'item_id' => $itemId,
                'action' => 'Physical found item received; stored at ' . $storageLocation,
                'old_status' => 'active',
                'new_status' => 'active'
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

}
