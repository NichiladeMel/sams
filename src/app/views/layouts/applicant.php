<?php
declare(strict_types=1);
/** Shared Applicant shell. The controller supplies a fixed page name to View::render(). */
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#ffffff">
  <title><?= e($pageTitle ?? 'Applicant') ?> | SAMS Applicant Portal</title>
  <link rel="stylesheet" href="/assets/css/base/variables.css">
  <link rel="stylesheet" href="/assets/css/base/reset.css">
  <link rel="stylesheet" href="/assets/css/applicant/layout.css">
  <?php foreach ($styles ?? ['/assets/css/applicant/dashboard.css'] as $href): ?>
  <link rel="stylesheet" href="<?= e($href) ?>">
  <?php endforeach; ?>
  <script src="/assets/js/applicant/navigation.js" defer></script>
  <?php foreach ($scripts ?? ['/assets/js/applicant/dashboard.js'] as $src): ?>
  <script src="<?= e($src) ?>" defer></script>
  <?php endforeach; ?>
</head>
<body class="applicant-app"
      data-applicant-view="<?= e($viewKind ?? 'dashboard') ?>"
      data-api-children="/api/applicant/children-v2"
      data-api-dashboard="/api/applicant/dashboard-v2"
      data-api-institutions="/api/applicant/institutions-v2"
      data-application-id="<?= e($applicationId ?? '') ?>"
      data-appeal-id="<?= e($appealId ?? '') ?>"
      data-school-id="<?= e($schoolId ?? '') ?>"
      data-api-logout="/api/auth/logout"
      data-login-url="/login">
  <a class="skip-link" href="#dashboard-main">Skip to main content</a>
  <div class="applicant-shell">
    <?php require __DIR__ . '/../partials/applicant/sidebar.php'; ?>
    <div class="applicant-workspace">
      <?php require __DIR__ . '/../partials/applicant/header.php'; ?>
      <main id="dashboard-main" class="dashboard-main" tabindex="-1">
        <?= $content ?>
      </main>
    </div>
  </div>
  <div class="mobile-backdrop" id="sidebarBackdrop" hidden></div>
  <div class="toast-region" aria-live="polite" aria-atomic="true" id="toastRegion"></div>
  <?php if (($viewKind ?? 'dashboard') === 'dashboard'): ?>
  <dialog id="applicationDialog" class="application-dialog" aria-labelledby="applicationDialogTitle">
    <div class="dialog-heading">
      <div><p class="eyebrow">APPLICATION OVERVIEW</p><h2 id="applicationDialogTitle">Application details</h2></div>
      <button class="icon-button" type="button" data-close-dialog aria-label="Close application details">
        <svg class="icon"><use href="<?= e($iconsHref) ?>x"></use></svg>
      </button>
    </div>
    <dl id="applicationDialogDetails" class="dialog-detail-list"></dl>
    <p class="dialog-note">Full application editing is being migrated into MVC.</p>
    <div class="dialog-footer"><button type="button" class="btn btn-primary" data-close-dialog>Close</button></div>
  </dialog>
  <?php endif; ?>
</body>
</html>
