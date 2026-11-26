-- =========================================
-- Campus Lost & Found System
-- Claims Module Database Migration
-- =========================================

-- For an existing database, create a backup
-- before running this migration.
--
-- Import schema.sql first to create any
-- missing tables.
--
-- Do not reimport seed.sql into an existing
-- database without checking its lookup IDs.


-- =========================================
-- 1. Remove Hardcoded Default Role
-- =========================================

ALTER TABLE users
ALTER COLUMN role_id DROP DEFAULT;


-- =========================================
-- 2. Update Item Statuses
-- =========================================

ALTER TABLE items
MODIFY COLUMN item_status ENUM(
    'active',
    'claimed',
    'returned',
    'closed',
    'expired',
    'donated'
) NOT NULL DEFAULT 'active';


-- =========================================
-- 3. Claims Table
-- =========================================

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

    INDEX idx_claim_item_status (
        item_id,
        claim_status
    ),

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


-- =========================================
-- 4. Matches Table
-- =========================================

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


-- =========================================
-- 5. Activity Logs Table
-- =========================================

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


-- =========================================
-- 6. Legacy Activity Log Upgrade Notes
-- =========================================

-- CREATE TABLE IF NOT EXISTS does not modify
-- an existing table.
--
-- Inspect older installations using:
--
-- SHOW CREATE TABLE activity_logs;
--
-- Before changing legacy columns, check for
-- incompatible existing data:
--
-- SELECT COUNT(*) FROM activity_logs
-- WHERE user_id IS NULL
-- OR CHAR_LENGTH(old_status) > 30
-- OR CHAR_LENGTH(new_status) > 30;
--
-- If the result is zero, and the existing
-- foreign keys are named fk_activity_user
-- and fk_activity_item, the following
-- manual upgrade can be applied.
--
-- Do not run these commands if the table
-- has already been upgraded.
--
-- ALTER TABLE activity_logs
-- DROP FOREIGN KEY fk_activity_user;
--
-- ALTER TABLE activity_logs
-- MODIFY COLUMN user_id INT NOT NULL,
-- MODIFY COLUMN action VARCHAR(255) NOT NULL,
-- MODIFY COLUMN old_status VARCHAR(30) NULL,
-- MODIFY COLUMN new_status VARCHAR(30) NULL;
--
-- ALTER TABLE activity_logs
-- ADD CONSTRAINT fk_log_user
-- FOREIGN KEY (user_id)
-- REFERENCES users(user_id);
--
-- ALTER TABLE activity_logs
-- DROP FOREIGN KEY fk_activity_item,
-- ADD CONSTRAINT fk_log_item
-- FOREIGN KEY (item_id)
-- REFERENCES items(item_id)
-- ON DELETE SET NULL;


-- =========================================
-- End of Migration
-- =========================================