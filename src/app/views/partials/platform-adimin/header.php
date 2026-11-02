<?php
/**
 * Platform Admin: top bar partial.
 *
 * Expected variables (set by the controller):
 * $pageTitle - current page name shown in the breadcrumb
 */
require_once __DIR__ . '/icons.php';
?>
<header class="pa-topbar">
    <div class="pa-topbar-left">
        <!-- Hamburger: only visible on small screens -->
        <button class="pa-hamburger-btn" id="paSidebarToggle" type="button" aria-label="Toggle menu">
            <?= renderPaIcon('menu') ?>
        </button>
        <div class="pa-breadcrumb">SAMS &gt; <b><?= e($pageTitle ?? 'Dashboard') ?></b></div>
    </div>

    <div class="pa-topbar-right">
        <!-- Notification bell -->
        <div class="pa-bell">
            <?= renderPaIcon('bell') ?>
        </div>
    </div>
</header>
