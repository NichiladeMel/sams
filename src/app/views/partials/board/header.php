<?php require_once __DIR__ . '/icons.php'; ?>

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
            <?= renderBoardIcon('chevron-right', 'icon breadcrumb-chevron') ?>
            <span class="breadcrumb-current" aria-current="page">
                <?= e($pageTitle ?? 'Dashboard') ?>
            </span>
        </nav>
    </div>

    <div class="topbar-actions">
        <a class="topbar-notifications"
           href="/board/notifications"
           aria-label="Notifications, 3 unread">
            <?= renderBoardIcon('bell') ?>
            <span class="notification-dot" aria-hidden="true"></span>
        </a>

        <div class="topbar-profile">
            <span class="user-avatar"><?= e($officialUser['initials']) ?></span>
            <span class="topbar-user-name"><?= e($officialUser['name']) ?></span>
            <?= renderBoardIcon('chevron-down', 'icon profile-chevron') ?>
        </div>
    </div>
</header>
