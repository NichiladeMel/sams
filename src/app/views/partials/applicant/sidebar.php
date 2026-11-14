<?php
declare(strict_types=1);
?>
<aside id="applicantSidebar" class="applicant-sidebar" aria-label="Applicant navigation">
  <div class="sidebar-brand">
    <div class="brand-lockup">
      <img class="brand-mark" src="/assets/images/applicant/sams-mark.svg" width="57" height="53" alt="">
      <div class="brand-words"><strong>SAMS</strong><span>Student Admission<br>Management System</span></div>
    </div>
    <div class="portal-pill">Applicant Portal</div>
  </div>
  <nav class="sidebar-navigation" aria-label="Main navigation">
    <a class="nav-item<?= ($viewKind ?? 'dashboard') === 'dashboard' ? ' is-active' : '' ?>" href="/applicant/dashboard"<?= ($viewKind ?? 'dashboard') === 'dashboard' ? ' aria-current="page"' : '' ?>><svg class="icon"><use href="<?= e($iconsHref) ?>layout-dashboard"></use></svg><span>Dashboard</span></a>
    <a class="nav-item<?= in_array($viewKind ?? 'dashboard', ['children', 'child-add', 'child-edit', 'child-details'], true) ? ' is-active' : '' ?>" href="/applicant/children"<?= in_array($viewKind ?? 'dashboard', ['children', 'child-add', 'child-edit', 'child-details'], true) ? ' aria-current="page"' : '' ?>><svg class="icon"><use href="<?= e($iconsHref) ?>users"></use></svg><span>My Children</span></a>
    <a class="nav-item<?= in_array($viewKind ?? 'dashboard', ['schools', 'school-details'], true) ? ' is-active' : '' ?>" href="/applicant/schools"<?= in_array($viewKind ?? 'dashboard', ['schools', 'school-details'], true) ? ' aria-current="page"' : '' ?>><svg class="icon"><use href="<?= e($iconsHref) ?>school"></use></svg><span>Schools</span></a>
    <a class="nav-item<?= in_array($viewKind ?? 'dashboard', ['applications', 'application-create', 'application-details', 'application-edit'], true) ? ' is-active' : '' ?>" href="/applicant/applications"<?= in_array($viewKind ?? 'dashboard', ['applications', 'application-create', 'application-details', 'application-edit'], true) ? ' aria-current="page"' : '' ?>><svg class="icon"><use href="<?= e($iconsHref) ?>file-text"></use></svg><span>My Applications</span></a>
    <a class="nav-item<?= in_array($viewKind ?? 'dashboard', ['appeals', 'appeal-create', 'appeal-details'], true) ? ' is-active' : '' ?>" href="/applicant/appeals"<?= in_array($viewKind ?? 'dashboard', ['appeals', 'appeal-create', 'appeal-details'], true) ? ' aria-current="page"' : '' ?>><svg class="icon"><use href="<?= e($iconsHref) ?>gavel"></use></svg><span>Appeals / Objections</span></a>
    <a class="nav-item<?= ($viewKind ?? 'dashboard') === 'notifications' ? ' is-active' : '' ?>" href="/applicant/notifications"<?= ($viewKind ?? 'dashboard') === 'notifications' ? ' aria-current="page"' : '' ?>><svg class="icon"><use href="<?= e($iconsHref) ?>bell"></use></svg><span>Notifications</span><span id="sidebarNotificationCount" class="nav-count" hidden></span></a>
    <div class="nav-separator"></div>
    <a class="nav-item<?= ($viewKind ?? 'dashboard') === 'profile' ? ' is-active' : '' ?>" href="/applicant/profile"<?= ($viewKind ?? 'dashboard') === 'profile' ? ' aria-current="page"' : '' ?>><svg class="icon"><use href="<?= e($iconsHref) ?>user-round"></use></svg><span>My Profile</span></a>
    <a class="nav-item<?= ($viewKind ?? 'dashboard') === 'settings' ? ' is-active' : '' ?>" href="/applicant/settings"<?= ($viewKind ?? 'dashboard') === 'settings' ? ' aria-current="page"' : '' ?>><svg class="icon"><use href="<?= e($iconsHref) ?>settings"></use></svg><span>Settings</span></a>
    <a class="nav-item<?= ($viewKind ?? 'dashboard') === 'help' ? ' is-active' : '' ?>" href="/applicant/help"<?= ($viewKind ?? 'dashboard') === 'help' ? ' aria-current="page"' : '' ?>><svg class="icon"><use href="<?= e($iconsHref) ?>help-circle"></use></svg><span>Help &amp; Support</span></a>
  </nav>
  <div class="sidebar-account">
    <div class="avatar avatar-side" id="sidebarAvatar" aria-hidden="true">PG</div>
    <div class="sidebar-account-copy"><strong id="sidebarAccountName">Parent / Guardian</strong><span>SAMS Applicant Portal</span></div>
  </div>
</aside>
