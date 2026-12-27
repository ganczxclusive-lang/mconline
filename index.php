<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use App\Core\Router;

// Redirect to installer if the app has not been installed yet
if (!is_file(BASE_PATH . '/storage/installed.lock') && !is_file(BASE_PATH . '/.env')) {
    if (is_file(BASE_PATH . '/install.php')) {
        header('Location: /install.php', true, 302);
        exit;
    }
}

$router = new Router();
require BASE_PATH . '/routes/web.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

$router->dispatch($method, $uri);
