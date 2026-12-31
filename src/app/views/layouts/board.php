<?php
$baseStyles = [
    '/assets/css/base/variables.css',
    '/assets/css/base/reset.css',
    '/assets/css/components/buttons.css',
    '/assets/css/utilities/layout.css',
    '/assets/css/board/dashboard.css',
    '/assets/css/board/typography.css',
];

$baseScripts = ['/assets/js/board/dashboard.js', '/assets/js/board/sign-out.js'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'SAMS') ?> | SAMS</title>
    <?php foreach (array_merge($baseStyles, $styles ?? []) as $href): ?>
    <link rel="stylesheet" href="<?= e($href) ?>">
    <?php endforeach; ?>
</head>
<body>
<div class="board-app">
    <?php require __DIR__ . '/../partials/board/sidebar.php'; ?>

    <div class="board-main">
        <?php require __DIR__ . '/../partials/board/header.php'; ?>
        <?= $content ?>
    </div>
</div>

<div class="sidebar-overlay" data-sidebar-overlay hidden></div>

<?php foreach (array_merge($baseScripts, $scripts ?? []) as $src): ?>
<script src="<?= e($src) ?>" defer></script>
<?php endforeach; ?>

</body>
</html>