<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

final class Database
{
    private static ?PDO $instance = null;

    public static function pdo(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $cfg = (array)config('db', []);
        $host = (string)($cfg['host'] ?? '127.0.0.1');
        $port = (int)($cfg['port'] ?? 3306);
        $name = (string)($cfg['database'] ?? 'minecraft_list');
        $user = (string)($cfg['username'] ?? 'root');
        $pass = (string)($cfg['password'] ?? '');
        $charset = (string)($cfg['charset'] ?? 'utf8mb4');

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";
        try {
            self::$instance = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            self::$instance->exec("SET time_zone = '+00:00'");
        } catch (PDOException $ex) {
            error_log('[MinecraftList DB] Connection failed: ' . $ex->getMessage());
            http_response_code(500);
            exit('Database connection failed. Please check .env configuration.');
        }

        return self::$instance;
    }
}
