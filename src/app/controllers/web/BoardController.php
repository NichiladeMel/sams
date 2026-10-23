<?php
declare(strict_types=1);

class BoardController {
    public function index(array $params): void {
        View::render('board/my-boards', [
            'title'      => 'My Boards',
            'heading'    => 'My Boards',
            'memberName' => 'Nichi <script>alert(1)</script>',
        ]);
    }

    public function show(array $params): void {
        header('Content-Type: text/plain');
        echo 'BoardController::show id=' . $params['id'] . PHP_EOL;
    }
}