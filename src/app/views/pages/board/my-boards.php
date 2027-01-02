<main class="board-page-content">
    <div class="board-page-heading">
        <div>
            <h1><?= e($heading) ?></h1>
            <p>Boards assigned to you for the current admission cycle.</p>
        </div>
        <span class="board-count">
            <?= count($boards) ?> <?= count($boards) === 1 ? 'board' : 'boards' ?>
        </span>
    </div>

    <?php if ($boards): ?>
        <ul class="board-card-grid">
            <?php foreach ($boards as $board): ?>
                <li>
                    <?php
                    $unread = $board['unread'];
                    require __DIR__ . '/../../partials/board/boards/summary-card.php';
                    ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <section class="board-empty-state">
            <h2>No boards assigned</h2>
            <p>Your assigned boards will appear here.</p>
        </section>
    <?php endif; ?>
</main>