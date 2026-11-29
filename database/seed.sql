-- Campus Lost & Found essential seed data.
-- Values and column names match database/schema.sql.

START TRANSACTION;

INSERT IGNORE INTO roles (role_name)
VALUES ('user'), ('staff'), ('admin');

INSERT IGNORE INTO categories (category_name)
VALUES
    ('Electronics & Gadgets'),
    ('Student ID & Cards'),
    ('Wallets & Bags'),
    ('Keys & Accessories'),
    ('Books & Stationery'),
    ('Clothing & Eyewear');

INSERT IGNORE INTO locations (location_name, description)
VALUES
    ('Central Library (Jungang Dosogwan)', 'Floors 1-5 reading rooms and lobby'),
    ('Engineering Building 1 (Gonghak-gwan)', 'Computer labs and lecture halls'),
    ('Student Union Building (Haksaeng Hoegwan)', 'Cafeteria and club rooms'),
    ('Main Gate & Shuttle Bus Stop', 'Campus entrance and bus waiting area'),
    ('Information Science Building', 'IT classrooms and lounge'),
    ('Campus Gymnasium & Sports Field', 'Indoor court and outdoor track');

-- Keep the sample messages repeatable without requiring a unique constraint.
INSERT INTO contact_messages (name, email, subject, message, status)
SELECT 'Topendra Magar', 'top37@campus.edu',
       'Lost Student ID near Central Library',
       'I lost my student ID card on the 3rd floor reading room of Central Library (Jungang Dosogwan) yesterday.',
       'new'
WHERE NOT EXISTS (
    SELECT 1 FROM contact_messages
    WHERE email = 'top37@campus.edu'
      AND subject = 'Lost Student ID near Central Library'
);

INSERT INTO contact_messages (name, email, subject, message, status)
SELECT 'Pandey Anuj', 'pandey12@campus.edu',
       'Question about claim verification',
       'How long does it take for staff or admin to verify a claim for a found charger at Engineering Building 1?',
       'read'
WHERE NOT EXISTS (
    SELECT 1 FROM contact_messages
    WHERE email = 'pandey12@campus.edu'
      AND subject = 'Question about claim verification'
);

INSERT INTO contact_messages (name, email, subject, message, status)
SELECT 'Anish Kafle', 'anish22@campus.edu',
       'Found wireless earphones at Student Union',
       'I handed in a pair of white wireless earphones at the Student Union Building desk.',
       'replied'
WHERE NOT EXISTS (
    SELECT 1 FROM contact_messages
    WHERE email = 'anish22@campus.edu'
      AND subject = 'Found wireless earphones at Student Union'
);

COMMIT;

-- Verify essential seed data.
SELECT * FROM roles;
SELECT * FROM categories;
SELECT * FROM locations;
