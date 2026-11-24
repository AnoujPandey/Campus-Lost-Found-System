
<?php

class Item
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Create a new lost or found item
    public function create(array $data): int
    {
        $sql = "INSERT INTO items
                (user_id, category_id, location_id, item_name,
                 description, item_type, date_lost_found, image_path)
                VALUES
                (:user_id, :category_id, :location_id, :item_name,
                 :description, :item_type, :date_lost_found, :image_path)";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':user_id' => $data['user_id'],
            ':category_id' => $data['category_id'],
            ':location_id' => $data['location_id'],
            ':item_name' => $data['item_name'],
            ':description' => $data['description'] ?? null,
            ':item_type' => $data['item_type'],
            ':date_lost_found' => $data['date_lost_found'],
            ':image_path' => $data['image_path'] ?? null
        ]);

        return (int) $this->db->lastInsertId();
    }

    // Get all active items
    public function getAll(): array
    {
        $sql = "SELECT items.*,
                       categories.category_name,
                       locations.location_name
                FROM items
                JOIN categories
                    ON items.category_id = categories.category_id
                JOIN locations
                    ON items.location_id = locations.location_id
                WHERE items.item_status = 'active'
                ORDER BY items.created_at DESC";

        return $this->db->query($sql)->fetchAll();
    }

    // Find one item by its ID
    public function findById(int $itemId): array|false
    {
        $sql = "SELECT items.*,
                       categories.category_name,
                       locations.location_name
                FROM items
                JOIN categories
                    ON items.category_id = categories.category_id
                JOIN locations
                    ON items.location_id = locations.location_id
                WHERE items.item_id = :item_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':item_id' => $itemId]);

        return $stmt->fetch();
    }
    public function search(array $filters = []): array
    {
        $sql = "SELECT items.*, categories.category_name, locations.location_name
                FROM items
                JOIN categories ON items.category_id = categories.category_id
                JOIN locations ON items.location_id = locations.location_id
                WHERE items.item_status = 'active'";
        $params = [];

        $keyword = $filters['keyword'] ?? '';
        if (is_string($keyword) && trim($keyword) !== '') {
            $keyword = trim($keyword);
            $sql .= " AND (items.item_name LIKE :name_keyword
                      OR items.description LIKE :description_keyword)";
            $params[':name_keyword'] = '%' . $keyword . '%';
            $params[':description_keyword'] = '%' . $keyword . '%';
        }

        $type = $filters['type'] ?? '';
        if (is_string($type) && in_array($type, ['lost', 'found'], true)) {
            $sql .= " AND items.item_type = :type";
            $params[':type'] = $type;
        }

        foreach (['category_id', 'location_id'] as $field) {
            $value = filter_var($filters[$field] ?? null, FILTER_VALIDATE_INT);
            if ($value !== false && $value !== null && $value > 0) {
                $sql .= " AND items.$field = :$field";
                $params[":$field"] = $value;
            }
        }

        $sql .= " ORDER BY items.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function updateOwned(int $itemId, int $userId, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE items SET category_id = :category_id, location_id = :location_id,
             item_name = :item_name, description = :description,
             date_lost_found = :date_lost_found,
             image_path = COALESCE(:image_path, image_path)
             WHERE item_id = :item_id AND user_id = :user_id AND item_status = 'active'"
        );
        $stmt->execute([
            ':category_id' => $data['category_id'], ':location_id' => $data['location_id'],
            ':item_name' => $data['item_name'], ':description' => $data['description'],
            ':date_lost_found' => $data['date_lost_found'], ':image_path' => $data['image_path'],
            ':item_id' => $itemId, ':user_id' => $userId
        ]);
        if ($stmt->rowCount() > 0) {
            return true;
        }
        $check = $this->db->prepare(
            "SELECT 1 FROM items WHERE item_id = :item_id AND user_id = :user_id AND item_status = 'active'"
        );
        $check->execute([':item_id' => $itemId, ':user_id' => $userId]);
        return (bool) $check->fetchColumn();
    }

    public function closeOwned(int $itemId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE items SET item_status = 'closed'
             WHERE item_id = :item_id AND user_id = :user_id AND item_status = 'active'"
        );
        $stmt->execute([':item_id' => $itemId, ':user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }

}
