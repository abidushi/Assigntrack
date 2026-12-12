<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

class ActivityLog
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function log(int $userId, string $action, string $details = ''): bool
    {
        $sql = "INSERT INTO activity_logs (user_id, action, details) VALUES (:user_id, :action, :details)";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':user_id' => $userId,
            ':action'  => $action,
            ':details' => $details
        ]);
    }

    public function getRecentByUserId(int $userId, int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));
        $sql = "SELECT id, action, details, created_at
                FROM activity_logs
                WHERE user_id = :user_id
                ORDER BY created_at DESC, id DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}