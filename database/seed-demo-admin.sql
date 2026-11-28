-- OPTIONAL: local classroom demonstration only. Never use this password in production.
-- Import after schema.sql and seed.sql. Existing accounts are not overwritten.
-- Login ID: DEMOADMIN001; password: CampusAdminDemo!2026
INSERT INTO users (role_id, student_id, full_name, email, password_hash, is_active)
SELECT role_id, 'DEMOADMIN001', 'Demo Administrator', 'admin_test@example.com',
       '$2y$12$UnB5CGdrNefWtqib6DyPquj9Xms4MWlonsZIUId3.ZJus5tJIYki.', 1
FROM roles
WHERE role_name = 'admin'
  AND NOT EXISTS (SELECT 1 FROM users WHERE student_id = 'DEMOADMIN001' OR email = 'admin_test@example.com');
