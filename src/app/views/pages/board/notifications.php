
<?php
require_once __DIR__ . '/../../partials/board/icons.php';

$selectedId = (string) ($_GET['id'] ?? '');
$selectedAnnouncement = null;

foreach ($announcements as $announcement) {
    if ($announcement['id'] === $selectedId) {
        $selectedAnnouncement = $announcement;
        break;
    }
}

$unreadCount = count(array_filter(
    $announcements,
    static fn(array $item): bool => !empty($item['unread'])
));
?>

<main class="board-page-content notifications-page">

    <div class="board-page-heading notifications-page-heading">
        <div>
            <h1>Notifications</h1>
        </div>
    </div>

    <div class="notifications-layout">

        <!-- Notification list -->
        <section class="notifications-list-panel"
            aria-label="Notification list"
            <?= $selectedAnnouncement ? 'data-has-selection="true"' : '' ?>>

            <div class="notifications-list-header">

                <div class="notifications-tabs" role="tablist"
                    aria-label="Filter notifications">

                    <button
                        type="button"
                        class="notifications-tab is-active"
                        data-notification-filter="all"
                        role="tab"
                        aria-selected="true"
                    >
                        All notifications
                    </button>

                    <button
                        type="button"
                        class="notifications-tab"
                        data-notification-filter="unread"
                        role="tab"
                        aria-selected="false"
                    >
                        Unread (<span data-page-unread-count><?= $unreadCount ?></span>)
                    </button>

                </div>

            </div>

            <ul class="notifications-list" id="notifications-list">

                <?php foreach ($announcements as $announcement): ?>
                    <?php
                    $isSelected = $selectedId === $announcement['id'];
                    $isUnread = !empty($announcement['unread']);
                    ?>

                    <li
                        class="notifications-list-item<?= $isSelected ? ' is-selected' : '' ?>"
                        data-page-notification
                        data-notification-id="<?= e($announcement['id']) ?>"
                        data-unread="<?= $isUnread ? '1' : '0' ?>"
                        data-source="<?= e($announcement['source']) ?>"
                    >

                        <a
                            class="notifications-list-link"
                            href="/board/notifications?id=<?= rawurlencode($announcement['id']) ?>"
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
                                        data-page-unread-dot
                                        <?= $isUnread ? '' : 'hidden' ?>
                                        aria-label="Unread"
                                    ></span>
                                </span>

                                <span class="notifications-list-message">
                                    <?= e($announcement['title']) ?>
                                </span>

                                <span class="notifications-list-meta">
                                    <span><?= e($announcement['date']) ?></span>

                                    <?php if (!empty($announcement['boardName'])): ?>
                                        <span aria-hidden="true">·</span>
                                        <span><?= e($announcement['boardName']) ?></span>
                                    <?php endif; ?>
                                </span>

                            </span>

                        </a>

                    </li>

                <?php endforeach; ?>

            </ul>

            <div class="notifications-list-empty" data-page-empty hidden>
                You're all caught up.
            </div>

        </section>


        <!-- Notification details -->
        <section class="notifications-detail-panel"
            aria-label="Notification details"
            aria-live="polite">

            <?php if ($selectedAnnouncement): ?>

                <article class="notifications-detail">

                    <a href="/board/notifications"
                        class="notifications-back-link">
                        <span aria-hidden="true">←</span>
                        All notifications
                    </a>

                    <div class="notifications-detail-author">

                        <span class="notifications-avatar notifications-avatar-large">
                            <?= e($selectedAnnouncement['authorInitials']) ?>
                        </span>

                        <div>
                            <h2><?= e($selectedAnnouncement['author']) ?></h2>

                            <p>
                                <?= e($selectedAnnouncement['source']) ?>

                                <?php if (!empty($selectedAnnouncement['boardName'])): ?>
                                    <span aria-hidden="true">·</span>
                                    <?= e($selectedAnnouncement['boardName']) ?>
                                <?php endif; ?>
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

                    <div class="notifications-detail-footer">
                        <span class="notifications-source-label">
                            <?= e($selectedAnnouncement['source']) ?>
                        </span>
                    </div>

                </article>

            <?php else: ?>

                <div class="notifications-detail-empty">

                    <span class="notifications-detail-empty-icon">
                        <?= renderBoardIcon('bell') ?>
                    </span>

                    <h2>Select a notification</h2>

                    <p>
                        Choose a notification from the list to read its full details.
                    </p>

                </div>

            <?php endif; ?>

        </section>

    </div>

</main>