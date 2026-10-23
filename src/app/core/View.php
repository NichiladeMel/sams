<?php
declare(strict_types=1);

class View {
    public static function render(string $page, array $data = [], string $layout = 'main'): void {
        $viewDir    = __DIR__ . '/../views';
        $pageFile   = $viewDir . '/pages/' . $page . '.php';
        $layoutFile = $viewDir . '/layouts/' . $layout . '.php';

        if (!is_file($pageFile) || !is_file($layoutFile)) {
            http_response_code(500);
            header('Content-Type: text/plain');
            echo 'View not found' . PHP_EOL;
            return;
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $pageFile;
        $content = ob_get_clean();

        require $layoutFile;
    }
}

function e(mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}