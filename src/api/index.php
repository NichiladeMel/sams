<?php
declare(strict_types=1);

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = trim($uri, '/');
$parts = explode('/', $uri);

$resource = $parts[1] ?? '';
$action = $parts[2] ?? null;

if ($resource === 'auth' && $action === 'login') {
    echo "login route hit";
    exit;
}

if ($resource === 'auth' && $action === 'register') {
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/controllers/authController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        (new AuthController())->register();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

http_response_code(404);
echo "route not found";

/*
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri    = trim($uri, '/');
$parts  = explode('/', $uri);

// $parts[0] = 'api', $parts[1] = resource, $parts[2] = id (optional)
$resource = $parts[1] ?? '';
$id       = $parts[2] ?? null;

require_once __DIR__ . '/../config/database.php';

match($resource) {
    'students'     => require_once __DIR__ . '/controllers/StudentController.php',
    'applications' => require_once __DIR__ . '/controllers/ApplicationController.php',
    'admins'       => require_once __DIR__ . '/controllers/AdminController.php',
    'boards'       => require_once __DIR__ . '/controllers/BoardController.php',
    default        => (function() {
        http_response_code(404);
        echo json_encode(['success' => false, 'data' => null, 'message' => 'Route not found', 'errors' => []]);
    })()
};
*/
?>