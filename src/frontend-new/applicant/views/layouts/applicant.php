<?php
/** Shared Applicant portal page shell. */
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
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
  <link rel="stylesheet" href="<?= htmlspecialchars($assetBase, ENT_QUOTES, 'UTF-8') ?>css/dashboard.css">
  <script src="<?= sams_url_html('asset.js.applicant.navigation') ?>" defer></script>
  <script src="<?= htmlspecialchars($assetBase, ENT_QUOTES, 'UTF-8') ?>js/dashboard.js" defer></script>
</head>
<body class="applicant-app"
      data-api-dashboard="<?= sams_url_html('api.applicant.dashboard') ?>"
      data-api-logout="<?= sams_url_html('api.auth.logout') ?>"
      data-login-url="<?= sams_url_html('page.auth.login') ?>">
  <a class="skip-link" href="#dashboard-main">Skip to main content</a>
  <div class="applicant-shell">
    <?php require __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="applicant-workspace">
      <?php require __DIR__ . '/../partials/topbar.php'; ?>
      <main id="dashboard-main" class="dashboard-main" tabindex="-1">
        <?php require __DIR__ . '/../pages/dashboard.php'; ?>
      </main>
    </div>
  </div>
  <div class="mobile-backdrop" id="sidebarBackdrop" hidden></div>
  <div class="toast-region" aria-live="polite" aria-atomic="true" id="toastRegion"></div>
  <dialog id="applicationDialog" class="application-dialog" aria-labelledby="applicationDialogTitle">
    <div class="dialog-heading">
      <div><p class="eyebrow">APPLICATION OVERVIEW</p><h2 id="applicationDialogTitle">Application details</h2></div>
      <button class="icon-button" type="button" data-close-dialog aria-label="Close application details">
        <svg class="icon"><use href="<?= $assetBase ?>img/icons.svg#x"></use></svg>
      </button>
    </div>
    <dl id="applicationDialogDetails" class="dialog-detail-list"></dl>
    <p class="dialog-note">Full application management will be added in a later milestone.</p>
    <div class="dialog-footer"><button type="button" class="btn btn-primary" data-close-dialog>Close</button></div>
  </dialog>
</body>
</html>
