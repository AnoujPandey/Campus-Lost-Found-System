-- Campus Lost & Found: found-report verification and physical custody
-- Back up the database before applying. Run once on an existing installation.
ALTER TABLE items
    MODIFY item_status ENUM(
        'active',
        'pending_verification',
        'claimed',
        'returned',
        'closed',
        'expired',
        'donated'
    ) NOT NULL DEFAULT 'active',
    ADD COLUMN received_by_staff_id INT NULL AFTER image_path,
    ADD COLUMN received_at DATETIME NULL AFTER received_by_staff_id,
    ADD COLUMN storage_location VARCHAR(150) NULL AFTER received_at,
    ADD INDEX idx_items_receipt (received_at),
    ADD CONSTRAINT fk_items_received_by
        FOREIGN KEY (received_by_staff_id) REFERENCES users(user_id);
