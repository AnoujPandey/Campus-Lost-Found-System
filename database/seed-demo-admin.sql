-- OPTIONAL: local classroom demonstration only. Never use this password in production.
-- Import after schema.sql and seed.sql. Existing accounts are not overwritten.
-- Login ID: admin; password: Admin123!
INSERT INTO users (role_id, student_id, full_name, email, password_hash, is_active)
SELECT role_id, 'admin', 'Demo Administrator', 'admin_test@example.com',
       '$2y$12$CnoOstY1N5HeI43qCFreOOJbxVoAS0bvyf9bNiSPNKPtxlgywF4Ny', 1
FROM roles
WHERE role_name = 'admin'
  AND NOT EXISTS (SELECT 1 FROM users WHERE student_id = 'admin' OR email = 'admin_test@example.com');
