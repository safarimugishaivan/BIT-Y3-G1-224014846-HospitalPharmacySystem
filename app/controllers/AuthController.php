<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Csrf.php';
require_once __DIR__ . '/../models/UserModel.php';

class AuthController
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    public function login(string $login, string $password, ?string $csrfToken): array
    {
        if (!Csrf::verify($csrfToken)) {
            return ['ok' => false, 'message' => 'Invalid CSRF token. Please refresh and try again.'];
        }

        $login = trim($login);
        if ($login === '' || $password === '') {
            return ['ok' => false, 'message' => 'Username/email and password are required.'];
        }

        $user = $this->users->findByLogin($login);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['ok' => false, 'message' => 'Invalid credentials.'];
        }

        Auth::login($user);
        return ['ok' => true, 'message' => 'Welcome back, ' . $user['username'] . '!'];
    }

    public function register(string $username, string $email, string $password, ?string $csrfToken): array
    {
        if (!Csrf::verify($csrfToken)) {
            return ['ok' => false, 'message' => 'Invalid CSRF token.'];
        }

        return $this->createAccount($username, $email, $password, 'patient');
    }

    public function createForAdmin(string $username, string $email, string $password, string $role, ?string $csrfToken): array
    {
        Auth::requireRole(['admin']);
        if (!Csrf::verify($csrfToken)) {
            return ['ok' => false, 'message' => 'Invalid CSRF token.'];
        }

        if (!in_array($role, ['admin', 'doctor', 'pharmacist', 'patient'], true)) {
            return ['ok' => false, 'message' => 'Select a valid account role.'];
        }

        return $this->createAccount($username, $email, $password, $role);
    }

    public function users(): array
    {
        Auth::requireRole(['admin']);
        return $this->users->getAll();
    }

    public function findUser(int $userId): ?array
    {
        Auth::requireRole(['admin']);
        return $this->users->findById($userId);
    }

    public function updateUser(array $post): array
    {
        Auth::requireRole(['admin']);
        if (!Csrf::verify($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => 'Invalid CSRF token.'];
        }

        $userId = filter_var($post['user_id'] ?? 0, FILTER_VALIDATE_INT);
        $username = trim((string) ($post['username'] ?? ''));
        $email = trim((string) ($post['email'] ?? ''));
        $password = (string) ($post['password'] ?? '');
        $role = (string) ($post['role'] ?? '');
        if (
            !$userId || $username === '' || strlen($username) > 100
            || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || ($password !== '' && (strlen($password) < 8 || strlen($password) > 72))
        ) {
            return ['ok' => false, 'message' => 'Enter a valid username, email, role, and optional password (8-72 characters).'];
        }

        try {
            $this->users->updateAccount((int) $userId, $username, $email, $role, $password);
            return ['ok' => true, 'message' => 'User account updated.'];
        } catch (PDOException $e) {
            $driverCode = is_array($e->errorInfo) ? (int) ($e->errorInfo[1] ?? 0) : 0;
            if ($driverCode === 1062) {
                return ['ok' => false, 'message' => 'Username or email is already in use.'];
            }
            return ['ok' => false, 'message' => 'Unable to update account because of a database error.'];
        } catch (RuntimeException | InvalidArgumentException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function deleteUser(array $post): array
    {
        Auth::requireRole(['admin']);
        if (!Csrf::verify($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => 'Invalid CSRF token.'];
        }
        $userId = filter_var($post['user_id'] ?? 0, FILTER_VALIDATE_INT);
        if (!$userId) {
            return ['ok' => false, 'message' => 'Invalid user ID.'];
        }

        try {
            if (!$this->users->deleteAccount((int) $userId, (int) Auth::id())) {
                return ['ok' => false, 'message' => 'User account was not found.'];
            }
            return ['ok' => true, 'message' => 'User account deleted.'];
        } catch (PDOException $e) {
            $driverCode = is_array($e->errorInfo) ? (int) ($e->errorInfo[1] ?? 0) : 0;
            if ($driverCode === 1451) {
                return ['ok' => false, 'message' => 'This account has linked records and cannot be deleted.'];
            }
            return ['ok' => false, 'message' => 'Unable to delete account because of a database error.'];
        } catch (RuntimeException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    private function createAccount(string $username, string $email, string $password, string $role): array
    {
        $username = trim($username);
        $email = trim($email);

        if (
            $username === '' || strlen($username) > 100
            || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($password) < 8 || strlen($password) > 72
        ) {
            return ['ok' => false, 'message' => 'Provide a valid username/email and password (8-72 characters).'];
        }

        try {
            $this->users->create($username, $email, $password, $role);
            return ['ok' => true, 'message' => 'Account created successfully. You can now log in.'];
        } catch (PDOException $e) {
            $driverCode = is_array($e->errorInfo) ? (int) ($e->errorInfo[1] ?? 0) : 0;
            if ($driverCode === 1062) {
                return ['ok' => false, 'message' => 'Username or email already exists.'];
            }
            return ['ok' => false, 'message' => 'Unable to create account because of a database error.'];
        }
    }

    public function logout(): void
    {
        Auth::logout();
    }
}