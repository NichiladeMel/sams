<?php
require_once __DIR__ . '/icons.php';

$mainMenu = [
    ['label' => 'Dashboard', 'url' => '/board/dashboard', 'icon' => 'dashboard'],
    ['label' => 'My Boards', 'url' => '/board/boards', 'icon' => 'applications'],
    ['label' => 'Session Manager', 'url' => '/board/sessions', 'icon' => 'sessions'],
];

$sidebarUnreadCount = count(array_filter(
    $headerAnnouncements ?? [],
    static fn(array $item): bool => !empty($item['unread'])
));

$accountMenu = [
    ['label' => 'Notifications', 'url' => '/board/notifications', 'icon' => 'notifications', 'badge' => $sidebarUnreadCount],
    ['label' => 'Settings', 'url' => '/board/settings', 'icon' => 'settings'],
];
?>

<aside class="board-sidebar" id="board-sidebar" aria-label="Board navigation">
    <div class="sidebar-brand-row">
        <a class="sidebar-brand" href="/board/dashboard" aria-label="SAMS dashboard">
            <span class="brand-icon">
                <?= renderBoardIcon('graduation', 'icon brand-graduation') ?>
            </span>
            <span class="brand-copy">
                <strong>SAMS</strong>
                <small>Admission Management</small>
            </span>
        </a>

        <button class="icon-button sidebar-close" type="button"
                data-sidebar-close aria-label="Close menu">
            <?= renderBoardIcon('close') ?>
        </button>
    </div>

    <nav class="sidebar-navigation" aria-label="Main navigation">
        <p class="nav-section-title">Main menu</p>
        <ul class="nav-list">
            <?php foreach ($mainMenu as $item): ?>
                <?php $active = $currentPath === $item['url']; ?>
                <li>
                    <a
                        class="sidebar-nav-link<?= $active ? ' is-active' : '' ?>"
                        href="<?= e($item['url']) ?>"
                        <?= $active ? 'aria-current="page"' : '' ?>
                    >
                        <?= renderBoardIcon($item['icon'], 'icon nav-icon') ?>
                        <span class="nav-link-label"><?= e($item['label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <p class="nav-section-title account-title">Account</p>
        <ul class="nav-list">
            <?php foreach ($accountMenu as $item): ?>
                <?php $active = $currentPath === $item['url']; ?>
                <li>
                    <a
                        class="sidebar-nav-link<?= $active ? ' is-active' : '' ?>"
                        href="<?= e($item['url']) ?>"
                        <?= $active ? 'aria-current="page"' : '' ?>
                    >
                        <?= renderBoardIcon($item['icon'], 'icon nav-icon') ?>
                        <span class="nav-link-label"><?= e($item['label']) ?></span>

                        <?php if (!empty($item['badge'])): ?>
                            <span class="nav-badge"
                                  aria-label="<?= (int) $item['badge'] ?> unread">
                                <?= (int) $item['badge'] ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <div class="sidebar-account">
        <div class="account-user">
            <span class="user-avatar"><?= e($officialUser['initials']) ?></span>
            <span class="account-user-copy">
                <strong><?= e($officialUser['name']) ?></strong>
                <small><?= e($officialUser['role']) ?></small>
            </span>
        </div>

        <a class="sign-out-link" href="/login" data-sign-out>
            <?= renderBoardIcon('logout', 'icon') ?>
            <span>Sign Out</span>
        </a>
    </div>
</aside>
