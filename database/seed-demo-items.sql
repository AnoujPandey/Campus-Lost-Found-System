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
        'student1' AS student_id,
        'Demo Lost Reporter' AS full_name,
        'lost_test@example.com' AS email,
        '$2y$12$YaSvALqPAnbIdVL.EaNUL.12uO9/ra6H1RjHkid49gTt48hBK2D1m'
            AS password_hash

    UNION ALL

    SELECT
        'user',
        'student2',
        'Demo Found Reporter',
        'found_test@example.com',
        '$2y$12$cnu8EWXG0Ci8oHTJX.fT6uYXva1mYinT64Z.yIT0CRUPJ.ZSM3A.S'

    UNION ALL

    SELECT
        'staff',
        'staff',
        'Demo Staff',
        'staff_test@example.com',
        '$2y$12$6Tp1VsjMPpuIP9mxBcJDxu2Eu0FUBmftHG.8pdd7eYLzQ5S8nPviq'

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
    image_path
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
    demo.image_path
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

-- 3. Seed four overdue found reports for expiry and donation demonstrations.
-- These reports start active; only staff may expire and then record donation.
-- Backdate created_at as well as the incident date because expiry uses created_at.
-- Existing reports (including expired/donated reports) are never reset.
INSERT INTO items (
    user_id, category_id, location_id, item_name, description,
    item_type, item_status, date_lost_found, image_path, created_at, updated_at
)
SELECT u.user_id, c.category_id, l.location_id,
       demo.item_name, demo.description, 'found', 'active',
       CURDATE() - INTERVAL demo.age_days DAY,
       demo.image_path,
       NOW() - INTERVAL demo.age_days DAY,
       NOW() - INTERVAL demo.age_days DAY
FROM (
    SELECT 'Folding Umbrella' AS item_name,
           'Folded umbrella with its case, found near the campus entrance. Illustration for classroom demonstration.' AS description,
           'Keys & Accessories' AS category_name,
           'Main Gate & Shuttle Bus Stop' AS location_name,
           35 AS age_days, 'assets/images/demo-overdue-umbrella.jpeg' AS image_path
    UNION ALL
    SELECT 'Stainless Steel Water Bottle',
           'Reusable water bottle found at the campus gym. Illustration for classroom demonstration.',
           'Keys & Accessories',
           'Campus Gymnasium & Sports Field',
           40, 'assets/images/demo-overdue-bottle.jpeg'
    UNION ALL
    SELECT 'Black Frame Eyeglasses',
           'Black-framed glasses found in an engineering classroom. Illustration for classroom demonstration.',
           'Clothing & Eyewear',
           'Engineering Building 1 (Gonghak-gwan)',
           45, 'assets/images/demo-overdue-glasses.jpeg'
    UNION ALL
    SELECT 'Spiral Notebook',
           'Spiral-bound notebook found in the library. Illustration for classroom demonstration.',
           'Books & Stationery',
           'Central Library (Jungang Dosogwan)',
           50, 'assets/images/demo-overdue-notebook.jpeg'
) AS demo
JOIN users u ON u.email = 'found_test@example.com'
JOIN roles r ON r.role_id = u.role_id AND r.role_name = 'user'
JOIN categories c ON c.category_name = demo.category_name
JOIN locations l ON l.location_name = demo.location_name
WHERE u.is_active = TRUE
  AND NOT EXISTS (
      SELECT 1 FROM items i
      WHERE i.user_id = u.user_id
        AND i.item_type = 'found'
        AND i.item_name = demo.item_name
  );

COMMIT;


-- =========================================
-- 4. Verify demonstration accounts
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
-- 5. Verify demonstration items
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
-- 6. Verify total records
-- =========================================

SELECT COUNT(*) AS total_users FROM users;

SELECT COUNT(*) AS total_items FROM items;

-- =========================================
-- End of Demonstration Data
-- =========================================