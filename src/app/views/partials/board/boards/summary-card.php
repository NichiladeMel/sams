<?php
    require_once __DIR__ . '/../icons.php';
?>
<a class="board-summary-card" href="/board/boards/<?= rawurlencode($board['id']) ?>">
    <div class="board-card-top">
        <div class="board-card-title">
            <h2><?= e($board['name']) ?></h2>
            <p><?= e($board['institution']) ?></p>
        </div>

        <span
            class="board-card-bell<?= $unread > 0 ? ' has-unread' : '' ?>"
            role="img"
            aria-label="<?= $unread > 0
                ? $unread . ' new announcement' . ($unread === 1 ? '' : 's')
                : 'Nothing new' ?>"
        >
            <?= renderBoardIcon('bell') ?>
            <?php if ($unread > 0): ?>
                <span class="board-card-unread"><?= $unread ?></span>
            <?php endif; ?>
        </span>
    </div>

    <div class="board-card-bottom">
        <span class="board-session-status">
            <span class="status-dot <?= !empty($board['session']['active']) ? 'is-live' : 'is-inactive' ?>"></span>
            <?= !empty($board['session']['active']) ? 'Session active' : 'No active session' ?>
        </span>
        <?= renderBoardIcon('chevron-right', 'icon board-card-chevron') ?>
    </div>
</a>
