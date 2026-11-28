-- =========================================
-- Campus Lost & Found System
-- Web Programming II Term Project
-- Database Schema
-- =========================================


-- =========================================
-- Kabiraj's Database Tables
-- =========================================

-- 1. Roles Table

CREATE TABLE IF NOT EXISTS roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 2. Users Table
-- Role must be explicitly assigned during
-- registration or account creation.

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,

    student_id VARCHAR(30) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(30),

    password_hash VARCHAR(255) NOT NULL,

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_users_roles
        FOREIGN KEY (role_id)
        REFERENCES roles(role_id)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =========================================
-- Anish's Database Tables
-- =========================================

-- 3. Categories Table

CREATE TABLE IF NOT EXISTS categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,

    category_name VARCHAR(100) NOT NULL UNIQUE,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 4. Locations Table

CREATE TABLE IF NOT EXISTS locations (
    location_id INT AUTO_INCREMENT PRIMARY KEY,

    location_name VARCHAR(150) NOT NULL UNIQUE,
    description VARCHAR(255),

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 5. Items Table

CREATE TABLE IF NOT EXISTS items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,

    user_id INT NOT NULL,
    category_id INT NOT NULL,
    location_id INT NOT NULL,

    item_name VARCHAR(150) NOT NULL,
    description TEXT,

    item_type ENUM(
        'lost',
        'found'
    ) NOT NULL,

    item_status ENUM(
        'active',
        'claimed',
        'returned',
        'closed',
        'expired',
        'donated'
    ) NOT NULL DEFAULT 'active',

    date_lost_found DATE NOT NULL,
    image_path VARCHAR(255),

    verification_status ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
    verified_by INT NULL,
    verified_at DATETIME NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_item_type (item_type),
    INDEX idx_item_status (item_status),
    INDEX idx_item_category (category_id),
    INDEX idx_item_location (location_id),
    INDEX idx_item_date (date_lost_found),
    INDEX idx_item_verification (verification_status),

    CONSTRAINT fk_items_categories
        FOREIGN KEY (category_id)
        REFERENCES categories(category_id),

    CONSTRAINT fk_items_users
        FOREIGN KEY (user_id)
        REFERENCES users(user_id),

    CONSTRAINT fk_items_locations
        FOREIGN KEY (location_id)
        REFERENCES locations(location_id),

    CONSTRAINT fk_items_verified_by
        FOREIGN KEY (verified_by)
        REFERENCES users(user_id)
        ON DELETE SET NULL

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =========================================
-- Topendra's Database Table
-- =========================================

-- 6. Contact Messages Table

CREATE TABLE IF NOT EXISTS contact_messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,

    user_id INT NULL,

    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,

    status ENUM(
        'new',
        'read',
        'replied'
    ) NOT NULL DEFAULT 'new',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_msg_status (status),

    CONSTRAINT fk_contact_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE SET NULL

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =========================================
-- Anouj Pandey's Database Tables
-- Claims, Matching and Activity Logs
-- =========================================

-- 7. Claims Table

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


-- 8. Matches Table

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


-- 9. Activity Logs Table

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
-- End of Database Schema
-- =========================================