<?php
declare(strict_types=1);

$frontendRoot = '/frontend-new/';
$partialsDir  = dirname(__DIR__) . '/partials';
require_once $partialsDir . '/helpers.php';

$pageTitle = 'Dashboard';

$adminUser = [
    'name'     => 'Admin Name',
    'role'     => 'Platform Admin',
    'initials' => 'PA',
];

$mainMenu = [
    ['label' => 'Dashboard',             'url' => '#', 'icon' => 'dashboard',    'active' => true],
    ['label' => 'Onboard Institution',   'url' => '#', 'icon' => 'onboard'],
    ['label' => 'Manage Institutions',   'url' => '#', 'icon' => 'institutions'],
    ['label' => 'Scoring Rules',         'url' => '#', 'icon' => 'scoring'],
    ['label' => 'Deduplication',         'url' => '#', 'icon' => 'dedup'],
    ['label' => 'Audit Log',             'url' => '#', 'icon' => 'audit'],
];

$accountMenu = [
    ['label' => 'Settings',       'url' => '#', 'icon' => 'settings'],
    ['label' => 'Help & support', 'url' => '#', 'icon' => 'help'],
];

$loginUrl = $frontendRoot . 'auth/login.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | SAMS</title>

    <!-- Font Awesome (only used for the shield icon in the brand, if re-enabled) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Reuse the shared design system; do not duplicate it in the Platform Admin slice. -->
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/base/variables.css">
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/base/reset.css">
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/utilities/layout.css">
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/components/buttons.css">

    <!-- Platform Admin-only styling -->
    <link rel="stylesheet" href="<?= $frontendRoot ?>platform admin/css/platform-admin.css">
</head>
<body>
<div class="pa-app">

    <?php require $partialsDir . '/sidebar.php'; ?>

    <!-- ===================== MAIN AREA ===================== -->
    <div class="pa-main">

        <?php require $partialsDir . '/header.php'; ?>

        <!-- Page content area (add dashboard widgets/content here) -->
        <div class="pa-content"></div>

    </div>
</div>

<!-- Tiny script: opens/closes the sidebar on mobile when the hamburger is clicked -->
<script>
    document.getElementById('paSidebarToggle').addEventListener('click', function () {
        document.getElementById('pa-sidebar').classList.toggle('open');
    });
</script>
</body>
</html>