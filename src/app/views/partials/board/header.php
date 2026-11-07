
<?php
require_once __DIR__ . '/icons.php';

$notificationBoards = require __DIR__ . '/../../../mock/boards.php';
$notificationBoardNames = array_column($notificationBoards, 'name', 'id');

$headerAnnouncements = require __DIR__ . '/../../../mock/announcements.php';

$headerAnnouncements = array_values(array_filter(
    $headerAnnouncements,
    static fn(array $item): bool =>
        $item['scope'] === 'institution'
        || (
            $item['scope'] === 'board'
            && isset($notificationBoardNames[$item['boardId']])
        )
));

foreach ($headerAnnouncements as &$item) {
    $item['boardName'] = $item['scope'] === 'board'
        ? $notificationBoardNames[$item['boardId']]
        : '';
}
unset($item);

$headerUnreadCount = count(array_filter(
    $headerAnnouncements,
    static fn(array $item): bool => !empty($item['unread'])
));

$crumbs = $breadcrumbs ?? [['label' => $pageTitle ?? 'Dashboard']];
$lastIndex = count($crumbs) - 1;
?>

<header class="board-topbar">
    <div class="topbar-left">
        <button
            class="icon-button sidebar-open"
            type="button"
            data-sidebar-open
            aria-label="Open navigation menu"
            aria-controls="board-sidebar"
            aria-expanded="false"
        >
            <?= renderBoardIcon('menu') ?>
        </button>

        <nav class="breadcrumb" aria-label="Breadcrumb">
            <span>SAMS</span>
            <?php foreach ($crumbs as $index => $crumb): ?>
                <?= renderBoardIcon('chevron-right', 'icon breadcrumb-chevron') ?>
                <?php if ($index === $lastIndex): ?>
                    <span class="breadcrumb-current" aria-current="page">
                        <?= e($crumb['label']) ?>
                    </span>
                <?php else: ?>
                    <a class="breadcrumb-link" href="<?= e($crumb['url']) ?>">
                        <?= e($crumb['label']) ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="topbar-actions">
        <div class="notification-menu" data-notifications-menu>

            <button
                class="topbar-notifications"
                type="button"
                data-notifications-toggle
                aria-label="Notifications, <?= $headerUnreadCount ?> unread"
                aria-expanded="false"
                aria-controls="notification-popover"
            >
                <?= renderBoardIcon('bell') ?>

                <span
                    class="notification-dot"
                    data-notification-dot
                    <?= $headerUnreadCount === 0 ? 'hidden' : '' ?>
                    aria-hidden="true"
                ></span>
            </button>

            <section
                class="notification-popover"
                id="notification-popover"
                data-notification-popover
                role="dialog"
                aria-label="Notifications"
                hidden
            >
                <div class="notification-tabs" role="tablist"
                    aria-label="Filter notifications">

                    <button
                        type="button"
                        class="notification-tab is-active"
                        data-notification-filter="all"
                        role="tab"
                        aria-selected="true"
                    >
                        All notifications
                    </button>

                    <button
                        type="button"
                        class="notification-tab"
                        data-notification-filter="unread"
                        role="tab"
                        aria-selected="false"
                    >
                        Unread (<span data-unread-count><?= $headerUnreadCount ?></span>)
                    </button>
                </div>

                <ul class="notification-popover-list" data-notification-list>
                    <?php foreach ($headerAnnouncements as $announcement): ?>
                        <li
                            class="notification-popover-row"
                            data-notification-item
                            data-notification-id="<?= e($announcement['id']) ?>"
                            data-unread="<?= !empty($announcement['unread']) ? '1' : '0' ?>"
                        >
                            <a
                                class="notification-popover-item"
                                href="/board/notifications?id=<?= rawurlencode($announcement['id']) ?>"
                                data-notification-open
                            >
                                <span class="notification-popover-avatar">
                                    <?= e($announcement['authorInitials']) ?>
                                </span>

                                <span class="notification-popover-content">
                                    <span class="notification-popover-meta">
                                        <strong><?= e($announcement['author']) ?></strong>
                                        <span
                                            class="notification-unread-indicator"
                                            data-unread-indicator
                                            <?= empty($announcement['unread']) ? 'hidden' : '' ?>
                                            aria-label="Unread"
                                        ></span>
                                    </span>

                                    <span class="notification-popover-title">
                                        <?= e($announcement['title']) ?>
                                    </span>

                                    <span class="notification-popover-date">
                                        <?= e($announcement['date']) ?>
                                        <?php if ($announcement['boardName'] !== ''): ?>
                                            · <?= e($announcement['boardName']) ?>
                                        <?php endif; ?>
                                    </span>
                                </span>
                            </a>
                        </li>
                    <?php endforeach; ?>

                    <li class="notification-popover-empty"
                        data-notification-empty
                        <?= count($headerAnnouncements) > 0 ? 'hidden' : '' ?>>
                        You're all caught up.
                    </li>
                </ul>

                <div class="notification-popover-footer">
                    <a href="/board/notifications">Show all notifications</a>
                </div>
            </section>
        </div>
    </div>
</header>
