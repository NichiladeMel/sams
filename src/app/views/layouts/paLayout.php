<?php
// Platform admin shell. View::render() provides $content and the page metadata.
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'Platform Admin') ?> | SAMS</title>
  <link rel="stylesheet" href="/assets/css/platform/paStyles.css">
</head>
<body data-pa-page="<?= e($pageKey ?? 'dashboard') ?>">
  <div class="shell">
    <?php require __DIR__ . '/../partials/platform-admin/paSidebar.php'; ?>
    <div class="main">
      <?php require __DIR__ . '/../partials/platform-admin/paHeader.php'; ?>
      <?= $content ?>
    </div>
  </div>
  <?php require __DIR__ . '/../partials/platform-admin/paSettingsModal.php'; ?>
  <script src="/assets/js/platform/paScripts.js" defer></script>
</body>
</html>
