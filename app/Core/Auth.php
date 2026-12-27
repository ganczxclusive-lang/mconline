<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

final class Auth
{
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES = 15;

    /** @return array<string, mixed>|null */
    public static function user(): ?array
    {
        $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
        if ($userId <= 0) {
            return null;
        }
        $stmt = Database::pdo()->prepare(
            'SELECT id, username, email, name, role, active, created_at FROM users WHERE id = :id AND active = 1 LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user !== null && ($user['role'] ?? 'user') === 'admin';
    }

    public static function requireAuth(): array
    {
        $user = self::user();
        if ($user === null) {
            flash('error', lang('auth_required'));
            redirect('/login');
        }
        return $user;
    }

    public static function requireAdmin(): array
    {
        $user = self::requireAuth();
        if (($user['role'] ?? 'user') !== 'admin') {
            flash('error', lang('access_denied'));
            redirect('/');
        }
        return $user;
    }

    public static function isLockedOut(string $ip, string $username): bool
    {
        $stmt = Database::pdo()->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE ip_address = :ip AND username = :username
               AND attempted_at >= (NOW() - INTERVAL ' . self::LOCKOUT_MINUTES . ' MINUTE)'
        );
        $stmt->execute([
            ':ip' => $ip,
            ':username' => strtolower($username),
        ]);
        return ((int)$stmt->fetchColumn()) >= self::MAX_ATTEMPTS;
    }

    public static function recordFailedAttempt(string $ip, string $username): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO login_attempts (ip_address, username, attempted_at) VALUES (:ip, :username, NOW())'
        );
        $stmt->execute([
            ':ip' => $ip,
            ':username' => strtolower($username),
        ]);
    }

    public static function clearAttempts(string $ip, string $username): void
    {
        $stmt = Database::pdo()->prepare(
            'DELETE FROM login_attempts WHERE ip_address = :ip AND username = :username'
        );
        $stmt->execute([
            ':ip' => $ip,
            ':username' => strtolower($username),
        ]);
    }

    public static function loginUser(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool)$params['secure'],
                (bool)$params['httponly']
            );
        }
        session_destroy();
    }
}
