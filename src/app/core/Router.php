<?php
declare(strict_types=1);

class Router {
    public const OK = 'ok';
    public const NOT_FOUND = 'not_found';
    public const METHOD_NOT_ALLOWED = 'method_not_allowed';

    public function __construct(
        private array $routes,
        private string $controllerDir
    ) {}

    public function dispatch(string $method, string $path): string {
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
            return self::OK;
        }

        return $pathMatched ? self::METHOD_NOT_ALLOWED : self::NOT_FOUND;
    }
}