-- Campus Lost & Found System
-- Kabiraj's Database Tables

-- 1. Roles Table
CREATE TABLE IF NOT EXISTS roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 2. Users Table
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL DEFAULT 1,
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

    CONSTRAINT fk_items_users
    FOREIGN KEY (user_id)
    REFERENCES users(user_id),

    CONSTRAINT fk_items_locations
        FOREIGN KEY (location_id)
        REFERENCES locations(location_id)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Campus Lost and found
-- Contact Messages Table(Topendra)
CREATE TABLE IF NOT EXISTS contact_messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'replied') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_msg_status (status),
    CONSTRAINT fk_contact_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=UTF8MB4;


