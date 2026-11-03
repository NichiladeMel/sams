<?php require_once __DIR__ . '/../icons.php'; ?>
<div class="board-data-card">
    <?php if (!empty($board['isPresident'])): ?>
        <div class="board-toolbar board-toolbar-end">
            <button
                class="board-primary-button"
                type="button"
                id="show-announcement-form"
                aria-expanded="false"
                aria-controls="announcement-composer"
            >
                <?= renderBoardIcon('plus', 'icon') ?>
                New announcement
            </button>
        </div>

        <div id="announcement-composer" hidden>
            <?php require __DIR__ . '/announcement-composer.php'; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($announcements)): ?>
        <div class="board-empty-state" id="announcements-empty">
            <span class="board-empty-icon"><?= renderBoardIcon('bell') ?></span>
            <h2>No announcements yet</h2>
            <p>Announcements from the board president will appear here.</p>
        </div>
    <?php else: ?>
        <ul class="announcement-list" id="announcement-list">
            <?php foreach ($announcements as $announcement): ?>
                <?php require __DIR__ . '/announcement-item.php'; ?>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>