<?php
declare(strict_types=1);

return [
    'app_name' => $_ENV['APP_NAME'] ?? 'Мониторинг серверов Minecraft',
    'app_url' => rtrim((string)($_ENV['APP_URL'] ?? ''), '/'),
    'default_language' => $_ENV['DEFAULT_LANGUAGE'] ?? 'ru',
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'Europe/Moscow',
    'payment_gateway' => $_ENV['PAYMENT_GATEWAY'] ?? 'manual_stub',
    'payment_currency' => $_ENV['PAYMENT_CURRENCY'] ?? 'USD',
    'per_day_cost' => (float)($_ENV['PER_DAY_COST'] ?? 2.00),
    'minimum_days' => (int)($_ENV['MINIMUM_DAYS'] ?? 1),
    'maximum_days' => (int)($_ENV['MAXIMUM_DAYS'] ?? 30),
    'servers_per_page' => 15,
    'ping_timeout_seconds' => 1.8,
    'cron_secret' => $_ENV['CRON_SECRET'] ?? '',
    'db' => [
        'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
        'port' => (int)($_ENV['DB_PORT'] ?? 3306),
        'database' => $_ENV['DB_DATABASE'] ?? 'minecraft_list',
        'username' => $_ENV['DB_USERNAME'] ?? 'root',
        'password' => $_ENV['DB_PASSWORD'] ?? '',
        'charset' => 'utf8mb4',
    ],
];
