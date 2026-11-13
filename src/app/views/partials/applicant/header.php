<?php
declare(strict_types=1);
?>
<header class="applicant-topbar">
  <div class="topbar-left">
    <button id="sidebarToggle" type="button" class="icon-button menu-toggle" aria-label="Toggle navigation" aria-controls="applicantSidebar" aria-expanded="false"><svg class="icon"><use href="<?= e($iconsHref) ?>menu"></use></svg></button>
    <strong class="topbar-title"><?= e($pageTitle) ?></strong>
  </div>
  <div class="topbar-right">
    <a href="/applicant/notifications" data-not-ready="Notifications" class="icon-button topbar-notification" aria-label="Open notifications">
      <svg class="icon"><use href="<?= e($iconsHref) ?>bell"></use></svg>
      <span class="notification-indicator" id="headerNotificationDot" hidden></span>
    </a>
    <div class="profile-menu-wrapper">
      <button type="button" id="accountMenuToggle" class="account-menu-toggle" aria-haspopup="true" aria-expanded="false" aria-controls="accountMenu">
        <span class="avatar avatar-top" id="topbarAvatar" aria-hidden="true">PG</span>
        <svg class="icon chevron"><use href="<?= e($iconsHref) ?>chevron-down"></use></svg>
        <span class="sr-only">Account menu</span>
      </button>
      <div id="accountMenu" class="account-menu" hidden>
        <div class="account-menu-header"><strong id="topbarAccountName">Parent / Guardian</strong><span>Applicant account</span></div>
        <button type="button" id="accountProfileButton" data-not-ready="Profile"><svg class="icon"><use href="<?= e($iconsHref) ?>user-round"></use></svg>My Profile</button>
        <button type="button" id="logoutButton"><svg class="icon"><use href="<?= e($iconsHref) ?>log-out"></use></svg>Sign out</button>
      </div>
    </div>
  </div>
</header>
