<?php
declare(strict_types=1);

$lockFile = __DIR__ . '/storage/installed.lock';
if (is_file($lockFile)) {
    http_response_code(403);
    exit('Application is already installed. Remove storage/installed.lock only if reinstalling.');
}

session_start();
if (empty($_SESSION['install_csrf'])) {
    $_SESSION['install_csrf'] = bin2hex(random_bytes(24));
}

$error = '';
$success = false;
$checks = [
    'PHP >= 8.2' => version_compare(PHP_VERSION, '8.2.0', '>='),
    'PDO MySQL' => extension_loaded('pdo_mysql'),
    'OpenSSL / Random' => function_exists('random_bytes'),
    'Multibyte (mbstring)' => extension_loaded('mbstring'),
    'Writable storage/' => is_dir(__DIR__ . '/storage') ? is_writable(__DIR__ . '/storage') : is_writable(__DIR__),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals((string)$_SESSION['install_csrf'], $csrf)) {
        $error = 'Недействительный CSRF-токен.';
    } else {
        $dbHost = trim((string)($_POST['db_host'] ?? '127.0.0.1'));
        $dbPort = max(1, min(65535, (int)($_POST['db_port'] ?? 3306)));
        $dbName = trim((string)($_POST['db_name'] ?? ''));
        $dbUser = trim((string)($_POST['db_user'] ?? ''));
        $dbPass = (string)($_POST['db_pass'] ?? '');
        $appName = trim((string)($_POST['app_name'] ?? 'Мониторинг серверов Minecraft'));
        $adminUser = trim((string)($_POST['admin_user'] ?? 'admin'));
        $adminEmail = trim((string)($_POST['admin_email'] ?? ''));
        $adminPass = (string)($_POST['admin_pass'] ?? '');

        if ($dbName === '' || $dbUser === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPass) < 8) {
            $error = 'Проверьте параметры БД, email администратора и пароль (минимум 8 символов).';
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,32}$/', $adminUser)) {
            $error = 'Логин администратора: 3–32 символа (латиница, цифры, _).';
        } else {
            try {
                $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
                $pdo = new PDO($dsn, $dbUser, $dbPass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);
                $pdo->exec("SET time_zone = '+00:00'");

                $schemaSql = (string)file_get_contents(__DIR__ . '/database/schema.sql');
                $pdo->exec($schemaSql);

                $stmt = $pdo->prepare(
                    'INSERT INTO users (username, email, password_hash, name, role, active)
                     VALUES (:u, :e, :p, :n, "admin", 1)
                     ON DUPLICATE KEY UPDATE email = VALUES(email), password_hash = VALUES(password_hash), role = "admin"'
                );
                $stmt->execute([
                    ':u' => $adminUser,
                    ':e' => $adminEmail,
                    ':p' => password_hash($adminPass, PASSWORD_DEFAULT),
                    ':n' => 'Administrator',
                ]);

                $cronSecret = bin2hex(random_bytes(16));
                $envLines = [
                    'APP_NAME="' . str_replace('"', '', $appName) . '"',
                    'APP_TIMEZONE=Europe/Moscow',
                    'DEFAULT_LANGUAGE=ru',
                    'DB_HOST=' . $dbHost,
                    'DB_PORT=' . $dbPort,
                    'DB_DATABASE=' . $dbName,
                    'DB_USERNAME=' . $dbUser,
                    'DB_PASSWORD="' . str_replace('"', '\\"', $dbPass) . '"',
                    'PAYMENT_GATEWAY=manual_stub',
                    'PAYMENT_CURRENCY=USD',
                    'PER_DAY_COST=2.00',
                    'MINIMUM_DAYS=1',
                    'MAXIMUM_DAYS=30',
                    'CRON_SECRET=' . $cronSecret,
                ];
                file_put_contents(__DIR__ . '/.env', implode("\n", $envLines) . "\n");
                if (!is_dir(__DIR__ . '/storage')) {
                    mkdir(__DIR__ . '/storage', 0755, true);
                }
                file_put_contents($lockFile, gmdate('c') . "\n");
                $success = true;
            } catch (Throwable $ex) {
                $error = 'Ошибка установки: ' . $ex->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Установка — Мониторинг серверов Minecraft</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-5">
<div class="container" style="max-width: 640px;">
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h1 class="h4 fw-bold mb-3">Установка мониторинга Minecraft (PHP 8.2+ / MySQL 8.0+)</h1>

            <ul class="list-group mb-4">
                <?php foreach ($checks as $label => $ok): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="badge <?= $ok ? 'bg-success' : 'bg-danger' ?>"><?= $ok ? 'OK' : 'FAIL' ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    Установка успешно завершена! Удалите файл <code>install.php</code> с сервера в целях безопасности.
                </div>
                <a href="/" class="btn btn-primary w-100">Перейти на сайт</a>
            <?php else: ?>
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$_SESSION['install_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label class="form-label">Название сайта</label>
                        <input type="text" name="app_name" class="form-control" value="Мониторинг серверов Minecraft" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-8">
                            <label class="form-label">MySQL Host</label>
                            <input type="text" name="db_host" class="form-control" value="127.0.0.1" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label">Port</label>
                            <input type="number" name="db_port" class="form-control" value="3306" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">База данных</label>
                            <input type="text" name="db_name" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Пользователь БД</label>
                            <input type="text" name="db_user" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Пароль БД</label>
                            <input type="password" name="db_pass" class="form-control">
                        </div>
                    </div>
                    <hr>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Логин администратора</label>
                            <input type="text" name="admin_user" class="form-control" value="admin" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email администратора</label>
                            <input type="email" name="admin_email" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Пароль администратора (мин. 8 символов)</label>
                        <input type="password" name="admin_pass" class="form-control" minlength="8" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Установить</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
