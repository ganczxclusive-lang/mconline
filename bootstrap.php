<?php
declare(strict_types=1);

define('BASE_PATH', __DIR__);

// PSR-4-style autoloader for App\ namespace -> /app/
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = BASE_PATH . '/app/' . $relative . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

use App\Core\Env;
use App\Core\Language;
use App\Core\Security;

// Load .env variables
Env::load(BASE_PATH . '/.env');

$config = require BASE_PATH . '/config/app.php';
$GLOBALS['app_config'] = $config;

date_default_timezone_set($config['timezone'] ?: 'Europe/Moscow');

// Secure PHP session setup (skip when running under CLI)
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 86400 * 7,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Initialize language (Russian default)
$requestedLang = isset($_GET['language']) ? (string)$_GET['language'] : null;
if ($requestedLang !== null && in_array($requestedLang, ['ru', 'en'], true) && PHP_SAPI !== 'cli') {
    $_SESSION['language'] = $requestedLang;
}
$activeLang = $_SESSION['language'] ?? $config['default_language'] ?? 'ru';
Language::load($activeLang);

// Global view/template helper functions
function config(string $key, mixed $default = null): mixed
{
    $segments = explode('.', $key);
    $value = $GLOBALS['app_config'] ?? [];
    foreach ($segments as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function lang(string $key, ?string $fallback = null): string
{
    return Language::get($key, $fallback);
}

function csrf_token(): string
{
    return Security::csrfToken();
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][$type] = $message;
}

function pull_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($messages) ? $messages : [];
}

function redirect(string $path, int $status = 302): never
{
    $safe = Security::safeRedirectPath($path);
    header('Location: ' . $safe, true, $status);
    exit;
}

function base_url(): string
{
    $configured = (string)config('app_url', '');
    if ($configured !== '') {
        return rtrim($configured, '/');
    }
    $proto = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) ? 'https' : 'http';
    $rawHost = (string)($_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost');
    $host = trim(explode(',', $rawHost)[0]);
    $safeHost = preg_match('/^[a-zA-Z0-9.-]+(:\d{1,5})?$/', $host) ? $host : 'localhost';
    return $proto . '://' . $safeHost;
}

function render(string $view, array $data = [], int $status = 200): void
{
    http_response_code($status);
    $viewFile = BASE_PATH . '/resources/views/' . ltrim($view, '/') . '.php';
    if (!is_file($viewFile)) {
        echo 'View not found: ' . e($view);
        return;
    }
    extract($data, EXTR_SKIP);
    ob_start();
    require $viewFile;
    $content = (string)ob_get_clean();

    $layoutFile = BASE_PATH . '/resources/views/layout.php';
    if (is_file($layoutFile) && !($data['noLayout'] ?? false)) {
        require $layoutFile;
    } else {
        echo $content;
    }
}
