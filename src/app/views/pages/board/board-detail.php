<?php require_once __DIR__ . '/../../partials/board/icons.php'; ?>
<main class="board-page-content">
<?php if (!$board): ?>
    <section class="board-not-found">
        <h1>Board not found</h1>
        <p>This board doesn't exist or you are no longer assigned to it.</p>
        <a class="board-primary-button" href="/board/boards">
            <?= renderBoardIcon('chevron-right', 'icon back-icon') ?>
            Back to My Boards
        </a>
    </section>
<?php else: ?>
    <div class="board-detail-heading">
        <div>
            <h1><?= e($board['name']) ?></h1>
            <p><?= e($board['institution']) ?></p>
        </div>
    </div>

    <?php require __DIR__ . '/../../partials/board/boards/tabs.php'; ?>

    <section
        class="board-tab-panel"
        id="<?= e($board['id']) ?>-panel-<?= e($tab) ?>"
        role="tabpanel"
        aria-labelledby="<?= e($board['id']) ?>-tab-<?= e($tab) ?>"
    >
        <?php if ($tab === 'announcements'):
            require __DIR__ . '/../../partials/board/boards/announcements-tab.php';
        elseif ($tab === 'sessions'):
            require __DIR__ . '/../../partials/board/boards/sessions-tab.php';
        elseif ($tab === 'members'):
            require __DIR__ . '/../../partials/board/boards/members-tab.php';
        endif; ?>
    </section>
<?php endif; ?>
</main>