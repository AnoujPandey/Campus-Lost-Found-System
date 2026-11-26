-- =========================================
-- Campus Lost & Found System
-- Database Seed Data
-- =========================================


-- =========================================
-- Kabiraj's Default Roles
-- =========================================

INSERT IGNORE INTO roles (role_name)
VALUES
    ('user'),
    ('staff'),
    ('admin');


-- =========================================
-- Topendra's Seed Data
-- =========================================

-- Seed Categories

INSERT INTO categories (category_id, category_name)
VALUES
    (1, 'Electronics & Gadgets'),
    (2, 'Student ID & Cards'),
    (3, 'Wallets & Bags'),
    (4, 'Keys & Accessories'),
    (5, 'Books & Stationery'),
    (6, 'Clothing & Eyewear')
ON DUPLICATE KEY UPDATE
    category_name = VALUES(category_name);


-- Seed Campus Locations

INSERT INTO locations (
    location_id,
    location_name,
    description
)
VALUES
    (
        1,
        'Central Library (Jungang Dosogwan)',
        'Floors 1-5 reading rooms and lobby'
    ),
    (
        2,
        'Engineering Building 1 (Gonghak-gwan)',
        'Computer labs and lecture halls'
    ),
    (
        3,
        'Student Union Building (Haksaeng Hoegwan)',
        'Cafeteria and club rooms'
    ),
    (
        4,
        'Main Gate & Shuttle Bus Stop',
        'Campus entrance and bus waiting area'
    ),
    (
        5,
        'Information Science Building',
        'IT classrooms and lounge'
    ),
    (
        6,
        'Campus Gymnasium & Sports Field',
        'Indoor court and outdoor track'
    )
ON DUPLICATE KEY UPDATE
    location_name = VALUES(location_name),
    description = VALUES(description);


-- =========================================
-- End of Seed Data
-- =========================================