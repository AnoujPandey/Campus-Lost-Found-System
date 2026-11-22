-- Kabiraj's Default Roles

INSERT INTO roles (role_id, role_name)
VALUES
    (1, 'user'),
    (2, 'staff'),
    (3, 'admin')
ON DUPLICATE KEY UPDATE role_name = VALUES(role_name);
