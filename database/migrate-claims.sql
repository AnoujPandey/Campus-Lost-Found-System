-- =========================================
-- Campus Lost & Found System
-- Claims Module Database Migration
-- =========================================

-- Update existing item statuses.

ALTER TABLE items
MODIFY COLUMN item_status ENUM(
    'active',
    'claimed',
    'returned',
    'closed',
    'expired',
    'donated'
) NOT NULL DEFAULT 'active';


-- 1. Claims Table

CREATE TABLE IF NOT EXISTS claims (
    claim_id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    claimant_id INT NOT NULL,

    proof_description TEXT NOT NULL,

    claim_status ENUM(
        'pending',
        'approved',
        'rejected',
        'cancelled'
    ) NOT NULL DEFAULT 'pending',

    reviewed_by INT NULL,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_claim_item_status (item_id, claim_status),
    INDEX idx_claimant (claimant_id),

    CONSTRAINT fk_claim_item
        FOREIGN KEY (item_id)
        REFERENCES items(item_id),

    CONSTRAINT fk_claim_user
        FOREIGN KEY (claimant_id)
        REFERENCES users(user_id),

    CONSTRAINT fk_claim_reviewer
        FOREIGN KEY (reviewed_by)
        REFERENCES users(user_id)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 2. Matches Table

CREATE TABLE IF NOT EXISTS matches (
    match_id INT AUTO_INCREMENT PRIMARY KEY,

    lost_item_id INT NOT NULL,
    found_item_id INT NOT NULL,
    matched_by INT NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_match_pair (
        lost_item_id,
        found_item_id
    ),

    INDEX idx_match_found (found_item_id),

    CONSTRAINT fk_match_lost
        FOREIGN KEY (lost_item_id)
        REFERENCES items(item_id),

    CONSTRAINT fk_match_found
        FOREIGN KEY (found_item_id)
        REFERENCES items(item_id),

    CONSTRAINT fk_match_staff
        FOREIGN KEY (matched_by)
        REFERENCES users(user_id)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 3. Activity Logs Table

CREATE TABLE IF NOT EXISTS activity_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,

    user_id INT NOT NULL,
    item_id INT NULL,

    action VARCHAR(255) NOT NULL,

    old_status VARCHAR(30) NULL,
    new_status VARCHAR(30) NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_activity_item (item_id),

    CONSTRAINT fk_log_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id),

    CONSTRAINT fk_log_item
        FOREIGN KEY (item_id)
        REFERENCES items(item_id)
        ON DELETE SET NULL

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- End of Migration