<?php
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
$iconsHref = $assetBase . 'img/icons.svg#';
$dashboardUrl = sams_url_html('page.applicant.dashboard');
?>
<header class="applicant-topbar">
  <div class="topbar-left">
    <button id="sidebarToggle" type="button" class="icon-button menu-toggle" aria-label="Toggle navigation" aria-controls="applicantSidebar" aria-expanded="false"><svg class="icon"><use href="<?= $iconsHref ?>menu"></use></svg></button>
    <strong class="topbar-title"><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
  </div>
  <div class="topbar-right">
    <a href="<?= $dashboardUrl ?>#notifications-panel" class="icon-button topbar-notification" aria-label="Recent notifications">
      <svg class="icon"><use href="<?= $iconsHref ?>bell"></use></svg>
      <span class="notification-indicator" id="headerNotificationDot" hidden></span>
    </a>
    <div class="profile-menu-wrapper">
      <button type="button" id="accountMenuToggle" class="account-menu-toggle" aria-haspopup="true" aria-expanded="false" aria-controls="accountMenu">
        <span class="avatar avatar-top" id="topbarAvatar" aria-hidden="true">PG</span>
        <svg class="icon chevron"><use href="<?= $iconsHref ?>chevron-down"></use></svg>
        <span class="sr-only">Account menu</span>
      </button>
      <div id="accountMenu" class="account-menu" hidden>
        <div class="account-menu-header"><strong id="topbarAccountName">Parent / Guardian</strong><span>Applicant account</span></div>
        <button type="button" data-not-ready="My Profile"><svg class="icon"><use href="<?= $iconsHref ?>user-round"></use></svg>My Profile</button>
        <button type="button" id="logoutButton"><svg class="icon"><use href="<?= $iconsHref ?>log-out"></use></svg>Sign out</button>
      </div>
    </div>
  </div>
</header>
