<?php
/**
 * SAMS Applicant layout shared by Dashboard and My Children pages.
 * !! The view path comes from a fixed allowlist, never from user input.
 */
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
$pageKind = $pageKind ?? 'dashboard';
$views = [
    'dashboard' => 'dashboard.php',
    'children' => 'children.php',
    'child-add' => 'child-form.php',
    'child-edit' => 'child-form.php',
    'child-details' => 'child-details.php',
    'applications' => 'applications.php',
    'application-create' => 'application-create.php',
    'application-edit' => 'application-edit.php',
    'application-details' => 'application-details.php',
    'schools' => 'schools.php',
    'school-details' => 'school-details.php',
    'appeals' => 'appeals.php',
    'appeal-create' => 'appeal-create.php',
    'appeal-details' => 'appeal-details.php',
    'notifications' => 'notifications.php',
    'profile' => 'profile.php',
    'settings' => 'settings.php',
    'help' => 'help.php',
];
if (!isset($views[$pageKind])) { http_response_code(404); exit; }
$isDashboard = $pageKind === 'dashboard';
$isApplications = in_array($pageKind, ['applications', 'application-create', 'application-details', 'application-edit'], true);
$isSchools = in_array($pageKind, ['schools', 'school-details'], true);
$isAppeals = in_array($pageKind, ['appeals', 'appeal-create', 'appeal-details'], true);
$isNotifications = $pageKind === 'notifications';
$cssFile = $isDashboard ? 'dashboard.css' : ($isApplications ? 'applications.css' : ($isSchools ? 'schools.css' : ($isAppeals ? 'appeals.css' : ($isNotifications ? 'notifications.css' : 'children.css'))));
$jsFile = $isDashboard ? 'dashboard.js' : ($isApplications ? 'applications.js' : ($isSchools ? 'schools.js' : ($isAppeals ? 'appeals.js' : ($isNotifications ? 'notifications.js' : 'children.js'))));
if ($pageKind === 'application-edit') {
    $jsFile = 'application-editor.js';
}
// Profile has its own scoped assets and shares the existing Applicant shell.
if ($pageKind === 'profile') {
    $cssFile = 'profile.css';
    $jsFile = 'profile.js';
}
if ($pageKind === 'settings') {
    $cssFile = 'settings.css';
    $jsFile = 'settings.js';
}
if ($pageKind === 'help') {
    $cssFile = 'help.css';
    $jsFile = 'help.js';
}
$escapedAssetBase = htmlspecialchars($assetBase, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#ffffff">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> · SAMS Applicant Portal</title>
  <link rel="stylesheet" href="<?= sams_url_html('asset.css.variables') ?>">
  <link rel="stylesheet" href="<?= sams_url_html('asset.css.reset') ?>">
  <link rel="stylesheet" href="<?= sams_url_html('asset.css.applicant.layout') ?>">
  <link rel="stylesheet" href="<?= $escapedAssetBase ?>css/<?= $cssFile ?>">
  <?php if (in_array($pageKind, ['application-edit', 'application-details'], true)): ?>
  <link rel="stylesheet" href="<?= $escapedAssetBase ?>css/application-edit.css">
  <?php endif; ?>
  <script src="<?= $escapedAssetBase ?>js/security.js" defer></script>
  <script src="<?= sams_url_html('asset.js.applicant.navigation') ?>" defer></script>
  <script src="<?= $escapedAssetBase ?>js/<?= $jsFile ?>" defer></script>
  <?php if ($pageKind === 'application-details'): ?>
  <script src="<?= $escapedAssetBase ?>js/application-editor.js" defer></script>
  <?php endif; ?>
</head>
<body class="applicant-app" data-applicant-view="<?= htmlspecialchars($pageKind, ENT_QUOTES, 'UTF-8') ?>"
      data-api-dashboard="<?= sams_url_html('api.applicant.dashboard') ?>"
      data-api-children="<?= sams_url_html('api.applicant.children') ?>"
      data-api-institutions="/api/applicant/institutions"
      data-api-notifications="/api/applicant/notifications"
      data-api-appeals="/api/applicant/appeals"
      data-api-appeal-lists="/api/applicant/appeal-lists"
      data-api-applications="<?= sams_url_html('api.applicant.applications') ?>"
      data-api-application-details="<?= sams_url_html('api.applicant.view_application') ?>"
      data-api-application-create="<?= sams_url_html('api.applicant.create_application') ?>"
      data-api-document="<?= sams_url_html('api.applicant.view_document') ?>"
      data-api-me="<?= sams_url_html('api.applicant.me') ?>"
      data-api-profile="/api/applicant/profile"
      data-api-change-password="/api/applicant/change-password"
      data-api-logout="<?= sams_url_html('api.auth.logout') ?>"
      data-login-url="<?= sams_url_html('page.auth.login') ?>">
  <a class="skip-link" href="#dashboard-main">Skip to main content</a>
  <div class="applicant-shell">
    <?php require __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="applicant-workspace">
      <?php require __DIR__ . '/../partials/topbar.php'; ?>
      <main id="dashboard-main" class="dashboard-main" tabindex="-1">
        <?php require __DIR__ . '/../pages/' . $views[$pageKind]; ?>
      </main>
    </div>
  </div>
  <div class="mobile-backdrop" id="sidebarBackdrop" hidden></div>
  <div class="toast-region" aria-live="polite" aria-atomic="true" id="toastRegion"></div>
  <?php if ($isDashboard): ?>
  <dialog id="applicationDialog" class="application-dialog" aria-labelledby="applicationDialogTitle">
    <div class="dialog-heading">
      <div><p class="eyebrow">APPLICATION OVERVIEW</p><h2 id="applicationDialogTitle">Application details</h2></div>
      <button class="icon-button" type="button" data-close-dialog aria-label="Close application details">
        <svg class="icon"><use href="<?= $escapedAssetBase ?>img/icons.svg#x"></use></svg>
      </button>
    </div>
    <dl id="applicationDialogDetails" class="dialog-detail-list"></dl>
    <p class="dialog-note">Full application management will be added in a later milestone.</p>
    <div class="dialog-footer"><button type="button" class="btn btn-primary" data-close-dialog>Close</button></div>
  </dialog>
  <?php endif; ?>
</body>
</html>
