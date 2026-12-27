<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Security;
use PDO;

final class AuthController
{
    public function showLogin(): void
    {
        render('auth/login', ['title' => lang('login')]);
    }

    public function login(): void
    {
        if (!Security::verifyCsrf()) {
            flash('error', lang('invalid_csrf'));
            redirect('/login');
        }
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $ip = Security::clientIp();

        if ($username === '' || $password === '') {
            flash('error', lang('invalid_credentials'));
            redirect('/login');
        }
        if (Auth::isLockedOut($ip, $username)) {
            flash('error', lang('too_many_attempts'));
            redirect('/login');
        }

        $stmt = Database::pdo()->prepare(
            'SELECT id, username, password_hash, active FROM users WHERE username = :u OR email = :e LIMIT 1'
        );
        $stmt->execute([':u' => $username, ':e' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !(int)$user['active'] || !password_verify($password, (string)$user['password_hash'])) {
            Auth::recordFailedAttempt($ip, $username);
            flash('error', lang('invalid_credentials'));
            redirect('/login');
        }

        Auth::clearAttempts($ip, $username);
        Auth::loginUser((int)$user['id']);
        flash('success', lang('login_success'));
        redirect('/');
    }

    public function showRegister(): void
    {
        render('auth/register', ['title' => lang('register')]);
    }

    public function register(): void
    {
        if (!Security::verifyCsrf()) {
            flash('error', lang('invalid_csrf'));
            redirect('/register');
        }
        $username = trim((string)($_POST['username'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9_]{3,32}$/', $username) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            flash('error', lang('invalid_registration'));
            redirect('/register');
        }

        $pdo = Database::pdo();
        $dup = $pdo->prepare('SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1');
        $dup->execute([':u' => $username, ':e' => $email]);
        if ($dup->fetchColumn() !== false) {
            flash('error', lang('user_already_exists'));
            redirect('/register');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO users (username, email, password_hash, name, role, active)
             VALUES (:u, :e, :p, :n, "user", 1)'
        );
        $stmt->execute([
            ':u' => $username,
            ':e' => $email,
            ':p' => password_hash($password, PASSWORD_DEFAULT),
            ':n' => $username,
        ]);

        Auth::loginUser((int)$pdo->lastInsertId());
        flash('success', lang('register_success'));
        redirect('/');
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/');
    }
}
