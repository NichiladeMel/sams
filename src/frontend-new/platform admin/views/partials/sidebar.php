<?php
/**
 * Platform Admin — sidebar navigation partial.
 *
 * Expected variables (set by the including page):
 * $frontendRoot - e.g. '/frontend-new/'
 * $mainMenu     - array of ['label', 'url', 'icon', 'active' => bool]
 * $accountMenu  - array of ['label', 'url', 'icon']
 * $adminUser    - ['name', 'role', 'initials']
 * $loginUrl     - sign-out destination
 */
?>
<aside class="pa-sidebar" id="pa-sidebar">

    <!-- Brand / logo -->
    <div class="pa-brand">
        <?= renderPaIcon('shield') ?> SAMS
    </div>

    <!-- Main menu -->
    <div class="pa-nav-label">MAIN MENU</div>

    <?php foreach ($mainMenu as $item): ?>
        <a href="<?= e($item['url']) ?>" class="pa-nav-item<?= !empty($item['active']) ? ' active' : '' ?>">
            <?= renderPaIcon($item['icon'], 'icon') ?>
            <?= e($item['label']) ?>
        </a>
    <?php endforeach; ?>

    <!-- Account section -->
    <div class="pa-nav-label">ACCOUNT</div>

    <?php foreach ($accountMenu as $item): ?>
        <a href="<?= e($item['url']) ?>" class="pa-nav-item<?= !empty($item['active']) ? ' active' : '' ?>">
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
        <a href="<?= e($loginUrl) ?>" class="pa-signout">
            <?= renderPaIcon('logout', 'icon') ?>
            Sign out
        </a>
    </div>
</aside>