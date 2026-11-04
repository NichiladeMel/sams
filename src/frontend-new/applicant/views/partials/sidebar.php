<?php
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
$iconsHref = $assetBase . 'img/icons.svg#';
$isChildrenPage = in_array($pageKind, ['children', 'child-add', 'child-edit', 'child-details'], true);
$isDashboardPage = $pageKind === 'dashboard';
$isSchoolsPage = in_array($pageKind, ['schools','school-details'], true);
$isApplicationsPage = in_array($pageKind, ['applications', 'application-create', 'application-details'], true);
$isAppealsPage = in_array($pageKind, ['appeals', 'appeal-create', 'appeal-details'], true);
$isNotificationsPage = $pageKind === 'notifications';
$isProfilePage = $pageKind === 'profile';
$isSettingsPage = $pageKind === 'settings';
$isHelpPage = $pageKind === 'help';
$dashboardUrl = sams_url_html('page.applicant.dashboard');
$childrenUrl = '/frontend-new/applicant/children.php';
?>
<aside id="applicantSidebar" class="applicant-sidebar" aria-label="Applicant navigation">
  <div class="sidebar-brand">
    <div class="brand-lockup">
      <img class="brand-mark" src="<?= $assetBase ?>img/sams-mark.svg" width="57" height="53" alt="">
      <div class="brand-words"><strong>SAMS</strong><span>Student Admission<br>Management System</span></div>
    </div>
    <div class="portal-pill">Applicant Portal</div>
  </div>
  <nav class="sidebar-navigation" aria-label="Main navigation">
    <a class="nav-item<?= $isDashboardPage ? ' is-active' : '' ?>" href="<?= $dashboardUrl ?>"<?= $isDashboardPage ? ' aria-current="page"' : '' ?>>
      <svg class="icon"><use href="<?= $iconsHref ?>layout-dashboard"></use></svg><span>Dashboard</span>
    </a>
    <a class="nav-item<?= $isChildrenPage ? ' is-active' : '' ?>" href="<?= $childrenUrl ?>"<?= $isChildrenPage ? ' aria-current="page"' : '' ?>>
      <svg class="icon"><use href="<?= $iconsHref ?>users"></use></svg><span>My Children</span>
    </a>
    <a class="nav-item<?= $isSchoolsPage ? ' is-active' : '' ?>" href="/frontend-new/applicant/schools.php"<?= $isSchoolsPage ? ' aria-current="page"' : '' ?>><svg class="icon"><use href="<?= $iconsHref ?>school"></use></svg><span>Schools</span></a>
    <a class="nav-item<?= $isApplicationsPage ? ' is-active' : '' ?>" href="/frontend-new/applicant/applications.php"<?= $isApplicationsPage ? ' aria-current="page"' : '' ?>><svg class="icon"><use href="<?= $iconsHref ?>file-text"></use></svg><span>My Applications</span></a>
    <a class="nav-item<?= $isAppealsPage ? ' is-active' : '' ?>" href="/frontend-new/applicant/appeals.php"<?= $isAppealsPage ? ' aria-current="page"' : '' ?>><svg class="icon"><use href="<?= $iconsHref ?>gavel"></use></svg><span>Appeals / Objections</span></a>
    <a class="nav-item<?= $isNotificationsPage ? ' is-active' : '' ?>" href="/frontend-new/applicant/notifications.php"<?= $isNotificationsPage ? ' aria-current="page"' : '' ?>><svg class="icon"><use href="<?= $iconsHref ?>bell"></use></svg><span>Notifications</span><span id="sidebarNotificationCount" class="nav-count" hidden></span></a>
    <div class="nav-separator"></div>
    <a class="nav-item<?= $isProfilePage ? ' is-active' : '' ?>" href="/frontend-new/applicant/profile.php"<?= $isProfilePage ? ' aria-current="page"' : '' ?>><svg class="icon"><use href="<?= $iconsHref ?>user-round"></use></svg><span>My Profile</span></a>
    <a class="nav-item<?= $isSettingsPage ? ' is-active' : '' ?>" href="/frontend-new/applicant/settings.php"<?= $isSettingsPage ? ' aria-current="page"' : '' ?>><svg class="icon"><use href="<?= $iconsHref ?>settings"></use></svg><span>Settings</span></a>
    <a class="nav-item<?= $isHelpPage ? ' is-active' : '' ?>" href="/frontend-new/applicant/help.php"<?= $isHelpPage ? ' aria-current="page"' : '' ?>><svg class="icon"><use href="<?= $iconsHref ?>help-circle"></use></svg><span>Help &amp; Support</span></a>
  </nav>
  <div class="sidebar-account">
    <div class="avatar avatar-side" id="sidebarAvatar" aria-hidden="true">PG</div>
    <div class="sidebar-account-copy"><strong id="sidebarAccountName">Parent / Guardian</strong><span>SAMS Applicant Portal</span></div>
  </div>
</aside>
