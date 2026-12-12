<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

class User
{
    private PDO $db;
    private string $table = 'users';

    /**
     * Constructor: Uses the shared PDO connection.
     */
    public function __construct(?PDO $pdo = null)
    {
        // Use an injected PDO connection if provided.
        // Otherwise, get the shared connection from Database.
        $this->db = $pdo ?? Database::getConnection();
    }

    /**
     * Check whether an email already exists.
     */
    public function emailExists(string $email): bool
    {
        $cleanEmail = strtolower(trim($email));

        $sql = "SELECT id FROM {$this->table}
                WHERE email = :email LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => $cleanEmail]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Register a new student.
     */
    public function register(
        string $name,
        string $email,
        string $plainPassword
    ): array {
        try {
            $cleanName = trim($name);
            $cleanEmail = strtolower(trim($email));

            // Validate required fields.
            if (
                $cleanName === '' ||
                $cleanEmail === '' ||
                $plainPassword === ''
            ) {
                return [
                    'success' => false,
                    'message' => 'All fields are required.'
                ];
            }

            // Validate name length.
            if (strlen($cleanName) > 100) {
                return [
                    'success' => false,
                    'message' => 'Name must not exceed 100 characters.'
                ];
            }

            // Validate email.
            if (!filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
                return [
                    'success' => false,
                    'message' => 'Please enter a valid email address.'
                ];
            }

            // Validate password.
            if (strlen($plainPassword) < 8) {
                return [
                    'success' => false,
                    'message' => 'Password must be at least 8 characters long.'
                ];
            }

            // Check duplicate email.
            if ($this->emailExists($cleanEmail)) {
                return [
                    'success' => false,
                    'message' => 'This email is already registered.'
                ];
            }

            // Hash password securely.
            $hashedPassword = password_hash(
                $plainPassword,
                PASSWORD_DEFAULT
            );

            if ($hashedPassword === false) {
                throw new RuntimeException('Password hashing failed.');
            }

            // Public registration always creates a student account.
            $sql = "INSERT INTO {$this->table}
                    (name, email, password, role)
                    VALUES (:name, :email, :password, :role)";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                ':name' => $cleanName,
                ':email' => $cleanEmail,
                ':password' => $hashedPassword,
                ':role' => 'student'
            ]);

            return [
                'success' => true,
                'message' => 'Registration successful!'
            ];

        } catch (PDOException $e) {
            error_log('User Registration Error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Something went wrong during registration. Please try again.'
            ];

        } catch (Throwable $e) {
            error_log('User Registration Error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Something went wrong during registration. Please try again.'
            ];
        }
    }

    /**
     * Authenticate an existing user.
     */
    public function login(
        string $email,
        string $plainPassword
    ): array {
        try {
            $cleanEmail = strtolower(trim($email));

            if ($cleanEmail === '' || $plainPassword === '') {
                return [
                    'success' => false,
                    'message' => 'Email and password are required.',
                    'user' => null
                ];
            }

            // Fetch user by email.
            $sql = "SELECT id, name, email, password, role
                    FROM {$this->table}
                    WHERE email = :email
                    LIMIT 1";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                ':email' => $cleanEmail
            ]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verify password.
            if (
                !$user ||
                !password_verify($plainPassword, $user['password'])
            ) {
                return [
                    'success' => false,
                    'message' => 'Invalid email or password.',
                    'user' => null
                ];
            }

            // Update password hash if required.
            if (password_needs_rehash(
                $user['password'],
                PASSWORD_DEFAULT
            )) {
                $newHash = password_hash(
                    $plainPassword,
                    PASSWORD_DEFAULT
                );

                $updateStmt = $this->db->prepare(
                    "UPDATE {$this->table}
                     SET password = :password
                     WHERE id = :id"
                );

                $updateStmt->execute([
                    ':password' => $newHash,
                    ':id' => $user['id']
                ]);
            }

            // Never return the password hash.
            unset($user['password']);

            return [
                'success' => true,
                'message' => 'Login successful!',
                'user' => $user
            ];

        } catch (PDOException $e) {
            error_log('User Login Error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Login failed due to a system error.',
                'user' => null
            ];

        } catch (Throwable $e) {
            error_log('User Login Error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Login failed due to a system error.',
                'user' => null
            ];
        }
    }
    /**
 * Get user profile by ID.
 */
public function getProfile(int $userId): ?array
{
    $sql = "SELECT id, name, email, role, created_at
            FROM {$this->table}
            WHERE id = :id
            LIMIT 1";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([':id' => $userId]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    return $user ?: null;
}

/**
 * Update user profile name.
 */
public function updateProfile(int $userId, string $name): bool
{
    $name = trim($name);

    if ($name === '' || strlen($name) > 100) {
        return false;
    }

    $sql = "UPDATE {$this->table}
            SET name = :name, full_name = :full_name
            WHERE id = :id";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([
        ':name' => $name,
        ':full_name' => $name,
        ':id' => $userId
    ]);
}

/**
 * Change user password.
 */
public function changePassword(
    int $userId,
    string $currentPassword,
    string $newPassword
): array {
    $sql = "SELECT password
            FROM {$this->table}
            WHERE id = :id
            LIMIT 1";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([':id' => $userId]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($currentPassword, $user['password'])) {
        return [
            'success' => false,
            'message' => 'Current password is incorrect.'
        ];
    }

    if (strlen($newPassword) < 8) {
        return [
            'success' => false,
            'message' => 'New password must contain at least 8 characters.'
        ];
    }

    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

    $sql = "UPDATE {$this->table}
            SET password = :password,
                password_hash = :password_hash
            WHERE id = :id";

    $stmt = $this->db->prepare($sql);

    $success = $stmt->execute([
        ':password' => $hashedPassword,
        ':password_hash' => $hashedPassword,
        ':id' => $userId
    ]);

    return [
        'success' => $success,
        'message' => $success
            ? 'Password changed successfully.'
            : 'Unable to change password.'
    ];
}
}