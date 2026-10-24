<?php
declare(strict_types=1);

class BoardController {
    public function index(array $params): void {
        $user = Auth::requireRole('board_member');

        View::render('board/my-boards', [
            'title'      => 'My Boards',
            'heading'    => 'My Boards',
            'memberName' => 'User #' . $user['sub'],
        ]);
    }

    public function show(array $params): void {
        $user = Auth::requireRole('board_member');

        header('Content-Type: text/plain');
        echo 'BoardController::show id=' . $params['id'] . PHP_EOL;
    }
}