<?php require_once __DIR__ . '/../../partials/board/icons.php'; ?>
<main class="board-page-content">
    <div class="board-page-heading">
        <div>
            <h1>Notifications</h1>
            <p>Announcements from your institution and from the presidents of your boards.</p>
        </div>
    </div>

    <div class="board-data-card">
        <div class="board-toolbar">
            <label class="board-filter-control">
                <span>From</span>
                <select id="announcement-source-filter" aria-label="Filter notifications by source">
                    <option value="All">All</option>
                    <option value="Institution Admin">Institution Admin</option>
                    <option value="President">Board presidents</option>
                </select>
            </label>
        </div>

        <?php if (empty($announcements)): ?>
            <div class="board-empty-state" id="announcements-empty">
                <span class="board-empty-icon"><?= renderBoardIcon('bell') ?></span>
                <h2>No notifications yet</h2>
                <p>Announcements from your institution and board presidents will appear here.</p>
            </div>
        <?php else: ?>
            <ul class="announcement-list" id="announcement-list">
                <?php foreach ($announcements as $announcement): ?>
                    <?php require __DIR__ . '/../../partials/board/boards/announcement-item.php'; ?>
                <?php endforeach; ?>
            </ul>

            <p class="board-empty-message" id="announcement-filter-empty" hidden>
                Nothing from this source yet.
            </p>
        <?php endif; ?>
    </div>
</main>