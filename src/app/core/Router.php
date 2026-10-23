<?php
declare(strict_types=1);

class Router {
    public function __construct(
        private array $routes,
        private string $controllerDir
    ) {}

    public function dispatch(string $method, string $path): void {
        $path = rtrim($path, '/') ?: '/';
        $pathMatched = false;

        foreach ($this->routes as [$routeMethod, $pattern, $class, $action]) {
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';

            if (!preg_match($regex, $path, $matches)) {
                continue;
            }
            $pathMatched = true;

            if ($routeMethod !== $method) {
                continue;
            }

            require_once $this->controllerDir . '/' . $class . '.php';
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            (new $class())->$action($params);
            return;
        }

        http_response_code($pathMatched ? 405 : 404);
        header('Content-Type: text/plain');
        echo ($pathMatched ? '405 Method Not Allowed' : '404 Not Found') . PHP_EOL;
    }
}