-- =========================================
-- Campus Lost & Found System
-- Essential Database Seed Data
-- =========================================

START TRANSACTION;

-- 1. Default user roles

INSERT IGNORE INTO roles (role_name)
VALUES
    ('user'),
    ('staff'),
    ('admin');


-- 2. Item categories

INSERT IGNORE INTO categories (category_name)
VALUES
    ('Electronics & Gadgets'),
    ('Student ID & Cards'),
    ('Wallets & Bags'),
    ('Keys & Accessories'),
    ('Books & Stationery'),
    ('Clothing & Eyewear');


-- 3. Campus locations

INSERT IGNORE INTO locations (
    location_name,
    description
)
VALUES
    (
        'Central Library (Jungang Dosogwan)',
        'Floors 1-5 reading rooms and lobby'
    ),
    (
        'Engineering Building 1 (Gonghak-gwan)',
        'Computer labs and lecture halls'
    ),
    (
        'Student Union Building (Haksaeng Hoegwan)',
        'Cafeteria and club rooms'
    ),
    (
        'Main Gate & Shuttle Bus Stop',
        'Campus entrance and bus waiting area'
    ),
    (
        'Information Science Building',
        'IT classrooms and lounge'
    ),
    (
        'Campus Gymnasium & Sports Field',
        'Indoor court and outdoor track'
    );

COMMIT;


-- 4. Verify essential seed data

SELECT * FROM roles;
SELECT * FROM categories;
SELECT * FROM locations;

-- =========================================
-- End of Essential Seed Data
-- =========================================