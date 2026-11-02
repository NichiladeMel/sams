<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/core/Router.php';

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (str_starts_with($path, '/api/')) {
    $apiRouter = new Router(require __DIR__ . '/../app/routes/api.php', __DIR__ . '/../app/controllers/api');
    $result = $apiRouter->dispatch($method, $path);

    if($result === Router::OK) {
        exit;
    }
    if($result === Router::METHOD_NOT_ALLOWED) {
        require_once __DIR__ . '/../app/core/Response.php';
        Response::json(405, false, null, 'Method not allowed');
        exit;
    }
    //fall through to legacy
    require __DIR__ . '/../api/index.php';
    exit;
}


require_once __DIR__ . '/../app/core/View.php';
require_once __DIR__ . '/../app/core/Auth.php';

$webRouter = new Router(require __DIR__ . '/../app/routes/web.php', __DIR__ . '/../app/controllers/web');
$result = $webRouter->dispatch($method, $path);

if($result !== Router::OK) {
    $notAllowed = $result === Router::METHOD_NOT_ALLOWED;
    http_response_code($notAllowed ? 405 : 404);
    header('Content-Type: test/plain');
    echo ($notAllowed ? '405 Method Not Allowed' : '404 Not Found') . PHP_EOL;
}