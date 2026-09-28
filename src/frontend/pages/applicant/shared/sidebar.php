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
        <div class="nav-label">Main Menu</div>

        <a href="<?= BASE_URL ?>/Dashboard/"
           class="nav-item <?= $activePage === 'dashboard' ? 'active' : '' ?>">
            <svg class="icon" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7"></rect>
                <rect x="14" y="3" width="7" height="7"></rect>
                <rect x="14" y="14" width="7" height="7"></rect>
                <rect x="3" y="14" width="7" height="7"></rect>
            </svg>
            Dashboard
        </a>

        <a href="<?= BASE_URL ?>/Applications/"
           class="nav-item <?= $activePage === 'applications' ? 'active' : '' ?>">
            <svg class="icon" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <path d="M14 2v6h6"></path>
            </svg>
            Applications
        </a>

        <a href="<?= BASE_URL ?>/children/"
           class="nav-item <?= $activePage === 'children' ? 'active' : '' ?>">
            <svg class="icon" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <circle cx="9" cy="8" r="3"></circle>
                <circle cx="16" cy="8" r="3"></circle>
                <path d="M2 21c0-3.3 2.7-6 7-6s7 2.7 7 6"></path>
            </svg>
            Children
        </a>

        <a href="<?= BASE_URL ?>/appeals/"
           class="nav-item <?= $activePage === 'appeals' ? 'active' : '' ?>">
            <svg class="icon" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <path d="M12 3 2 21h20L12 3z"></path>
                <path d="M12 10v4"></path>
            </svg>
            Appeals
        </a>

        <a href="<?= BASE_URL ?>/notifications/"
           class="nav-item <?= $activePage === 'notifications' ? 'active' : '' ?>">
            <svg class="icon" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>
            Notifications
        </a>

        <a href="<?= BASE_URL ?>/profile/"
           class="nav-item <?= $activePage === 'profile' ? 'active' : '' ?>">
            <svg class="icon" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <circle cx="12" cy="8" r="4"></circle>
                <path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"></path>
            </svg>
            Profile
        </a>

        <div class="nav-label">Account</div>

        <a href="#" class="nav-item" id="settingsNavBtn">
            <svg class="icon" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="3"></circle>
                <circle cx="12" cy="12" r="8"></circle>
            </svg>
            Settings
        </a>
    </nav>

    <div class="sidebar-bottom">
        <a href="<?= BASE_URL ?>/profile/" class="footer-user">
            <span class="footer-avatar">
                <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </span>
            <span class="name" id="ui-applicant-name">Applicant</span>
        </a>

        <!-- Kept as the existing logout route until the auth/logout handler is finalized. -->
        <a href="#" class="nav-item nav-logout" id="logoutBtn">
            <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <polyline points="16 17 21 12 16 7"></polyline>
                <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
            Sign out
        </a>
    </div>
</aside>

<!--
    Shared Settings popup, same design as the board/institution-admin/platform-admin
    frontends (see components.css "SHARED SETTINGS MODAL" block). The Profile tab is
    intentionally left out here: applicant accounts already have a dedicated
    profile/ page for editing their details. Security is UI-only for now because
    this module's own auth (session-based, see auth.php) isn't wired to the
    JWT-cookie /api/auth/change-password endpoint the other frontends use.
-->
<div class="settings-overlay" id="settingsOverlay">
  <div class="settings-modal" role="dialog" aria-modal="true" aria-labelledby="settingsModalTitle">
    <div class="settings-modal-head">
      <h2 id="settingsModalTitle">Settings</h2>
      <button class="settings-modal-close" id="settingsModalClose" aria-label="Close">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"></path><path d="M6 6l12 12"></path></svg>
      </button>
    </div>
    <div class="settings-tabs">
      <button class="settings-tab-btn active" data-settings-tab="security">Security</button>
      <button class="settings-tab-btn" data-settings-tab="notifications">Notifications</button>
    </div>
    <div class="settings-modal-body">

      <div class="settings-tab-panel active" data-settings-panel="security">
        <div class="settings-section">
          <h3>Change password</h3>
          <p class="settings-notice">
            Password changes for applicant accounts aren't available yet.
          </p>
        </div>
      </div>

      <div class="settings-tab-panel" data-settings-panel="notifications">
        <div class="settings-section">
          <h3>Notifications</h3>
          <div class="settings-field">
            <span class="settings-field-label">Email notifications</span>
            <button class="settings-toggle on" data-settings-toggle="email" aria-pressed="true"></button>
          </div>
          <div class="settings-field">
            <span class="settings-field-label">Desktop notifications</span>
            <button class="settings-toggle" data-settings-toggle="desktop" aria-pressed="false"></button>
          </div>
        </div>
      </div>

    </div>
    <div class="settings-modal-foot">
      <button id="settingsModalDone">Close</button>
    </div>
  </div>
</div>
