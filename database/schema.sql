
-- =========================================
-- Campus Lost & Found System
-- Anish's database tables
-- =========================================

CREATE TABLE IF NOT EXISTS categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS locations (
    location_id INT AUTO_INCREMENT PRIMARY KEY,
    location_name VARCHAR(150) NOT NULL UNIQUE,
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    location_id INT NOT NULL,

    item_name VARCHAR(150) NOT NULL,
    description TEXT,
    item_type ENUM('lost', 'found') NOT NULL,
    item_status ENUM('active', 'claimed', 'returned', 'closed')
        DEFAULT 'active',

    date_lost_found DATE NOT NULL,
    image_path VARCHAR(255),

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_item_type (item_type),
    INDEX idx_item_status (item_status),
    INDEX idx_item_category (category_id),
    INDEX idx_item_location (location_id),
    INDEX idx_item_date (date_lost_found),

    CONSTRAINT fk_items_categories
        FOREIGN KEY (category_id)
        REFERENCES categories(category_id),

    CONSTRAINT fk_items_locations
        FOREIGN KEY (location_id)
        REFERENCES locations(location_id)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
