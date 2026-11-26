<?php

declare(strict_types=1);

require_once __DIR__ . '/ActivityLog.php';
require_once __DIR__ . '/../includes/claim-access.php';

class Claim
{
    private PDO $db;

    public const MAX_PROOF_LENGTH = 4000;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // =========================================
    // Validate multilingual ownership proof
    // =========================================

    private function validateProof(string $description): string
    {
        $proof = trim($description);

        if ($proof === '') {
            throw new InvalidArgumentException(
                'Enter proof of ownership.'
            );
        }

        // Reject invalid UTF-8 input.
        if (!mb_check_encoding($proof, 'UTF-8')) {
            throw new InvalidArgumentException(
                'Ownership proof contains invalid text.'
            );
        }

        // Match the length measurement used by HTML maxlength
        // and JavaScript string.length.
        $length = intdiv(
            strlen(
                mb_convert_encoding(
                    $proof,
                    'UTF-16LE',
                    'UTF-8'
                )
            ),
            2
        );

        if ($length > self::MAX_PROOF_LENGTH) {
            throw new InvalidArgumentException(
                'Ownership proof must not exceed '
                . self::MAX_PROOF_LENGTH
                . ' characters.'
            );
        }

        return $proof;
    }

    // =========================================
    // Lock an item during a transaction
    // =========================================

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
        )->fetch();

        if (!$item) {
            throw new DomainException('Item not found.');
        }

        return $item;
    }

    // =========================================
    // Lock a pending claim
    // =========================================

    private function lockClaim(int $claimId): array
    {
        $claim = claim_sql(
            $this->db,
            "SELECT *
             FROM claims
             WHERE claim_id = ?
             FOR UPDATE",
            [$claimId]
        )->fetch();

        if (!$claim || $claim['claim_status'] !== 'pending') {
            throw new DomainException(
                'This claim is no longer pending.'
            );
        }

        return $claim;
    }

    // =========================================
    // 1. Create a new ownership claim
    // =========================================

    public function create(
        int $itemId,
        int $claimantId,
        string $proofDescription
    ): int {
        // Validate multilingual ownership proof.
        $proof = $this->validateProof($proofDescription);

        // Verify that the claimant has an active account.
        claim_actor($this->db, $claimantId);

        return claim_transaction(
            $this->db,
            function () use (
                $itemId,
                $claimantId,
                $proof
            ): int {

                $item = $this->lockItem($itemId);

                // Only active, non-expired found items.
                if (
                    $item['item_type'] !== 'found' ||
                    $item['item_status'] !== 'active' ||
                    (int) $item['due']
                ) {
                    throw new DomainException(
                        'This item cannot be claimed.'
                    );
                }

                // Prevent claiming one's own report.
                if ((int) $item['user_id'] === $claimantId) {
                    throw new DomainException(
                        'You cannot claim your own report.'
                    );
                }

                // Prevent duplicate pending claims.
                $duplicate = claim_sql(
                    $this->db,
                    "SELECT claim_id
                     FROM claims
                     WHERE item_id = ?
                       AND claimant_id = ?
                       AND claim_status = 'pending'
                     FOR UPDATE",
                    [$itemId, $claimantId]
                )->fetch();

                if ($duplicate) {
                    throw new DomainException(
                        'You already have a pending claim.'
                    );
                }

                // Insert the claim.
                claim_sql(
                    $this->db,
                    "INSERT INTO claims
                        (item_id, claimant_id, proof_description)
                     VALUES (?, ?, ?)",
                    [$itemId, $claimantId, $proof]
                );

                $claimId = (int) $this->db->lastInsertId();

                // Record claim submission.
                $log = new ActivityLog($this->db);

                $log->create([
                    'user_id' => $claimantId,
                    'item_id' => $itemId,
                    'action' => 'Claim submitted #' . $claimId,
                    'new_status' => 'pending'
                ]);

                return $claimId;
            }
        );
    }

    // =========================================
    // 2. Retrieve a specific claim
    // =========================================

    public function getById(int $claimId): array|false
    {
        return claim_sql(
            $this->db,
            "SELECT *
             FROM claims
             WHERE claim_id = ?",
            [$claimId]
        )->fetch();
    }

    // =========================================
    // 3. Retrieve all claims for an item
    // =========================================

    public function getByItemId(int $itemId): array
    {
        return claim_sql(
            $this->db,
            "SELECT claims.*,
                    users.full_name,
                    users.student_id
             FROM claims
             JOIN users
                 ON claims.claimant_id = users.user_id
             WHERE claims.item_id = ?
             ORDER BY claim_id DESC",
            [$itemId]
        )->fetchAll();
    }

    // =========================================
    // 4. Retrieve claims submitted by a user
    // =========================================

    public function getByClaimantId(int $claimantId): array
    {
        return claim_sql(
            $this->db,
            "SELECT claims.*,
                    items.item_name,
                    items.item_status
             FROM claims
             JOIN items
                 ON claims.item_id = items.item_id
             WHERE claims.claimant_id = ?
             ORDER BY claim_id DESC",
            [$claimantId]
        )->fetchAll();
    }

    // =========================================
    // 5. Retrieve claims according to status
    // =========================================

    public function getByStatus(string $status): array
    {
        $allowed = [
            'pending',
            'approved',
            'rejected',
            'cancelled'
        ];

        if (!in_array($status, $allowed, true)) {
            throw new InvalidArgumentException(
                'Invalid claim status.'
            );
        }

        return claim_sql(
            $this->db,
            "SELECT claims.*,
                    users.full_name,
                    users.student_id,
                    items.item_name,
                    items.item_status
             FROM claims
             JOIN users
                 ON claims.claimant_id = users.user_id
             JOIN items
                 ON claims.item_id = items.item_id
             WHERE claims.claim_status = ?
             ORDER BY claim_id DESC",
            [$status]
        )->fetchAll();
    }

    // =========================================
    // 6. Cancel a user's own pending claim
    // =========================================

    public function cancel(
        int $claimId,
        int $claimantId
    ): void {
        claim_actor($this->db, $claimantId);

        $original = $this->getById($claimId);

        if (
            !$original ||
            (int) $original['claimant_id'] !== $claimantId
        ) {
            throw new DomainException('Claim not found.');
        }

        claim_transaction(
            $this->db,
            function () use (
                $claimId,
                $claimantId,
                $original
            ): void {

                $itemId = (int) $original['item_id'];

                $this->lockItem($itemId);

                $claim = $this->lockClaim($claimId);

                // Verify claim ownership.
                if ((int) $claim['claimant_id'] !== $claimantId) {
                    throw new DomainException('Access denied.');
                }

                // Cancel the claim.
                claim_sql(
                    $this->db,
                    "UPDATE claims
                     SET claim_status = 'cancelled'
                     WHERE claim_id = ?",
                    [$claimId]
                );

                // Record cancellation.
                $log = new ActivityLog($this->db);

                $log->create([
                    'user_id' => $claimantId,
                    'item_id' => $itemId,
                    'action' => 'Claim cancelled #' . $claimId,
                    'old_status' => 'pending',
                    'new_status' => 'cancelled'
                ]);
            }
        );
    }

    // =========================================
    // 7. Staff approval and rejection
    // =========================================

    public function review(
        int $claimId,
        int $reviewerId,
        string $decision,
        ActivityLog $activityLog
    ): bool {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw new InvalidArgumentException(
                'Invalid decision.'
            );
        }

        // Only active staff and administrators can review.
        claim_actor($this->db, $reviewerId, true);

        $original = $this->getById($claimId);

        if (!$original) {
            throw new DomainException('Claim not found.');
        }

        return claim_transaction(
            $this->db,
            function () use (
                $claimId,
                $reviewerId,
                $decision,
                $activityLog,
                $original
            ): bool {

                $itemId = (int) $original['item_id'];

                // Lock the item and claim.
                $item = $this->lockItem($itemId);
                $claim = $this->lockClaim($claimId);

                // Prevent reviewing one's own claim.
                if ((int) $claim['claimant_id'] === $reviewerId) {
                    throw new DomainException(
                        'You cannot review your own claim.'
                    );
                }

                // Handle approval.
                if ($decision === 'approved') {

                    if (
                        $item['item_type'] !== 'found' ||
                        $item['item_status'] !== 'active' ||
                        (int) $item['due']
                    ) {
                        throw new DomainException(
                            'This item cannot be approved.'
                        );
                    }

                    // Verify active claimant.
                    claim_actor(
                        $this->db,
                        (int) $claim['claimant_id']
                    );

                    // =====================================
                    // Confirmed match consistency
                    // =====================================

                    $matches = claim_sql(
                        $this->db,
                        "SELECT matches.match_id,
                                lost.user_id AS lost_owner_id,
                                lost.item_type AS lost_type,
                                lost.item_status AS lost_status
                         FROM matches
                         JOIN items lost
                             ON lost.item_id = matches.lost_item_id
                         WHERE matches.found_item_id = ?
                         FOR UPDATE",
                        [$itemId]
                    )->fetchAll(PDO::FETCH_ASSOC);

                    // Prevent inconsistent multiple matches.
                    if (count($matches) > 1) {
                        throw new DomainException(
                            'Multiple confirmed matches exist. '
                            . 'Review the matches before approving this claim.'
                        );
                    }

                    if ($matches) {
                        $match = $matches[0];

                        // Verify the matched report is eligible.
                        if (
                            $match['lost_type'] !== 'lost' ||
                            $match['lost_status'] !== 'active'
                        ) {
                            throw new DomainException(
                                'The confirmed lost report is no longer eligible. '
                                . 'Review the match before approving this claim.'
                            );
                        }

                        // Prevent conflicting ownership approval.
                        if (
                            (int) $match['lost_owner_id'] !==
                            (int) $claim['claimant_id']
                        ) {
                            throw new DomainException(
                                'Claimant does not own the confirmed lost report. '
                                . 'Review or remove the confirmed match '
                                . 'before approving this claim.'
                            );
                        }
                    }

                    // Change item status.
                    claim_sql(
                        $this->db,
                        "UPDATE items
                         SET item_status = 'claimed'
                         WHERE item_id = ?",
                        [$itemId]
                    );

                    // Log item status change.
                    $activityLog->create([
                        'user_id' => $reviewerId,
                        'item_id' => $itemId,
                        'action' => 'Item claimed',
                        'old_status' => 'active',
                        'new_status' => 'claimed'
                    ]);

                    // Retrieve competing pending claims.
                    $others = claim_sql(
                        $this->db,
                        "SELECT claim_id
                         FROM claims
                         WHERE item_id = ?
                           AND claim_id <> ?
                           AND claim_status = 'pending'
                         FOR UPDATE",
                        [$itemId, $claimId]
                    )->fetchAll();

                    // Reject competing claims.
                    claim_sql(
                        $this->db,
                        "UPDATE claims
                         SET claim_status = 'rejected',
                             reviewed_by = ?,
                             reviewed_at = NOW()
                         WHERE item_id = ?
                           AND claim_id <> ?
                           AND claim_status = 'pending'",
                        [$reviewerId, $itemId, $claimId]
                    );

                    // Log competing claim rejections.
                    foreach ($others as $other) {
                        $activityLog->create([
                            'user_id' => $reviewerId,
                            'item_id' => $itemId,
                            'action' => 'Competing claim rejected #'
                                . $other['claim_id'],
                            'old_status' => 'pending',
                            'new_status' => 'rejected'
                        ]);
                    }
                }

                // Save staff decision.
                claim_sql(
                    $this->db,
                    "UPDATE claims
                     SET claim_status = ?,
                         reviewed_by = ?,
                         reviewed_at = NOW()
                     WHERE claim_id = ?",
                    [$decision, $reviewerId, $claimId]
                );

                // Record claim review.
                $activityLog->create([
                    'user_id' => $reviewerId,
                    'item_id' => $itemId,
                    'action' => 'Claim ' . $decision . ' #' . $claimId,
                    'old_status' => 'pending',
                    'new_status' => $decision
                ]);

                return true;
            }
        );
    }
}