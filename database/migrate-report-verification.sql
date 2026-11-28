-- Run once on an existing database that was created before
-- staff report verification was introduced.
-- Fresh installations already contain these columns in schema.sql.

ALTER TABLE items
    ADD COLUMN verification_status ENUM('pending', 'verified', 'rejected')
        NOT NULL DEFAULT 'pending' AFTER image_path,
    ADD COLUMN verified_by INT NULL AFTER verification_status,
    ADD COLUMN verified_at DATETIME NULL AFTER verified_by,
    ADD INDEX idx_item_verification (verification_status),
    ADD CONSTRAINT fk_items_verified_by
        FOREIGN KEY (verified_by) REFERENCES users(user_id)
        ON DELETE SET NULL;
