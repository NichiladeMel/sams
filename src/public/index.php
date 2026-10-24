<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// TEMPORARY legacy bridge: the old API keeps working until it is migrated
if (str_starts_with($path, '/api/')) {
    require __DIR__ . '/../api/index.php';
    exit;
}

require_once __DIR__ . '/../app/core/Router.php';
require_once __DIR__ . '/../app/core/View.php';
require_once __DIR__ . '/../app/core/Auth.php';

$routes = require __DIR__ . '/../app/routes/web.php';
$router = new Router($routes, __DIR__ . '/../app/controllers/web');
$router->dispatch($_SERVER['REQUEST_METHOD'], $path);