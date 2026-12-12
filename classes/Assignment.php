<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

class Assignment
{
    private PDO $db;

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?? Database::getConnection();
    }

    // Create a new assignment
    public function create(array $data): int
    {
        $sql = "INSERT INTO assignments
                (user_id, course_id, category_id, title,
                 description, deadline, priority, status, completed_at)
                VALUES
                (:user_id, :course_id, :category_id, :title,
                 :description, :deadline, :priority, :status, :completed_at)";

        $status = $data['status'] ?? 'Pending';
        $completedAt = ($status === 'Completed') ? date('Y-m-d H:i:s') : null;

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id'      => (int) $data['user_id'],
            ':course_id'    => !empty($data['course_id']) ? (int) $data['course_id'] : null,
            ':category_id'  => !empty($data['category_id']) ? (int) $data['category_id'] : null,
            ':title'        => trim($data['title']),
            ':description'  => $data['description'] ?? null,
            ':deadline'     => $data['deadline'],
            ':priority'     => $data['priority'] ?? 'Medium',
            ':status'       => $status,
            ':completed_at' => $completedAt
        ]);

        return (int) $this->db->lastInsertId();
    }

    // Get all assignments of a student with course and category details
    public function getAllByUserId(int $userId): array
    {
        $sql = "SELECT a.*, 
                       c.course_code, 
                       c.course_name, 
                       cat.category_name
                FROM assignments a
                LEFT JOIN courses c ON a.course_id = c.id
                LEFT JOIN categories cat ON a.category_id = cat.id
                WHERE a.user_id = :user_id
                ORDER BY a.deadline ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Find one assignment belonging to a student
    public function getById(int $id, int $userId): ?array
    {
        $sql = "SELECT a.*, 
                       c.course_code, 
                       c.course_name, 
                       cat.category_name
                FROM assignments a
                LEFT JOIN courses c ON a.course_id = c.id
                LEFT JOIN categories cat ON a.category_id = cat.id
                WHERE a.id = :id AND a.user_id = :user_id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id'      => $id,
            ':user_id' => $userId
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    // Update an assignment
    public function update(int $id, int $userId, array $data): bool
    {
        $status = $data['status'] ?? 'Pending';
        $completedAt = ($status === 'Completed') ? date('Y-m-d H:i:s') : null;

        $sql = "UPDATE assignments SET
                    course_id = :course_id,
                    category_id = :category_id,
                    title = :title,
                    description = :description,
                    deadline = :deadline,
                    priority = :priority,
                    status = :status,
                    completed_at = :completed_at
                WHERE id = :id AND user_id = :user_id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':course_id'    => !empty($data['course_id']) ? (int) $data['course_id'] : null,
            ':category_id'  => !empty($data['category_id']) ? (int) $data['category_id'] : null,
            ':title'        => trim($data['title']),
            ':description'  => $data['description'] ?? null,
            ':deadline'     => $data['deadline'],
            ':priority'     => $data['priority'] ?? 'Medium',
            ':status'       => $status,
            ':completed_at' => $completedAt,
            ':id'           => $id,
            ':user_id'      => $userId
        ]);
    }

    // Update only status (for Fetch API quick status change)
    public function updateStatus(int $id, int $userId, string $status): bool
    {
        $completedAt = ($status === 'Completed') ? date('Y-m-d H:i:s') : null;

        $sql = "UPDATE assignments 
                SET status = :status, completed_at = :completed_at 
                WHERE id = :id AND user_id = :user_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':status'       => $status,
            ':completed_at' => $completedAt,
            ':id'           => $id,
            ':user_id'      => $userId
        ]);

        return $stmt->rowCount() > 0;
    }

    // Delete an assignment
    public function delete(int $id, int $userId): bool
    {
        $sql = "DELETE FROM assignments
                WHERE id = :id AND user_id = :user_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id'      => $id,
            ':user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }
}