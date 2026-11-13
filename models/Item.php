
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
}
