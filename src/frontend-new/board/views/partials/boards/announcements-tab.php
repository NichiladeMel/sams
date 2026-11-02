
<div class="board-data-card">
    <div class="board-toolbar">
        <label class="board-filter-control">
            <span>From</span>
            <select id="announcement-source-filter" aria-label="Filter announcements by source">
                <option value="All">All</option>
                <option value="Institution Admin">Institution Admin</option>
                <option value="Board members">Board members</option>
            </select>
        </label>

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
        <?php require $frontendRoot . '/board/views/partials/boards/announcement-composer.php'; ?>
    </div>

    <?php if (empty($board['announcements'])): ?>
        <div class="board-empty-state" id="announcements-empty">
            <span class="board-empty-icon"><?= renderBoardIcon('bell') ?></span>
            <h2>No announcements yet</h2>
            <p>Announcements from the institution admin and board members will appear here.</p>
        </div>
    <?php else: ?>
        <ul class="announcement-list" id="announcement-list">
            <?php foreach ($board['announcements'] as $announcement): ?>
                <?php
                $isAdmin = $announcement['source'] === 'Institution Admin';
                $sourceValue = $isAdmin ? 'Institution Admin' : 'Board members';
                $isPresident = $announcement['source'] === 'President';
                ?>
                <li
                    class="announcement-list-item"
                    data-announcement-item
                    data-source="<?= boardEscape($sourceValue) ?>"
                >
                    <article class="announcement-item">
                        <span class="board-avatar announcement-avatar<?= $isAdmin ? ' is-admin' : ($isPresident ? ' is-president' : '') ?>">
                            <?= boardEscape($announcement['authorInitials']) ?>
                        </span>

                        <div class="announcement-content">
                            <div class="announcement-meta">
                                <span class="announcement-author">
                                    <?= boardEscape($announcement['author']) ?>
                                </span>
                                <span class="announcement-source<?= $isAdmin ? ' is-admin' : ($isPresident ? ' is-president' : '') ?>">
                                    <?= boardEscape($announcement['source']) ?>
                                </span>
                                <span aria-hidden="true">·</span>
                                <time><?= boardEscape($announcement['date']) ?></time>

                                <?php if (!empty($announcement['unread'])): ?>
                                    <span class="announcement-new">New</span>
                                <?php endif; ?>
                            </div>

                            <h2><?= boardEscape($announcement['title']) ?></h2>

                            <p
                                class="announcement-body<?= mb_strlen($announcement['body']) > 180 ? ' is-collapsed' : '' ?>"
                                data-announcement-body
                            ><?= boardEscape($announcement['body']) ?></p>

                            <?php if (mb_strlen($announcement['body']) > 180): ?>
                                <button
                                    type="button"
                                    class="announcement-read-more"
                                    data-read-more
                                    aria-expanded="false"
                                >Read more</button>
                            <?php endif; ?>
                        </div>
                    </article>
                </li>
            <?php endforeach; ?>
        </ul>

        <p class="board-empty-message" id="announcement-filter-empty" hidden>
            Nothing from this source yet.
        </p>
    <?php endif; ?>
</div>
