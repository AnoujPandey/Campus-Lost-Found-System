<?php
declare(strict_types=1);
class Claim
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Create a new claim
    public function create(
        int $itemId,
        int $claimantId,
        string $proofDescription
    ): int {

        $proofDescription = trim($proofDescription);

        if ($proofDescription === '') {
            throw new InvalidArgumentException(
                "Proof description is required."
            );
        }

        $this->db->beginTransaction();

        try {

            // Find and lock the item
            $sql = "SELECT user_id, item_type, item_status
                    FROM items
                    WHERE item_id = :item_id
                    FOR UPDATE";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':item_id' => $itemId]);

            $item = $stmt->fetch();

            if (!$item) {
                throw new RuntimeException("Item not found.");
            }

            // Only active found items can be claimed
            if (
                $item['item_type'] !== 'found' ||
                $item['item_status'] !== 'active'
            ) {
                throw new RuntimeException(
                    "This item is not available for claiming."
                );
            }

            // Prevent users from claiming their own items
            if ((int) $item['user_id'] === $claimantId) {
                throw new RuntimeException(
                    "You cannot claim your own item."
                );
            }

            // Prevent duplicate pending claims
            $sql = "SELECT claim_id
                    FROM claims
                    WHERE item_id = :item_id
                      AND claimant_id = :claimant_id
                      AND claim_status = 'pending'";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':item_id' => $itemId,
                ':claimant_id' => $claimantId
            ]);

            if ($stmt->fetch()) {
                throw new RuntimeException(
                    "You already have a pending claim for this item."
                );
            }

            // Insert the claim
            $sql = "INSERT INTO claims
                    (item_id, claimant_id, proof_description)
                    VALUES
                    (:item_id, :claimant_id, :proof_description)";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':item_id' => $itemId,
                ':claimant_id' => $claimantId,
                ':proof_description' => $proofDescription
            ]);

            $claimId = (int) $this->db->lastInsertId();

            $this->db->commit();

            return $claimId;

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    // Find a claim by its ID
    public function getById(int $claimId): array|false
    {
        $sql = "SELECT *
                FROM claims
                WHERE claim_id = :claim_id";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':claim_id' => $claimId
        ]);

        return $stmt->fetch();
    }

    // Get all claims submitted for an item
    public function getByItemId(int $itemId): array
    {
        $sql = "SELECT claims.*,
                       users.full_name,
                       users.student_id
                FROM claims
                INNER JOIN users
                    ON claims.claimant_id = users.user_id
                WHERE claims.item_id = :item_id
                ORDER BY claims.created_at DESC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':item_id' => $itemId
        ]);

        return $stmt->fetchAll();
    }

    // Get claims by their status
    public function getByStatus(string $status): array
    {
        $allowedStatuses = [
            'pending',
            'approved',
            'rejected',
            'cancelled'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            throw new InvalidArgumentException("Invalid claim status.");
        }

        $sql = "SELECT claims.*,
                       users.full_name,
                       users.student_id,
                       items.item_name
                FROM claims
                INNER JOIN users
                    ON claims.claimant_id = users.user_id
                INNER JOIN items
                    ON claims.item_id = items.item_id
                WHERE claims.claim_status = :status
                ORDER BY claims.created_at DESC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':status' => $status
        ]);

        return $stmt->fetchAll();
    }

    // Approve or reject a claim
    public function review(
        int $claimId,
        int $reviewerId,
        string $decision,
        ActivityLog $activityLog
    ): bool {

        // Validate the review decision
        $allowedDecisions = ['approved', 'rejected'];

        if (!in_array($decision, $allowedDecisions, true)) {
            throw new InvalidArgumentException("Invalid review decision.");
        }

        // Check reviewer permissions
        $sql = "SELECT roles.role_name, users.is_active
                FROM users
                INNER JOIN roles
                    ON users.role_id = roles.role_id
                WHERE users.user_id = :reviewer_id";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':reviewer_id' => $reviewerId
        ]);

        $reviewer = $stmt->fetch();

        if (
            !$reviewer ||
            (int) $reviewer['is_active'] !== 1 ||
            !in_array($reviewer['role_name'], ['admin', 'staff'], true)
        ) {
            throw new RuntimeException("Unauthorized reviewer.");
        }

        // Start a database transaction
        $this->db->beginTransaction();

        try {

            // Find and lock the claim
            $sql = "SELECT *
                    FROM claims
                    WHERE claim_id = :claim_id
                    FOR UPDATE";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                ':claim_id' => $claimId
            ]);

            $claim = $stmt->fetch();

            if (!$claim) {
                throw new RuntimeException("Claim not found.");
            }

            if ($claim['claim_status'] !== 'pending') {
                throw new RuntimeException("This claim has already been reviewed.");
            }

            // Find and lock the related item
            $sql = "SELECT *
                    FROM items
                    WHERE item_id = :item_id
                    FOR UPDATE";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                ':item_id' => $claim['item_id']
            ]);

            $item = $stmt->fetch();

            if (!$item) {
                throw new RuntimeException("Item not found.");
            }

            // Check whether the item can be approved
            if ($decision === 'approved') {

                if (
                    $item['item_type'] !== 'found' ||
                    $item['item_status'] !== 'active'
                ) {
                    throw new RuntimeException("This item cannot be approved.");
                }

                // Update item status
                $sql = "UPDATE items
                        SET item_status = 'claimed'
                        WHERE item_id = :item_id";

                $stmt = $this->db->prepare($sql);

                $stmt->execute([
                    ':item_id' => $claim['item_id']
                ]);
            }

            // Update claim status
            $sql = "UPDATE claims
                    SET claim_status = :decision,
                        reviewed_by = :reviewer_id,
                        reviewed_at = CURRENT_TIMESTAMP
                    WHERE claim_id = :claim_id";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                ':decision' => $decision,
                ':reviewer_id' => $reviewerId,
                ':claim_id' => $claimId
            ]);

            // Record the activity
            $activityLog->create([
                'user_id' => $reviewerId,
                'item_id' => (int) $claim['item_id'],
                'action' => 'Claim ' . $decision,
                'old_status' => 'pending',
                'new_status' => $decision
            ]);

            // Commit all changes
            $this->db->commit();

            return true;

        } catch (Throwable $e) {

            // Roll back if anything fails
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}