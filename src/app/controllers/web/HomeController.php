<?php
declare(strict_types=1);

class HomeController {
    public function index(array $params): void {
        header('Content-Type: text/plain');
        echo 'HomeController::index' . PHP_EOL;
    }
}