<?php
declare(strict_types=1);

/**
 * Platform Admin dashboard (full page).
 *
 * Location: src/app/views/partials/platform-admin/dashboard.php
 * Needs these siblings in the SAME folder: sidebar.php, header.php, icons.php
 * Needs these assets (served from src/public):
 *   /assets/css/platform/platform-admin.css
 *   /assets/js/platform/platform-admin.js
 *
 * Optional variables the controller may set before including this file:
 *   $pageTitle, $currentPath, $adminUser (['name', 'role', 'initials'])
 */

$partialsDir = __DIR__;

// e() is normally provided by app/core/View.php; this keeps the file safe if it is not loaded.
if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

require_once $partialsDir . '/icons.php';

$pageTitle   = $pageTitle   ?? 'Dashboard';
$currentPath = $currentPath ?? '/platform/dashboard';

// Placeholder until the controller passes the real logged-in user.
$adminUser = $adminUser ?? [
    'name'     => 'Admin Name',
    'role'     => 'Platform Admin',
    'initials' => 'PA',
];

// The menu items live in sidebar.php. Highlighting uses $currentPath.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | SAMS</title>

    <!-- Shared design system (served from src/public/assets). -->
    <link rel="stylesheet" href="/assets/css/base/variables.css">
    <link rel="stylesheet" href="/assets/css/base/reset.css">
    <link rel="stylesheet" href="/assets/css/utilities/layout.css">
    <link rel="stylesheet" href="/assets/css/components/buttons.css">

    <!-- Platform Admin-only styling -->
    <link rel="stylesheet" href="/assets/css/platform/platform-admin.css">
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

<!-- Mobile sidebar toggle and sign out -->
<script src="/assets/js/platform/platform-admin.js" defer></script>
</body>
</html>