<?php
require_once __DIR__ . '/Database.php';

class Category
{
    private PDO $db;

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?? Database::getConnection();
    }

    // Add category
    public function create(int $userId, string $name): bool
    {
        $sql = "INSERT INTO categories (user_id, category_name)
                VALUES (:user_id, :name)";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':user_id' => $userId,
            ':name' => trim($name)
        ]);
    }

    // Get all categories of a user
    public function getAllByUserId(int $userId): array
    {
        $sql = "SELECT * FROM categories
                WHERE user_id = :user_id
                ORDER BY category_name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get one category
    public function getById(int $id, int $userId): ?array
    {
        $sql = "SELECT * FROM categories
                WHERE id = :id AND user_id = :user_id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id' => $id,
            ':user_id' => $userId
        ]);

        $category = $stmt->fetch(PDO::FETCH_ASSOC);

        return $category ?: null;
    }

    // Update category
    public function update(int $id, int $userId, string $name): bool
    {
        $sql = "UPDATE categories
                SET category_name = :name
                WHERE id = :id AND user_id = :user_id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':name' => trim($name),
            ':id' => $id,
            ':user_id' => $userId
        ]);
    }

    // Delete category
    public function delete(int $id, int $userId): bool
    {
        $sql = "DELETE FROM categories
                WHERE id = :id AND user_id = :user_id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':id' => $id,
            ':user_id' => $userId
        ]);
    }
}