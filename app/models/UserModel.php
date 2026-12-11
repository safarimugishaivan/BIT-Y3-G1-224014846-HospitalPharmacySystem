<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

class UserModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function findByLogin(string $login): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT user_id, username, email, password_hash, role, created_at
             FROM users
             WHERE username = :u OR email = :e
             LIMIT 1'
        );
        $stmt->execute(['u' => $login, 'e' => $login]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT user_id, username, email, role, created_at
             FROM users
             WHERE user_id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $username, string $email, string $password, string $role = 'patient'): int
    {
        $allowedRoles = ['admin', 'doctor', 'pharmacist', 'patient'];
        if (!in_array($role, $allowedRoles, true)) {
            throw new InvalidArgumentException('Invalid user role.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password_hash, role)
             VALUES (:username, :email, :password_hash, :role)'
        );
        $stmt->execute([
            'username' => $username,
            'email' => $email,
            'password_hash' => $hash,
            'role' => $role,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function getByRole(string $role): array
    {
        $stmt = $this->db->prepare(
            'SELECT user_id, username, email, role, created_at
             FROM users
             WHERE role = :role
             ORDER BY username ASC'
        );
        $stmt->execute(['role' => $role]);
        return $stmt->fetchAll();
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            'SELECT user_id, username, email, role, created_at FROM users ORDER BY user_id DESC'
        );
        return $stmt->fetchAll();
    }

    public function updateAccount(int $userId, string $username, string $email, string $role, ?string $password): bool
    {
        $allowedRoles = ['admin', 'doctor', 'pharmacist', 'patient'];
        if (!in_array($role, $allowedRoles, true)) {
            throw new InvalidArgumentException('Invalid user role.');
        }

        $this->db->beginTransaction();
        try {
            $currentStmt = $this->db->prepare(
                'SELECT role FROM users WHERE user_id = :id FOR UPDATE'
            );
            $currentStmt->execute(['id' => $userId]);
            $current = $currentStmt->fetch();
            if (!$current) {
                throw new RuntimeException('User account not found.');
            }

            if ($current['role'] === 'admin' && $role !== 'admin') {
                $admins = (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
                if ($admins <= 1) {
                    throw new RuntimeException('The last administrator account cannot be changed to another role.');
                }
            }

            $roleChecks = [
                'patient' => 'SELECT COUNT(*) FROM prescriptions WHERE patient_id = :id',
                'doctor' => 'SELECT COUNT(*) FROM prescriptions WHERE doctor_id = :id',
                'pharmacist' => 'SELECT COUNT(*) FROM dispenses WHERE pharmacist_id = :id',
            ];
            foreach ($roleChecks as $requiredRole => $sql) {
                if ($role !== $requiredRole) {
                    $check = $this->db->prepare($sql);
                    $check->execute(['id' => $userId]);
                    if ((int) $check->fetchColumn() > 0) {
                        throw new RuntimeException('This account has linked medical records and cannot be assigned a different role.');
                    }
                }
            }

            $sql = 'UPDATE users
                    SET username = :username, email = :email, role = :role';
            $params = ['username' => $username, 'email' => $email, 'role' => $role, 'id' => $userId];
            if ($password !== null && $password !== '') {
                $sql .= ', password_hash = :password_hash';
                $params['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            }
            $sql .= ' WHERE user_id = :id';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function deleteAccount(int $userId, int $currentUserId): bool
    {
        if ($userId === $currentUserId) {
            throw new RuntimeException('You cannot delete your own account.');
        }

        $stmt = $this->db->prepare('SELECT role FROM users WHERE user_id = :id');
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch();
        if (!$user) {
            return false;
        }
        if ($user['role'] === 'admin') {
            $admins = (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
            if ($admins <= 1) {
                throw new RuntimeException('The last administrator account cannot be deleted.');
            }
        }

        $delete = $this->db->prepare('DELETE FROM users WHERE user_id = :id');
        $delete->execute(['id' => $userId]);
        return $delete->rowCount() === 1;
    }
}