<?php
declare(strict_types=1);

final class AccountAdmin
{
    public function __construct(private PDO $db) {}

    public function search(string $term = '', string $role = 'all'): array
    {
        $sql = "SELECT u.user_id, u.student_id, u.full_name, u.email,
                       u.is_active, u.created_at, r.role_name
                FROM users u JOIN roles r ON r.role_id = u.role_id
                WHERE (:role = 'all' OR r.role_name = :role_filter)
                  AND (:term = '' OR u.full_name LIKE :name_term
                       OR u.email LIKE :email_term OR u.student_id LIKE :id_term)
                ORDER BY CASE r.role_name WHEN 'admin' THEN 0 WHEN 'staff' THEN 1 ELSE 2 END,
                         u.full_name";
        $stmt = $this->db->prepare($sql);
        $like = '%' . $term . '%';
        $stmt->execute([
            'role' => $role,
            'role_filter' => $role,
            'term' => $term,
            'name_term' => $like,
            'email_term' => $like,
            'id_term' => $like
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function editableAccount(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.user_id, u.is_active, r.role_name
             FROM users u JOIN roles r ON r.role_id = u.role_id
             WHERE u.user_id = ?"
        );
        $stmt->execute([$userId]);
        $account = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$account) throw new DomainException('User account not found.');
        if ($account['role_name'] === 'admin') {
            throw new DomainException('Administrator accounts are protected from changes here.');
        }
        return $account;
    }

    public function changeRole(int $userId, string $role): void
    {
        $this->editableAccount($userId);
        if (!in_array($role, ['user', 'staff'], true)) {
            throw new InvalidArgumentException('Choose student or staff.');
        }
        $stmt = $this->db->prepare('SELECT role_id FROM roles WHERE role_name = ?');
        $stmt->execute([$role]);
        $roleId = $stmt->fetchColumn();
        if (!$roleId) throw new DomainException('Selected role is unavailable.');
        $stmt = $this->db->prepare('UPDATE users SET role_id = ? WHERE user_id = ?');
        $stmt->execute([(int) $roleId, $userId]);
    }

    public function toggleStatus(int $userId): void
    {
        $account = $this->editableAccount($userId);
        $stmt = $this->db->prepare('UPDATE users SET is_active = ? WHERE user_id = ?');
        $stmt->execute([(int) !$account['is_active'], $userId]);
    }

    public function updateStudentId(int $userId, string $studentId): void
    {
        $account = $this->editableAccount($userId);
        if ($account['role_name'] !== 'user') {
            throw new DomainException('Student IDs can only be edited for student accounts.');
        }
        if ($studentId === '' || strlen($studentId) > 30) {
            throw new InvalidArgumentException('Student ID must contain 1 to 30 characters.');
        }
        $stmt = $this->db->prepare('UPDATE users SET student_id = ? WHERE user_id = ?');
        $stmt->execute([$studentId, $userId]);
    }
}
