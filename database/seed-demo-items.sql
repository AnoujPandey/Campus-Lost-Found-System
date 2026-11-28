-- =========================================
-- Campus Lost & Found System
-- Local Demonstration Data
-- DEVELOPMENT AND CLASSROOM USE ONLY
-- =========================================

START TRANSACTION;


-- =========================================
-- 1. Create demonstration accounts
-- =========================================

INSERT INTO users (
    role_id,
    student_id,
    full_name,
    email,
    password_hash,
    is_active
)
SELECT
    r.role_id,
    demo.student_id,
    demo.full_name,
    demo.email,
    demo.password_hash,
    TRUE
FROM (
    SELECT
        'user' AS role_name,
        'DEMO001' AS student_id,
        'Demo Lost Reporter' AS full_name,
        'lost_test@example.com' AS email,
        '$2y$12$6CoLfatxoVnmVI6yKEvXcOCaTpf7lfpUWNbP.JW0SbI1Dk0qN/vMy'
            AS password_hash

    UNION ALL

    SELECT
        'user',
        'DEMO002',
        'Demo Found Reporter',
        'found_test@example.com',
        '$2y$12$UM7WYCiIwPji3fSTFKxhj.hdZsm/CvMelxWHE1HrgoGMI/U1vli7q'

    UNION ALL

    SELECT
        'staff',
        'DEMOSTAFF001',
        'Demo Staff',
        'staff_test@example.com',
        '$2y$12$SGTtJvIoCcGuQdd8mGZRY.mAHau5iEaUpoYedxowtDrF0ivkMi5Ui'

) AS demo

JOIN roles r
    ON r.role_name = demo.role_name

WHERE NOT EXISTS (
    SELECT 1
    FROM users u
    WHERE u.email = demo.email
       OR u.student_id = demo.student_id
);


-- =========================================
-- 2. Create demonstration item reports
-- =========================================

INSERT INTO items (
    user_id,
    category_id,
    location_id,
    item_name,
    description,
    item_type,
    item_status,
    date_lost_found,
    image_path,
    created_at
)
SELECT
    u.user_id,
    c.category_id,
    l.location_id,
    demo.item_name,
    demo.description,
    demo.item_type,
    'active',
    demo.report_date,
    demo.image_path,
    CASE
        WHEN demo.item_name = 'iPhone'
        THEN NOW() - INTERVAL 35 DAY
        ELSE NOW()
    END
FROM (
    SELECT
        'Brown Wallet' AS item_name,
        'Brown wallet lost near the campus library.'
            AS description,
        'lost' AS item_type,
        'Wallets & Bags' AS category_name,
        CURDATE() - INTERVAL 3 DAY AS report_date,
        NULL AS image_path

    UNION ALL

    SELECT
        'iPhone',
        'An iPhone found near the campus library.',
        'found',
        'Electronics & Gadgets',
        CURDATE() - INTERVAL 2 DAY,
        'assets/images/phone.jpeg'

    UNION ALL

    SELECT
        'Silver Keys',
        'A set of silver keys found near the library.',
        'found',
        'Keys & Accessories',
        CURDATE() - INTERVAL 1 DAY,
        'assets/images/keys.jpeg'

    UNION ALL

    SELECT
        'Student ID Card',
        'Student identification card lost on campus.',
        'lost',
        'Student ID & Cards',
        CURDATE() - INTERVAL 4 DAY,
        NULL

    UNION ALL

    SELECT
        'Wireless Earbuds',
        'Wireless earbuds with a charging case.',
        'found',
        'Electronics & Gadgets',
        CURDATE() - INTERVAL 2 DAY,
        'assets/images/earbuds.jpeg'

    UNION ALL

    SELECT
        'Black Backpack',
        'Black backpack lost near the library.',
        'lost',
        'Wallets & Bags',
        CURDATE() - INTERVAL 3 DAY,
        'assets/images/backpack.jpeg'

    UNION ALL

    SELECT
        'Blue Scientific Calculator',
        'Blue scientific calculator with a small white sticker.',
        'lost',
        'Electronics & Gadgets',
        CURDATE() - INTERVAL 2 DAY,
        NULL

    UNION ALL

    SELECT
        'Blue Scientific Calculator',
        'Blue scientific calculator with a small white sticker.',
        'found',
        'Electronics & Gadgets',
        CURDATE() - INTERVAL 1 DAY,
        NULL

) AS demo

JOIN users u
    ON u.email = CASE
        WHEN demo.item_type = 'lost'
        THEN 'lost_test@example.com'
        ELSE 'found_test@example.com'
    END

JOIN roles r
    ON r.role_id = u.role_id
   AND r.role_name = 'user'

JOIN categories c
    ON c.category_name = demo.category_name

JOIN locations l
    ON l.location_name =
        'Central Library (Jungang Dosogwan)'

WHERE u.is_active = TRUE

AND NOT EXISTS (
    SELECT 1
    FROM items i
    WHERE i.item_name = demo.item_name
      AND i.user_id = u.user_id
      AND i.item_type = demo.item_type
);

-- Keep the seeded iPhone eligible for the 30-day staff workflow
-- even when this seed script is run again after the demo row exists.
UPDATE items i
JOIN users u
    ON u.user_id = i.user_id
SET i.created_at = NOW() - INTERVAL 35 DAY
WHERE u.email = 'found_test@example.com'
  AND i.item_name = 'iPhone'
  AND i.item_type = 'found'
  AND i.item_status = 'active';

COMMIT;


-- =========================================
-- 3. Verify demonstration accounts
-- =========================================

SELECT
    u.user_id,
    u.student_id,
    u.full_name,
    u.email,
    r.role_name
FROM users u

JOIN roles r
    ON u.role_id = r.role_id

WHERE u.email IN (
    'lost_test@example.com',
    'found_test@example.com',
    'staff_test@example.com'
)

ORDER BY u.user_id;


-- =========================================
-- 4. Verify demonstration items
-- =========================================

SELECT
    i.item_id,
    i.item_name,
    i.item_type,
    i.item_status,
    c.category_name,
    l.location_name

FROM items i

JOIN categories c
    ON i.category_id = c.category_id

JOIN locations l
    ON i.location_id = l.location_id

ORDER BY i.item_id;


-- =========================================
-- 5. Verify total records
-- =========================================

SELECT COUNT(*) AS total_users FROM users;

SELECT COUNT(*) AS total_items FROM items;

-- =========================================
-- End of Demonstration Data
-- =========================================