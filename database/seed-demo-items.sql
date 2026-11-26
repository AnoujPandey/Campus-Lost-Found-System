-- =========================================
-- Campus Lost & Found System
-- Local Demonstration Items
-- =========================================

START TRANSACTION;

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
    CURDATE(),
    demo.image_path
FROM (
    SELECT
        'Brown Wallet' AS item_name,
        'Brown wallet lost on campus.' AS description,
        'lost' AS item_type,
        'Accessories' AS category_name,
        NULL AS image_path

    UNION ALL

    SELECT
        'iPhone',
        'An iPhone found on campus.',
        'found',
        'Electronics',
        'assets/images/phone.jpeg'

    UNION ALL

    SELECT
        'Silver Keys',
        'A set of keys found near the library.',
        'found',
        'Keys',
        'assets/images/keys.jpeg'

    UNION ALL

    SELECT
        'Student ID Card',
        'Student identification card lost on campus.',
        'lost',
        'Documents',
        NULL

    UNION ALL

    SELECT
        'Wireless Earbuds',
        'Wireless earbuds with a charging case.',
        'found',
        'Electronics',
        'assets/images/earbuds.jpeg'

    UNION ALL

    SELECT
        'Black Backpack',
        'Black backpack lost near the library.',
        'lost',
        'Bags',
        'assets/images/backpack.jpeg'

) AS demo

JOIN users u
    ON u.email = CASE
        WHEN demo.item_type = 'lost'
        THEN 'lost_test@example.com'
        ELSE 'found_test@example.com'
    END

JOIN categories c
    ON c.category_name = demo.category_name

JOIN locations l
    ON l.location_name = 'Dong-Eui University Library'

WHERE NOT EXISTS (
    SELECT 1
    FROM items i
    WHERE i.item_name = demo.item_name
      AND i.user_id = u.user_id
      AND i.item_type = demo.item_type
);

COMMIT;

-- Verify inserted items

SELECT
    item_id,
    item_name,
    item_type,
    item_status,
    image_path
FROM items
ORDER BY item_id;

SELECT COUNT(*) AS total_items FROM items;