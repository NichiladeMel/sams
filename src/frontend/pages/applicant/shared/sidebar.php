<?php
/**
 * Shared Applicant Portal sidebar.
 *
 * Expected variable:
 * $activePage = 'dashboard' | 'applications' | 'children' |
 *               'appeals' | 'notifications' | 'profile'
 */
$activePage = $activePage ?? '';
?>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <svg viewBox="0 0 24 24" width="28" height="28" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
            <path d="M12 3L2 8l10 5 10-5-10-5z" />
            <path d="M2 13l10 5 10-5" />
            <path d="M2 18l10 5 10-5" />
        </svg>
        <span>SAMS</span>
    </div>

    <nav class="sidebar-nav" aria-label="Applicant navigation">
        <a href="<?= BASE_URL ?>/Dashboard/"
           class="nav-item <?= $activePage === 'dashboard' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7"></rect>
                <rect x="14" y="3" width="7" height="7"></rect>
                <rect x="14" y="14" width="7" height="7"></rect>
                <rect x="3" y="14" width="7" height="7"></rect>
            </svg>
            Dashboard
        </a>

        <a href="<?= BASE_URL ?>/Applications/"
           class="nav-item <?= $activePage === 'applications' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="16" y1="13" x2="8" y2="13"></line>
                <line x1="16" y1="17" x2="8" y2="17"></line>
                <polyline points="10 9 9 9 8 9"></polyline>
            </svg>
            Applications
        </a>

        <a href="<?= BASE_URL ?>/children/"
           class="nav-item <?= $activePage === 'children' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            Children
        </a>

        <a href="<?= BASE_URL ?>/appeals/"
           class="nav-item <?= $activePage === 'appeals' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            Appeals
        </a>

        <a href="<?= BASE_URL ?>/notifications/"
           class="nav-item <?= $activePage === 'notifications' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>
            Notifications
        </a>

        <a href="<?= BASE_URL ?>/profile/"
           class="nav-item <?= $activePage === 'profile' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
            </svg>
            Profile
        </a>
    </nav>

    <div class="sidebar-bottom">
        <!-- Kept as the existing logout route until the auth/logout handler is finalized. -->
        <a href="/logout" class="nav-item nav-logout">
            <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <polyline points="16 17 21 12 16 7"></polyline>
                <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
            Logout
        </a>
    </div>
</aside>
