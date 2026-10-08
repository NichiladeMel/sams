<?php
/**
 * Shared Applicant Portal topbar.
 *
 * Expected variable:
 * $pageTitle = the current page's display name, e.g. 'Dashboard', 'My Applications'
 *
 * Sits as a sibling of .content-area (see layout.css), so it stays fixed in
 * view for free while only .content-area scrolls underneath it.
 */
$pageTitle = $pageTitle ?? '';
?>
<header class="topbar">
    <div class="topbar-left">
        <button class="mobile-menu-btn" id="mobileMenuBtn" type="button" aria-label="Toggle menu">
            <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>
        <div class="topbar-breadcrumb">SAMS &gt; <b><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></b></div>
    </div>
    <div class="topbar-right">
        <a href="<?= BASE_URL ?>/notifications/" class="icon-btn" aria-label="Notifications">
            <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>
        </a>
    </div>
</header>
