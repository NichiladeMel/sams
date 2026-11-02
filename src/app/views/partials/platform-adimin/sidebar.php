<?php
/**
 * Platform Admin: sidebar navigation partial.
 *
 * Expected variables (set by the controller):
 * $currentPath - the page URL, used to highlight the active menu item
 * $adminUser   - ['name', 'role', 'initials']
 */
require_once __DIR__ . '/icons.php';

// Only the dashboard is migrated so far; '#' items are placeholders for pages still to come.
$mainMenu = [
    ['label' => 'Dashboard',           'url' => '/platform/dashboard', 'icon' => 'dashboard'],
    ['label' => 'Onboard Institution', 'url' => '#', 'icon' => 'onboard'],
    ['label' => 'Manage Institutions', 'url' => '#', 'icon' => 'institutions'],
    ['label' => 'Scoring Rules',       'url' => '#', 'icon' => 'scoring'],
    ['label' => 'Deduplication',       'url' => '#', 'icon' => 'dedup'],
    ['label' => 'Audit Log',           'url' => '#', 'icon' => 'audit'],
];

$accountMenu = [
    ['label' => 'Settings',       'url' => '#', 'icon' => 'settings'],
    ['label' => 'Help & support', 'url' => '#', 'icon' => 'help'],
];
?>
<aside class="pa-sidebar" id="pa-sidebar">

    <!-- Brand / logo -->
    <div class="pa-brand">
        <?= renderPaIcon('shield') ?> SAMS
    </div>

    <!-- Main menu -->
    <div class="pa-nav-label">MAIN MENU</div>

    <?php foreach ($mainMenu as $item): ?>
        <?php $active = $item['url'] === $currentPath; ?>
        <a href="<?= e($item['url']) ?>" class="pa-nav-item<?= $active ? ' active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?>>
            <?= renderPaIcon($item['icon'], 'icon') ?>
            <?= e($item['label']) ?>
        </a>
    <?php endforeach; ?>

    <!-- Account section -->
    <div class="pa-nav-label">ACCOUNT</div>

    <?php foreach ($accountMenu as $item): ?>
        <?php $active = $item['url'] === $currentPath; ?>
        <a href="<?= e($item['url']) ?>" class="pa-nav-item<?= $active ? ' active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?>>
            <?= renderPaIcon($item['icon'], 'icon') ?>
            <?= e($item['label']) ?>
        </a>
    <?php endforeach; ?>

    <!-- Pushes the footer to the bottom of the sidebar -->
    <div class="pa-sidebar-spacer"></div>

    <!-- Footer: logged-in user + sign out -->
    <div class="pa-sidebar-footer">
        <a href="#" class="pa-footer-user">
            <div class="pa-footer-avatar"><?= e($adminUser['initials']) ?></div>
            <div>
                <div class="name"><?= e($adminUser['name']) ?></div>
                <div class="role"><?= e($adminUser['role']) ?></div>
            </div>
        </a>
        <a href="/login" class="pa-signout" data-sign-out>
            <?= renderPaIcon('logout', 'icon') ?>
            Sign out
        </a>
    </div>
</aside>
