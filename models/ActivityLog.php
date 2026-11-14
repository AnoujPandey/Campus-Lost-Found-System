<?php
declare(strict_types=1);

class ActivityLog
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Record an activity in the database
    public function create(array $data): int
    {
        $sql = "INSERT INTO activity_logs
                (user_id, item_id, action, old_status, new_status)
                VALUES
                (:user_id, :item_id, :action, :old_status, :new_status)";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':user_id' => $data['user_id'],
            ':item_id' => $data['item_id'] ?? null,
            ':action' => $data['action'],
            ':old_status' => $data['old_status'] ?? null,
            ':new_status' => $data['new_status'] ?? null
        ]);
        return (int) $this->db->lastInsertId();
    }
}