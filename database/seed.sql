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
--4. Sample contact messages(Topendra)
INSERT INTO contact_messages (
    sender_name,
    sender_email,
    subject,
    message,
    status
)
VALUES
    ( 
        'Topendra Magar',
        'top37@campus.edu',
        'Lost Student ID near Central Library',
        'I lost my student ID card on the 3rd floor reading room of Central Library (Jungang Dosogwan) yesterday.',
        'unread'
    ),
    (
        'Pandey Anuj',
        'pandey12@campus.edu',
        'Question about claim verification',
        'How long does it take for staff or admin to verify a claim for a found charger at Engineering Building 1?',
        'read'
    ),
    (
        'Anish Kafle',
        'anish22@campus.edu',
        'Found wireless earphones at Student Union',
        'I handed in a pair of white wireless earphones at the Student Union Building desk.',
        'resolved'
    );
COMMIT;
    
    


-- 5. Verify essential seed data

SELECT * FROM roles;
SELECT * FROM categories;
SELECT * FROM locations;

-- =========================================
-- End of Essential Seed Data
-- =========================================
