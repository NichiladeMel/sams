<?php
// Platform admin shell. View::render() provides $content and the page metadata.
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'Platform Admin') ?> | SAMS</title>
  <link rel="stylesheet" href="/assets/css/platformAdmin/paStyles.css">
</head>
<body data-pa-page="<?= e($pageKey ?? 'dashboard') ?>">
  <div class="shell">
    <?php require __DIR__ . '/../partials/platformAdmin/paSidebar.php'; ?>
    <div class="main">
      <?php require __DIR__ . '/../partials/platformAdmin/paHeader.php'; ?>
      <?= $content ?>
    </div>
  </div>
  <?php require __DIR__ . '/../partials/platformAdmin/paSettingsModal.php'; ?>
  <script src="/assets/js/platformAdmin/paScripts.js" defer></script>
</body>
</html>
