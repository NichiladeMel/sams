
<?php
require_once __DIR__ . '/../icons.php';

$selectedId = (string) ($_GET['announcement'] ?? '');
$selectedAnnouncement = null;

foreach ($announcements as $item) {
    if ($item['id'] === $selectedId) {
        $selectedAnnouncement = $item;
        break;
    }
}

$unreadCount = count(array_filter(
    $announcements,
    static fn(array $item): bool => !empty($item['unread'])
));

$boardAnnouncementsUrl = '/board/boards/'
    . rawurlencode($board['id'])
    . '?tab=announcements';
?>

<div class="board-announcements-page"
    data-board-announcements
    data-board-id="<?= (int) $board['databaseId'] ?>">

    <div class="notifications-layout board-announcements-layout">

        <section class="notifications-list-panel"
            aria-label="Board announcements">

            <div class="notifications-list-header">
                <div class="notifications-tabs">
                    <button
                        type="button"
                        class="notifications-tab is-active"
                        data-board-announcement-filter="all"
                        aria-pressed="true"
                    >
                        All announcements
                    </button>

                    <button
                        type="button"
                        class="notifications-tab"
                        data-board-announcement-filter="unread"
                        aria-pressed="false"
                    >
                        Unread (<span data-board-unread-count><?= $unreadCount ?></span>)
                    </button>
                </div>
            </div>

            <p class="board-field-error announcement-action-error" data-announcement-action-error role="alert" hidden></p>

            <ul class="notifications-list"
                id="announcement-list">

                <?php foreach ($announcements as $announcement): ?>
                    <?php
                    $isSelected = $selectedAnnouncement
                        && $selectedAnnouncement['id'] === $announcement['id'];
                    ?>

                    <li
                        class="notifications-list-item<?= $isSelected ? ' is-selected' : '' ?><?= $announcement['canDelete'] ? ' has-announcement-actions' : '' ?>"
                        data-board-announcement-item
                        data-notification-id="<?= e($announcement['id']) ?>"
                        data-unread="<?= !empty($announcement['unread']) ? '1' : '0' ?>"
                    >
                        <a
                            class="notifications-list-link"
                            href="<?= e($boardAnnouncementsUrl) ?>&amp;announcement=<?= rawurlencode($announcement['id']) ?>"
                            <?= $isSelected ? 'aria-current="true"' : '' ?>
                        >
                            <span class="notifications-avatar">
                                <?= e($announcement['authorInitials']) ?>
                            </span>

                            <span class="notifications-list-content">
                                <span class="notifications-list-top">
                                    <strong><?= e($announcement['author']) ?></strong>

                                    <span
                                        class="notifications-unread-dot"
                                        data-board-unread-dot
                                        <?= empty($announcement['unread']) ? 'hidden' : '' ?>
                                        aria-label="Unread"
                                    ></span>
                                </span>

                                <span class="notifications-list-message">
                                    <?= e($announcement['title']) ?>
                                </span>

                                <span class="notifications-list-meta">
                                    <?= e($announcement['date']) ?>
                                </span>
                            </span>
                        </a>
                        <?php if ($announcement['canDelete']): ?>
                            <details class="announcement-actions" name="announcement-actions">
                                <summary aria-label="Actions for <?= e($announcement['title']) ?>">
                                    <span aria-hidden="true">&#8230;</span>
                                </summary>
                                <button type="button" data-delete-announcement="<?= e($announcement['id']) ?>">
                                    Delete
                                </button>
                            </details>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="notifications-list-empty"
                data-board-announcements-empty
                <?= $announcements ? 'hidden' : '' ?>>
                No announcements available.
            </div>
        </section>

        <section class="notifications-detail-panel"
            aria-label="Announcement details">

            <?php if (!empty($board['isPresident'])): ?>
                <div class="board-announcement-panel-actions">
                    <button
                        class="board-primary-button board-new-announcement-button"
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

            <div id="announcement-detail-content">
                <?php if ($selectedAnnouncement): ?>
                    <article class="notifications-detail">

                        <div class="notifications-detail-author">
                            <span class="notifications-avatar notifications-avatar-large">
                                <?= e($selectedAnnouncement['authorInitials']) ?>
                            </span>

                            <div>
                                <h2><?= e($selectedAnnouncement['author']) ?></h2>
                                <p>
                                    <?= e($selectedAnnouncement['source']) ?>
                                    · <?= e($board['name']) ?>
                                </p>
                            </div>
                        </div>

                        <div class="notifications-detail-divider"></div>

                        <time class="notifications-detail-date">
                            <?= e($selectedAnnouncement['date']) ?>
                        </time>

                        <h3 class="notifications-detail-title">
                            <?= e($selectedAnnouncement['title']) ?>
                        </h3>

                        <p class="notifications-detail-body">
                            <?= nl2br(e($selectedAnnouncement['body'])) ?>
                        </p>
                    </article>
                <?php else: ?>
                    <div class="notifications-detail-empty">
                        <span class="notifications-detail-empty-icon">
                            <?= renderBoardIcon('bell') ?>
                        </span>

                        <h2>Select an announcement</h2>
                        <p>
                            Choose an announcement from the list
                            to read its full details.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

    </div>
</div>
