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

        <?php
        $crumbs    = $breadcrumbs ?? [['label' => $pageTitle ?? 'Dashboard']];
        $lastIndex = count($crumbs) - 1;
        ?>
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <span>SAMS</span>
            <?php foreach ($crumbs as $index => $crumb): ?>
                <?= renderBoardIcon('chevron-right', 'icon breadcrumb-chevron') ?>
                <?php if ($index === $lastIndex): ?>
                    <span class="breadcrumb-current" aria-current="page"><?= e($crumb['label']) ?></span>
                <?php else: ?>
                    <a class="breadcrumb-link" href="<?= e($crumb['url']) ?>"><?= e($crumb['label']) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="topbar-actions">
        <a class="topbar-notifications"
           href="/board/notifications"
           aria-label="Notifications, 3 unread">
            <?= renderBoardIcon('bell') ?>
            <span class="notification-dot" aria-hidden="true"></span>
        </a>
    </div>
</header>
