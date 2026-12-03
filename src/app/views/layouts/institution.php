<?php
$baseStyles = [
    '/assets/css/base/variables.css',
    '/assets/css/base/reset.css',
    '/assets/css/utilities/layout.css',
    '/assets/css/components/buttons.css',
    '/assets/css/institution/institution-admin.css',
];

$baseScripts = [
    '/assets/js/institution/institution-admin.js?v=verification-status-1',
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($title ?? 'Institution Admin') ?> | SAMS</title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <?php foreach (array_merge($baseStyles, $styles ?? []) as $href): ?>
        <link rel="stylesheet" href="<?= e($href) ?>">
    <?php endforeach; ?>
</head>

<body data-ia-page="<?= e($iaPage ?? '') ?>">
    <div class="shell">

        <?php require __DIR__ . '/../partials/institution/sidebar.php'; ?>

        <div class="main">
            <?php require __DIR__ . '/../partials/institution/header.php'; ?>

            <?= $content ?>
        </div>
    </div>

    <?php require __DIR__ . '/../partials/institution/settings-modal.php'; ?>

    <?php foreach (array_merge($baseScripts, $scripts ?? []) as $src): ?>
        <script src="<?= e($src) ?>" defer></script>
    <?php endforeach; ?>
</body>
</html>