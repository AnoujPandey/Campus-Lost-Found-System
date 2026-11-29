-- OPTIONAL: local classroom demonstration only. Never run in production.
-- Reset only existing demo accounts matched by email, role and old/new ID.
-- Does not insert or delete accounts, reports or claims.
-- If an account ID is already occupied, the unique constraint rejects the update.
UPDATE users u
JOIN roles r ON r.role_id = u.role_id
JOIN (
    SELECT 'admin_test@example.com' AS email, 'admin' AS role_name, 'DEMOADMIN001' AS old_id, 'admin' AS new_id, '$2y$12$CnoOstY1N5HeI43qCFreOOJbxVoAS0bvyf9bNiSPNKPtxlgywF4Ny' AS new_hash
    UNION ALL SELECT 'lost_test@example.com', 'user', 'DEMO001', 'student1', '$2y$12$YaSvALqPAnbIdVL.EaNUL.12uO9/ra6H1RjHkid49gTt48hBK2D1m'
    UNION ALL SELECT 'found_test@example.com', 'user', 'DEMO002', 'student2', '$2y$12$cnu8EWXG0Ci8oHTJX.fT6uYXva1mYinT64Z.yIT0CRUPJ.ZSM3A.S'
    UNION ALL SELECT 'staff_test@example.com', 'staff', 'DEMOSTAFF001', 'staff', '$2y$12$6Tp1VsjMPpuIP9mxBcJDxu2Eu0FUBmftHG.8pdd7eYLzQ5S8nPviq'
) demo ON u.email = demo.email
      AND r.role_name = demo.role_name
      AND u.student_id IN (demo.old_id, demo.new_id)
SET u.student_id = demo.new_id,
    u.password_hash = demo.new_hash;

SELECT u.student_id, u.email, r.role_name
FROM users u JOIN roles r ON r.role_id = u.role_id
WHERE u.email IN ('admin_test@example.com', 'lost_test@example.com', 'found_test@example.com', 'staff_test@example.com')
ORDER BY u.user_id;
