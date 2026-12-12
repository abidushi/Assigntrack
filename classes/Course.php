<?php

require_once __DIR__ . '/Database.php';

class Course
{
    private PDO $db;

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?? Database::getConnection();
    }

    // Create course
    public function create(int $userId, string $code, string $name): bool
    {
        $sql = "INSERT INTO courses (user_id, course_code, course_name)
                VALUES (:user_id, :code, :name)";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':user_id' => $userId,
            ':code' => strtoupper(trim($code)),
            ':name' => trim($name)
        ]);
    }

    // Get all courses belonging to a user
    public function getAllByUserId(int $userId): array
    {
        $sql = "SELECT * FROM courses
                WHERE user_id = :user_id
                ORDER BY course_name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get one course
    public function getById(int $id, int $userId): ?array
    {
        $sql = "SELECT * FROM courses
                WHERE id = :id AND user_id = :user_id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id' => $id,
            ':user_id' => $userId
        ]);

        $course = $stmt->fetch(PDO::FETCH_ASSOC);

        return $course ?: null;
    }

    // Update course
    public function update(
        int $id,
        int $userId,
        string $code,
        string $name
    ): bool {
        $sql = "UPDATE courses
                SET course_code = :code, course_name = :name
                WHERE id = :id AND user_id = :user_id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':code' => strtoupper(trim($code)),
            ':name' => trim($name),
            ':id' => $id,
            ':user_id' => $userId
        ]);
    }

    // Delete course
    public function delete(int $id, int $userId): bool
    {
        $sql = "DELETE FROM courses
                WHERE id = :id AND user_id = :user_id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':id' => $id,
            ':user_id' => $userId
        ]);
    }
}